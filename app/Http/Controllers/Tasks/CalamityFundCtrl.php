<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\TransactionHistoryService;
use App\Services\Tasks\CalamityFundPrintService;
use App\Http\Controllers\Controller;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\CalamityFund;
use App\Models\Tasks\CalamityFundEnrollment;
use App\Models\Tasks\VerifierAssignment;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class CalamityFundCtrl extends Controller
{
    //
    private const FIRST_APPROVER = 350;
    private const OVERDUE_FORWARD_APPROVER = 413;
    private const FINAL_APPROVER = 5;
    private const OVERDUE_APPROVAL_DAYS = 2;
    private const ENROLLMENT_VERIFIER_MODULE = 'calamity_fund_enrollment';
    private const ENROLLMENT_VERIFIER_ACTION = 'verification';
    private const DISMEMBERMENT_NOTIFICATION_TYPE = 7;
    private const ENROLLMENT_NOTIFICATION_TYPE = 19;

    protected $rules = [
        'empId' => ['required'],
        'reason' => ['required', 'max:800'],
        'effectivityDate' => ['required'],
    ];

    protected $enrollmentRules = [
        'empId' => ['required'],
        'presentAddress' => ['required', 'max:800'],
        'provincialAddress' => ['required', 'max:800'],
        'hunit' => ['nullable', 'max:255'],
        'hstreet' => ['nullable', 'max:255'],
        'hlot' => ['nullable', 'max:255'],
        'hbuilding' => ['nullable', 'max:255'],
        'hsubd' => ['nullable', 'max:255'],
        'hregion' => ['nullable', 'max:255'],
        'hprovince' => ['nullable', 'max:255'],
        'hcity' => ['nullable', 'max:255'],
        'hbrgy' => ['nullable', 'max:255'],
        'punit' => ['nullable', 'max:255'],
        'pstreet' => ['nullable', 'max:255'],
        'plot' => ['nullable', 'max:255'],
        'pbuilding' => ['nullable', 'max:255'],
        'psubd' => ['nullable', 'max:255'],
        'pregion' => ['nullable', 'max:255'],
        'pprovince' => ['nullable', 'max:255'],
        'pcity' => ['nullable', 'max:255'],
        'pbrgy' => ['nullable', 'max:255'],
        'presentAddressPhoto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        'provincialAddressPhoto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
    ];

    protected $messages = [
        'empId.required' => 'Please select an Employee!',
        'reason.required' => 'Please indicate a reason!',
        'reason.max' => 'Reason has exceeded maximum character length.',
        'effectivityDate.required' => 'Please indicate effectivity date!',
    ];

    public function index()
    {
        $data = CalamityFund::select('tCfd.*', 'tEmployee.Wname as name', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tCfd.approved) as Approver'))
            ->leftJoin('tEmployee', 'tCfd.empId', '=', 'tEmployee.EmpID')
            ->orderBy('tCfd.id', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function getCFD($empid)
    {
        $data = CalamityFund::select('tCfd.*', 'tEmployee.Wname as name', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tCfd.approved) as Approver'))
            ->leftJoin('tEmployee', 'tCfd.empId', '=', 'tEmployee.EmpID')
            ->where('tCfd.empId', '=', $empid)
            ->orderBy('tCfd.id', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function forApproval($empid)
    {
        $data = CalamityFund::select('tCfd.*', 'tEmployee.Wname as name')
            ->leftJoin('tEmployee', 'tCfd.empId', '=', 'tEmployee.EmpID')
            ->where('tCfd.approved', '=', $empid)
            ->where('tCfd.status', '=', 0)
            ->orderBy('tCfd.id', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function checkIfCFDMember($empid)
    {
        $ee_details = tEmployee::find($empid);
        $is_member = (float) ($ee_details->BSalary ?? 0) > 0;

        return response()->json(['is_cfd_member' => $is_member]);
    }

    public function getCFDMembers()
    {
        $employees = tEmployee::select(DB::raw('RTRIM(wname) as wname'), 'EmpID', (DB::raw('RTRIM(PinCde) as PinCde')))
            ->where('eRem', '=', 'Active')
            ->where('BSalary', '>', 0)
            ->orderBy('wname')
            ->get();

        if ($employees) {
            return response()->json($employees);
        }
    }

    public function enrollmentIndex()
    {
        $this->processOverdueEnrollmentApprovals();

        $data = $this->enrollmentBaseQuery()
            ->get();

        return response()->json($data, 200);
    }

    public function getEnrollment($empid)
    {
        $this->processOverdueEnrollmentApprovals();

        $data = $this->enrollmentBaseQuery()
            ->where('tEmployee.EmpID', '=', $empid)
            ->get();

        return response()->json($data, 200);
    }

    public function enrollmentForApproval($empid)
    {
        $this->processOverdueEnrollmentApprovals();

        $data = $this->enrollmentBaseQuery()
            ->where('tCfdEnrollment.approved', '=', $empid)
            ->where('tCfdEnrollment.status', '=', 0)
            ->get();

        return response()->json($data, 200);
    }

    public function getEnrollmentVerifier()
    {
        $assignment = $this->activeEnrollmentVerifierAssignment();
        $employee = $assignment ? $this->employeeDetailsQuery($assignment->empid)->first() : null;

        return response()->json([
            'assignment' => $assignment,
            'employee' => $employee,
        ]);
    }

    public function getEnrollmentVerifierAssignments()
    {
        $assignments = VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
            ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
            ->orderByDesc('active')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $employees = $this->employeeDetailsQuery($assignments->pluck('empid')->unique()->values()->all())
            ->get()
            ->keyBy('EmpID');

        return response()->json($assignments->map(function ($assignment) use ($employees) {
            return [
                'id' => $assignment->id,
                'module' => $assignment->module,
                'action' => $assignment->action,
                'empid' => $assignment->empid,
                'active' => $assignment->active,
                'created_at' => $assignment->created_at,
                'updated_at' => $assignment->updated_at,
                'employee' => $employees->get($assignment->empid),
            ];
        })->values());
    }

    public function updateEnrollmentVerifier(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'empid' => ['required', 'integer'],
            'UserID' => ['required', 'integer'],
        ], [
            'empid.required' => 'Please select an enrollment verifier.',
            'UserID.required' => 'Unable to identify current user.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $employee = tEmployee::where('EmpID', '=', $request->empid)
            ->where('eRem', '=', 'Active')
            ->first();

        if (!$employee) {
            return response()->json(['message' => 'Selected verifier must be an active employee.'], 400);
        }

        $currentAssignment = $this->activeEnrollmentVerifierAssignment();

        if ($currentAssignment && (int) $currentAssignment->empid === (int) $request->empid) {
            $this->recordEnrollmentVerifierHistory(
                $request->UserID,
                $request->empid,
                'Confirmed existing active calamity fund enrollment verifier employee # ' . $request->empid . ' - ' . trim($employee->Wname ?? '')
            );

            return response()->json([
                'message' => 'Selected employee is already the active enrollment verifier.',
                'assignment' => $currentAssignment,
            ]);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
                ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
                ->where('active', '=', true)
                ->update(['active' => false]);

            $assignment = VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
                ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
                ->where('empid', '=', $request->empid)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first();

            $historyAction = $assignment
                ? 'Reactivated calamity fund enrollment verifier assignment for employee # ' . $request->empid . ' - ' . trim($employee->Wname ?? '')
                : 'Added calamity fund enrollment verifier employee # ' . $request->empid . ' - ' . trim($employee->Wname ?? '');

            if ($assignment) {
                $assignment->update(['active' => true]);
            } else {
                $assignment = VerifierAssignment::create([
                    'module' => self::ENROLLMENT_VERIFIER_MODULE,
                    'action' => self::ENROLLMENT_VERIFIER_ACTION,
                    'empid' => $request->empid,
                    'active' => true,
                ]);
            }

            $this->recordEnrollmentVerifierHistory(
                $request->UserID,
                $request->empid,
                $historyAction
            );

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'message' => 'Calamity fund enrollment verifier has been updated.',
                'assignment' => $assignment,
            ]);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function updateEnrollmentVerifierAssignmentStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'active' => ['required', 'boolean'],
            'UserID' => ['required', 'integer'],
        ], [
            'UserID.required' => 'Unable to identify current user.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $assignment = VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
            ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
            ->where('id', '=', $id)
            ->first();

        if (!$assignment) {
            return response()->json(['message' => 'Verifier assignment was not found.'], 404);
        }

        try {
            DB::connection('sqlsrv')->beginTransaction();

            $isActive = $request->boolean('active');

            if ($isActive) {
                VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
                    ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
                    ->where('active', '=', true)
                    ->update(['active' => false]);
            }

            $assignment->update(['active' => $isActive]);

            $employee = $this->employeeDetailsQuery($assignment->empid)->first();
            $this->recordEnrollmentVerifierHistory(
                $request->UserID,
                $assignment->empid,
                'Set calamity fund enrollment verifier assignment #' . $assignment->id . ' for employee # ' . $assignment->empid . ' - ' . trim($employee->name ?? '') . ' to ' . ($isActive ? 'Active' : 'Inactive')
            );

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'message' => 'Verifier assignment status has been updated.',
                'assignment' => $assignment->fresh(),
            ]);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function getEnrollmentEmployees()
    {
        $employees = $this->employeeInfoQuery()
            ->where('eRem', '=', 'Active')
            ->whereRaw('ISNULL(BSalary, 0) <= 0')
            ->orderBy('Lname')
            ->orderBy('Fname')
            ->get();

        return response()->json($employees ?? []);
    }

    public function getEnrollmentEmployee($empid)
    {
        $employee = $this->employeeInfoQuery()
            ->where('EmpID', '=', $empid)
            ->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee not found.'], 404);
        }

        return response()->json($employee);
    }

    public function getEnrollmentStatus($empid)
    {
        $this->processOverdueEnrollmentApprovals();

        $pending = CalamityFundEnrollment::where('empId', '=', $empid)
            ->where('status', '=', 0)
            ->exists();

        $employee = tEmployee::find($empid);
        $bsalary = (float) ($employee->BSalary ?? 0);

        $status = 'Not Yet Enrolled';

        if ($bsalary > 0) {
            $status = 'Enrolled';
        } elseif ($pending) {
            $status = 'Pending Verification';
        } elseif ($bsalary <= 0) {
            $status = 'Not Yet Enrolled';
        }

        return response()->json(['status' => $status]);
    }


    public function showEnrollment($id)
    {
        $record = CalamityFundEnrollment::findOrFail($id);
        $employee = $this->employeeInfoQuery()->where('EmpID', $record->empId)->first()?->toArray() ?? [];
        $details = $record->toArray();
        foreach ($this->enrollmentAddressColumns() as $field) {
            $details[$field] = $details[$field] ?? $employee[$field] ?? '';
        }
        return response()->json(array_merge($employee, $details));
    }

    private function currentEnrollmentDetails($empid): array
    {
        $employee = $this->employeeInfoQuery()->where('EmpID', $empid)->first();
        abort_unless($employee, 404, 'Employee not found.');
        $details = $employee->toArray();
        $approved = CalamityFundEnrollment::where('empId', $empid)
            ->where('status', 1)->orderByDesc('id')->first();
        if ($approved) {
            foreach (array_merge($this->enrollmentAddressColumns(), [
                'presentAddress', 'provincialAddress', 'presentAddressPhoto', 'provincialAddressPhoto',
            ]) as $field) {
                if ($approved->{$field} !== null) {
                    $details[$field] = $approved->{$field};
                }
            }
        }
        $details['empId'] = (int) $empid;
        $details['presentAddress'] = $details['presentAddress'] ?? $details['Present Address'] ?? '';
        $details['provincialAddress'] = $details['provincialAddress'] ?? $details['Provincial Address'] ?? '';
        return $details;
    }

    public function currentEnrollment($empid)
    {
        $details = $this->currentEnrollmentDetails($empid);
        $details['has_pending_request'] = CalamityFundEnrollment::where('empId', $empid)
            ->where('status', 0)->exists();
        return response()->json($details);
    }

    public function storeEnrollmentUpdate(Request $request)
    {
        $rules = $this->enrollmentPhotoRules($request, true);
        $request->validate($rules);
        $paths = [];
        try {
            return DB::connection('sqlsrv')->transaction(function () use ($request, &$paths) {
                // Serialize submissions for the same employee, including double clicks.
                $employee = tEmployee::where('EmpID', $request->empId)->lockForUpdate()->first();
                abort_unless($employee && (float) $employee->BSalary > 0, 422,
                    'Only enrolled employees can submit an address or home photo update.');
                abort_if(CalamityFundEnrollment::where('empId', $request->empId)
                    ->where('status', 0)->exists(), 409, 'Employee already has a pending request.');

                $current = $this->currentEnrollmentDetails($request->empId);
                $data = [
                    'empId' => $request->empId,
                    'request_type' => 'update',
                    'previous_details' => $current,
                    'presentAddress' => $request->presentAddress,
                    'provincialAddress' => $request->provincialAddress,
                    'addedBy' => $request->addedBy,
                    'approved' => $this->enrollmentVerifier(),
                    'status' => 0,
                ];
                $changed = false;
                foreach ($this->enrollmentAddressColumns() as $field) {
                    $data[$field] = $request->input($field, $current[$field] ?? '');
                    $changed = $changed || trim((string) $data[$field]) !== trim((string) ($current[$field] ?? ''));
                }
                foreach (['presentAddressPhoto', 'provincialAddressPhoto'] as $field) {
                    $data[$field] = $current[$field] ?? null;
                    if ($request->hasFile($field) || $request->exists($field . 'Retained')) {
                        $data[$field] = $this->storeEnrollmentPhoto($request, $field, $paths, $current[$field] ?? null);
                        $changed = $changed || $data[$field] !== ($current[$field] ?? null);
                    }
                    abort_unless($data[$field], 422, 'Both present and provincial home photos are required.');
                }
                abort_unless($changed, 422, 'Please change an address or upload a new home photo.');
                $enrollment = CalamityFundEnrollment::create($data);
                Notification::create([
                    'EmpID' => $data['approved'],
                    'transaction_id' => $enrollment->id,
                    'transaction_type' => self::ENROLLMENT_NOTIFICATION_TYPE,
                    'remarks' => 'Calamity Fund Address / Home Photos Update Approval!',
                    'status' => 0,
                ]);
                $actor = $request->user()?->EmpID ?? $request->addedBy;
                $this->recordEnrollmentHistory($enrollment, $actor, 'Submitted for approval');
                $this->recordEnrollmentChanges($enrollment, $actor);
                return response()->json(['message' => 'Address / home photos update submitted for approval.']);
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                \Illuminate\Support\Facades\Storage::delete($path);
            }
            throw $e;
        }
    }

    private function applyApprovedEnrollment(CalamityFundEnrollment $enrollment): void
    {
        $employee = tEmployee::where('EmpID', $enrollment->empId)->lockForUpdate()->first();
        if (!$employee) {
            return;
        }
        if ($enrollment->request_type === 'update') {
            // An information update must never re-enroll a member who has since left.
            $employee->forceFill($enrollment->only($this->enrollmentAddressColumns()))->save();
        } else {
            $employee->update(['BSalary' => 20]);
        }
    }

    public function storeEnrollment(Request $request)
    {
        $validator = Validator::make($request->all(), $this->enrollmentPhotoRules($request), [
            'empId.required' => 'Please select an Employee!',
            'presentAddress.required' => 'Please indicate present address!',
            'provincialAddress.required' => 'Please indicate provincial address!',
            'presentAddressPhoto.required' => 'Please upload present address photo!',
            'provincialAddressPhoto.required' => 'Please upload provincial address photo!',
            '*.image' => 'Uploaded file must be an image.',
            '*.mimes' => 'Uploaded image must be JPG, JPEG, or PNG.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $hasActiveEnrollment = CalamityFundEnrollment::where('empId', '=', $request->empId)
            ->whereIn('status', [0, 1])
            ->exists();

        if ($hasActiveEnrollment) {
            return response()->json(['message' => 'Employee already has an active calamity fund enrollment request.'], 400);
        }

        $paths = [];
        try {
            DB::connection('sqlsrv')->beginTransaction();

            $presentPath = $this->storeEnrollmentPhoto($request, 'presentAddressPhoto', $paths);
            $provincialPath = $this->storeEnrollmentPhoto($request, 'provincialAddressPhoto', $paths);

            $enrollmentData = [
                'empId' => $request->empId,
                'presentAddress' => $request->presentAddress,
                'provincialAddress' => $request->provincialAddress,
                'presentAddressPhoto' => $presentPath,
                'provincialAddressPhoto' => $provincialPath,
                'addedBy' => $request->addedBy,
                'approved' => $this->enrollmentVerifier(),
                'status' => 0,
            ];

            foreach ($this->enrollmentAddressColumns() as $column) {
                if ($this->hasEnrollmentColumn($column)) {
                    $enrollmentData[$column] = $request->{$column};
                }
            }

            $enrollment = CalamityFundEnrollment::create($enrollmentData);

            Notification::create([
                'EmpID' => $this->enrollmentVerifier(),
                'transaction_id' => $enrollment->id,
                'transaction_type' => self::ENROLLMENT_NOTIFICATION_TYPE,
                'remarks' => 'Calamity Fund Enrollment Approval!',
                'status' => 0,
            ]);

            $this->recordEnrollmentHistory($enrollment, $request->user()?->EmpID ?? $request->addedBy, 'Submitted for approval');
            DB::connection('sqlsrv')->commit();

            return response()->json(['message' => 'Calamity fund enrollment request has been saved.']);
        } catch (\Throwable $e) {
            DB::connection('sqlsrv')->rollBack();
            foreach ($paths as $path) {
                \Illuminate\Support\Facades\Storage::delete($path);
            }
            throw $e;
        }
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $cfd = CalamityFund::create($request->all());

            Notification::create([
                'EmpID' => 350,
                'transaction_id' => $cfd->id,
                'transaction_type' => '7',
                'remarks' => 'Calamity Fund Dismemberment Approval!',
                'status' => 0,
            ]);

            return response()->json(['message' => 'Calamity fund dismemberment request has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveCFDRequest(Request $request)
    {
        $next_approver = (array) [
            '350' => '176',
            '176' => '413',
            '413' => '5',
        ];

        try {
            foreach ($request->Data as $value) {
                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                $cfd = CalamityFund::find($id);

                $status = 0;
                $approver = $value['approver'];

                if ($value['approver'] == 5 && $value['action'] == 'Approved') {
                    $status = 1;
                    $ee_details = tEmployee::find($cfd->empId);

                    $ee_details->update(['BSalary' => 0]);

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Cancelled') {
                    $status = 3;

                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    //update notif
                    Notification::where('transaction_type', '=', 7)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $cfd->update(['approved' => $approver] + ['status' => $status]);
            }

            return response()->json(['message' => 'Calamity fund dismemberment request has been ' . $request->action]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveEnrollmentRequest(Request $request)
    {
        $request->validate([
            'UserID' => 'nullable|integer',
            'Data' => 'required|array|min:1',
            'Data.*.id' => 'required|integer',
            'Data.*.approver' => 'required|integer',
            'Data.*.action' => 'required|in:Approved,Disapproved,Cancelled',
            'action' => 'required|in:Approved,Disapproved,Cancelled',
        ]);
        if (collect($request->Data)->contains('action', 'Cancelled')) {
            $request->validate(['UserID' => 'required|integer']);
        }
        $next_approver = $this->enrollmentNextApproverMap();

        try {
            DB::connection('sqlsrv')->beginTransaction();
            foreach ($request->Data as $value) {
                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];
                $enrollment = CalamityFundEnrollment::whereKey($id)->lockForUpdate()->first();

                if (!$enrollment || (int) $enrollment->status !== 0) {
                    continue;
                }

                if ((int) $enrollment->approved !== (int) $value['approver']) {
                    throw new \RuntimeException('This request has moved to another approver. Please refresh.');
                }

                $status = 0;
                $approver = $value['approver'];

                if ($value['approver'] == 5 && $value['action'] == 'Approved') {
                    $status = 1;
                    $this->applyApprovedEnrollment($enrollment);

                    $this->disableEnrollmentNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 2;
                    $this->disableEnrollmentNotif($id);
                } elseif ($value['action'] == 'Cancelled') {
                    $status = 3;
                    $this->disableEnrollmentNotif($id);
                } elseif ($value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];

                    Notification::where('transaction_type', '=', self::ENROLLMENT_NOTIFICATION_TYPE)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $updateData = [
                    'approved' => $approver,
                    'status' => $status,
                ];

                if ($status === 1 && $this->hasEnrollmentColumn('approved_at')) {
                    $updateData['approved_at'] = Carbon::now();
                }

                $enrollment->update($updateData);
                $actor = $request->user()?->EmpID ?? $request->UserID ?? $value['approver'];
                $event = $value['action'];
                if ($event === 'Approved') {
                    $event = $status === 1 ? 'Final approval; changes applied' : 'Approved; forwarded to approver ' . $approver;
                }
                $this->recordEnrollmentHistory($enrollment, $actor, $event);
            }

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Calamity fund enrollment request has been ' . $request->action]);
        } catch (Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function processOverdueEnrollmentApprovals(bool $throwOnFailure = false): array
    {
        $cutoff = Carbon::now()->subDays(self::OVERDUE_APPROVAL_DAYS);
        $processed = [
            'forwarded' => 0,
            'approved' => 0,
        ];
        $connection = DB::connection('sqlsrv');

        try {
            $connection->beginTransaction();

            CalamityFundEnrollment::where('status', '=', 0)
                ->where('approved', '=', self::OVERDUE_FORWARD_APPROVER)
                ->where('updated_at', '<=', $cutoff)
                ->chunkById(100, function ($enrollments) use (&$processed) {
                    foreach ($enrollments as $enrollment) {
                        $enrollment->update(['approved' => self::FINAL_APPROVER]);

                        Notification::where('transaction_type', '=', self::ENROLLMENT_NOTIFICATION_TYPE)
                            ->where('transaction_id', '=', $enrollment->id)
                            ->where('status', '=', 0)
                            ->update(['EmpID' => self::FINAL_APPROVER]);

                        $this->recordEnrollmentHistory($enrollment, null, 'System: automatically forwarded from approver ' . self::OVERDUE_FORWARD_APPROVER . ' to ' . self::FINAL_APPROVER);
                        $processed['forwarded']++;
                    }
                });

            CalamityFundEnrollment::where('status', '=', 0)
                ->where('approved', '=', self::FINAL_APPROVER)
                ->where('updated_at', '<=', $cutoff)
                ->chunkById(100, function ($enrollments) use (&$processed) {
                    foreach ($enrollments as $enrollment) {
                        $this->applyApprovedEnrollment($enrollment);

                        $updateData = [
                            'status' => 1,
                            'approved' => self::FINAL_APPROVER,
                        ];

                        if ($this->hasEnrollmentColumn('approved_at')) {
                            $updateData['approved_at'] = Carbon::now();
                        }

                        $enrollment->update($updateData);
                        $this->disableEnrollmentNotif($enrollment->id);
                        $this->recordEnrollmentHistory($enrollment, null, 'System: automatic final approval; changes applied');
                        $processed['approved']++;
                    }
                });

            $connection->commit();
        } catch (Exception $e) {
            if ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }

            Log::error('Failed to process overdue calamity fund enrollment approvals.', [
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            if ($throwOnFailure) {
                throw $e;
            }
        }

        return $processed;
    }


    private function recordEnrollmentHistory(CalamityFundEnrollment $enrollment, $actor, string $action): void
    {
        $type = $enrollment->request_type === 'update' ? 'Address / Home Photos Update' : 'Enrollment';
        app(TransactionHistoryService::class)->record([
            'program_name' => 'Calamity Fund',
            'action_type' => $type . ' #' . $enrollment->id . ': ' . $action,
            'UserID' => $actor,
            'employee' => $enrollment->empId,
        ]);
    }

    private function recordEnrollmentChanges(CalamityFundEnrollment $enrollment, $actor): void
    {
        $previous = $enrollment->previous_details ?? [];
        $fields = $this->enrollmentAddressColumns();
        $fields[] = 'presentAddressPhoto';
        $fields[] = 'provincialAddressPhoto';
        $labels = ['unit' => 'House number', 'street' => 'Street', 'lot' => 'Lot',
            'building' => 'Building', 'subd' => 'Subdivision', 'region' => 'Region',
            'province' => 'Province', 'city' => 'City / Municipality', 'brgy' => 'Barangay'];
        foreach ($fields as $field) {
            $before = trim((string) ($previous[$field] ?? ''));
            $after = trim((string) ($enrollment->{$field} ?? ''));
            if ($before === $after) continue;
            if (str_ends_with($field, 'Photo')) {
                $label = $field === 'presentAddressPhoto' ? 'Present home photo' : 'Provincial home photo';
                $change = $label . ($before === '' ? ' uploaded' : ' replaced');
            } else {
                $label = ($field[0] === 'h' ? 'Present ' : 'Provincial ') . $labels[substr($field, 1)];
                // Full before/after values remain on the request; keep history within its 500-character limit.
                $change = $label . ': ' . mb_strimwidth($before ?: '(empty)', 0, 150, '...')
                    . ' -> ' . mb_strimwidth($after ?: '(empty)', 0, 150, '...');
            }
            $this->recordEnrollmentHistory($enrollment, $actor, 'Submitted change - ' . $change);
        }
    }

    private function recordEnrollmentVerifierHistory($userId, $employeeId, string $actionType): void
    {
        app(TransactionHistoryService::class)->record((object) [
            'program_name' => 'Calamity Fund Enrollment Verifier',
            'action_type' => $actionType,
            'UserID' => $userId,
            'employee' => $employeeId,
            'transaction_date' => date('Y-m-d'),
        ]);
    }
    private function activeEnrollmentVerifierAssignment(): ?VerifierAssignment
    {
        return VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
            ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
            ->where('active', '=', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }
    private function enrollmentVerifier(): int
    {
        $verifier = VerifierAssignment::where('module', self::ENROLLMENT_VERIFIER_MODULE)
            ->where('action', self::ENROLLMENT_VERIFIER_ACTION)
            ->where('active', '=', true)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->value('empid');

        return filled($verifier) && (int) $verifier > 0
            ? (int) $verifier
            : self::FIRST_APPROVER;
    }

    private function enrollmentNextApproverMap(): array
    {
        $nextApprover = [
            '350' => '176',
            '176' => '413',
            '413' => '5',
        ];

        $verifier = (string) $this->enrollmentVerifier();

        if ($verifier !== (string) self::FIRST_APPROVER) {
            return [$verifier => (string) self::FIRST_APPROVER] + $nextApprover;
        }

        return $nextApprover;
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 7)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function disableEnrollmentNotif($id)
    {
        Notification::where('transaction_type', '=', self::ENROLLMENT_NOTIFICATION_TYPE)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function printExtractedData($type, $year, $UserID)
    {
        return $this->streamExtractedDataPdf($type, $year, $UserID);
    }

    public function printExtractedDataPost(Request $request)
    {
        return $this->streamExtractedDataPdf(
            $request->input('type'),
            $request->input('year'),
            $request->input('UserID', $request->input('userId'))
        );
    }

    private function streamExtractedDataPdf(string|int|null $type, string|int|null $year, string|int|null $userId)
    {
        $printData = app(CalamityFundPrintService::class)->getExtractedReportData($type, $year, $userId);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('CFD.print_cfd_report', ['data' => $printData['data']])->setPaper('a4', 'portrait');

        return $pdf->stream($printData['filename']);
    }

    private function employeeDetailsQuery($empids)
    {
        return tEmployee::select(
            'EmpID',
            DB::raw('RTRIM(Wname) as name'),
            DB::raw('RTRIM(Positn) as position'),
            DB::raw('RTRIM(Division) as branch'),
            DB::raw('RTRIM(Department) as department'),
            'eRem'
        )->whereIn('EmpID', (array) $empids);
    }
    private function enrollmentBaseQuery()
    {
        $latestEnrollmentIds = CalamityFundEnrollment::select(
            'empId',
            DB::raw('MAX(id) as id')
        )->groupBy('empId');

        $selects = array_merge([
            DB::raw('tCfdEnrollment.id as id'),
            DB::raw('tCfdEnrollment.request_type as request_type'),
            DB::raw('ISNULL(tCfdEnrollment.empId, tEmployee.EmpID) as empId'),
            DB::raw('tCfdEnrollment.presentAddress as presentAddress'),
            DB::raw('tCfdEnrollment.provincialAddress as provincialAddress'),
        ], $this->enrollmentAddressSelects(), [
            DB::raw('tCfdEnrollment.presentAddressPhoto as presentAddressPhoto'),
            DB::raw('tCfdEnrollment.provincialAddressPhoto as provincialAddressPhoto'),
            DB::raw('tCfdEnrollment.addedBy as addedBy'),
            DB::raw('tCfdEnrollment.approved as approved'),
            DB::raw("CASE
                WHEN tCfdEnrollment.status = 0 THEN 0
                WHEN tCfdEnrollment.status = 1 THEN 1
                WHEN tCfdEnrollment.status = 2 THEN 2
                WHEN tCfdEnrollment.status = 3 THEN 3
                WHEN ISNULL(tEmployee.BSalary, 0) > 0 THEN 1
                WHEN ISNULL(tEmployee.BSalary, 0) <= 0 THEN 2
                ELSE tCfdEnrollment.status
            END as status"),
            DB::raw('tCfdEnrollment.created_at as created_at'),
            DB::raw('tCfdEnrollment.updated_at as updated_at'),
            $this->enrollmentApprovedAtSelect(),
            DB::raw('RTRIM(tEmployee.Wname) as name'),
            DB::raw('RTRIM(tEmployee.Positn) as position'),
            DB::raw('RTRIM(tEmployee.Division) as branch'),
            DB::raw('RTRIM(tEmployee.Department) as department'),
            DB::raw('ISNULL(tEmployee.BSalary, 0) as BSalary'),
            DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tCfdEnrollment.approved) as Approver'),
        ]);

        return tEmployee::query()
            ->select($selects)
            ->leftJoinSub($latestEnrollmentIds, 'latestEnrollment', function ($join) {
                $join->on('latestEnrollment.empId', '=', 'tEmployee.EmpID');
            })
            ->leftJoin('tCfdEnrollment', 'tCfdEnrollment.id', '=', 'latestEnrollment.id')
            ->where('tEmployee.eRem', '=', 'Active')
            ->where(function ($query) {
                $query->where('tCfdEnrollment.status', '=', 0)
                    ->orWhereRaw('ISNULL(tEmployee.BSalary, 0) > 0')
                    ->orWhereRaw('ISNULL(tEmployee.BSalary, 0) <= 0');
            })
            ->orderByRaw('CASE WHEN tCfdEnrollment.id IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('tCfdEnrollment.created_at', 'desc')
            ->orderBy('tCfdEnrollment.id', 'desc')
            ->orderBy('tEmployee.EmpID', 'desc');
    }

    protected function employeeInfoQuery()
    {
        return tEmployee::select(
            DB::raw("CONCAT(
                ISNULL(Lname, ''),
                CASE WHEN ISNULL(Lname, '') <> '' THEN ', ' ELSE '' END,
                ISNULL(Fname, ''),
                CASE WHEN ISNULL(Mname, '') <> '' THEN ' ' + Mname ELSE '' END
            ) as [Name]"),
            'EmpID',
            DB::raw('RTRIM(PinCde) as PinCde'),
            DB::raw("ISNULL(positn, '') as [Position]"),
            DB::raw("ISNULL(division, '') as [Branch]"),
            DB::raw("ISNULL(department, '') as [Department]"),
            DB::raw("CAST(dHired as date) as [DateHired]"),
            DB::raw("ISNULL(BSalary, 0) as [BSalary]"),
            DB::raw("ISNULL(hunit, '') as hunit"),
            DB::raw("ISNULL(hstreet, '') as hstreet"),
            DB::raw("ISNULL(hlot, '') as hlot"),
            DB::raw("ISNULL(hbuilding, '') as hbuilding"),
            DB::raw("ISNULL(hsubd, '') as hsubd"),
            DB::raw("ISNULL(hregion, '') as hregion"),
            DB::raw("ISNULL(hprovince, '') as hprovince"),
            DB::raw("ISNULL(hcity, '') as hcity"),
            DB::raw("ISNULL(hbrgy, '') as hbrgy"),
            DB::raw("ISNULL(punit, '') as punit"),
            DB::raw("ISNULL(pstreet, '') as pstreet"),
            DB::raw("ISNULL(plot, '') as plot"),
            DB::raw("ISNULL(pbuilding, '') as pbuilding"),
            DB::raw("ISNULL(psubd, '') as psubd"),
            DB::raw("ISNULL(pregion, '') as pregion"),
            DB::raw("ISNULL(pprovince, '') as pprovince"),
            DB::raw("ISNULL(pcity, '') as pcity"),
            DB::raw("ISNULL(pbrgy, '') as pbrgy"),
            DB::raw("CONCAT(
                ISNULL(hunit, ''), ' ',
                ISNULL(hbuilding, ''), ' ',
                ISNULL(hlot, ''), ' ',
                ISNULL(hstreet, ''), ' ',
                ISNULL(hsubd, ''), ' ',
                ISNULL(hbrgy, ''), ' ',
                ISNULL(hcity, ''), ' ',
                ISNULL(hprovince, ''), ' ',
                ISNULL(hregion, '')
            ) as [Present Address]"),
            DB::raw("CONCAT(
                ISNULL(punit, ''), ' ',
                ISNULL(pbuilding, ''), ' ',
                ISNULL(plot, ''), ' ',
                ISNULL(pstreet, ''), ' ',
                ISNULL(psubd, ''), ' ',
                ISNULL(pbrgy, ''), ' ',
                ISNULL(pcity, ''), ' ',
                ISNULL(pprovince, ''), ' ',
                ISNULL(pregion, '')
            ) as [Provincial Address]")
        );
    }

    private function enrollmentAddressSelects(): array
    {
        return array_map(function ($column) {
            $source = $this->hasEnrollmentColumn($column)
                ? "tCfdEnrollment.{$column}"
                : "tEmployee.{$column}";

            return DB::raw("ISNULL({$source}, '') as {$column}");
        }, $this->enrollmentAddressColumns());
    }

    private function hasEnrollmentColumn(string $column): bool
    {
        return Schema::connection('sqlsrv')->hasColumn('tCfdEnrollment', $column);
    }

    private function enrollmentApprovedAtSelect()
    {
        return $this->hasEnrollmentColumn('approved_at')
            ? DB::raw('tCfdEnrollment.approved_at as approved_at')
            : DB::raw('NULL as approved_at');
    }

    private function enrollmentAddressColumns(): array
    {
        return [
            'hunit',
            'hstreet',
            'hlot',
            'hbuilding',
            'hsubd',
            'hregion',
            'hprovince',
            'hcity',
            'hbrgy',
            'punit',
            'pstreet',
            'plot',
            'pbuilding',
            'psubd',
            'pregion',
            'pprovince',
            'pcity',
            'pbrgy',
        ];
    }

    private function enrollmentPhotoRules(Request $request, bool $update = false): array
    {
        $rules = $this->enrollmentRules;
        foreach (['presentAddressPhoto', 'provincialAddressPhoto'] as $field) {
            $required = $update ? 'nullable' : 'required';
            if (is_array($request->file($field))) {
                $rules[$field] = [$required, 'array', 'min:1', 'max:3'];
                $rules[$field . '.*'] = ['required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'];
            } else {
                // Continue accepting uploads from older clients.
                $rules[$field] = [$required, 'image', 'mimes:jpg,jpeg,png', 'max:5120'];
            }
            $rules[$field . 'Retained'] = ['sometimes', 'required', 'json'];
        }
        return $rules;
    }

    private function enrollmentPhotoPaths($value): array
    {
        if (!$value) return [];
        if (is_array($value)) return $value;
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : [$value];
    }

    private function storeEnrollmentPhoto(Request $request, string $field, array &$createdPaths, $current = null): string
    {
        $existing = $this->enrollmentPhotoPaths($current);
        $retained = $request->exists($field . 'Retained')
            ? json_decode($request->input($field . 'Retained'), true)
            : [];
        $valid = is_array($retained) && array_is_list($retained);
        if ($valid) {
            foreach ($retained as $path) {
                if (!is_string($path) || !in_array($path, $existing, true)) {
                    $valid = false;
                    break;
                }
            }
        }
        if (!$valid || count(array_unique($retained)) !== count($retained)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Retained photos must belong to the current approved address.',
            ]);
        }
        $files = $request->file($field, []);
        $files = is_array($files) ? $files : [$files];
        $count = count($retained) + count($files);
        if ($count < 1 || $count > 3) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => 'Please provide 1 to 3 photos per address.',
            ]);
        }
        $paths = $retained;
        foreach ($files as $file) {
            $filename = $field . '_' . $request->empId . '_' . (string) \Illuminate\Support\Str::uuid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('public/cfd-enrollment', $filename);
            if (!$path) throw new \RuntimeException('Unable to store address photo.');
            $createdPaths[] = $path;
            $paths[] = $path;
        }
        // Preserve the legacy representation for a single photo.
        return count($paths) === 1 ? $paths[0] : json_encode($paths, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

}
