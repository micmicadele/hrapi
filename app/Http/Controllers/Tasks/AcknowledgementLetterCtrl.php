<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class AcknowledgementLetterCtrl extends Controller
{
    public function printAL(string $empid, $language)
    {

        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Lname),', ', RTRIM(Fname), ' ', RTRIM(Mname)) as Wname"), 'Sex', 'Lname', 'Mname', 'Fname', 'Positn', 'separatedate', 'Division')
        ->where('EmpID', '=', $empid)
        ->first();

        //maam evan
        $hr_manager = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(Mname), ' - ', RTRIM(Lname)) as Wname"), 'Positn')
        ->where('EmpID', '=', 350)
        ->first();

        $pdf = Pdf::loadView('ExitInterview.print_ei_'.$language, ['head' =>$employee_info, 'hr_manager' => $hr_manager,])->setPaper('legal', 'portrait');
        return $pdf->stream("Acknowledgement_Letter_".$employee_info->Fname."_".$language.".pdf"); // ->download
    }

    public function printClearanceForms(string $empid)
    {

        $employee_info = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(LEFT(Mname,1)), '. ', RTRIM(Lname)) as Wname"), 'Fname', 'Positn', 'separatedate', 'Division')
        ->where('EmpID', '=', $empid)
        ->first();

        //maam evan
        $hr_manager = EmployeeInformation::select(DB::raw("CONCAT(RTRIM(Fname),' ', RTRIM(Mname), ' - ', RTRIM(Lname)) as Wname"), 'Positn')
        ->where('EmpID', '=', 350)
        ->first();

        $forms = (array) [
            'ALIW BROADCASTING CORP. (Pasig)',
             'BUSINESS MIRROR (Makati) & PHIL. GRAPHIC PUBLISHING HOUSE, INC. (Makati)',
            'CITYSTATE SAVINGS BANK, INC. (Pasig)',
            'ETERNAL PLANS, INC. (Pasig)',
            'FIG FINANCE COMPANY (Makati)',
            'FORTUNE GENERAL INSURANCE CORP. (Pasig)',
            'FORTUNE LIFE INSURANCE COMPANY, INC. (Makati)',
            'ISUZU MAKATI - GENCARS, INC. (Makati)',
            'CITYSTATE PROPERTIES & MANAGEMENT CORP.',
            'THE PILIPINO MIRROR (Makati)',
            'ETERNAL GARDENS CONSTRUCTION & DEVELOPMENT CORPORATION'
        ];

        $pdf = Pdf::loadView('ExitInterview.print_clearance_forms', ['ee_info' =>$employee_info, 'hr_manager' => $hr_manager, 'forms' => $forms])->setPaper('letter', 'portrait');
        return $pdf->stream("Clearance_Forms".$employee_info->Fname.".pdf"); // ->download
    }
}
