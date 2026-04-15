<?php

namespace App\Http\Controllers\Tasks;

use App\Services\Common\TransactionHistoryService;
use App\Services\Tasks\BoxToolPrintService;
use App\Http\Controllers\Controller;
use App\Models\Other\Notification;
use App\Models\Other\PersonToNotify;
use App\Models\Tasks\BoxToolBody;
use App\Models\Tasks\BoxToolHead;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BoxToolsCtrl extends Controller
{
    protected $rules = [
        'evaluator' => ['required'],
        'evaluee' => ['required'],
        'year' => ['required', 'numeric'],
        'period' => ['required', 'string', 'max:55'],

    ];

    protected $messages = [
        'evaluator.required' => 'Please indicate Evaluator!',
        'evaluee.required' => 'Please indicate supervisor to be evaluated!',
        'year.required' => 'Please indicate year!',
        'period.required' => 'Please indicate period!',
    ];

    protected $update_rules = [
        'box_tool_head_id' => ['required'],
        'empid' => ['required'],
    ];

    protected $update_messages = [
        'box_tool_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];

    protected $posting_rules = [
        'box_tool_head_id' => ['required'],
        'empid' => ['required'],
        //g1
        'G1Q1' => ['required', 'numeric', 'between:1,2'],
        'G1Q2' => ['required', 'numeric', 'between:1,2'],
        'G1Q3' => ['required', 'numeric', 'between:1,2'],
        'G1Q3P2' => ['required'],
        'G1Q4' => ['required', 'numeric', 'between:1,2'],
        'G1Q5' => ['required', 'numeric', 'between:1,2'],
        'G1Q6' => ['required', 'numeric', 'between:1,2'],
        'G1Q6P2' => ['required'],
        'G1Q7' => ['required', 'numeric', 'between:1,2'],
        'G1Q8' => ['required', 'numeric', 'between:1,2'],
        'G1Q8P2' => ['required'],
        'G1Q9' => ['required', 'numeric', 'between:1,2'],
        'G1Q10' => ['required', 'numeric', 'between:1,2'],
        //g2
        'G2Q1' => ['required', 'numeric', 'between:1,2'],
        'G2Q2' => ['required', 'numeric', 'between:1,2'],
        'G2Q3' => ['required', 'numeric', 'between:1,2'],
        'G2Q4' => ['required', 'numeric', 'between:1,2'],
        'G2Q5' => ['required', 'numeric', 'between:1,2'],
        'G2Q6' => ['required', 'numeric', 'between:1,2'],
        'G2Q7' => ['required', 'numeric', 'between:1,2'],
        'G2Q8' => ['required', 'numeric', 'between:1,2'],
        'G2Q9' => ['required', 'numeric', 'between:1,2'],
        'G2Q10' => ['required', 'numeric', 'between:1,2'],
    ];

    protected $data_to_update = [
        //g1
        'G1Q1',
        'G1Q2',
        'G1Q3',
        'G1Q3P2',
        'G1Q4',
        'G1Q5',
        'G1Q6',
        'G1Q6P2',
        'G1Q7',
        'G1Q8',
        'G1Q8P2',
        'G1Q9',
        'G1Q10',
        //g2
        'G2Q1',
        'G2Q2',
        'G2Q3',
        'G2Q4',
        'G2Q5',
        'G2Q6',
        'G2Q7',
        'G2Q8',
        'G2Q9',
        'G2Q10',
    ];

    protected $posting_messages = [
        'between' => 'Please complete the assessment',
        'required' => 'Please complete the assessment',
        'box_tool_head_id.required' => 'This assessment does not exist!',
        'empid.required' => 'You are not authorized to do this!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $data = BoxToolHead::select(
            DB::raw("STUFF((SELECT ', ' + RTRIM(tEmployee.Fname) + ' '+ RTRIM(tEmployee.Lname) FROM tBoxToolEval left join tEmployee on tEmployee.EmpID = tBoxToolEval.empid  where tBoxToolEval.box_tool_head_id = tBoxToolHead.id and tBoxToolEval.posted = 0 FOR XML PATH('') ), 1, 2, '') AS not_posted"),
            'tEmployee.wname as evaluee_name',
            'tEmployee.positn',
            'tBoxToolHead.status',
            'tBoxToolHead.evaluee',
            'tBoxToolHead.year',
            'tBoxToolHead.id',
            'tBoxToolHead.period',
            'tBoxToolHead.evaluee',
        )
            ->join('tEmployee', 'tEmployee.empid', '=', 'tBoxToolHead.evaluee')
            ->groupBy(
                'tEmployee.wname',
                'tEmployee.positn',
                'tBoxToolHead.id',
                'tBoxToolHead.status',
                'tBoxToolHead.evaluee',
                'tBoxToolHead.year',
                'tBoxToolHead.period',
                'tBoxToolHead.created_at',
            )
            ->where('tBoxToolHead.year', '=', $year)
            ->orderBy('tBoxToolHead.created_at', 'desc')
            ->get();

        return response()->json($data, 200);
    }

    public function showForEvaluation($evaluator)
    {
        $data = BoxToolHead::select('tEmployee.wname as evaluee_name', 'tBoxToolHead.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tBoxToolHead.evaluee')
            ->where('tBoxToolHead.evaluator', '=', $evaluator)
            ->where('tBoxToolHead.posted', '!=', 1)
            ->get();

        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'year' => $request->year,
            'period' => $request->period,
            'evaluator' => $request->evaluator,
            'evaluee' => $request->evaluee,
        ];

        $is_existing = $this->checkForDuplicate($data);

        if ($is_existing) {
            return response()->json(['message' => 'Evaluation for this period was already set.'], 400);
        }

        try {
            $head = BoxToolHead::create($request->all() + ['created_at' => date('Y-m-d H:i:s')]);

            foreach ($request->evaluators as $value) {
                $req = [
                    'box_tool_head_id' => $head->id,
                    'empid' => $value['EmpID'],
                    'created_by' => $request->created_by,
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                BoxToolBody::create($req);
            }

            return response()->json(['message' => '9 Box Tool Evaluation has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function checkForDuplicate(object $data)
    {
        $is_existing = BoxToolHead::where('evaluee', '=', $data->evaluee)
            ->where('evaluator', '=', $data->evaluator)
            ->where('year', '=', $data->year)
            ->where('period', '=', $data->period)
            ->get();

        return count($is_existing) > 0 ? true : false;
    }

    public function show(string $headid, string $empid)
    {
        $head = BoxToolBody::select('tEmployee.wname as evaluee_name', 'tBoxToolEval.*')
            ->join('tEmployee', 'tEmployee.empid', '=', 'tBoxToolEval.empid')
            ->where('tBoxToolEval.box_tool_head_id', '=', $headid)
            ->where('tBoxToolEval.empid', '=', $empid)
            ->where('tBoxToolEval.posted', '=', 0)
            ->first();

        $manager = BoxToolHead::select('tEmployee.fname as name', 'period', 'year', 'evaluee')
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tBoxToolHead.evaluee')
            ->where('tBoxToolHead.id', '=', $headid)
            ->first();

        if (!empty($head)) {
            $head->evaluee_id = $manager->evaluee;
            $head->evaluee_name = ucwords(strtolower($head->evaluee_name));
            $head->evaluator = ucwords(strtolower($manager->name));
            $head->period = $manager->period;
            $head->year = $manager->year;

            return response()->json($head);
        }

        return response()->json(['message' => "You're not Suposed to be here."], 400);
    }

    public function update(Request $request, string $headid)
    {

        if ($request->is_posting == true) {
            $validator = Validator::make($request->all(), $this->posting_rules, $this->posting_messages);
        } else {
            $validator = Validator::make($request->all(), $this->update_rules, $this->update_messages);
        }

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $posted = $request->is_posting == true ? 1 : 0;

        try {
            BoxToolBody::where('box_tool_head_id', '=', $headid)
                ->where('empid', '=', $request->empid)
                ->update($request->only($this->data_to_update) + ['posted' => $posted, 'updated_at' => date('Y-m-d H:i:s')]);

            if ($request->is_posting == true) {
                $assessment_head = BoxToolHead::find($headid);
                if (!empty($assessment_head)) {
                    $check_if_posted = BoxToolBody::where('box_tool_head_id', '=', $headid)
                        ->where('posted', '=', 0)
                        ->get();

                    if (count($check_if_posted) == 0) {
                        $assessment_head->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);

                        $hr_personnel = PersonToNotify::where('feature', '=', 7)->first();

                        Notification::create([
                            'EmpID' => $hr_personnel?->empid ? $hr_personnel->empid : 350,
                            'transaction_id' => $headid,
                            'transaction_type' => '10',
                            'remarks' => '9 Box Tool Evaluation Posted!',
                            'status' => 0,
                        ]);
                    }
                }
            }

            return response()->json(['message' => 'Evaluation scores has been successfully saved'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function showToBeEvaluated(string $headid)
    {
        $data = BoxToolBody::select(
            'tEmployee.wname',
            'tEmployee.positn as position',
            'tEmployee.division',
            'tBoxToolEval.posted',
            'tBoxToolEval.box_tool_head_id',
            'tBoxToolEval.empid',
            'tBoxToolEval.id',
        )
            ->join('tEmployee', 'tEmployee.EmpID', '=', 'tBoxToolEval.empid')
            ->where('box_tool_head_id', '=', $headid)
            ->get();

        return response()->json($data, 200);
    }

    public function printIndividualResult(string $id)
    {
        return $this->streamIndividualResultPdf($id);
    }

    public function printIndividualResultPost(Request $request)
    {
        return $this->streamIndividualResultPdf($request->input('id'));
    }

    public function printBlankForm(string $UserID)
    {
        return $this->streamBlankFormPdf($UserID);
    }

    public function printBlankFormPost(Request $request)
    {
        return $this->streamBlankFormPdf($request->input('UserID', $request->input('userId')));
    }

    public function printOverAllResult(string $id)
    {
        return $this->streamOverallResultPdf($id);
    }

    public function printOverAllResultPost(Request $request)
    {
        return $this->streamOverallResultPdf($request->input('id', $request->input('headid')));
    }

    public function postAssessment(string $id, string $continueAction)
    {
        $assessment = BoxToolHead::find($id);

        if (empty($assessment)) {
            return response()->json(['message' => 'Assessment not found.'], 400);
        }

        try {
            if (!empty($assessment)) {
                $check_if_posted = BoxToolBody::where('box_tool_head_id', '=', $id)
                    ->where('posted', '=', 0)
                    ->get();

                if (count($check_if_posted) > 0 && $continueAction == 'no') {
                    return response()->json(['message' => 'Evaluations are not yet posted.', 'status' => 1], 400);
                } else {
                    $assessment->update(['status' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                    BoxToolBody::where('box_tool_head_id', '=', $id)
                        ->update(['posted' => 1] + ['updated_at' => date('Y-m-d H:i:s')]);
                }
            }
            return response()->json(['message' => 'Evaluation scores has been successfully posted', 'status' => 0], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function streamIndividualResultPdf(string|int|null $id)
    {
        $printData = app(BoxToolPrintService::class)->getIndividualPrintData($id);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('9BoxTools.print_9_box_tool_indiv', ['head' => $printData['head']])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
    }

    private function streamBlankFormPdf(string|int|null $userId)
    {
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => '9 Box Tools Printing of Blank Form',
            'UserID' => $userId,
        ];

        app(TransactionHistoryService::class)->record($history_data);

        $pdf = Pdf::loadView('9BoxTools.print_9_box_tool_blank', [])->setPaper('legal', 'portrait');

        return $pdf->stream('9BoxTools_evaluation_blank_form.pdf');
    }

    private function streamOverallResultPdf(string|int|null $id)
    {
        $printData = app(BoxToolPrintService::class)->getOverallPrintData($id);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView('9BoxTools.print_9_box_tool_all', ['data' => $printData['data']])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
    }
}
