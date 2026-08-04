<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Library\PositionCtrl;
use App\Services\Common\ExcelImportService;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Services\Tasks\ManpowerRequestPrintService;
use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use App\Models\Libraries\Position;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\Tasks\ApplicantMonitoring;
use App\Models\Tasks\ManpowerRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ManpowerRequestCtrl extends Controller
{
    protected $rules = [
        'branch' => ['required', 'string', 'max:55'],
        'department' => ['required', 'string', 'max:55'],
        'position' => ['required', 'string', 'max:115'],
        'purpose' => ['required', 'string', 'max:255'],
        'noofpersonnel' => ['required', 'numeric'],
        'requestby' => ['required', 'string', 'max:115'],
    ];

    protected $messages = [
        'branch.required' => 'Please indicate Branch!',
        'department.required' => 'Please indicate Department!',
        'position.required' => 'Please indicate Position!',
        'purpose.required' => 'Please indicate purpose!',
        'noofpersonnel.required' => 'Please indicate required number of personnel!',
        'requestby.required' => 'Please indicate requestor!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $ManpowerRequests = ManpowerRequest::select(DB::raw('COUNT(tApplicant.mrfID) as applicants'), DB::raw("STUFF((SELECT ', ' + RTRIM(firstName) + ' ' + RTRIM(lastName) FROM tApplicant where tApplicant.mrfid = tmrf.rsno FOR XML PATH('') ), 1, 2, '') AS applicant_names"), 'tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno',  'tMrf.PosID', 'tMrf.rsdate', 'tMrf.active')
            ->leftJoin('tApplicant', 'tApplicant.mrfID', '=', 'tMrf.rsno')
            ->groupBy('tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno', 'tMrf.PosID', 'tMrf.rsdate', 'tMrf.active')
            // ->where('active', 1)
            ->orderBy('rsno', 'desc')
            ->get();

        return response()->json($ManpowerRequests, 200);
    }

    public function getApplicantsPool()
    {
        $data = ApplicantMonitoring::select('id as applicantID', 'mrfID', DB::raw("CONCAT(firstName,' ',lastName) as name"), 'applicationStatus')
            ->where('applicationStatus', '=', 'For Pool')
            ->get();

        return response()->json($data);
    }

    public function addApplicantToNewMRF(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mrfID' => 'required',
            'applicantID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $applicant = ApplicantMonitoring::find($request->applicantID);

        $mrf = ManpowerRequest::find(str_pad($request->mrfID, 8, '0', STR_PAD_LEFT));

        if (empty($mrf)) {
            return response()->json(['message' => 'MRF does not exist.'], 404);
        }

        if ($mrf->active == 0) {
            return response()->json(['message' => 'MRF is inactive.'], 400);
        }

        if ($mrf->status == 5) {
            return response()->json(['message' => 'MRF is still pending for approval.'], 400);
        }

        if ($mrf->status == 4 || $mrf->status == 3) {
            return response()->json(['message' => 'MRF is already closed.'], 400);
        }

        if (empty($applicant)) {
            return response()->json(['message' => 'Applicant not found.'], 404);
        }

        if ($request->mrfID == $applicant->mrfID) {
            return response()->json(['message' => 'Applicant is already in MRF# ' . $applicant->mrfID], 400);
        }

        $isDuplicate = $this->checkIfDuplicateApplicant((object) [
            'firstName' => $applicant->firstName,
            'middleName' => $applicant->middleName,
            'lastName' => $applicant->lastName,
            'mrfID' => $request->mrfID,
        ]);

        if ($isDuplicate) {
            return response()->json(['message' => 'Applicant is already in MRF# ' . $request->mrfID], 400);
        }

        DB::beginTransaction();
        try {

            ApplicantMonitoring::create([
                'mrfID' => $request->mrfID,
                'firstName' => $applicant->firstName,
                'middleName' => $applicant->middleName,
                'lastName' => $applicant->lastName,
                'applicationStatus' => 'Moved From MRF # ' . $applicant->mrfID,
            ]);

            $applicant->update(['applicationStatus' => 'Moved to MRF# ' . $request->mrfID]);

            DB::commit();
            return response()->json(['message' => 'Applicant has been moved to MRF# ' . $request->mrfID . ' successfully.']);
        } catch (QueryException $e) {
            DB::rollback();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicateApplicant(object $applicant)
    {
        $status = false;

        $existingApplicant = ApplicantMonitoring::where('firstName', $applicant->firstName)
            ->where('lastName', $applicant->lastName)
            ->where('middleName', $applicant->middleName)
            ->where('mrfID', $applicant->mrfID)
            ->first();

        if (!empty($existingApplicant)) {
            $status = true;
        }

        return $status;
    }

    public function getPositions()
    {
        $ManpowerRequests = ManpowerRequest::distinct()
            ->select('position', 'branch', 'department')
            ->orderBy('branch')
            ->orderBy('department')
            ->orderBy('position')
            ->where('active', 1)
            ->get();

        return response()->json(['message' => 'Data Found', 'data' => $ManpowerRequests]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $rsnumber = 0;
            if (ManpowerRequest::exists()) {
                $rsnumber = str_pad(ManpowerRequest::find(DB::table('tmrf')->max('rsno'))->rsno + 1, 8, '0', STR_PAD_LEFT);
            } else {
                $rsnumber = str_pad(1, 8, '0', STR_PAD_LEFT);
            }

            $brcode = BranchLibrary::select('BrCode')->where('BrLoc', '=', $request->branch)->first();

            $request->request->add(['rsno' => $rsnumber]);
            $created = ManpowerRequest::create($request->all() + ['rsdate' => date('Y-m-d')] + ['brcode' => $brcode->BrCode]);

            if ($created) {
                DB::table('tbl_mrf_jd')->insert([
                    'mrf_id' => $rsnumber,
                    'jd_id' => $request->jobDescriptionId
                ]);
            } else {
                return response($created->error(), 400);
            }

            if ($request->is_hr == 0) {
                $hr_personnel = PersonToNotify::where('feature', '=', 2)->first();
                Notification::create([
                    'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                    'transaction_id' => $rsnumber,
                    'transaction_type' => '2',
                    'remarks' => 'New Manpower Request!',
                    'status' => 0,
                ]);
            }

            Notification::create([
                'EmpID' => 0,
                'transaction_id' => $rsnumber,
                'transaction_type' => '15',
                'remarks' => 'New Manpower Request, assess tech!',
                'status' => 0,
            ]);

            DB::commit();
            return response()->json(['message' => 'MRF has been saved', 'rsno' => $rsnumber]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function getRequestsForAssessment()
    {
        $data = Notification::select(
            'tmrf.*'
        )
            ->leftJoin('tmrf', 'tmrf.rsno', '=', 'notifications.transaction_id')
            ->where('notifications.transaction_type', '=', 15)
            ->where('notifications.status', '=', 0)
            ->orderBy('notifications.id', 'desc')
            ->get();

        return response()->json($data);
    }

    public function tagRequestAsDone(Request $request)
    {

        $history_data = (object) [
            'program_name' => 'PeopleHub Requests for Tech Assessment',
            'action_type' => 'Tech Assessment tagging as Done',
            'UserID' => $request?->UserID,
            'employee' => null,
        ];

        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = (int) $value['id'];

                //update notif
                $this->disableNotif($id);
            }

            app(TransactionHistoryService::class)->record($history_data);

            return response()->json(['message' => 'Requests has been tagged as ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 15)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $hasJd = ManpowerRequest::join('tbl_mrf_jd', 'tmrf.rsno', '=', 'tbl_mrf_jd.mrf_id')->where('tmrf.rsno', '=', $id)->get();

        $mrfID = str_pad($id, 8, '0', STR_PAD_LEFT);
        $manpower =  ManpowerRequest::where('rsno', $mrfID)->first();

        if (count($hasJd) > 0) {
            $manpower->jobDescriptionId = $hasJd->id;
        }

        if (!empty($manpower)) {
            return response()->json(['message' => 'MRF has been found', 'data' => $manpower]);
        }
        return [];
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $mrfID = str_pad($id, 8, '0', STR_PAD_LEFT);
        $ManpowerRequest = ManpowerRequest::find($mrfID);

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        if (empty($ManpowerRequest)) {
            return response()->json(['message' => "MRF Does Not Exist"], 400);
        }

        try {
            $brcode = BranchLibrary::select('BrCode')->where('BrLoc', '=', $request->branch)->first();
            $ManpowerRequest->update($request->all() + ['brcode' => $brcode->BrCode]);

            if ($request->is_hr == 0) {
                $hr_personnel = PersonToNotify::where('feature', '=', 2)->first();
                Notification::create([
                    'EmpID' => $hr_personnel?->empid ? $hr_personnel?->empid : 350,
                    'transaction_id' => $id,
                    'transaction_type' => '3',
                    'remarks' => 'Updated Manpower Request with MRF ID ' . $mrfID . '!',
                    'status' => 0,
                ]);
            }
            DB::commit();
            return response()->json(['message' => 'Manpower Request has been updated successfully'], 200);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $rsNo = str_pad($id, 8, '0', STR_PAD_LEFT);

        $ManpowerRequest = ManpowerRequest::where('rsno', $rsNo)->first();

        if (empty($ManpowerRequest)) {
            return response()->json(['message' => 'MRF does not exist'], 400);
        }

        if ($ManpowerRequest->status === 5) {
            return response()->json(['message' => 'MRF cannot be removed, still pending for approval.'], 400);
        }

        $ManpowerRequest->update(['active' => 0]);

        $response = [
            'message' => 'Manpower Request no: ' . $id . ' has been successfully tagged as inactive.',
            'status' => 201,
        ];

        $this->disableNotif((int) $id);

        return response($response, 201);
    }

    public function getManpowerRequestByRequestor($id)
    {

        $id_details = app(EmployeeLookupService::class)->getEmployeeDetails($id);

        if (!empty($id_details)) {

            $query =  ManpowerRequest::select(DB::raw('COUNT(tApplicant.mrfID) as applicants'), DB::raw("STUFF((SELECT ', ' + RTRIM(firstName) + ' ' + RTRIM(lastName) FROM tApplicant where tApplicant.mrfid = tmrf.rsno FOR XML PATH('') ), 1, 2, '') AS applicant_names"), 'tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
                ->leftJoin('tApplicant', 'tApplicant.mrfID', '=', 'tMrf.rsno')
                ->groupBy('tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
                ->orderBy('rsno', 'desc')
                ->where('active', 1);

            if ($id_details->Division != 'Eternal Gardens - Head Office' && $id_details->LevelID <= 2) {
                $data =
                    $query->where('branch', $id_details->Division)
                    ->get();
            } else {
                $data = $query->where('requested_empid', $id)
                    ->get();
            }

            return response()->json($data);
        }

        return response()->json(['message' => ''], 400);
    }

    public function printManpowerRequest($id)
    {
        return $this->streamManpowerRequestPdf($id);
    }

    public function printManpowerRequestPost(Request $request)
    {
        return $this->streamManpowerRequestPdf($request->input('id', $request->input('mrf_id')));
    }

    public function generateExcel(Request $request)
    {
        //
        $data = (object) [
            'company' => $request->company,
            'branch' => $request->branch,
            'position' => $request->position,
            'status' => $request->status,
        ];

        if ($request->type == 'Applicants') {
            if ($request->branch == '' && $request->position == '') {
                return $this->filterByCompany($data);
            } elseif ($request->position == '' && $request->company == '') {
                return $this->filterByBranch($data);
            } elseif ($request->branch == '' && $request->company == '') {
                return $this->filterByPosition($data);
            } elseif ($request->branch == '') {
                return $this->filterByCompanyAndPosition($data);
            } elseif ($request->position == '') {
                return $this->filterByCompanyAndBranch($data);
            }
        } else {
            return $this->filterByStatus($data);
        }
    }

    public function filterByStatus(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('status', '=', $data->status)
            ->where('active', '=', 1)
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', +$mrf->rsno)->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }

        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }

        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }

    public function filterByCompanyAndBranch(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('status', '!=', 4)
            ->where('active', '=', 1)
            ->where(function ($query) use ($data) {
                $query->where('branch', 'LIKE', '%' . $data->company . '%')
                    ->orWhere('branch', '=', $data->branch);
            })
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', +$mrf->rsno)->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }

        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }

        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }

    public function filterByCompany(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('branch', 'LIKE', '%' . $data->company . '%')
            ->where('status', '!=', 4)
            ->where('active', '=', 1)
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', +$mrf->rsno)->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }

        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }

        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }
    public function filterByPosition(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('position', '=', $data->position)
            ->where('status', '!=', 4)
            ->where('active', '=', 1)
            ->orderBy('branch')
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', +$mrf->rsno)->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }
        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }
        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }

    public function filterByCompanyAndPosition(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('company', 'LIKE', '%' . $data->company . '%')
            ->where('position', '=', $data->position)
            ->where('status', '!=', 4)
            ->where('active', '=', 1)
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', +$mrf->rsno)->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }
        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }
        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }

    public function filterByBranch(object $data)
    {
        $array = array();

        $manpower = ManpowerRequest::select('tmrf.*')
            ->where('branch', '=', $data->branch)
            ->where('status', '!=', 4)
            ->where('active', '=', 1)
            ->get();

        if (!empty($manpower)) {
            foreach ($manpower as $mrf) {
                $applicant_data = ApplicantMonitoring::where('mrfID', '=', intval($mrf->rsno))->orderBy('applicationStatus')->get();

                foreach ($applicant_data as $applicant) {
                    $applicant_arr = (object) [
                        'position' => $mrf->position,
                        'branch' => $mrf->branch,
                        'mrf_number' => $mrf->rsno,
                        'applicant' => $applicant->firstName . ' ' . $applicant->lastName,
                        'salary' => $applicant->salary ? $applicant->salary : 'Not Indicated',
                        'status' => $applicant->applicationStatus ? $applicant->applicationStatus : '',
                        'hiring_date' => $applicant->targetHiringdate ? date('Y-m-d', strtotime($applicant->targetHiringdate)) : '',
                        'date_hired' => $applicant->dateHired ? date('Y-m-d', strtotime($applicant->dateHired)) : '',
                    ];

                    array_push($array, $applicant_arr);
                }
            }
        }
        if (count($array) > 0) {
            return response()->json(['message' => 'Data Found', 'data' => $array]);
        }
        return response()->json(['message' => 'No Applicant Data was found'], 400);
    }

    public function approveMRF(string $mrf_no)
    {
        $mrfID = str_pad($mrf_no, 8, '0', STR_PAD_LEFT);

        $mrf = ManpowerRequest::find($mrfID);
        try {

            if (empty($mrf)) {
                return response()->json(['message' => 'MRF does not exist'], 400);
            }

            if ($mrf->active == 0) {
                return response()->json(['message' => 'MRF is inactive'], 400);
            }

            $mrf->update(['status' => 0]);
            DB::commit();
            return response()->json(['message' => 'Manpower Request has been approved!'], 200);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function uploadMRFExcel(Request $request)
    {

        DB::beginTransaction();
        try {

            $validator = Validator::make($request->all(), [
                'file' => 'required|mimes:xlsx,xls,csv',
                'action' => 'required',
                'UserID' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }

            $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

            $requiredHeaders = [
                'rsno',
                'brcode',
                'rsdate',
                'department',
                'position',
                'purpose',
                'nature',
                'noofpersonnel',
            ];

            // Check if data is an array and has at least one row
            if (empty($data_from_excel) || count($data_from_excel) === 0) {
                return response()->json(['message' => 'No data found in the Excel file'], 400);
            }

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

            $final_arr = [];

            foreach ($data_from_excel as $val) {

                $BranchDetails = BranchLibrary::select('BrLoc')->where('BrCode', '=', str_pad(is_array($val) ? (int) $val['brcode'] : (int) $val->brcode, 3, '0', STR_PAD_LEFT))->first();

                $data = (array) [
                    'rsno' => str_pad((int) (is_array($val) ? $val['rsno'] : $val->rsno), 8, '0', STR_PAD_LEFT),
                    'branch' => $BranchDetails?->BrLoc ?? '',
                    'brcode' => str_pad(is_array($val) ? (int) $val['brcode'] : (int) $val->brcode, 3, '0', STR_PAD_LEFT),
                    'rsdate' => date('Y-m-d', strtotime(is_array($val) ? $val['rsdate'] : $val->rsdate)),
                    'department' => is_array($val) ? $val['department'] : $val->department,
                    'position' => is_array($val) ? $val['position'] : $val->position,
                    'purpose' => is_array($val) ? $val['purpose'] : $val->purpose,
                    'nature' => is_array($val) ? $val['nature'] : $val->nature,
                    'noofpersonnel' => is_array($val) ? $val['noofpersonnel'] : $val->noofpersonnel,
                    'active' => 1,
                    'status' => 0,
                ];

                if ($data['rsno'] == '00000000') {
                    continue;
                }

                if ($request->action == 'save') {
                    $check_if_existing = ManpowerRequest::find($data['rsno']);

                    if (!empty($check_if_existing)) {
                        $check_if_existing->update($data);
                    } else {
                        $latestRsno = ManpowerRequest::max('rsno');

                        $rsno = str_pad(((int) $latestRsno ?? 0) + 1, 8, '0', STR_PAD_LEFT);

                        $data['rsno'] = $rsno;

                        ManpowerRequest::create(
                            $data +
                                (array) [
                                    'age1' => 0,
                                    'age2' => 0,
                                    'gender' => '',
                                    'salary1' => 0,
                                    'salary2' => 0,
                                    'academic' => '',
                                    'workexp' => '',
                                    'contractual' => '',
                                    'replace' => '',
                                ]
                        );
                    }
                }

                $final_arr[] = $data;
            }

            DB::commit();
            return response()->json($final_arr, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function uploadApplicants(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = Validator::make($request->all(), [
                'file' => 'required|mimes:xlsx,xls,csv',
                'action' => 'required',
                'UserID' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }

            $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

            $requiredHeaders = [
                'rsno',
                'firstname',
                'middlename',
                'lastname',
                'source',
                'status',
            ];

            // Check if data is an array and has at least one row
            if (empty($data_from_excel) || count($data_from_excel) === 0) {
                return response()->json(['message' => 'No data found in the Excel file'], 400);
            }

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

            $final_arr = [];

            foreach ($data_from_excel as $val) {

                $data = [
                    'mrfID' => (int) (is_array($val) ? $val['rsno'] : $val->rsno),
                    'firstName' => is_array($val) ? $val['firstname'] : $val->firstname,
                    'middleName' => is_array($val) ? $val['middlename'] : $val->middlename,
                    'lastName' => is_array($val) ? $val['lastname'] : $val->lastname,
                    'applicantSource' => is_array($val) ? (isset($val['source']) ? $val['source']  : '') : $val?->source,
                    'applicationStatus' => is_array($val) ? $val['status'] : $val->status,
                ];

                if ($request->action === 'save') {
                    $isDuplicate = ApplicantMonitoring::where('mrfID', $data['mrfID'])
                        ->where('firstName', $data['firstName'])
                        ->where('middleName', $data['middleName'])
                        ->where('lastName', $data['lastName'])
                        ->exists();

                    if (!$isDuplicate) {
                        ApplicantMonitoring::create($data);
                    }
                }

                $final_arr[] = $data;
            }

            DB::commit();
            return response()->json($final_arr, 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    // chart data
    public function fetchChartData(Request $request)
    {
        $mrfStatus = $this->extractMRFData((object) $request->all());

        $applicantSource = $this->extractApplicantData((object) $request->all(), 'source');

        $applicantStatus = $this->extractApplicantData((object) $request->all(), 'status');

        $requestRate = $this->extractMRFRequestRateData((object) $request->all());

        return response()->json(['mrf' => $mrfStatus, 'appStat' => $applicantStatus, 'appSrc' => $applicantSource, 'requestRate' => [], 'hireRate' => []]);
    }



    private function extractMRFRequestRateData($params)
    {
        //
        $query = ManpowerRequest::selectRaw("COUNT(tMrf.status) as count, CASE
    WHEN tMrf.status = 0 THEN 'Sourcing'
    WHEN tMrf.status = 1 THEN 'Interview'
    WHEN tMrf.status = 3 THEN 'Pre-Employment'
    WHEN tMrf.status = 4 THEN 'Hired'
    WHEN tMrf.status = 5 THEN 'For Approval'
    ELSE 'Not Defined'
END AS label")
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tMrf.branch')
            ->where('tMrf.active', 1)
            ->whereNotNull('tMrf.status');

        if (!empty($params->date_period)) {
            $query->whereBetween(
                DB::raw('CAST(tMrf.rsdate as date)'),
                [
                    $params->date_period['start_date'],
                    $params->date_period['end_date']
                ]
            );
        }

        // if with branchcle
        if (isset($params->branch) && $params->branch && $params->branch != 'all') {
            $query->where('tMrf.branch', $params->branch);
        }

        // if with department
        if (isset($params->department) && $params->department && $params->department != 'all') {
            $query->where('tMrf.department', $params->department);
        }

        // if with company
        if (isset($params->company) && $params->company && $params->company != 'all') {
            $query->where('lbBranch.Company', $params->company);
        }

        // mrf
        $data = $query->groupBy('tMrf.status')
            ->orderBy('tMrf.status', 'asc')
            ->get();

        $pieData = $data->map(function ($item) {
            return [
                'value' => $item->count,
                'name'  => $item->label,
            ];
        });

        $labels = $data->pluck('label');
        $values = $data->pluck('count');

        return [
            'pieChart' => $pieData,
            'barChart' => [
                'labels' => $labels,
                'values' => $values
            ]
        ];
    }


    private function extractMRFData($params)
    {
        //
        $query = ManpowerRequest::selectRaw("COUNT(tMrf.status) as count, CASE
    WHEN tMrf.status = 0 THEN 'Sourcing'
    WHEN tMrf.status = 1 THEN 'Interview'
    WHEN tMrf.status = 3 THEN 'Pre-Employment'
    WHEN tMrf.status = 4 THEN 'Hired'
    WHEN tMrf.status = 5 THEN 'For Approval'
    ELSE 'Not Defined'
END AS label")
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tMrf.branch')
            ->where('tMrf.active', 1)
            ->whereNotNull('tMrf.status');

        if (!empty($params->date_period)) {
            $query->whereBetween(
                DB::raw('CAST(tMrf.rsdate as date)'),
                [
                    $params->date_period['start_date'],
                    $params->date_period['end_date']
                ]
            );
        }

        // if with branchcle
        if (isset($params->branch) && $params->branch && $params->branch != 'all') {
            $query->where('tMrf.branch', $params->branch);
        }

        // if with department
        if (isset($params->department) && $params->department && $params->department != 'all') {
            $query->where('tMrf.department', $params->department);
        }

        // if with company
        if (isset($params->company) && $params->company && $params->company != 'all') {
            $query->where('lbBranch.Company', $params->company);
        }

        // mrf
        $data = $query->groupBy('tMrf.status')
            ->orderBy('tMrf.status', 'asc')
            ->get();

        $pieData = $data->map(function ($item) {
            return [
                'value' => $item->count,
                'name'  => $item->label,
            ];
        });

        $labels = $data->pluck('label');
        $values = $data->pluck('count');

        return [
            'pieChart' => $pieData,
            'barChart' => [
                'labels' => $labels,
                'values' => $values
            ]
        ];
    }

    private function extractApplicantData($params, $type)
    {
        //
        $query = ApplicantMonitoring::leftJoin('tMrf', DB::raw('CAST(tMrf.rsno as int)'), '=', 'tApplicant.mrfID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tMrf.branch')
            ->where('tMrf.active', 1);

        if (!empty($params->date_period)) {
            $query->whereBetween(
                DB::raw('CAST(tMrf.rsdate as date)'),
                [
                    $params->date_period['start_date'],
                    $params->date_period['end_date']
                ]
            );
        }

        // if with branch
        if (isset($params->branch) && $params->branch && $params->branch != 'all') {
            $query->where('tMrf.branch', $params->branch);
        }

        // if with department
        if (isset($params->department) && $params->department && $params->department != 'all') {
            $query->where('tMrf.department', $params->department);
        }

        // if with company
        if (isset($params->company) && $params->company && $params->company != 'all') {
            $query->where('lbBranch.Company', $params->company);
        }

        $sourceQuery = $statusQuery = (clone $query);

        if ($type == 'source') {
            $data = $sourceQuery->whereNotNull('tApplicant.applicantSource')
                ->selectRaw("COUNT(tApplicant.applicantSource) as count, tApplicant.applicantSource as label")
                ->groupBy('tApplicant.applicantSource')
                ->orderBy('tApplicant.applicantSource', 'asc')
                ->get();
        } else {
            $data = $statusQuery->whereIn('tApplicant.applicationStatus', ['For Pool', 'Hired', 'Ongoing', 'Unresponsive', 'Withdrawn'])
                ->whereNotNull('tApplicant.applicationStatus')
                ->selectRaw("COUNT(tApplicant.applicationStatus) as count, tApplicant.applicationStatus as label")
                ->groupBy('tApplicant.applicationStatus')
                ->orderBy('tApplicant.applicationStatus', 'asc')
                ->get();
        }

        $pieData = $data->map(function ($item) {
            return [
                'value' => $item->count,
                'name'  => $item->label,
            ];
        });

        $labels = $data->pluck('label');
        $values = $data->pluck('count');

        return [
            'pieChart' => $pieData,
            'barChart' => [
                'labels' => $labels,
                'values' => $values
            ]
        ];
    }

    public function getCompanies()
    {
        $data = BranchLibrary::select(DB::raw('RTRIM(Company) as Company'))
            ->where('Company', '!=', 'CONSTRUCTION')
            ->distinct('Company')
            ->orderBy('Company')
            ->get();

        return response()->json($data);
    }

    public function getBranches($company)
    {
        $query = BranchLibrary::select(DB::raw('RTRIM(BrLoc) as BrLoc'));

        if ($company != 'all') {
            $query->where('Company', '=', $company);
        }

        $data = $query->distinct('BrLoc')
            ->orderBy('BrLoc')
            ->get();

        return response()->json($data);
    }

    public function getDepartments($division)
    {
        $query = ManpowerRequest::select('department')
            ->where('department', '!=', '')
            ->whereNotNull('department');

        if ($division != 'all') {
            $query->where('branch', '=', $division);
        }

        $data = $query->distinct('department')
            ->orderBy('department')
            ->get();

        return response()->json($data);
    }

    private function streamManpowerRequestPdf(string|int|null $id)
    {
        $printData = app(ManpowerRequestPrintService::class)->getPrintData($id);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('MRF.print-mrf', [
            'head' => $printData['head'],
            'signatories' => $printData['signatories'],
        ])->setPaper('letter', 'portrait');

        return $pdf->stream($printData['filename']);
    }

    private PositionCtrl $positionctrl;
    public function __construct()
    {
        $this->positionctrl = new PositionCtrl();
    }

    public function printJobDescription($id, $posid)
    {
        if ($posid == 0 || !$posid) {

            $mrfID = str_pad($id, 8, '0', STR_PAD_LEFT);

            $mrf = ManpowerRequest::find($mrfID);

            if (empty($mrf)) {
                return response()->json(['message' => 'Invalid references, please try again.'], 422);
            }

            $position = Position::selectRaw("PosID")
                ->where('Positn', trim($mrf->position))
                ->first();

            if (empty($position)) {
                return response()->json(['message' => 'Position does not exist in the library, please double check and try again.'], 422);
            }

            $mrf->update(['PosID' =>  $position?->PosID]);

            $posid = $position?->PosID;
        }

        return $this->positionctrl->streamJobDescriptionPdf($posid);
    }
}
