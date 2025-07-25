<?php

namespace App\Http\Controllers\Tasks\Evaluation;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use Illuminate\Http\Request;

class EvalMonitoringCtrl extends Controller
{
    private HelpersCtrl $helper;

    public function __construct()
    {
        $this->helper = new HelpersCtrl();
    }

    public function index($year)
    {
        $data = EvaluatorHead::selectRaw(
            "tEvaluatorhead.*, COALESCE(tEvaluatorhead.Forwardto,0) as Forwardto, CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname, tEmployee.Division, RTRIM(tEmployee.Positn) as Positn, RTRIM(tEmployee.Department) as Department , RTRIM(tEmployee.PayFreq) as PayFreq , RTRIM(tEvaluatorhead.Type) as Type , DATENAME(MONTH, CAST(RTRIM(tEvaluatorhead.StartPeriod) + '-01' AS DATE)) + ' ' + LEFT(RTRIM(tEvaluatorhead.StartPeriod), 4) + ' - ' + DATENAME(MONTH, CAST(RTRIM(tEvaluatorhead.EndPeriod) + '-01' AS DATE)) + ' ' + LEFT(RTRIM(tEvaluatorhead.EndPeriod), 4) AS EvaluationPeriod,  RTRIM(tEvaluatorhead.Final) as status , tEmployee.EmpID , tEmployee.erem , tEvaluatorhead.ApprLevel , tEvaluatorhead.ProfAttrib"
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEvaluatorhead.EmpID')
            ->whereRaw('LEFT(tEvaluatorhead.Startperiod,4) = ?', [$year])
            ->orderBy('tEvaluatorhead.Startperiod', 'desc')
            ->orderBy('tEmployee.Division', 'asc')
            ->orderBy('tEmployee.Department', 'asc')
            ->orderBy('tEmployee.Wname', 'asc')
            ->get();

        $data->each(function ($item) {
            $EmpDetails = $this->helper->getEmployeeDetails($item->Forwardto);
            $item->forwarded_to = $item->Forwardto == 0 ? '' : trim($EmpDetails?->Wname);
        });

        return response()->json($data);
    }

}
