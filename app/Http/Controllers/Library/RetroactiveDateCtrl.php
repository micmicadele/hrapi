<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\RetroactiveDate;
use App\Models\Other\Notification;
use App\Services\Common\TransactionHistoryService;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RetroactiveDateCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $rules = [
        'date_from' => ['required', 'date'],
        'date_to' => ['required', 'date'],
        'until' => ['required', 'date'],
        'remarks' => ['required'],
    ];

    protected $messages = [
        'date_from.required' => 'Please indicate !',
        'date_to.required' => 'Please indicate !',
        'until.required' => 'Please indicate !',
        'remarks.required' => 'Please indicate remarks!',
    ];

    public function index()
    {
        //tag inactive all
        $data = RetroactiveDate::orderBy('created_at', 'desc')->get();

        return response()->json($data);
    }

    public function fetchNotification(string $EmpID)
    {
        $data = Notification::selectRaw('tblRetroactiveDates.*, notifications.EmpID as forwarded_to')
            ->leftJoin('tblRetroactiveDates', 'tblRetroactiveDates.id', '=', 'notifications.transaction_id')
            ->where('notifications.status', '=', 0)
            ->where('notifications.transaction_type', '=', 22)
            ->where('notifications.EmpID', '=', $EmpID)
            ->get();

        return response()->json($data);
    }

    public function getAll()
    {
        RetroactiveDate::whereDate('until', '<', now()) // already expired
            ->whereIn('status', [0, 1])                  // pending/active
            ->update(['status' => 1]);                   // expired


        $data = RetroactiveDate::whereDate('until', '>=', date('Y-m-d'))
            ->where('status', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $now = new DateTime();
        $validation = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        $dfrom = new DateTime($request->date_from);
        $dto = new DateTime($request->date_to);
        $until = new DateTime($request->until);

        if ($dfrom->setTime(0, 0, 0) >  $dto->setTime(0, 0, 0)) {
            return response()->json(['message' => 'The start date must be earlier than the end date.'], 422);
        }

        if ($now->setTime(0, 0, 0) > $until->setTime(0, 0, 0)) {
            return response()->json(['message' => 'End date of request is invalid, it must be earlier than the current date.'], 422);
        }

        $is_duplicate = $this->checkifDuplicate($request->all(), $request->id);

        if ($is_duplicate) {
            return response()->json(['message' => 'This exemption period already exists.'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        $history_data = (object) [
            'program_name' => 'PeopleHub Retroactive Date Enrollment',
            'action_type' => 'Encoding of Retroactive Dates ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => $request->empid,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        try {
            $transaction = RetroactiveDate::updateOrCreate(['id' => $request?->id], $request->all());

            Notification::create([
                'EmpID' => 350,
                'transaction_id' => $transaction?->id,
                'transaction_type' => '22',
                'remarks' => 'Enrolled Retroactive Dates for Approval!',
                'status' => 0,
            ]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Data has been saved!'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function checkIfDuplicate($request, $id = null)
    {
        $status = false;

        $data = RetroactiveDate::whereDate('date_from', $request['date_from'])
            ->whereDate('date_to', $request['date_to'])
            ->whereDate('until', $request['until'])
            ->whereIn('status', [0, 3])
            ->where('id', '!=', $id)
            ->first();

        if (!empty($data)) {
            $status = true;
        }

        return $status;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $data = RetroactiveDate::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!'], 404);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'This entry has already been cancelled!'], 400);
        }

        if ($data->status == 4) {
            return response()->json(['message' => 'This entry has already been disapproved!'], 400);
        }

        return response()->json($data);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function cancel(Request $request)
    {
        $id = $request->id;

        $data = RetroactiveDate::find($id);

        if (empty($data)) {
            return response()->json(['message' => 'No data found!'], 404);
        }

        if ($data->status == 2) {
            return response()->json(['message' => 'This entry has already been cancelled!'], 400);
        }

        if ($data->status == 4) {
            return response()->json(['message' => 'This entry has already been disapproved!'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();

        $history_data = (object) [
            'program_name' => 'PeopleHub Retroactive Date Enrollment',
            'action_type' => 'Cancellation of Retroactive Date id# ' . $id . ' - ' . date('Y-m-d H:i A'),
            'UserID' => $request->UserID,
            'employee' => $request->empid,
        ];

        app(TransactionHistoryService::class)->record($history_data);
        try {
            $data->update(['status' => 2]);
            $this->disableNotif($id);
            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'This entry has been cancelled!'], 200);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function approveRetroactiveDates(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $history_data = (object) [
                    'program_name' => 'PeopleHub Retroactive Date Enrollment',
                    'action_type' => $value['action'] . ' of Retroactive Date Requests ' . date('Y-m-d H:i A'),
                    'UserID' => $request->UserID,
                    'employee' => null,
                ];

                app(TransactionHistoryService::class)->record($history_data);

                $next_approver = [350 => null];

                $id = $value['id'];

                $retroactive_date = RetroactiveDate::find($id);

                $status = 0;
                $approver = $value['approver'];

                if (is_null($next_approver[$approver]) && $value['action'] == 'Approved' && !empty($retroactive_date)) {
                    //update notif
                    $this->disableNotif($id);
                } elseif ($value['action'] == 'Disapproved') {
                    $status = 4;

                    //update notif
                    $this->disableNotif($id);
                } elseif (!is_null($next_approver[$approver]) && $value['action'] == 'Approved') {
                    $approver = $next_approver[$value['approver']];
                    $status = 3;
                    //update notif
                    Notification::where('transaction_type', '=', 22)
                        ->where('transaction_id', '=', $id)
                        ->update(['EmpID' => $approver]);
                }

                $retroactive_date->update(['status' => $status]);
            }

            return response()->json(['message' => 'Request for Retroactive Dates has been ' . $request->action]);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 22)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }
}
