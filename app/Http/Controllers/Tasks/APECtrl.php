<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\AnnualPhysicalExam;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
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
        $data = (object) [
            'empid' => $request->empId,
            'yearFrom' => $request->yearFrom,
            'yearTo' => $request->yearTo,
            'division' => $request->division,
            'class' => $request->class,
        ];

        if ($request->type == 'Individual') {
            $data = $this->excelInvidivual($data);
        } elseif ($request->type == 'Division') {
            $data = $this->excelPerDivision($data);
        } elseif ($request->type == 'Class') {
            $data = $this->excelPerClass($data);
        } elseif ($request->type == 'DivClass') {
            $data = $this->excelDivisionClass($data);
        } elseif ($request->type == 'ALL') {
            $data = $this->extractAll();
        }

        if ($data) {
            return response()->json($data, 200);
        }

        return response()->json([], 400);
    }

    public function extractAll()
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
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
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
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
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        return $info;
    }

    public function excelPerClass(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->whereRaw('CAST(tApe.medical AS VARCHAR(MAX)) = ?', [$data->class])
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        return $info;
    }

    public function excelDivisionClass(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.division', '=', $data->division)
            ->whereRaw('CAST(tApe.medical AS VARCHAR(MAX)) = ?', [$data->class])
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        return $info;
    }

    public function excelEmployeesWithoutEncodedAPE(object $data)
    {
        $info = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.division', '=', $data->division)
            ->whereRaw('CAST(tApe.medical AS VARCHAR(MAX)) = ?', [$data->class])
            ->whereBetween('tApe.year', [$data->yearFrom, $data->yearTo])
            ->where('tEmployee.eRem', '=', 'Active')
            ->orderByRaw('CAST(tApe.medical AS VARCHAR(MAX))', 'asc')
            ->orderBy('tEmployee.wname', 'asc')
            ->get();

        return $info;
    }

    public function printAPEMemo($EmpID, $year)
    {

        $details = AnnualPhysicalExam::select(DB::raw('RTRIM(tEmployee.wname) as wname'), DB::raw('RTRIM(tEmployee.Positn) as positn'), 'tEmployee.division', 'tApe.*')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tApe.empId')
            ->where('tEmployee.EmpID', '=', $EmpID)
            ->where('tApe.year', $year)
            ->where('tEmployee.eRem', '=', 'Active')
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'No Data Found, Failed to Print!'], 400);
        }



        $pdf = Pdf::loadView('APE.print_ape_follow_up_notice', ['details' => $details])->setPaper('legal', 'portrait');
        return $pdf->stream("APE_NOTICE_" . $EmpID . "_" . $year . ".pdf");
    }
}
