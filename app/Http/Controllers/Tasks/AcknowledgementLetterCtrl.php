<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\ExitInterview;
use App\Models\Libraries\ExecutivePositions;
use App\Models\PayrollExtraction\tEmployeeStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcknowledgementLetterCtrl extends Controller
{
    public function getResignedEmployees()
    {
        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname),', ', RTRIM(Fname), ' ', RTRIM(Mname)) as Wname"), 'tEmployee.EmpID')
            ->leftJoin('tEmployee_status', 'tEmployee_status.empid', '=', 'tEmployee.EmpID')
            ->where('eRem', '=', 'Active')
            ->whereNotNull('separation')
            ->distinct('Wname', 'tEmployee_status.empid')
            ->orderBy('Wname')
            ->get();

        return response()->json($employee_info);
    }

    public function printAL(Request $request)
    {
        $empid =  $request->empid;
        $interview_status =  $request->interview_type;
        $interview_date =  $request->interview_date;
        $meeting_id =  $request->meeting_id ?? 'none';
        $meeting_passcode =  $request->meeting_passcode ?? 'none';
        $language =  $request->language;
        $notice = $request->notice;
        $resignation_date = $request->resignation_date;
        $UserID = $request->UserID;

        set_time_limit(0);
        $history_data = (object) [
            'program_name' => 'PeopleHub Acknoledgement Letter',
            'action_type' => 'Printing of AL for - ' . $empid . ' - ' . $interview_status . ' - ' . $interview_date . ' - ' . $meeting_id . ' - ' . $meeting_passcode . ' - ' . $language . ' - ' . $notice . ' - ' . $resignation_date,
            'UserID' => $UserID,
            'employee' => $empid,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname),', ', RTRIM(Fname), ' ', RTRIM(Mname)) as Wname"), 'Sex', 'Lname', 'Mname', 'Fname', 'Positn', 'Division', 'eStatus', 'Company')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('EmpID', '=', $empid)
            ->first();

        $separation_date = tEmployeeStatus::select('separation', 'reason', 'updatedate')
            ->where('EmpID', '=', $empid)
            ->whereNotNull('separation')
            ->orderBy('uid', 'desc')
            ->first();

        if (empty($separation_date)) {
            $separation_date = (object) [
                'separation' => $resignation_date,
                'reason' => $language == 'english' ? 'resignation' : 'pagbitiw',
                'updatedate' => date('Y-m-d')
            ];
        }

        $employee_info->separatedate = $separation_date?->separation;
        $employee_info->encoded_date = date('Y-m-d');
        $employee_info->resignation_date = $resignation_date ? $resignation_date : date('Y-m-d');
        $employee_info->separatereason = str_contains(strtolower(trim($separation_date?->reason)), 'retire') ? ($language == 'english' ? 'retirement' : 'pagreretiro') : ($language == 'english' ? 'resignation' : 'pagbitiw');
        $employee_info->interview_status = $interview_status;
        $employee_info->interviewdate = $interview_date;
        $employee_info->meetingid = $meeting_id;
        $employee_info->passcode = $meeting_passcode;
        $employee_info->notice = $notice;

        //update exit interview if existing and with meeting id
        $exit_interview = ExitInterview::find($empid);

        if (!empty($exit_interview)) {
            $exit_interview->update(
                ['zoom_link' => $request?->zoom_link ? $request->zoom_link : ''] +
                    ['interview_status' => $request?->zoom_link ? 1 : 2] +
                    ['interview_date' => date('Y-m-d', strtotime($interview_date))] +
                    ['interview_date_time' => date('Y-m-d H:i:s', strtotime($interview_date))]
            );
        }

        //maam evan
        $hr_manager = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(Mname), ' - ', RTRIM(Lname)) as Wname"), 'Positn')
            ->where('EmpID', '=', 350)
            ->first();

        $president = ExecutivePositions::select(DB::raw("RTRIM(name) as Wname"), 'position')
            ->where('company', '=', trim($employee_info->Company))
            ->where('position', 'like', '%PRESIDENT%')
            ->orderBy('EmpID', 'asc')
            ->first();

        $pdf = Pdf::loadView('ExitInterview.print_ei_' . $language, ['head' => $employee_info, 'hr_manager' => $hr_manager ? $hr_manager : (object) ['Wname' => '', 'position' => ''], 'president' => $president ? $president : (object) ['Wname' => 'NUMERIANO B. RODRIN', 'position' => 'PRESIDENT & COO']])->setPaper('legal', 'portrait');
        return $pdf->stream("Acknowledgement_Letter_" . $employee_info->Fname . "_" . $empid . ".pdf"); // ->download
    }

    public function printAccountabilityForms(Request $request)
    {
        $empid = $request->empid;
        $type = $request->type;

        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname),', ', RTRIM(Fname), ' ', RTRIM(Mname)) as Wname"), 'Sex', 'Lname', 'Mname', 'Fname', 'Positn', 'Division', 'eStatus', 'Company',  'PAddr', DB::raw('CAST(dHired as date) as dHired'))
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('EmpID', '=', $empid)
            ->first();

        $separation_date = tEmployeeStatus::select('separation', 'reason')
            ->where('EmpID', '=', $empid)
            ->whereNotNull('separation')
            ->orderBy('uid', 'desc')
            ->first();

        if (empty($separation_date)) {
            return response()->json(['message' => 'No payroll status with separation date encoded.'], 400);
        }

        if (trim($employee_info->Division) == 'Eternal Gardens - Head Office' && $type == 'br') {
            return response()->json(['status' => 'This document is for branch employees only']);
        }

        $file_name = 'branch';
        $paper = 'legal';
        $orientation = 'portrait';

        if (trim($employee_info->Division) == 'Eternal Gardens - Head Office' || $type == 'ho') {
            $file_name = 'ho';
            $paper = 'letter';
            $orientation = 'landscape';
        }

        $pdf = Pdf::loadView('ExitInterview.AccountabilityForm.print_accountability_form_' . $file_name, ['head' => $employee_info, 'status' => $separation_date])->setPaper($paper, $orientation);
        return $pdf->stream("Accountability_Form_" . $employee_info->Fname . "_" . $empid . ".pdf"); // ->download
    }

    public function printClearanceForms(Request $request)
    {
        $empid = $request->empid;

        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(tEmployee.Fname),' ', RTRIM(LEFT(tEmployee.Mname,1)), '. ', RTRIM(tEmployee.Lname)) as Wname"), 'tEmployee.Fname', 'tEmployee.Positn', 'tEmployee.Division', 'lbBranch.Company')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', 'tEmployee.Division')
            ->where('EmpID', '=', $empid)
            ->first();

        $separation_date = tEmployeeStatus::select('separation')
            ->where('EmpID', '=', $empid)
            ->whereNotNull('separation')
            ->orderBy('uid', 'desc')
            ->first();

        // if (empty($separation_date)) {
        //     return response()->json(['message' => 'No payroll status with separation date encoded.'], 400);
        // }

        $employee_info->separatedate = $separation_date?->separation ?? '';

        //maam evan
        $manager_id = 350;

        if ($employee_info->Company == 'MORTUARY') {
            $manager_id = 101;
        }

        $hr_manager = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(Mname), ' - ', RTRIM(Lname)) as Wname"), 'Positn')
            ->where('EmpID', '=', $manager_id)
            ->first();

        $forms = (array) [
            'ALIW BROADCASTING CORP. (Pasig)',
            'BUSINESS MIRROR (Makati) & PHIL. GRAPHIC PUBLISHING HOUSE, INC. (Makati)',
            'CITYSTATE SAVINGS BANK, INC. (Pasig)',
            'ETERNAL PLANS, INC. (Pasig)',
            'FIG LENDING INVESTOR CORP. (Makati)',
            'FORTUNE GENERAL INSURANCE CORP. (Pasig)',
            'FORTUNE LIFE INSURANCE COMPANY, INC. (Makati)',
            'ISUZU MAKATI - GENCARS, INC. (Makati)',
            'CITYSTATE PROPERTIES & MANAGEMENT CORP.',
            'THE PILIPINO MIRROR (Makati)',
            'ETERNAL GARDENS CONSTRUCTION & DEVELOPMENT CORPORATION'
        ];

        $pdf = Pdf::loadView('ExitInterview.print_clearance_forms', ['ee_info' => $employee_info, 'hr_manager' => $hr_manager, 'forms' => $forms])->setPaper('letter', 'portrait');
        return $pdf->stream("Clearance_Forms" . $employee_info->Fname . ".pdf"); // ->download
    }
}
