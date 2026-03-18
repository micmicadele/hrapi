<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\WorkSuspension;
use App\Models\PayrollExtraction\DTRFinal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkSuspensionCtrl extends Controller
{
    protected $rules = [
        'dateSuspend' => ['required'],
        'branch' => ['required'],
        'reason' => ['required'],
        'from' => ['required'],
        'to' => ['required'],
    ];

    protected $messages = [
        'dateSuspend.required' => 'Please indicate date of work suspension!',
        'branch.required' => 'Please indicate division(s) included in the suspension!',
        'reason.required' => 'Please indicate reason of work suspension',
        'from.required' => 'Please indicate time start of work suspension!',
        'to.required' => 'Please indicate time end of work suspension!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = WorkSuspension::select('lbWorkSuspended.*', DB::raw("RTRIM(tEmployee.Wname) as added"))
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'lbWorkSuspended.addedby')
            ->whereYear('dateSuspend', $year)
            ->where('status', '=', 0)
            ->orderBy('dateSuspend', 'desc')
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
            'action_type' => (is_null($request?->recordno) ? 'New' : 'Updating') . ' Work Suspension!',
            'UserID' => $request->UserID,
        ];

        $helper = new HelpersCtrl();

        $helper->saveTransactionHistory($history_data);
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request, $request?->recordno);

        if ($is_existing) {
            return response()->json(['message' => 'Work suspension has already been created.'], 400);
        }

        $is_posted = $this->checkIfDTRPosted($request->dateSuspend);

        if ($is_posted) {
            return response()->json(['message' => "Can't proceed, DTR is already finalized for work suspension date."], 400);
        }

        try {
            WorkSuspension::updateOrCreate(
                [
                    'recordno' => $request->recordno,
                ],
                $request->all()
            );

            DB::commit();
            return response()->json(['message' => 'You have successfully added a work suspension!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function checkIfDTRPosted($date)
    {
        $dtr = DTRFinal::select('empid')
            ->whereDate('trdate', $date)
            ->first();

        if ($dtr) {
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
            $data = WorkSuspension::find($id);

            return response()->json($data);
        } catch (QueryException $ex) {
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
            'action_type' => 'Removal of Work Suspension with recordno# ' . $id,
            'UserID' => $UserID,
        ];

        $helper = new HelpersCtrl();

        $helper->saveTransactionHistory($history_data);

        try {
            $data = WorkSuspension::find($id);

            if ($data) {

                $payroll = $this->checkIfDTRPosted($data->dateSuspend);

                if ($payroll) {
                    return response()->json(['message' => 'Payroll already posted, action was cancelled.'], 400);
                }

                $data->update(['removedby' => $UserID, 'status' => 1]);

                return response()->json(['message' => 'Work suspension was removed.']);
            }

            return response()->json(['message' => 'Unable to proceed, action was cancelled. please try again.'], 400);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function checkIfDuplicate(object $data, $id)
    {
        $is_existing = WorkSuspension::whereDate('dateSuspend', '=', $data->dateSuspend)
            ->where('branch', '=', $data->branch)
            ->where('recordno', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
