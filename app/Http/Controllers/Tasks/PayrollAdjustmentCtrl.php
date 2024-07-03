<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\AdjustmentLibrary;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PayrollAdjustmentCtrl extends Controller
{
    //
    protected $rules = [
        'empid' => ['required'],
        'adjustment' => ['required'],
        'month' => ['required'],
        'year' => ['required'],
        'payfreq' => ['required'],
        'adjdate' => ['required'],
        'amt' => ['required'],
        'remarks' => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'Please choose an Employee!',
        'adjustment.required' => 'Please indicate adjustment type!',
        'month.required' => 'Please indicate pay month!',
        'year.required' => 'Please indicate pay year!',
        'payfreq.required' => 'Please indicate pay frequency!',
        'adjdate.required' => 'Please indicate adjustment date!',
        'amt.required' => 'Invalid amount, please complete all required fields!',
        'remarks.required' => 'Please indicate remarks!',
    ];

    public function getAdjustmentTypes()
    {
        $types = AdjustmentLibrary::orderBy('Adjid')
            ->get();

        return response()->json($types);
    }

    public function getOvertimeTypes()
    {
        $types = OVType::orderBy('OvID')
            ->get();

        return response()->json($types);
    }

    public function getAdjustments($EmpID)
    {
        $adjustments = AdjustmentRequest::where('empid', $EmpID)
            ->orderBy('adjdate', 'desc')
            ->get();

        return response()->json($adjustments);
    }

    public function getEmployeeDetails($EmpID)
    {
        $data = EmployeeInformation::select(
            'ZXBSAmt.EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ' ,RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            DB::raw("RTRIM(Positn) as Position"),
            DB::raw("RTRIM(Division) as Division"),
            'ZXBSAmt.BSAmt',
            DB::raw(
                '
                (ZXBSAmt.BSAmt * 12) / 365 as daily_rate'
            ),
            DB::raw(
                '
                (((ZXBSAmt.BSAmt * 12) / 365) / 8 ) / 60 as minute_rate'
            )
        )
            ->where('tEmployee.EmpID', $EmpID)
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->first();

        return $data;
    }

    public function saveAdjustmentRequest(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            $adjustment = AdjustmentRequest::updateOrCreate(
                ['adjid', '=', $request->adjid],
                $request->all(),
            );



            $history_data = (object) [
                'program_name' => 'HRv2',
                'action_type' => 'Adjustment Request ' . $adjustment->adjid,
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
