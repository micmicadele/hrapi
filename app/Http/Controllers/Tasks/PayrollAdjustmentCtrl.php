<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\AdjustmentLibrary;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use App\Models\PayrollExtraction\PayMaster;
use DateTime;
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
        $types = AdjustmentLibrary::select('Adjid', DB::raw('RTRIM(Description) as Description'))
            ->orderBy('Adjid')
            ->get();

        return response()->json($types);
    }

    public function getOvertimeTypes()
    {
        $types = OVType::select('OvID', DB::raw('RTRIM(OvDesc) as OvDesc'), 'OvRate', 'PlusXS', 'NDiff')
            ->orderBy('OvID')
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
            'tEmployee.LevelID',
            'tEmployee.PayFreq',
            DB::raw("RTRIM(Positn) as Position"),
            DB::raw("RTRIM(Division) as Division"),
            'ZXBSAmt.BSAmt',
            DB::raw(
                'ROUND((ZXBSAmt.BSAmt * 12) / 365, 2) as daily_rate'
            ),
            DB::raw(
                'ROUND(((((ZXBSAmt.BSAmt * 12) / 365) / 8 ) / 60), 4) as minute_rate'
            )
        )
            ->where('tEmployee.EmpID', $EmpID)
            ->leftJoin('ZXBSAmt', 'ZXBSAmt.EmpID', '=', 'tEmployee.EmpID')
            ->first();

        //get payroll period
        $date_periods = $this->getPayPeriod();

        $data->month = $date_periods->month;
        $data->year = $date_periods->year;
        $data->pay_period = $date_periods->pay_period;

        return response()->json($data);
    }

    public function getPayPeriod()
    {
        date_default_timezone_set("Asia/Hong_Kong");

        $month = date('F');
        $year = date('Y');


        $posted_month = PayMaster::select('stat')
            ->where('pmonth', $month)
            ->where('pyear', $year)
            ->first();

        if (!empty($posted_month)) {
            $date = new DateTime();
            $date->modify('first day of next month');
            $month = $date->format('F');
            $year = $date->format('Y');
        }

        $pay_periods = (object) [
            'month' => $month,
            'year' => $year,
            'pay_period' => date('F 01, Y') . ' - ' . date('F t, Y'),
        ];

        return $pay_periods;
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
