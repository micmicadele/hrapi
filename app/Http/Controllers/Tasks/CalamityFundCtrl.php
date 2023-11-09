<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\CalamityFund;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CalamityFundCtrl extends Controller
{
    //
    protected $rules = [
        'empId' => ['required'],
        'reason' => ['required'],
        'effectivityDate' => ['required'],
    ];

    protected $messages = [
        'empId.required' => 'Please select an Employee!',
        'reason.required' => 'Please indicate a reason!',
        'effectivityDate.required' => 'Please indicate effectivity date!',
    ];

    public function index()
    {
        $data = CalamityFund::select('tCfd.*', 'tEmployee.Wname as name', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tCfd.approved) as Approver'))->leftJoin('tEmployee', 'tCfd.empId', '=', 'tEmployee.EmpID')->get();
        return response()->json($data, 200);
    }

    public function getCFD($empid)
    {
        $data = CalamityFund::select('tCfd.*', 'tEmployee.Wname as name', DB::raw('(SELECT Wname from tEmployee where tEmployee.EmpID = tCfd.approved) as Approver'))->leftJoin('tEmployee', 'tCfd.empId', '=', 'tEmployee.EmpID')->where('tCfd.empId', '=', $empid)->get();
        return response()->json($data, 200);
    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            CalamityFund::create($request->all() + ['approved' => 350]);

            return response()->json(['message' => 'Calamity fund dismemberment request has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function approveCFDRequest(Request $request, string $id)
    {
        $request->validate([
            'empId' => 'required',
        ]);

        $cfd = CalamityFund::find($id);

        $status = 0;
        $approver = $request->approver;

        $next_approver = (array) [
            350 => 176,
            176 => 413,
            413 => 5,
        ];

        try {
            if ($next_approver[$request->approver] == 5 && $request->action == 'Approved') {
                $status = 1;
            } elseif ($request->action == 'Disapproved') {
                $status = 2;
            } elseif ($request->action == 'Cancelled') {
                $status = 3;
            } elseif ($request->action == 'Approved') {
                $approver = $next_approver[$request->approver];
            }

            $cfd->update(['approved' => $approver] + ['status' => $status]);

            return response()->json(['message' => 'Calamity fund dismemberment request has been ' . $request->action]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
