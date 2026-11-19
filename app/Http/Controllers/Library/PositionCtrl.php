<?php

namespace App\Http\Controllers\Library;

use App\Services\Common\ExcelImportService;
use App\Services\Common\TransactionHistoryService;
use App\Services\Library\PositionProfileService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\JobDescriptionHead;
use App\Models\Libraries\Position;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PositionCtrl extends Controller
{
    private const EVALUATION_HISTORY_PROGRAM_NAME = 'PeopleHub Performance Evaluation';

    /**
     * Display a listing of the resource.
     */
    protected $rules = [
        'Positn' => ['required', 'string'],
    ];

    protected $messages = [
        'Positn.required' => 'Please indicate position!',
    ];

    public function index()
    {
        $data = Position::orderBy('PosID', 'desc')->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->Positn, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();
            $position = Position::create($request->all());

            if ($position && ($request?->job_classification != '' || $request?->job_classification != null)) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            if (isset($request->job_description) && count($request->job_description) > 0) {
                JobDescription::where('position_id', '=', $position->PosID)->delete();

                $counter_main = 1;
                foreach ($request->job_description as $jd) {
                    $jd['position_id'] = $position->PosID;

                    if ($jd['desc'] == null || $jd['desc'] == '') {
                        continue;
                    }

                    $jd_main = JobDescription::create($jd + ['type' => 1, 'head' => 0, 'order' => $counter_main]);

                    if ($jd_main && count($jd['subDescription']) > 0) {
                        $counter_sub = 1;
                        foreach ($jd['subDescription'] as $sub) {
                            $sub['position_id'] = $position->PosID;
                            $sub['head'] = $jd_main->id;

                            if ($sub['desc'] == null || $sub['desc'] == '') {
                                continue;
                            }

                            JobDescription::create($sub + ['type' => 2, 'order' => $counter_sub]);
                            $counter_sub++;
                        }
                    }
                    $counter_main++;
                }
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'You have successfully added a new position!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $profileData = app(PositionProfileService::class)->getProfileData($id);

            if (empty($profileData)) {
                return response()->json(['message' => 'Position not found.'], 400);
            }

            $data = $profileData['position'];
            $data->job_description = $profileData['job_description'];

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->Positn, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $position = Position::find($id);

            $position->update($request->all());

            if ($request?->job_classification != '' || $request?->job_classification != null) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            if (isset($request->job_description) && count($request->job_description) > 0) {
                JobDescription::where('position_id', '=', $position->PosID)->delete();

                $counter_main = 1;
                foreach ($request->job_description as $jd) {
                    $jd['position_id'] = $position->PosID;

                    if ($jd['desc'] == null || $jd['desc'] == '') {
                        continue;
                    }

                    $jd_main = JobDescription::create(['position_id' => $position->PosID, 'head' => 0, 'type' => 1, 'order' => $counter_main, 'desc' => $jd['desc'], 'remarks' => $jd['remarks'] ?? '']);

                    if ($jd_main && count($jd['subDescription']) > 0) {
                        $counter_sub = 1;
                        foreach ($jd['subDescription'] as $sub) {
                            $sub['position_id'] = $position->PosID;
                            $sub['head'] = $jd_main->id;

                            if ($sub['desc'] == null || $sub['desc'] == '') {
                                continue;
                            }

                            JobDescription::create(['position_id' => $position->PosID, 'head' => $jd_main->id, 'type' => 2, 'order' => $counter_sub, 'desc' => $sub['desc'], 'remarks' => $sub['remarks'] ?? '']);
                            $counter_sub++;
                        }
                    }
                    $counter_main++;
                }
            }

            DB::connection('sqlsrv')->commit();

            return response()
                ->json(['message' => "You have successfully updated the position!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::connection('sqlsrv')->rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate(string $position, string $id)
    {
        $is_existing = Position::where('Positn', '=', $position)
            ->where('PosID', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    public function printJobDescription($position_id)
    {
        return $this->streamJobDescriptionPdf($position_id);
    }

    public function printJobDescriptionPost(Request $request)
    {
        $employee = [
            'id' => $request->input('empid', $request->input('employee_id')),
            'name' => $request->input('name'),
            'branch' => $request->input('branch'),
            'department' => $request->input('department'),
        ];

        $employee['company'] = $this->resolveEmployeeCompany($employee);

        if ($request->filled('UserID')) {
            app(TransactionHistoryService::class)->record((object) [
                'program_name' => self::EVALUATION_HISTORY_PROGRAM_NAME,
                'action_type' => 'Print Job Description of Employee # ' . $employee['id'],
                'UserID' => $request->UserID,
                'employee' => $employee['id'],
            ]);
        }

        return $this->streamJobDescriptionPdf(
            $request->input('position_id', $request->input('id')),
            $employee,
            'EmployeeEvaluation.partials.employee_job_description_print',
            $request->input('HeadID', $request->input('head_id', $request->input('evaluation_id')))
        );
    }

    public function loadJD(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'position_id',
            'type',
            'order',
            'desc'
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

                $data_to_save = (array) [
                    'type' => (is_array($data) && isset($data['type'])) ? $data['type'] : (is_object($data) && isset($data->type) ? $data->job_classification : null),
                    'desc' => (is_array($data) && isset($data['desc'])) ? $data['desc'] : (is_object($data) && isset($data->desc) ? $data->job_classification : null),
                    'remarks' => 'Loaded from Excel',
                    'added_by' => 'System Generated ' . date('Y-m-d H:i')
                ];

                $Position = (is_array($data) && isset($data['position'])) ? $data['position'] : (is_object($data) && isset($data->position) ? $data->position : null);

                if ($Position != null) {
                    $pos_id = Position::select('PosID')
                        ->where('Positn', '=', $Position)
                        ->first();

                    if (empty($pos_id)) {
                        continue;
                    }
                }
            }

            return response()->json(['message' => 'Employee Job Class has been successfully uploaded!']);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    public function loadAllExistingJD()
    {
        set_time_limit(0);

        // JobDescription::truncate();
        return;
        try {
            $missing_positions = EvaluatorHead::selectRaw('DISTINCT RTRIM(Position) as Position')
                ->whereNotIn(DB::raw('RTRIM(Position)'), function ($query) {
                    $query->selectRaw('RTRIM(Positn)')
                        ->from((new Position)->getTable());
                })
                ->get();

            foreach ($missing_positions as $position) {

                $check_if_existing = Position::where(DB::raw('RTRIM(Positn)'), '=', $position?->Position)
                    ->first();

                if (!empty($check_if_existing)) {
                    continue;
                }

                $pos = Position::create(['Positn' => $position?->Position]);


                // //check if jd is already there
                // $check_jd = JobDescriptionHead::select('position_id')
                //     ->where('position_id', '=', $pos->PosID)
                //     ->first();

                // if (!empty($check_jd)) {
                //     continue;
                // }

                //first set
                $eval_head = EvaluatorHead::select('HeadID')
                    ->where('Position', '=', $position->Position)
                    ->orderBy('HeadID', 'desc')
                    ->first();

                if (empty($eval_head)) {
                    continue;
                }

                //body eval
                $jd_from_eval = EvaluatorBody::select('uid', 'head', 'code', 'sub', 'attribute', 'remarks')
                    ->where('code', '=', 1)
                    ->where('headuid', '=', $eval_head->HeadID)
                    ->orderBy('uid', 'asc')
                    ->get();

                // $jdHead = JobDescriptionHead::create([
                //     'position_id' => $position->PosID,
                //     'brcode' => '',
                //     'job_class' => '',
                //     'added_by' => 1483,
                // ]);

                $main_row = 1;
                foreach ($jd_from_eval as $jd) {
                    $data_to_insert = (array) [
                        'position_id' => $pos->PosID,
                        // 'head_id' => $jdHead->id,
                        'head' => '',
                        'type' => '1',
                        'order' => $main_row,
                        'desc' => $jd->attribute,
                        'remarks' => $jd->remarks,
                    ];

                    $jd_main = JobDescription::create($data_to_insert);

                    $jd_from_eval_sub = EvaluatorBody::select('uid', 'head', 'code', 'sub', 'attribute', 'remarks')
                        ->where('code', '!=', 1)
                        ->where('headuid', '=', $eval_head->HeadID)
                        ->where('head', '=', $jd->uid)
                        ->orderBy('uid', 'asc')
                        ->get();

                    $sub_row = 1;
                    foreach ($jd_from_eval_sub as $jd_sub) {

                        $data_to_insert_sub = (array) [
                            'position_id' => $pos->PosID,
                            'head' => $jd_main->id,
                            'type' => '2',
                            'order' => $sub_row,
                            'desc' => $jd_sub->attribute,
                            'remarks' => $jd_sub->remarks,
                        ];
                        $jd_sub = JobDescription::create($data_to_insert_sub);

                        $sub_row++;
                    }

                    $main_row++;
                }
            }

            return response()->json(['message' => 'All Done']);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function uploadPositions(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'position',
            'jobclass',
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
                $data_to_save = (array) [
                    'Positn' => (is_array($data) && isset($data['position'])) ? $data['position'] : (is_object($data) && isset($data->position) ? $data->position : null),
                    'job_classification' => (is_array($data) && isset($data['jobclass'])) ? $data['jobclass'] : (is_object($data) && isset($data->jobclass) ? $data->jobclass : null),
                ];

                if ($data_to_save['Positn'] == null) {
                    continue;
                }

                $is_existing = $this->checkIfDuplicate($data_to_save['Positn'], 0);

                if ($is_existing) {
                    Position::where('Positn', '=', $data_to_save['Positn'])
                        ->update(['job_classification' => $data_to_save['job_classification']]);
                    continue;
                }

                Position::create($data_to_save);
            }
        }
    }

    public function streamJobDescriptionPdf(
        string|int|null $positionId,
        array $employee = [],
        string $view = 'EmployeeEvaluation.partials.job_description_print',
        string|int|null $headId = null
    ) {
        $profileData = app(PositionProfileService::class)->getProfileData(
            $positionId,
            $headId
        );

        if (empty($profileData)) {
            return response()->json(['message' => 'Position not found.'], 400);
        }

        $pdf = Pdf::loadView($view, [
            'head' => $profileData['position'],
            'jd' => $profileData['job_description'],
            'employee' => $employee,
        ])->setPaper('letter', 'portrait');

        return $pdf->stream($profileData['filename']);
    }

    private function resolveEmployeeCompany(array $employee): string
    {
        $query = EmployeeInformation::query()
            ->from('tEmployee')
            ->select(DB::raw("RTRIM(ISNULL(lbBranch.Company, '')) as Company"))
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division');

        if (filled($employee['id'] ?? null)) {
            $query->where('tEmployee.EmpID', '=', $employee['id']);
        } elseif (filled($employee['branch'] ?? null)) {
            $query->whereRaw('LTRIM(RTRIM(tEmployee.Division)) = ?', [trim($employee['branch'])]);
        } else {
            return '';
        }

        return trim((string) ($query->first()?->Company ?? ''));
    }
}
