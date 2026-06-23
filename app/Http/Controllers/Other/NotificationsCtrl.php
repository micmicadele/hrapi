<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Other\Notification;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationsCtrl extends Controller
{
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
                ->where('transaction_type', '!=', 7)
                ->where('transaction_type', '!=', 19)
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

    public function getDashboard(string $empid, string $type)
    {
        $data = Notification::where('transaction_type', '=', $type)
            ->where('EmpID', '=', $empid)
            ->where('status', '=', 0)
            ->get();

        if (count($data) > 0) {
            return response()->json($data);
        }

        return response()->json([]);
    }
}
