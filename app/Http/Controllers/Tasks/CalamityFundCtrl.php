<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Other\Notification;
use App\Models\PayrollExtraction\tEmployee;
use App\Models\Tasks\CalamityFund;
use Barryvdh\DomPDF\Facade\Pdf;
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
        'reason' => ['required', 'max:800'],
        'effectivityDate' => ['required'],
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
        $is_member = true;

        if ((int) $ee_details->BSalary === 0) {
            $is_member = false;
        }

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

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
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

    public function disableNotif($id)
    {
        Notification::where('transaction_type', '=', 7)
            ->where('transaction_id', '=', $id)
            ->update(['status' => 1]);
    }

    public function printExtractedData($type, $year, $UserID)
    {
        $helper = new HelpersCtrl();

        $head = CalamityFund::select('status')
            ->whereIn('status', $type == 4 ? [0, 1, 2, 3] : [$type])
            ->whereYear('effectivityDate', $year)
            ->distinct('status')
            ->get();

        if (count($head) == 0) {
            return response()->json(['message' => 'No Data found...'], 400);
        }

        $requested_details = $helper->getEmployeeDetails($UserID);

        foreach ($head as $dt) {
            $dt->year = $year;
            $dt->prepared = $requested_details->Wname;
            $dt->preparedpos = trim($requested_details->Positn);

            $dt->body = CalamityFund::select(DB::raw("CONCAT(RTRIM(Lname), ',',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"), 'tCfd.*')
                ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tCfd.empId')
                ->where('status', $dt->status)
                ->whereYear('effectivityDate', $year)
                ->orderBy('Wname')
                ->get();
        }

        $pdf = Pdf::loadView('CFD.print_cfd_report', ['data' => $head])->setPaper('a4', 'portrait');
        return $pdf->stream('CALAMITY_FUND_REPORT_' . $year . ".pdf");
    }
}
