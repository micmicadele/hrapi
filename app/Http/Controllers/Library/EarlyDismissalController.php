<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\EarlyDismissal;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TempDTRFinal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EarlyDismissalController extends Controller
{
    protected $rules = [
        'dateDismiss' => ['required'],
        'branch' => ['required'],
        'reason' => ['required'],
    ];

    protected $messages = [
        'dateDismiss.required' => 'Please indicate date of work suspension!',
        'branch.required' => 'Please indicate division(s) included in the suspension!',
        'reason.required' => 'Please indicate reason of work suspension',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = EarlyDismissal::select('lbEarlyDismiss.*', DB::raw("RTRIM(tEmployee.Wname) as added"))
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'lbEarlyDismiss.addedby')
            ->whereYear('dateDismiss', $year)
            ->where(DB::raw('COALESCE(status,0)'), '=', 0)
            ->orderBy('dateDismiss', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => (is_null($request?->recordno) ? 'New' : 'Updating') . ' Early Dismissal!',
            'UserID' => $request->UserID,
        ];

        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request, $request?->recordno);

        if ($is_existing) {
            return response()->json(['message' => 'Early Dismissal order has already been created.'], 400);
        }

        $is_posted = $this->checkIfDTRPosted($request->dateDismiss);

        if ($is_posted) {
            return response()->json(['message' => "Can't proceed, DTR is already finalized for early dismissal order."], 400);
        }

        DB::beginTransaction();

        try {
            EarlyDismissal::updateOrCreate(
                [
                    'recordno' => $request->recordno,
                ],
                $request->all()
            );

            DB::commit();
            $helper->saveTransactionHistory($history_data);
            return response()->json(['message' => 'You have successfully added a new order for early dismissal!']);
        } catch (\Exception $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function checkIfDTRPosted($date)
    {
        $is_processed = DTRFinal::select('empid')
            ->whereDate('trdate', $date)
            ->first();

        if ($is_processed) {
            return true;
        }

        $is_posted = TempDTRFinal::select('empid')
            ->whereDate('trdate', $date)
            ->first();

        if ($is_posted) {
            return true;
        }

        return false;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = EarlyDismissal::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Unable to proceed, no record was found. Action was cancelled. Please try again.'], 400);
            }

            if ($data->status == 2) {
                return response()->json(['message' => 'Early Dismissal order has already been removed.'], 400);
            }

            if ($data->posted == 1) {
                return response()->json(['message' => 'Early Dismissal order has already been posted.'], 400);
            }

            return response()->json($data);
        } catch (\Exception $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, string $UserID)
    {

        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Removal of Early Dismissal with recordno# ' . $id,
            'UserID' => $UserID,
        ];

        $helper = new HelpersCtrl();

        DB::beginTransaction();
        try {
            $data = EarlyDismissal::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Unable to proceed, no record was found. Action was cancelled. Please try again.'], 400);
            }

            if ($data->status == 2) {
                return response()->json(['message' => 'Early Dismissal order has already been removed.'], 400);
            }

            if ($data->posted == 1) {
                return response()->json(['message' => 'Early Dismissal order has already been posted.'], 400);
            }

            $payroll = $this->checkIfDTRPosted($data->dateDismiss);

            if ($payroll) {
                return response()->json(['message' => 'DTR/Payroll already posted, action was cancelled.'], 400);
            }

            $data->update(['removedby' => $UserID, 'status' => 2]);
            DB::commit();
            $helper->saveTransactionHistory($history_data);
            return response()->json(['message' => 'Early Dismissal order was removed.']);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function checkIfDuplicate(object $data, $id)
    {
        $is_existing = EarlyDismissal::whereDate('dateDismiss', '=', $data->dateDismiss)
            ->where('branch', '=', $data->branch)
            ->where('recordno', '!=', $id)
            ->whereIn('status', [0, 1])
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
