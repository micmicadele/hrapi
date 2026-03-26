<?php

namespace App\Http\Controllers\Tasks\Evaluation;

use App\Services\Common\EmployeeLookupService;
use App\Http\Controllers\Controller;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EvalMonitoringCtrl extends Controller
{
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
            $EmpDetails = app(EmployeeLookupService::class)->getEmployeeDetails($item->Forwardto);
            $item->forwarded_to = $item->Forwardto == 0 ? '' : trim($EmpDetails?->Wname);
        });

        return response()->json($data);
    }

    protected $rules = [
        'HeadID' => ['required']
    ];

    protected $messages = [
        'HeadID.required' => 'Please choose valid evaluation ID!',

    ];

    public function deleteEvaluation(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $data = EvaluatorHead::find($request->HeadID);

        if (empty($data)) {
            return response()->json(['message' => "No record found."], 404);
        }

        DB::connection("sqlsrv")->beginTransaction();

        try {

            $data->delete();

            $body = EvaluatorBody::where('headuid', '=', $request->HeadID);

            $body->delete();

            DB::connection("sqlsrv")->commit();

            return response()->json(['message' => "Evaluation deleted successfully."], 200);
        } catch (\Exception $error) {
            return response()->json(['message' => $error->getMessage()], 400);
        }
    }
}
