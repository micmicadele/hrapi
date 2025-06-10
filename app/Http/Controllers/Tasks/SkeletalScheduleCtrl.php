<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Other\LibraryCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\OTHist;
use App\Models\Tasks\Skeletal\SkeletalApprover;
use App\Models\Tasks\Skeletal\SkeletalSchedBody;
use App\Models\Tasks\Skeletal\SkeletalSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SkeletalScheduleCtrl extends Controller
{
    //
    protected $rules = [
        'BrCode' => ['required'],
        'Holiday' => ['required'],
        'Notedid' => ['required'],
    ];

    protected $messages = [
        'BrCode.required' => 'Please indicate Branch.',
        'Holiday.required' => 'Please indicate Holiday.',
        'Notedid.required' => 'Please indicate noted by signatory!',
    ];

    protected $data_to_save = [
        'BrCode',
        'Approveid',
        'Posted',
        'Prepby',
        'Special',
        'Percentduty',
        'Notedid',
        'Norent',
        'Nointermentnxt',
        'Nointerment',
        'Noemp',
        'Noduty',
        'Nocremate',
        'Holtype',
        'Holiday',
        'Holdate',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index($year, $UserID)
    {
        $helpers = new HelpersCtrl();
        $libraries = new LibraryCtrl();

        $ee_data = $helpers->getEmployeeDetails($UserID);
        $branch = $libraries->getBranchByDivName($ee_data->Division);

        $query = SkeletalSchedule::select('lbBranch.BrLoc', 'tSkeletalHead.*')
            ->leftJoin('lbBranch', 'lbBranch.BrCode', '=', 'tSkeletalHead.BrCode')
            ->whereYear('Holdate', $year);

        if ($branch->BrCode != '001') {
            $query = $query->where('tSkeletalHead.BrCode', '=', $branch->BrCode);
        }

        $schedules = $query->orderBy('Prepdate', 'desc')
            ->get();

        return response()->json($schedules);
    }

    public function formData($UserID)
    {
        $libraries = new LibraryCtrl();
        $helper = new HelpersCtrl();

        $curr_emp_details = $helper->getEmployeeDetails($UserID);
        $branch_details = $libraries->getBranchByDivName($curr_emp_details->Division);

        $signatories = $libraries->getSignatoriesForScheletalSched($curr_emp_details->Department, $branch_details);

        $holidays = $libraries->getHolidays($curr_emp_details->Division);

        $employees = $libraries->getAllEmployeesOfBranch($curr_emp_details->Division);

        return response()->json(['signatories' => $signatories, 'holidays' => $holidays, 'employees' => $employees, 'form_no' => $this->getMaxFormNo(), 'branch_details' => $branch_details]);
    }

    public function getMaxFormNo()
    {
        $get_max_num = SkeletalSchedule::max('headuid');

        return $get_max_num + 1;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $history_data = (object) [
            'program_name' => 'HRv2 Skeletal Schedule',
            'action_type' => 'Add Skeletal Schedule ',
            'UserID' => $request?->Prepby,
            'transaction_date' => date('Y-m-d'),
        ];

        $helper = new HelpersCtrl();

        $validator = Validator::make(
            $request->all(),
            $this->rules,
            $this->messages,
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request, $request?->headuid);

        if ($is_duplicate) {
            return response()->json(['message' => 'This Skeletal Schedule is already profiled.'], 400);
        }


        try {
            DB::transaction(function () use ($request) {

                $get_max_num = SkeletalSchedule::max('uid');

                $sched = SkeletalSchedule::create(
                    $request->only($this->data_to_save) +
                        [
                            'uid' => $get_max_num + 1,
                            'Prepdate' => date('Y-m-d'),
                            'Forwardto' => $request->Notedid,
                        ]
                );

                if ($sched) {
                    $libraries = new LibraryCtrl();
                    //save approver
                    $branch_details = $libraries->getBranch($request->BrCode);

                    SkeletalApprover::create(
                        [
                            'brcode' => $request->BrCode,
                            'Approver' => $request->Notedid,
                            'Trdate' =>  date('Y-m-d'),
                            'Branch' => trim($branch_details->BrLoc),
                            'HeadId' => $request?->headuid,
                            'ApprLevel' => 0,
                        ]
                    );

                    //save ee
                    foreach ($request->selectedEmployees as $ee) {

                        $ee_data = (array) [
                            'BrCode' => $request->BrCode,
                            'Head' => $request?->headuid,
                            'Name' => $ee['Wname'],
                            'Position' => $ee['Positn'],
                            'Holdate' => $request->Holdate,
                            'Empid' => $ee['EmpID'],
                        ];

                        SkeletalSchedBody::create($ee_data);
                    }
                }
            });


            DB::commit();
            $helper->saveTransactionHistory($history_data);

            return response()->json(['message' => "Skeletal Schedule details has been saved!"]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function print(string $headuid)
    {
        $helper = new HelpersCtrl();
        $libraries = new LibraryCtrl();

        $head = SkeletalSchedule::find($headuid);
        $head->branch = $libraries->getBranch($head->BrCode);

        $body = SkeletalSchedBody::select('tSkeletalbody.*', 'tEmployee.Department', DB::raw('RTRIM(lbTimeSched.descript) as descript'))
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSkeletalbody.Empid')
            ->leftJoin('lbTimeSched', 'lbTimeSched.timeid', '=', 'tEmployee.TimeID')
            ->where('Head', $head->headuid)
            ->where('tSkeletalbody.BrCode', $head->BrCode)
            ->get();

        foreach ($body as $ee) {
            $ot_details = OTHist::select('starttime', 'endtime')
                ->whereDate('otdate', '=', $head->Holdate)
                ->where('empid', '=', $ee->Empid)
                ->first();

            $ee->ot_details = $ot_details;

            if (empty($ot_details)) {
                continue;
            }

            SkeletalSchedBody::where('Head', '=', $head->headuid)
                ->where('Empid', '=', $ee->Empid)
                ->update([
                    'startot' => $ot_details->starttime,
                    'endot' => $ot_details->endtime,
                ]);
        }

        $signatories = (object) [
            'prepared' => $helper->getEmployeeDetails($head->Prepby),
            'noted' => $helper->getEmployeeDetails($head->Notedid),
            'approved' => $helper->getEmployeeDetails(350),
        ];

        $pdf = Pdf::loadView('SkeletalSchedule.print_skeletal_schedule', ['head' => $head, 'body' => $body, 'signatories' => $signatories])->setPaper('letter', 'portrait');
        return $pdf->stream("Skeletal_Schedule_" . $head->BrCode . "_" . $head->Holiday . ".pdf"); // ->download
    }

    public function checkIfDuplicate(object $skeletal, $id)
    {
        $is_existing = SkeletalSchedule::select('headuid')
            ->where([
                ['BrCode', '=', $skeletal->BrCode],
                ['Holiday', '=', $skeletal->Holiday],
                ['Holdate', '=', $skeletal->Holdate],
            ])
            ->where('headuid', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
