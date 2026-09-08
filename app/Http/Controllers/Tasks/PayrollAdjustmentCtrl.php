<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\ExcelImportService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\AdjustmentLibrary;
use App\Models\Libraries\OVType;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AdjustmentRequest;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\Tasks\AdjustmentDetails;
use Carbon\Carbon;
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

    public function getEmployeeDetails($EmpID, $UserID)
    {
        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $UserID)
            ->first();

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

        if ($data->PayFreq == 'Monthly') {
            $data->daily_rate = round(($data->BSAmt * 12) / 365, 4);
            $data->minute_rate = round((($data->daily_rate) / 8) / 60, 4);
        } else {
            $data->daily_rate = $data->BSAmt;
            $data->minute_rate = round(($data->daily_rate) / 8 / 60, 4);
        }

        $data->month = $date_periods->month;
        $data->year = $date_periods->year;
        $data->pay_period = $date_periods->pay_period;

        $data->UserLevel = (int) $user?->LevelID ?? 4;

        return response()->json($data);
    }

    public function getPayPeriod()
    {
        $date = new DateTime();
        $month = date('F');
        $year = date('Y');

        $processed_month = PayMaster::select('stat')
            ->where('pmonth', $month)
            ->where('pyear', $year)
            ->first();

        if (!empty($processed_month)) {
            $date = new DateTime();
            $date->modify('first day of next month');
            $month = $date->format('F');
            $year = $date->format('Y');
        }

        $pay_periods = (object) [
            'month' => $month,
            'year' => $year,
            'pay_period' => date('F 01, Y', strtotime($date->format('Y-m-d'))) . ' - ' . date('F t, Y',  strtotime($date->format('Y-m-d'))),
        ];

        return $pay_periods;
    }

    public function showAdjustmentRequest($adjid)
    {
        $data = AdjustmentRequest::find($adjid);

        return response()->json($data);
    }

    public function saveAdjustmentRequest(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request, 0);

        if ($is_duplicate) {
            return response()->json(['message' => 'Payroll Adjustment request was already filed, please check and try again!']);
        }

        if (($request->min > 1 && $request->min < 60 && !is_null($request->otno)) && $request->type == 'min') {
            return response()->json(['message' => 'Invalid minutes, please check and try again!'], 400);
        }

        if ($request->day < 0.5 && $request->type == 'day') {
            return response()->json(['message' => 'Invalid no. of days, please check and try again!'], 400);
        }

        if ($request->amt == 0) {
            return response()->json(['message' => 'Invalid amount, please check and try again!'], 400);
        }

        try {
            //date period
            $date_periods = explode('-', $request->pay_period);

            $adjustment = AdjustmentRequest::create(
                [
                    'dateencode' => date('Y-m-d H:i:s'),
                    'encodedby' => $request->UserID . ' | ' . date('H:i:s'),
                    'startperiod' => date('Y-m-d', strtotime($date_periods[0])),
                    'endperiod' => date('Y-m-d', strtotime($date_periods[1])),
                ] +
                    $request->all(),
            );

            //insert into adjdetails
            AdjustmentDetails::create(
                [
                    'AdjID' => $adjustment->adjid,
                    'EmpID' => $request->empid,
                    'Approver' => $request->forwardto,
                    'ApprLevel' => 2,
                    'Trdate' => $request->adjdate,
                    'noted' => $request->remarks,
                    'HrId' => $request->UserID,
                ]
            );

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Adjustment Request Entry with ADJ#:' . $adjustment->adjid,
                'UserID' => $request->UserID,
                'employee' => $request->empid,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();

            return response()->json(['message' => 'New Adjustment request has been saved and forwarded to approver!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function editAdjustmentRequest(Request $request, $adjid)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }
        $is_processed = $this->checkIfPayrollIsProcessed($adjid);

        if ($is_processed) {
            return response()->json(['message' => "Payroll Adjustment can't be edited because payroll is already processed, please check and try again!"]);
        }

        $is_duplicate = $this->checkIfDuplicate($request, $adjid);

        if ($is_duplicate) {
            return response()->json(['message' => 'Payroll Adjustment request was already filed, please check and try again!']);
        }

        if (($request->min > 1 && $request->min < 60 && !is_null($request->otno)) || ($request->day > 0.1 && ($request->datefmt_get_timetype < 0.5 || $request->day > 1))) {
            return response()->json(['message' => 'Invalid min/day, please check and try again!']);
        }

        try {
            //date period
            $date_periods = explode('-', $request->pay_period);

            $adjustment = AdjustmentRequest::find($adjid);

            $adjustment->update(
                [
                    'dateencode' => date('Y-m-d H:i:s'),
                    'encodedby' => $request->UserID . ' | ' . date('H:i:s'),
                    'startperiod' => date('Y-m-d H:i:s', strtotime($date_periods[0])),
                    'endperiod' => date('Y-m-d H:i:s', strtotime($date_periods[1])),
                ] +
                    $request->all(),
            );

            //insert into adjdetails
            AdjustmentDetails::updateOrCreate(
                ['AdjID' => $adjid],
                [
                    'EmpID' => $request->empid,
                    'Approver' => $request->forwardto,
                    'ApprLevel' => 2,
                    'Trdate' => $request->adjdate,
                    'noted' => $request->remarks,
                    'HrId' => $request->UserID,
                ]
            );

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Adjustment Request Editing with ADJ#:' . $adjid,
                'UserID' => $request->UserID,
                'employee' => $request->empid,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();

            return response()->json(['message' => 'Adjustment request has been edited!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkIfPayrollIsProcessed($adjid)
    {
        $data = AdjustmentRequest::select('month', 'year')
            ->where('adjid', '=', $adjid)
            ->first();

        if (!empty($data)) {

            $payroll = PayMaster::select('empid')
                ->where('pmonth', '=', $data->month)
                ->where('pyear', '=', $data->year)
                ->first();

            if (!empty($payroll)) {
                return true;
            }
        }

        return false;
    }

    public function checkIfDuplicate($data, $id)
    {
        $data = AdjustmentRequest::select('adjid')
            ->where('remarks', '=', $data->remarks)
            ->where('month', '=', $data->month)
            ->where('year', '=', $data->year)
            ->where('payfreq', '=', $data->payfreq)
            ->where('empid', '=', $data->empid)
            ->where('adjustment', '=', $data->adjustment)
            ->where('otno', '=', $data->otno)
            ->whereDate('adjdate', '=', $data->adjdate)
            ->where('adjid', '!=', $id)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }

    public function deleteAdjustment($adjid, $UserID)
    {
        $is_processed = $this->checkIfPayrollIsProcessed($adjid);

        if ($is_processed) {
            return response()->json(['message' => "Payroll Adjustment can't be deleted because payroll is already processed, please check and try again!"]);
        }

        //check if existing

        $data = AdjustmentRequest::find($adjid);

        if (!$data) {
            return response()->json(['message' => 'Adjustment request not found'], 404);
        }

        if ($data->status == 9) {
            return response()->json(['message' => 'Adjustment request is already cancelled'], 400);
        }

        try {
            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Adjustment Request Cancellation with ADJ#:' . $adjid,
                'UserID' => $UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            //remove
            $data->update(['status' => 9]);

            //remove from tadjustment and tsmadjustment
            Adjustment::where('adjnumber', '=', $adjid)
                ->delete();

            SMAdjustment::where('adjnumber', '=', $adjid)
                ->delete();

            DB::commit();
            return response()->json(['message' => 'Adjustment request has been deleted!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function uploadAdjustments(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'empid',
            'amount',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'EmpID' => (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null),
                    'amount' => (is_array($data) && isset($data['amount'])) ? $data['amount'] : (is_object($data) && isset($data->amount) ? $data->amount : null),
                ];

                $EmpID = $data_array['EmpID'];

                $array = [
                    'empid' => $EmpID,
                    'amount' => $data_array['amount'],
                    'adjid' => 7,
                    'tax' => 0,
                    'descript' => 'NCR WO 07.18.25',
                    'minday' => 0,
                    'amt' => str_contains($data_array['amount'], '(') ? str_replace(['(', ')'], '', floatval($data_array['amount']) * -1) : floatval($data_array['amount']),
                    'pmonth' => 'AUGUST',
                    'pyear' => 2025,
                    'remarks' => 'NCR WO 07.18.25',
                ];

                if ($EmpID != null) {
                    $checkPayFreq = EmployeeInformation::select('PayFreq')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    if (empty($checkPayFreq)) {
                        continue;
                    }

                    // Determine pay frequency
                    if ($checkPayFreq->PayFreq == 'Monthly') {
                        Adjustment::create($array);
                    } else {
                        SMAdjustment::create($array + ['startperiod' => '2025-08-01', 'endperiod' => '2025-08-31']);
                    }
                }
            }

            return response()->json(['message' => 'Adjustments successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    // -- CPMC
    public function approveAdjustment(Request $request)
    {
        try {
            $initial = AdjustmentRequest::where("adjid", $request->adjid);
            $adjustment_details = (clone $initial)->first();
            $adjustment_lib = AdjustmentLibrary::where("adjid", $adjustment_details?->adjustment)->first();

            // -- Final Approve
            (clone $initial)->update([
                "postedby_remarks" => "Approved by " . $request->userid . " on " . Carbon::now()->toString(),
                "forwardto" => 0,
                "status" => 6
            ]);

            Adjustment::create([
                "empid" => $adjustment_details?->employee,
                "adjid" => $adjustment_lib?->adjid,
                "tax" => 0,
                "descript" => $adjustment_lib?->Description,
                "amt" => $adjustment_details?->amt,
                "minday" => $adjustment_details?->day,
                "pmonth" => $adjustment_details?->month,
                "pyear" => $adjustment_details?->year,
                "remarks" => Carbon::parse($adjustment_details?->adjdate)->format("Y-m-d") . " " . $adjustment_details?->remarks,
                "EffectivityDate" => Carbon::now()->format("Y-m-d"),
                "adjnumber" => $adjustment_lib?->adjid
            ]);

            AdjustmentDetails::where("AdjID", $request->adjid)->delete();

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Approve Adjustment Request ADJ#:' . $request->adjid . " Employee ID#" . $request->userid,
                'UserID' => $request->userid,
                'employee' => $adjustment_details?->employee,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();

            return response()->json(['message' => 'Adjustment request has been approved!']);
        } catch (QueryException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
