<?php

namespace App\Http\Controllers\Payroll;

use App\Services\Common\ExcelImportService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmploymentRecords;
use App\Models\Employee\ProRate;
use App\Models\Employee\ProRateDetails;
use App\Models\Employee\ProRateOvertime;
use App\Models\Employee\ProRateSalary;
use App\Models\Employee\SalaryHistory;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\ZXBSAmt;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProRateComputationCtrl extends Controller
{
    //å
    public function index(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
            'dateFrom' => 'nullable|date',
            'dateTo' => 'nullable|date',
        ], [
            'UserID.required' => 'You are not authorized, please try logging in again.',
            'dateFrom.date' => 'Date From is not a valid date',
            'dateTo.date' => 'Date To is not a valid date',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        $query = ProRate::selectRaw('RTRIM(tEmployee.Wname) as Wname, RTRIM(tEmployee.Division) as Division, tEmployee.PayCo, tProRate.*')
            ->leftJoin('tEmployee', 'tProRate.EmpID', '=', 'tEmployee.EmpID')
            ->where('tProRate.posted', '!=', 3);

        if (!empty($request->dateFrom) && !empty($request->dateTo)) {
            $query->whereBetween(DB::raw('CAST(tProRate.EffectiveDate AS DATE)'), [$request->dateFrom, $request->dateTo]);
        }

        $data = $query->orderBy('tProRate.uid', 'desc')
            ->get();

        return response()->json($data);
    }

    public function removeProRate(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'UserID' => 'required',
            'uid' => 'required',

        ], [
            'UserID.required' => 'You are not authorized, please try logging in again.',
            'uid.required' => 'Reference not found, please try again.',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            $prorate = ProRate::find($request->uid);

            if (empty($prorate)) {
                return response()->json(['message' => 'Reference not found, please try again.'], 422);
            }

            if ($prorate->posted == 3) {
                return response()->json(['message' => 'This data has already been removed.'], 422);
            }

            if ($prorate->posted == 2) {
                return response()->json(['message' => 'This data has already been posted.'], 422);
            }

            $prorate->update(['posted' => 3]);
            EmploymentRecords::where('prorateid', $prorate->uid)->update(['edited' => 'DELETED']);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Removed Pro Rated Entry.'], 200);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function extractExcelFile(Request $request)
    {
        //similar to index but export to excel
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'empid',
            'newsalary',
            'effectivitydate',
            'cutoffdate',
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

            DB::connection('sqlsrv')->beginTransaction();

            try {
                $with_discrep = [];

                $newArr = [
                    'empid',
                    'newsalary',
                    'effectivitydate',
                    'cutoffdate',
                ];

                foreach ($data_from_excel as $data) {

                    $data_to_insert = [
                        'EmpID' => $data->empid,
                        'NewSalary' => $data->newsalary,
                        'EffectiveDate' => $data->effectivitydate,
                        'CutoffDate' => $data->cutoffdate,
                    ];

                    //process each row
                    if ((float) $data->newsalary < (float) $data->oldsalary) {
                        $with_discrep[] = $data + ['reason' => 'New salary must be greater than old salary.'];
                        continue;
                    }

                    if (strtotime($data->effectivitydate) >= strtotime($data->cutoffdate)) {
                        $with_discrep[] = $data + ['reason' => 'Cutoff date must be after effective date.'];
                        continue;
                    }

                    //generate report
                    $this->generateReport($data);
                }

                DB::connection('sqlsrv')
                    ->commit();

                return $newArr;
            } catch (\Exception $e) {
                DB::connection('sqlsrv')
                    ->rollBack();

                Log::error("Failed to update or create Pro Rate Extraction: " . $e->getMessage());
                return response()->json(['message' => $e->getMessage()], 500);
            }
        }
    }

    public function show(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'uid' => 'required|exists:tProRate,uid',
                'UserID' => 'required',
            ],
            [
                'uid.required' => 'ID is required',
                'uid.exists' => 'Record not found',
                'UserID.required' => 'You are not authorized, please try logging in again.',
            ]
        );

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        $details = ProRate::selectRaw('RTRIM(tEmployee.Wname) as Wname, RTRIM(tEmployee.Division) as Division, tEmployee.PayCo, tEmployee.LevelID, RTRIM(tEmployee.eRem) as eRem, tEmployee.PayFreq, tProRate.*, tEmployee.Department, tEmployee.Positn, lbBranch.Company')
            ->leftJoin('tEmployee', 'tProRate.EmpID', '=', 'tEmployee.EmpID')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->where('tProRate.uid', $request->uid)
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        if (trim($details->eRem) != 'Active') {
            return response()->json(['message' => 'Employee is not active.'], 403);
        }

        if ($details->posted == 1) {
            return response()->json(['message' => 'This record has been posted and can no longer be viewed.'], 403);
        }

        $currentUser = EmployeeInformation::select('LevelID')
            ->where('EmpID', $request->UserID)
            ->first();

        if (empty($currentUser)) {
            return response()->json(['message' => 'You are not authorized, please try logging in again.'], 403);
        }

        //if level id of current user is less than or equal to employee level id lower is the higher rank
        if ((int) $currentUser?->LevelID > $details->LevelID) {
            $details->OldSalary = 0; //hide salary info
            $details->NewSalary = 0; //hide salary info
        }

        $employeeRecords = EmploymentRecords::where('prorateid', $request->uid)
            ->first();

        $details->recordsuid = $employeeRecords?->uid ?? null;
        $details->Remarks =  $employeeRecords?->Remarks ?? null;

        //format date to proper
        $details->EffectiveDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $details->EffectiveDate)));
        $details->CutoffDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $details->CutoffDate)));

        return response()->json($details);
    }

    public function fetchEmployeeDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'EmpID' => 'required|exists:tEmployee,EmpID',
            'UserID' => 'required',
        ], [
            'EmpID.required' => 'Employee ID is required',
            'EmpID.exists' => 'Employee not found',
            'UserID.required' => 'You are not authorized, please try logging in again.',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        $eeDetails = EmployeeInformation::selectRaw('RTRIM(tEmployee.Wname) as Wname, RTRIM(tEmployee.Division) as Division, tEmployee.PayCo, RTRIM(tEmployee.eRem) as eRem, tEmployee.LevelID, tEmployee.PayFreq, zxBSAmt.BSAmt as OldSalary, tEmployee.Department, tEmployee.Positn, lbBranch.Company')
            ->leftJoin('zxBSAmt', 'tEmployee.EmpID', '=', 'zxBSAmt.EmpID')
            ->leftJoin('lbBranch', 'tEmployee.Division', '=', 'lbBranch.BrLoc')
            ->where('tEmployee.EmpID', $request->EmpID)
            ->first();

        if (empty($eeDetails)) {
            return response()->json(['message' => 'Employee details not found.'], 404);
        }

        if (trim($eeDetails->eRem) != 'Active') {
            return response()->json(['message' => 'Employee is not active.'], 403);
        }

        //check if current user is able to see employee salary
        $currentUser = EmployeeInformation::select('LevelID')
            ->where('EmpID', $request->UserID)
            ->first();

        if (empty($currentUser)) {
            return response()->json(['message' => 'You are not authorized, please try logging in again.'], 403);
        }

        //if level id of current user is less than or equal to employee level id lower is the higher rank ($currentUser?->LevelID == $eeDetails->LevelID) ||
        if (($eeDetails->LevelID == 1 && $request->UserID != 350) && ($eeDetails->LevelID < (int) $currentUser->LevelID)) {
            $eeDetails->OldSalary = 0; //hide salary info
        }

        return response()->json($eeDetails);
    }

    //save data first, * increase info either per employee or per group
    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'EmpID' => 'required|exists:tEmployee,EmpID',
            'NewSalary' => 'required|numeric|min:0',
            'EffectiveDate' => 'required|date',
            'CutoffDate' => 'required|date',
            'UserID' => 'required',
        ], [
            'EmpID.required' => 'Employee ID is required',
            'EmpID.exists' => 'Employee not found',
            'UserID.required' => 'You are not authorized, please try logging in again.',
            'NewSalary.required' => 'New salary is required',
            'NewSalary.numeric' => 'New salary must be a number',
            'NewSalary.min' => 'New salary must be at least 0',
            'EffectiveDate.required' => 'Effective date is required',
            'EffectiveDate.date' => 'Effective date is not a valid date',
            'CutoffDate.required' => 'Cutoff date is required',
            'CutoffDate.date' => 'Cutoff date is not a valid date',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        $isDuplicate = $this->checkIfDuplicate($request->EmpID, $request->EffectiveDate, $request->uid ?? null);

        if ($isDuplicate) {
            return response()->json(['message' => 'A pro-rate record for this employee with the same effective date already exists.'], 409);
        }

        if ((float) $request->NewSalary < (float) $request->OldSalary) {
            return response()->json(['message' => 'New salary must be greater than old salary.'], 422);
        }

        $effectiveDate = Carbon::parse(str_replace([':AM', ':PM'], '', $request->EffectiveDate));
        $cutoffDate = Carbon::parse(str_replace([':AM', ':PM'], '', $request->CutoffDate));

        $effectiveDate->setTime(0, 0, 0, 0);
        $cutoffDate->setTime(0, 0, 0, 0);

        // Check if cutoff date is after effective date
        if ($cutoffDate <= $effectiveDate) {
            return response()->json(['message' => 'Cutoff date must be after effective date.'], 422);
        }

        // Check if the difference is at least 1 month
        if ($cutoffDate->diffInMonths($effectiveDate) < 1) {
            return response()->json(['message' => 'Cutoff date must be at least 1 month after effective date.'], 422);
        }

        //save data
        DB::connection('sqlsrv')->beginTransaction();
        try {
            //data saving logic here
            $data = ProRate::updateOrCreate(
                [
                    'uid' => $request->uid ?? null
                ],
                $request->only(['EmpID', 'OldSalary', 'NewSalary', 'EffectiveDate', 'CutoffDate'])
            );

            $request['uid'] = $data->uid;

            //generate report
            $this->generateReport($request);

            //add employment recordw
            EmploymentRecords::updateOrCreate(
                [
                    'uid' => $request->recordsuid ?? null
                ],
                [
                    'EmpId' => $request->EmpID,
                    'dFrom' => $request->EffectiveDate,
                    'CoName' => $request->Company,
                    'division' => $request->Division,
                    'Department' => $request->Department,
                    'Positn' => $request->Positn,
                    'Salary' => $request->NewSalary,
                    'Remarks' => $request->Remarks,
                    'lastupdated' => $request->UserID,
                    'lastupdatedon' => date('Y-m-d H:i:s'),
                    'prorateid' => $request->uid,
                ]
            );

            if ((float) $request->NewSalary > 0) {
                $current = ZXBSAmt::select('*')
                    ->where('EmpID', $request->EmpId)
                    ->first();

                ZXBSAmt::updateOrCreate(
                    ['EmpID' => $request->EmpId],
                    [
                        'BSAmt' => $request->NewSalary,
                        'UserID' => $request->UserID,
                        'UserDate' => date('Y-m-d H:i:s')
                    ]
                );

                if (!empty($current)) {
                    SalaryHistory::create(
                        [
                            'EmpID' => $current->EmpID,
                            'BSAmt' => $current->BSAmt,
                            'ECOLA' => $current->ECOLA,
                            'AllowT' => $current->AllowT,
                            'TShield' => $current->TShield,
                            'GPTD' => $current->GPTD,
                            'GROSS' => $current->GROSS,
                            'WTTD' => $current->WTTD,
                            'DWTD' => $current->DWTD,
                            'UserID' => $request->UserID,
                            'UserDate' => date('Y-m-d H:i:s')
                        ]
                    );
                }
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Data saved successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicate($EmpID, $EffectiveDate, $uid)
    {
        $existing = ProRate::where('EmpID', $EmpID)
            ->whereDate('EffectiveDate', $EffectiveDate)
            ->where('uid', '!=', $uid ?? 0)
            ->first();

        return !empty($existing);
    }

    private function generateReport($data)
    {
        //fetch all attendance summary then all adjustment of OT LATE ND UT and Absences
        $periods = $this->periodRange($data->EffectiveDate, $data->CutoffDate);

        //delete existing details first
        ProRateDetails::where('headuid', $data?->uid)->delete();
        ProRateOvertime::where('headuid', $data?->uid)->delete();
        ProRateSalary::where('headuid', $data?->uid)->delete();

        foreach ($periods as $period) {
            //process each period
            $date_periods = $period['period'];
            $month = $period['month'];
            $year = $period['year'];
            //pay month and pay year + 1 month to current
            $payMonth = date('F', strtotime(str_replace([':AM', ':PM'], '', $date_periods->start) . ' +1 month'));
            $payYear = date('Y', strtotime(str_replace([':AM', ':PM'], '', $date_periods->start) . ' +1 month'));
            $particulars = 0;

            //attendance summary fetch lates,nd,ut
            $details = AttendanceSummary::selectRaw('SUM(days_work) as particulars, SUM(late) as lates, SUM(night_diff) as nightdiff, SUM(undertime) as undertime, SUM(absent) as absents, SUM(suspension) as suspensions')
                ->where('empid', $data->EmpID)
                ->where('pmonth', $payMonth)
                ->where('pyear', $payYear)
                ->first();

            if (empty($details)) {
                continue;
            }

            ProRateDetails::create([
                'headuid' => $data->uid,
                'paymonth' => $month,
                'payyear' => $year,
                'absences' => $details->absents ?? 0,
                'suspensions' => $details->suspensions ?? 0,
                'lates' => $details->lates ?? 0,
                'nightdiff' => $details->nightdiff ?? 0,
                'undertime' => $details->undertime ?? 0,
            ]);

            //add particulars to add
            if ($data->PayFreq == 'Monthly') {
                $particulars = 1;
            } else {
                $particulars += (float) $details->particulars;
            }

            //fetch overtime
            $overtime = OTDetails::selectRaw("SUM(under_8) as less8, SUM(excess_8) as greater8, ot_code as otcode")
                ->where('empid', $data->EmpID)
                ->where('pmonth', $payMonth)
                ->where('pyear', $payYear)
                ->groupBy('ot_code')
                ->get();

            if (count($overtime) > 0) {
                //
                foreach ($overtime as $ot) {
                    ProRateOvertime::create([
                        'headuid' => $data->uid,
                        'paymonth' => $month,
                        'payyear' => $year,
                        'less8' => $ot->less8 ?? 0,
                        'greater8' => $ot->greater8 ?? 0,
                        'otcode' => $ot->otcode ?? 0,
                    ]);
                }
            }

            //save particulars
            ProRateSalary::create([
                'headuid' => $data->uid,
                'paymonth' => $month,
                'payyear' => $year,
                'particulars' => $particulars ?? 0,
            ]);
        }
    }

    public function printDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'uid' => 'required|exists:tProRate,uid',
            'UserID' => 'required|string',
        ], [
            'uid.required' => 'ID is required',
            'uid.exists' => 'Record not found',
            'UserID.required' => 'You are not authorized, please try logging in again.',
        ]);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 422);
        }

        //fetch details
        $details = ProRate::selectRaw('RTRIM(tEmployee.Wname) as Wname, RTRIM(tEmployee.Division) as Division, tEmployee.PayCo, tEmployee.PayFreq, tEmployee.LevelID, tProRate.*')
            ->leftJoin('tEmployee', 'tProRate.EmpID', '=', 'tEmployee.EmpID')
            ->where('tProRate.uid', $request->uid)
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'Record not found.'], 404);
        }

        //fetch details
        $details->salaryDetails = ProRateSalary::where('headuid', $request->uid)
            ->orderBy('uid', 'asc')
            ->get();

        $details->overtimeDetails = ProRateOvertime::select('tProRate_overtime.*', 'lbOvType.OvRate', 'lbOvType.PlusXS', 'lbOvType.OvDesc')
            ->join('lbOvType', 'lbOvType.OvID', '=', 'tProRate_overtime.otcode')
            ->where('headuid', $request->uid)
            ->orderBy('uid', 'asc')
            ->get();

        $details->otherDetails = ProRateDetails::where('headuid', $request->uid)
            ->orderBy('uid', 'asc')
            ->get();

        $pdf = Pdf::loadView('ProRate.print_pro_rate', ['head' => $details, 'preparedby' => $request->UserID])->setPaper('letter', 'portrait');
        return $pdf->stream('PRORATE_REPORT_.' . $details->EmpID . '_' . date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $details->EffectiveDate))) . ".pdf");
    }

    private function periodRange($startDate, $endDate)
    {
        $periods = [];

        $current = DateTime::createFromFormat('Y-m-d', str_replace([":AM", ":PM"], '', $startDate));
        $current->setTime(0, 0, 0, 0);
        $current->modify('first day of this month');

        $end = DateTime::createFromFormat('Y-m-d', str_replace([":AM", ":PM"], '', $endDate));
        $end->setTime(0, 0, 0, 0);
        $end->modify('first day of this month');

        while ($current <= $end) {
            $periods[] = ['period' => (object) ['start' => $current->format('Y-m-01'), 'end' => $current->format('Y-m-t')], 'month' => $current->format('F'), 'year' => $current->format('Y')];

            $current->modify('+1 month');
        }

        return $periods;
    }
}
