<?php

namespace App\Http\Controllers\Utilities;

use App\Models\PayrollExtraction\BonusPayroll;
use App\Services\Common\TransactionHistoryService;
use App\Services\Common\DateDifferenceService;
use App\Services\Common\DateRangeService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\EmployeeMetricsService;
use App\Services\Common\ExcelImportService;
use App\Services\Common\LeaveCreditService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeSuspensions;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\TemporaryBranchAssignment;
use App\Models\Libraries\LeaveApplications;
use App\Models\Libraries\LeaveHistory;
use App\Models\Libraries\OBApplications;
use App\Models\Others\LBPrivateMessage;
use App\Models\Others\TBLPrivateMessage;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TempDTRFinal;
use Carbon\Carbon;
use DateTime;
use Exception;
use InvalidArgumentException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Validator;

use Illuminate\Support\Facades\Log;

class HelpersCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function getDays($date_hired)
    {
        return app(DateRangeService::class)->daysUntilHireMonthEnd($date_hired);
    }

    public function getMonths($date_hired, $end_period)
    {
        return app(DateRangeService::class)->monthsBetween($date_hired, $end_period);
    }

    public function quarterDateRangeHandler($pay_year, $quarter)
    {
        try {
            return app(DateRangeService::class)->quarterRange($pay_year, $quarter);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()]);
        }
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        return app(DateRangeService::class)->monthRange($pay_year, $pay_month);
    }

    public function getImageSource(string $employee_id)
    {
        $server = 'http://172.28.1.2';
        $supportedExtensions = ['.png', '.jpg', '.jpeg'];
        $hasImage = false;
        $type = '';

        foreach ($supportedExtensions as $extension) {
            $imgsrc = $server . '/Photo/' . $employee_id . $extension;
            if (file_exists($imgsrc)) {
                $hasImage = true;
                $type = $extension;
                break;
            }
        }

        return [
            'source' => $hasImage ? $imgsrc : null,
            'has_image' => $hasImage,
            'type' => $type
        ];
    }

    public function getInfoBetweenDate($date1, $date2)
    {
        return app(DateDifferenceService::class)->between($date1, $date2);
    }

    public function saveTransactionHistory(object $data)
    {
        app(TransactionHistoryService::class)->record($data);
    }

    public function getApproverData(string $EmpID)
    {
        return app(EmployeeLookupService::class)->getApproverData($EmpID);
    }

    public function getEmployeeDetails($EmpID)
    {
        return app(EmployeeLookupService::class)->getEmployeeDetails($EmpID);
    }

    public function loadLeaveLedger()
    {
        return app(LeaveCreditService::class)->loadLeaveLedger();
    }

    public function utilRoute()
    {
        app(LeaveCreditService::class)->applyEmergencyLeaveUsageAdjustments();

        return response()->json(['message' => 'EL has been updated! ']);
    }


    public function extractExcel(Request $request)
    {
        try {
            return response()->json($this->validatedExcelRows($request));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function extractLeaveDetails($year)
    {
        return app(LeaveCreditService::class)->extractLeaveDetails($year);
    }

    public function getYearsWorked()
    {
        return app(EmployeeMetricsService::class)->yearsWorked();
    }

    public function getAdjustments(Request $request)
    {
        try {
            $data_from_excel = $this->validatedExcelRows($request, ['empid', 'name', 'division', 'previous', 'new']);
            DB::connection('sqlsrv')->beginTransaction();
            try {
                $newArr = [];

                foreach ($data_from_excel as $data) {
                    $EmpID = is_array($data) ? $data['empid'] : $data->empid;
                    $Name = is_array($data) ? $data['name'] : $data->name;
                    $Division = is_array($data) ? $data['division'] : $data->division;


                    if ($EmpID == null) {
                        continue; //skip if no empid
                    }

                    $info = EmployeeInformation::select('EmpID', 'PayFreq')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    if (empty($info)) {
                        continue; //skip if no empid found
                    }

                    $overtime = TempDTRFinal::select('late', 'ut', 'nd', 'ot', 'otcode')
                        ->where('empid', '=', $EmpID)
                        ->whereBetween(DB::raw('CAST(trdate as date)'), ['2025-10-01', '2025-10-04'])
                        ->orderBy('trdate', 'asc')
                        ->get();

                    $regularOTUnder8 = 0;
                    $restDayOTUnder8 = 0;
                    $regularOTOver8 = 0;
                    $restDayOTOver8 = 0;
                    $late = 0;
                    $ut = 0;
                    $nd = 0;

                    foreach ($overtime as $ot) {
                        $late += (float) $ot->late;
                        $ut += (float) $ot->ut;
                        $nd += (float) $ot->nd;

                        $under = (float) $ot->ot;
                        $excess = 0;
                        if ($under > 480) {
                            $excess = $under - 480;
                            $under = 480;
                        }
                        if (in_array($ot->otcode, ['1', 1])) {
                            $regularOTUnder8 += $under;
                            $regularOTOver8 += $excess;
                        } elseif (in_array($ot->otcode, ['2', 2])) {
                            $restDayOTUnder8 += $under;
                            $restDayOTOver8 += $excess;
                        }
                    }

                    $newArr[] = [
                        'EmpID' => $EmpID,
                        'Name' => $Name,
                        'Division' => $Division,
                        'PayFreq' => $info->PayFreq,
                        'LatesMINS' =>  $late,
                        'UndertimeMINS' =>  $ut,
                        'NightDiffMINS' =>  $nd,
                        'RegularOTMINSUnder8' => $regularOTUnder8,
                        'RestDayOTMINSUnder8' => $restDayOTUnder8,
                        'RegulatOTMINSOver8' => $regularOTOver8,
                        'RestDayOTMINSOver8' => $restDayOTOver8,
                    ];
                }

                DB::connection('sqlsrv')->commit();
                return $newArr;
            } catch (QueryException $e) {
                DB::connection('sqlsrv')->rollBack();
                Log::error("Failed to update or create LeaveHistory: " . $e->getMessage());
                return response()->json(['message' => "Failed to update or create LeaveHistory for EmpID {$EmpID}"], 500);
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function generateVLSL(Request $request)
    {
        try {
            return response()->json(
                app(LeaveCreditService::class)->generateVLSL(
                    $this->validatedExcelRows($request, ['EmpID', 'VLREMAINING', 'VLEARNED'])
                )
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function extractBestInAttendance(Request $request)
    {
        $final_arr = [];

        $employees = EmployeeInformation::select('EmpID', 'Wname', 'Division', 'Positn', 'dHired', 'dob', 'LevelID')
            ->where('EmpID', '<', 4000)
            ->where('eRem', 'Active')
            ->where('dHired', '<=', '2024-07-01')
            ->where('LevelID', '>', 2)
            ->orderBy('Wname', 'asc')
            ->get();

        //check records for anomalies
        foreach ($employees as $employee) {
            $data = (array) [
                'Name' => trim($employee->Wname),
                'Rank' => (int) $employee->LevelID == 3 ? 'Supervisor' : ($employee->LevelID == 4 ? 'Rank & File' : 'Consultant'),
                'DateHired' => $employee->dHired ? (new DateTime($employee->dHired))->format('Y-m-d') : 'Not Defined',
                'Age' => $employee->dob ? (new DateTime($employee->dob))->diff(new DateTime())->y : 0,
                'LengthOfService' => $employee->dHired ? $this->getInfoBetweenDate($employee->dHired, '2025-06-30')->format('%y years, %m months') : 'Not Defined',
                'Branch' => trim($employee->Division),
                'Position' => trim($employee->Positn),
                'TotalTardiness' => 0,
                'TotalSL' => 0,
                'TotalEL' => 0,
            ];

            $getTotals = DTRFinal::selectRaw('SUM(late) as total_tardiness')
                ->where('empid', '=', $employee->EmpID)
                ->whereBetween('trdate', ['2024-07-01', '2025-06-30'])
                ->first();

            if (floatval($getTotals->total_tardiness) > 60) {
                continue; //skip if has tardiness
            }

            $data['TotalTardiness'] = round(floatval($getTotals->total_tardiness), 2);

            $leave = LVMgt::selectRaw('LvType, NumDays')
                ->where('empid', '=', $employee->EmpID)
                ->where(DB::raw('COALESCE(is_deleted,0)'), '=', 0)
                ->whereBetween('dFrom', ['2024-07-01', '2025-06-30'])
                ->get();

            $total_leave = 0;

            foreach ($leave as $lv) {
                if (trim($lv->LvType) == 'SICK LEAVE') {
                    $data['TotalSL'] += floatval($lv->NumDays);
                }

                //emergency leave
                if (trim($lv->LvType) == 'EMERGENCY LEAVE') {
                    $data['TotalEL'] += floatval($lv->NumDays);
                }

                //check if with long vacation
                if (trim($lv->LvType) == 'VACATION LEAVE' || trim($lv->LvType) == 'MATERNITY LEAVE') {
                    $total_leave += floatval($lv->NumDays);

                    if ((float) $lv->NumDays > 5) {
                        continue 2; //skip if with more than 5 days of vl and ml
                    }
                }
            }

            if ((float) $data['TotalSL'] > 5) {
                continue; //skip if with more than 5 days of sl and el
            }

            //round to 2
            $data['TotalSL'] = round((float) $data['TotalSL'], 2);

            if ((float) $data['TotalEL'] > 1) {
                continue; //skip if with more than 5 days of sl and el
            }

            //round to 2
            $data['TotalEL'] = round((float) $data['TotalEL'], 2);

            //if with da
            $with_da = EmployeeViolations::select('empid')
                ->where('empid', '=', $employee->EmpID)
                ->whereBetween('vdate', ['2024-07-01', '2025-06-30'])
                ->where('cancel', '=', 0)
                ->first();

            if (!empty($with_da)) {
                continue; //skip if has da
            }

            $final_arr[] = $data;
        }

        return $final_arr;
    }

    public function loadMessage(Request $request)
    {
        try {
            $data_from_excel = $this->validatedExcelRows($request, ['empid', 'salary']);
            $final = [];

            try {
                DB::connection('sysdev')->beginTransaction();

                foreach ($data_from_excel as $data) {

                    $EmpID = is_array($data) ? $data['empid'] : $data->empid;

                    $salary = is_array($data) ? $data['salary'] : $data->salary;

                    // if ($EmpID != 1347) {
                    //     continue; //skip all except empid 1347 for testing
                    // }

                    if ($EmpID == null) {
                        continue; //skip if no empid
                    }

                    $name = EmployeeInformation::select(DB::raw("RTRIM(Fname) as Name"), 'PayFreq')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    $oldSalary = DB::connection('sqlsrv')->table('zxBSAmt_old')
                        ->select('zxBSAmt_old.BSAmt')
                        ->where('zxBSAmt_old.EmpID', '=', $EmpID)
                        ->orderBy('zxBSAmt_old.SalID', 'desc')
                        ->first();

                    $per = $name?->PayFreq == 'Monthly' ? 'month' : 'day';

                    $message = "\rDear " . ucwords(strtolower(trim($name?->Name))) . ",\r\r
                    Effective November 1, 2025, a merit increase and salary adjustment in your salary has been approved as follows:\r
                    From: P " . number_format(floatval($oldSalary?->BSAmt), 2) . " per " . $per . "\r
                    To: P " . number_format(floatval($salary), 2) . " per " . $per . "\r
                    Amount of Adjustment: P " . number_format(floatval($salary) - floatval($oldSalary?->BSAmt), 2) . " " . $per . "\r \r

                    Thank you!\r
                    Management.";

                    $lb_id = (array) [
                        'id1' => 350,
                        'id2' => $EmpID
                    ];

                    $saveConvo = LBPrivateMessage::where('id1', '=', 350)
                        ->where('id2', '=', $EmpID)
                        ->first();

                    if (empty($saveConvo)) {
                        $saveConvo = LBPrivateMessage::create($lb_id);
                    }

                    $lb_pm[] = (array) [
                        'lb_uid' => $saveConvo?->uid ?? null,
                        'sender' => 350,
                        'msg' => $message,
                        'msgsent' => date('Y-m-d H:i:s'),
                    ];

                    TBLPrivateMessage::insert($lb_pm);
                }

                DB::connection('sysdev')->commit();
                return response()->json($final);
            } catch (Exception $e) {
                DB::connection('sysdev')->rollBack();
                Log::error("Failed to update or create: " . $e->getMessage());
                return response()->json(['message' => $e->getMessage()], 500);
            }
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function updateCredits(Request $request)
    {
        try {
            return response()->json(
                app(LeaveCreditService::class)->updateCredits(
                    $this->validatedExcelRows($request, ['empid', 'vlbalance', 'slbalance'])
                )
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function uploadLogs(Request $request)
    {
        try {
            $data_from_excel = $this->validatedExcelRows($request, ['empid', 'transactiontime']);
            $grouped = [];

            foreach ($data_from_excel as $row) {
                $empid = is_array($row) ? $row['empid'] : $row->empid;
                $transactiontime = is_array($row) ? $row['transactiontime'] : $row->transactiontime;

                if (!$empid || !$transactiontime) {
                    continue;
                }

                $datetime = Carbon::parse($transactiontime);
                $date = $datetime->toDateString();

                $grouped[$empid][$date][] = $datetime;
            }

            // ===============================
            // PROCESS EACH EMPLOYEE PER DAY
            // ===============================
            $final = [];

            foreach ($grouped as $empid => $dates) {
                foreach ($dates as $date => $logs) {

                    // Sort logs ascending
                    usort($logs, function ($a, $b) {
                        return $a->timestamp <=> $b->timestamp;
                    });

                    // Remove logs less than 10 minutes apart
                    $filteredLogs = [];
                    $lastLog = null;

                    foreach ($logs as $log) {
                        if (!$lastLog || $log->diffInMinutes($lastLog) >= 10) {
                            $filteredLogs[] = $log;
                            $lastLog = $log;
                        }
                    }

                    // Prepare record structure
                    $record = [
                        'empid' => $empid,
                        'date' => $date,
                        'in1' => null,
                        'out1' => null,
                        'in2' => null,
                        'out2' => null,
                    ];

                    // Assign sequentially
                    foreach ($filteredLogs as $index => $log) {

                        if ($index == 0) $record['in1'] = $log->format('H:i:s');
                        if ($index == 1) $record['out1'] = $log->format('H:i:s');
                        if ($index == 2) $record['in2'] = $log->format('H:i:s');
                        if ($index == 3) $record['out2'] = $log->format('H:i:s');

                        // Ignore logs beyond 4
                        if ($index >= 3) break;
                    }

                    $final[] = $record;
                }
            }

            return response()->json(['data' => $data_from_excel, 'final' => $final]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    private function validatedExcelRows(Request $request, array $requiredHeaders = []): array
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $rows = app(ExcelImportService::class)->extractRowsFromRequest($request);

        if ($requiredHeaders !== []) {
            app(ExcelImportService::class)->assertRequiredHeaders($rows, $requiredHeaders);
        }

        return $rows;
    }

    public function evaluateUploadedExcel(Request $request)
    {
        $data_from_excel = $this->validatedExcelRows($request, ['EMP ID', 'VL EARNED', 'SL EARNED']);

        DB::connection('sqlsrv')->beginTransaction();
        try {

            $data = [];

            foreach ($data_from_excel as $row) {
                $empid = $row['EMP ID'];
                $earnedVL = (float)$row['VL EARNED'];
                $earnedSL = (float) $row['SL EARNED'];

                $emp_info = EmployeeInformation::select('Wname', 'PayFreq', 'Division')
                    ->where('EmpID', '=', $empid)
                    ->first();

                if (empty($emp_info)) {
                    continue;
                }

                $attendance = AttendanceSummary::selectRaw("SUM(vacation_leave + emergency_leave) as vacation_leave, SUM(sick_leave) as sick_leave")
                    ->where('pyear', '2026')
                    ->where('pmonth', '!=', 'January')
                    ->where('empid', $empid)
                    ->first();

                if (empty($attendance)) {
                    $data[] = [
                        'name' => trim($emp_info?->Wname),
                        'payfreq' => trim($emp_info?->PayFreq),
                        'division' => trim($emp_info?->Division),
                        'empid' => $empid,
                        'vl_earned' =>  $earnedVL,
                        'vl_used' => 0,
                        'vl_remaining' => $earnedVL,
                        'sl_earned' => $earnedSL,
                        'sl_used' => 0,
                        'sl_remaining' =>  $earnedSL,
                    ];
                }

                $usedVL = (float) $attendance?->vacation_leave;
                $usedSL = (float) $attendance?->sick_leave;

                $data[] = [
                    'name' => trim($emp_info?->Wname),
                    'payfreq' => trim($emp_info?->PayFreq),
                    'division' => trim($emp_info?->Division),
                    'empid' => $empid,
                    'vl_earned' =>  $earnedVL,
                    'vl_used' => round($usedVL, 2),
                    'vl_remaining' => round($earnedVL - $usedVL, 2),
                    'sl_earned' => $earnedSL,
                    'sl_used' => round($usedSL, 2),
                    'sl_remaining' => round($earnedSL - $usedSL, 2),
                ];
            }

            return $data;
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function uploadBonus(Request $request)
    {
        $data_from_excel = $this->validatedExcelRows($request, ['empid', 'gross']);

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $data = [];
            foreach ($data_from_excel as $row) {
                $empid = $row['empid'];
                $gross = (float) $row['gross'];

                $emp_info = EmployeeInformation::select('EmpID', 'Wname', 'PayFreq', 'Division', 'Department', DB::raw("REPLACE(RTRIM(hobby), CHAR(160), '') as hobby"), 'Positn', 'dHired', 'LevelID', 'PayCo')
                    ->where('EmpID', '=', $empid)
                    ->first();

                if (empty($emp_info)) {
                    continue;
                }

                $data_to_save = (array) [
                    'EmpId' => trim($emp_info?->EmpID),
                    'Wname' => trim($emp_info?->Wname),
                    'Division' => trim($emp_info?->Division),
                    'Department' => trim($emp_info?->Department),
                    'Positn' => trim($emp_info?->Positn),
                    'dHired' => trim($emp_info?->dHired),
                    'BPay' => $gross,
                    'n100' => 0,
                    'n75' => 0,
                    'n50' => 0,
                    'Gross' => $gross,
                    'Net' => $gross,
                    'PMonth' => 'AUGUST',
                    'PYear' =>  2026,
                    'LevelId' => trim($emp_info?->LevelID),
                    'PayFreq' => trim($emp_info?->PayFreq),
                    'AcctCode' => trim($emp_info?->hobby),
                    'PayCo' => trim($emp_info?->PayCo),
                    'SusDays' => 0,
                    'SusAmt' => 0,
                    'AbsDays' => 0,
                    'AbsAmt' => 0,
                    'NewDays' => 0,
                    'NewAmt' => 0,
                    'Remarks' => 'Auto Loaded by MIS - ' . date('YmdHis'),
                    'ktfloan' => 0,
                    'category' => 'BONUS',
                    'spay' => 0,
                    'adjust' => 0,
                ];

                $data[] = $data_to_save;

                BonusPayroll::create($data_to_save);
            }

            DB::connection('sqlsrv')->commit();
            return [count($data), $data];
        } catch (InvalidArgumentException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function extractEE()
    {
        $ee_quali = [];

        $ho_ee = EmployeeInformation::select('EmpID', 'Wname', 'Department')
            ->where('eRem', 'Active')
            ->where('Division', 'like', '%Head office%')
            ->orderBy('wname', 'asc')
            ->get();

        foreach ($ho_ee as $ee) {
            $something_wrong = false;

            //check ob
            $ob = OBApplications::where('EmpId', $ee->EmpID)
                ->whereDate('DepDate', '2026-11-13')
                ->where('is_deleted', 0)
                ->first();

            if (!empty($ob)) {
                $something_wrong = true;
            }

            //check leave
            $lv = LeaveApplications::where('EmpId', $ee->EmpID)
                ->whereRaw("? between CAST(StartDate as date) and CAST(EndDate as date)", ['2026-11-13'])
                ->where('is_deleted', 0)
                ->first();

            if (!empty($lv)) {
                $something_wrong = true;
            }

            $br = TemporaryBranchAssignment::where('EmpID', $ee->EmpID)
                ->whereRaw("? between CAST(From as date) and CAST(COALESCE(To, '2026-11-12') as date)", ['2026-11-13'])
                ->first();

            if (!empty($br)) {
                $something_wrong = true;
            }

            //check if absent for the past 3 days
            $dtr = TDTRBranch::where('empid', $ee->EmpID)
                ->whereBetween('trdate', ['2026-11-12'])
                ->orderBy('trdate', 'asc')
                ->get();

            foreach ($dtr as $tr) {
                if (is_null($tr?->in1)) {
                    $something_wrong = true;
                }
            }

            //check if suspended
            $sus = EmployeeSuspensions::where('empid', $ee->EmpID)
                ->whereRaw('? between dFrom and dTo', ['2026-11-13'])
                ->first();

            if (!empty($sus)) {
                $something_wrong = true;
            }

            if (!$something_wrong) {
                $ee_quali[] = (object) [
                    'Name' => $ee->Wname,
                    'Department' => $ee->Department,
                ];
            }
        }

        return $ee_quali;
    }
}
