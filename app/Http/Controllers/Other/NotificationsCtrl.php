<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Employee\EvaluatorHead;
use App\Models\Other\Notification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationsCtrl extends Controller
{
    private const FINALIZED_EVALUATION_NOTIFICATION_TYPE = 21;

    /**
     * Display a listing of the resource.
     */
    public function index(string $empid)
    {
        $data = Notification::where('EmpID', '=', $empid)
            ->where('status', '=', 0)
            ->get();

        if (count($data) > 0) {
            return response()->json($data);
        }

        return response()->json([]);
    }

    public function seenNotif(string $empid)
    {
        try {
            Notification::where('EmpID', '=', $empid)
                ->whereNotIn('transaction_type', [7, 19])
                ->update(['status' => 1]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function seenTransaction(Request $request)
    {
        $validated = $request->validate([
            'EmpID' => ['required', 'integer', 'min:1'],
            'transaction_id' => ['required', 'integer', 'min:1'],
            'transaction_type' => ['required', 'integer', 'min:1'],
        ]);

        Notification::where('EmpID', '=', $validated['EmpID'])
            ->where('transaction_id', '=', $validated['transaction_id'])
            ->where('transaction_type', '=', $validated['transaction_type'])
            ->update(['status' => 1]);

        return response()->json([
            'message' => 'Notification marked as read.',
        ]);
    }

    public function getDashboard(string $empid, string $type)
    {
        $data = Notification::where('transaction_type', '=', $type)
            ->where('EmpID', '=', $empid)
            ->where('status', '=', 0)
            ->get();

        return response()->json($data);
    }

    public function syncFinalizedEvaluations(Request $request)
    {
        $validated = $request->validate([
            'EmpID' => ['required', 'integer', 'min:1'],
            'date' => ['nullable', 'date'],
        ]);

        $notificationEmployeeId = (int) $validated['EmpID'];
        $date = Carbon::parse($validated['date'] ?? now())->toDateString();

        $finalizedEvaluations = EvaluatorHead::query()
            ->select(['HeadID'])
            ->whereRaw('COALESCE(Final, 0) = ?', [1])
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->whereNotNull('Thirdevaluatedate')
            ->whereRaw('CAST(Thirdevaluatedate AS date) = ?', [$date])
            ->get();

        $created = 0;

        DB::connection('sqlsrv')->transaction(function () use (
            $finalizedEvaluations,
            $notificationEmployeeId,
            &$created
        ) {
            foreach ($finalizedEvaluations as $evaluation) {
                $notification = Notification::firstOrCreate(
                    [
                        'EmpID' => $notificationEmployeeId,
                        'transaction_id' => $evaluation->HeadID,
                        'transaction_type' => self::FINALIZED_EVALUATION_NOTIFICATION_TYPE,
                    ],
                    [
                        'remarks' => 'Evaluation has been finalized.',
                        'status' => 0,
                    ]
                );

                if ($notification->wasRecentlyCreated) {
                    $created++;
                }
            }
        });

        return response()->json([
            'message' => 'Finalized evaluation notifications synced.',
            'date' => $date,
            'finalized_count' => $finalizedEvaluations->count(),
            'created_count' => $created,
        ]);
    }

    public function markNotificationAsRead(Request $request)
    {
        try {
            foreach ($request->Data as $value) {

                $request->validate([
                    'Data' => 'required',
                    'action' => 'required',
                ]);

                $id = $value['id'];

                Notification::where('transaction_type', '=', $request->type)
                    ->where('transaction_id', '=', $id)
                    ->update(['status' => 1]);
            }

            return response()->json(['message' => 'Notifications has been marked as read']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
