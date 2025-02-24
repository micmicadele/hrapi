<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Tasks\AnnualPhysicalExam;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class APECtrl extends Controller
{
    //

    protected $rules = [
        'empId' => ['required'],
        'year' => ['required'],
    ];

    protected $messages = [
        'empId.required' => 'Please choose an Employee!',
        'year.required' => 'Please indicate year of APE!',

    ];

    public function index($year)
    {
        $data = AnnualPhysicalExam::select('tEmployee.wname', 'tEmployee.Positn', 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('year', '=', $year)
            ->get();

        return response()->json($data, 200);
    }

    public function getEmployee($empid)
    {
        $data = AnnualPhysicalExam::select('tEmployee.wname', 'tEmployee.Positn', 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tApe.empId', '=', $empid)
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function getBranch($division)
    {
        $data = AnnualPhysicalExam::select('tEmployee.wname', 'tEmployee.Positn', 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.division', '=', trim($division))
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->get();

        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request);

        if ($is_duplicate) {
            return response()->json(['message' => "This employee's APE for the year has already been encoded, please double check and try again."], 400);
        }

        try {
            AnnualPhysicalExam::create($request->all());
            return response()->json(['message' => 'New APE has been encoded.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkIfDuplicate($data)
    {
        $data = AnnualPhysicalExam::select('empId')
            ->where('empId', $data->empId)
            ->where('year', $data->year)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }

    public function show(string $id)
    {
        $data = AnnualPhysicalExam::find($id);

        if (!empty($data)) {
            return response()->json($data, 200);
        }
        return response()->json(['message' => 'Unable to fetch data, please make sure it exists'], 400);
    }

    public function update(Request $request, string $id)
    {
        $APE = AnnualPhysicalExam::find($id);

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $APE->update($request->all());
            return response()->json(['message' => 'APE has been updated.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function done(string $id)
    {
        $APE = AnnualPhysicalExam::find($id);

        try {
            $APE->update(['status' => 1]);
            return response()->json(['message' => 'APE has been tagged as done.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function generateToExcel(Request $request)
    {
        $params = (object) [
            'empid' => $request->empId,
            'yearFrom' => $request->yearFrom,
            'yearTo' => $request->yearTo,
            'division' => $request->division,
            'class' => $request->class,
        ];

        if ($request->type == 'Individual') {
            $data = $this->excelInvidivual($params);
        } elseif ($request->type == 'Division') {
            $data = $this->excelPerDivision($params);
        } elseif ($request->type == 'Class') {
            $data = $this->excelPerClass($params);
        } elseif ($request->type == 'DivClass') {
            $data = $this->excelDivisionClass($params);
        } elseif ($request->type == 'ALL') {
            $data = $this->extractAll();
        } elseif ($request->type == 'NotEncoded') {
            $data = $this->excelEmployeesWithoutEncodedAPE($params);
        } elseif ($request->type == 'FollowUp') {
            $data = $this->excelEmployeesWithFollowUpAPE($params);
        }

        return response()->json($data, 200);
    }

    public function extractAll()
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            // extract all order by surname first
            ->orderBy('tEmployee.Lname', 'asc')
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->get();

        return $info;
    }

    public function excelInvidivual(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tApe.empId', '=', $data->empid)
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tApe.medical', 'asc')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function excelPerDivision(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.division', '=', $data->division)
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tApe.medical', 'asc')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function excelPerClass(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tApe.medical', '=', $data->class)
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tApe.medical', 'asc')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function excelDivisionClass(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.division', '=', $data->division)
            ->where('tApe.medical', '=', $data->class)
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tApe.medical', 'asc')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function excelEmployeesWithFollowUpAPE(object $data)
    {
        $info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.dateFollowUp')
            ->leftJoin('tApe', 'tApe.empid', '=', 'tEmployee.EmpID')
            ->whereRaw('tApe.dateFollowUp IS NOT NULL')
            ->whereDate('tApe.dateFollowUp', '<=', date('Y-m-d'))
            ->where('tApe.status', '=', 2)
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function excelEmployeesWithoutEncodedAPE(object $data)
    {
        $info = EmployeeInformation::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division')
            ->whereRaw('tEmployee.EmpID NOT IN (SELECT EmpID from tApe where tApe.year between ? and ? )', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderBy('tEmployee.Lname', 'asc')
            ->get();

        return $info;
    }

    public function printAPEMemo($EmpID, $year)
    {
        $details = AnnualPhysicalExam::select(
            DB::raw('RTRIM(tEmployee.wname) as wname'),
            DB::raw('RTRIM(tEmployee.Positn) as positn'),
            'tEmployee.division',
            'tApe.clinical',
            'tApe.clinicalRecommendations',
            'tApe.followUpRecommendations',
            DB::raw('CAST(deadlineMedical as date) as deadlineMedical')
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->where('tApe.year', $year)
            ->where('tEmployee.eRem', '=', 'Active')
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'No Data Found, Failed to Print!'], 400);
        }

        $recommendations = explode("|", $details->clinicalRecommendations);

        if ($details->followUpRecommendations) {
            $recommendations = explode("|", $details->followUpRecommendations);
        }

        // take out all empty array items
        $recommendations = array_filter($recommendations, fn($item) => trim($item) !== "");

        $pdf = Pdf::loadView('APE.print_ape_follow_up_notice', ['details' => $details, 'recommendations' => $recommendations])->setPaper('letter', 'portrait');
        return $pdf->stream("APE_NOTICE_" . $EmpID . "_" . $year . ".pdf");
    }

    //api
    public function tagFollowUpAsDone(Request $request)
    {
        try {
            $data = AnnualPhysicalExam::find($request->id);

            $data->update(['status' => 3]);

            return response()->json(['message' => 'HR has been notified, thank you!']);
        } catch (QueryException $e) {
            return response()->json($e, 400);
        }
    }

    public function fetchFollowUpData($type, $year)
    {
        //if 3 all done in follow up
        //if 2 not yet
        $data = AnnualPhysicalExam::where('year', $year)
            ->where('status', $type)
            ->orderBy('dateFollowUp')
            ->get();

        return response()->json($data);
    }
}
