<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Employee\EmployeeInformation;
use App\Services\Common\EmployeeLookupService;
use App\Services\Tasks\EvaluatorCopyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class EvalMonitoringCtrl extends Controller
{
    public function index($year)
    {
        // $data = EvaluatorHead::selectRaw(
        //     "tEvaluatorhead.*, COALESCE(tEvaluatorhead.Forwardto,0) as Forwardto, CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname, tEmployee.Division, RTRIM(tEmployee.Positn) as Positn, RTRIM(tEmployee.Department) as Department , RTRIM(tEmployee.PayFreq) as PayFreq , RTRIM(tEvaluatorhead.Type) as Type , DATENAME(MONTH, CAST(RTRIM(tEvaluatorhead.StartPeriod) + '-01' AS DATE)) + ' ' + LEFT(RTRIM(tEvaluatorhead.StartPeriod), 4) + ' - ' + DATENAME(MONTH, CAST(RTRIM(tEvaluatorhead.EndPeriod) + '-01' AS DATE)) + ' ' + LEFT(RTRIM(tEvaluatorhead.EndPeriod), 4) AS EvaluationPeriod,  RTRIM(tEvaluatorhead.Final) as status , tEmployee.EmpID , tEmployee.erem , tEvaluatorhead.ApprLevel , tEvaluatorhead.ProfAttrib"
        // )
        //     ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tEvaluatorhead.EmpID')
        //     ->whereRaw('LEFT(tEvaluatorhead.Startperiod,4) = ?', [$year])
        //     ->orderBy('tEvaluatorhead.Startperiod', 'desc')
        //     ->orderBy('tEmployee.Division', 'asc')
        //     ->orderBy('tEmployee.Department', 'asc')
        //     ->orderBy('tEmployee.Wname', 'asc')
        //     ->get();

        $data = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                'eh.StartPeriod',
                'eh.EndPeriod',
                'eh.ApprLevel',
                'eh.ProfAttrib',

                DB::raw('COALESCE(eh.Forwardto, 0) as Forwardto'),
                DB::raw('RTRIM(eh.Type) as Type'),
                DB::raw('RTRIM(eh.Final) as status'),

                'te.Division',
                DB::raw('RTRIM(te.Positn) as Positn'),
                DB::raw('RTRIM(te.Department) as Department'),
                DB::raw('RTRIM(te.PayFreq) as PayFreq'),
                'te.EmpID as EmployeeEmpID',
                'te.erem',

                'lp.PosID',

                DB::raw("
            CONCAT(
                RTRIM(te.Lname),
                ', ',
                RTRIM(te.Fname),
                CASE
                    WHEN RTRIM(ISNULL(te.Mname, '')) = '' THEN ''
                    ELSE ' ' + LEFT(RTRIM(te.Mname), 1) + '.'
                END
            ) as Wname
        "),

                DB::raw("
            DATENAME(MONTH, CAST(RTRIM(eh.StartPeriod) + '-01' AS DATE))
            + ' ' + LEFT(RTRIM(eh.StartPeriod), 4)
            + ' - ' +
            DATENAME(MONTH, CAST(RTRIM(eh.EndPeriod) + '-01' AS DATE))
            + ' ' + LEFT(RTRIM(eh.EndPeriod), 4)
            AS EvaluationPeriod
        "),
            ])

            ->leftJoin('tEmployee as te', 'te.EmpID', '=', 'eh.EmpID')
            ->leftJoin(
                'lbPositn as lp',
                DB::raw('RTRIM(lp.Positn)'),
                '=',
                DB::raw('RTRIM(te.Positn)')
            )

            ->where('eh.StartPeriod', '>=', $year . '-01')
            ->where('eh.StartPeriod', '<=', $year . '-12')

            ->orderBy('eh.StartPeriod', 'desc')
            ->orderBy('te.Division', 'asc')
            ->orderBy('te.Department', 'asc')
            ->orderBy('Wname', 'asc')

            ->get();

        $data->each(function ($item) {
            $EmpDetails = app(EmployeeLookupService::class)->getEmployeeDetails($item->Forwardto);
            $item->forwarded_to = $item->Forwardto == 0 ? '' : trim($EmpDetails?->Wname);
        });

        return response()->json($data);
    }

    public function getEvaluationHistory($empid)
    {
        $evaluations = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                DB::raw("RTRIM(eh.Position) as Position"),
                DB::raw("RTRIM(eh.Type) as Type"),
                'eh.Startperiod',
                'eh.Endperiod',
                'eh.Firstevaluate',
                'eh.Secondevaluate',
                'eh.Thirdevaluate',
                'eh.Posted',
                'eh.postdate',
                'eh.forwardto',
                DB::raw("RTRIM(ISNULL(te.Wname, '')) as Wname"),
                DB::raw("RTRIM(ISNULL(te.Positn, eh.Position)) as CurrentPosition"),
                DB::raw("RTRIM(ISNULL(te.Department, '')) as Department"),
                DB::raw("RTRIM(ISNULL(te.Division, '')) as Branch"),
                DB::raw("RTRIM(ISNULL(firstEvaluator.Wname, '')) as FirstEvaluator"),
                DB::raw("RTRIM(ISNULL(secondEvaluator.Wname, '')) as SecondEvaluator"),
                DB::raw("RTRIM(ISNULL(thirdEvaluator.Wname, '')) as ThirdEvaluator"),
                DB::raw("RTRIM(ISNULL(forwardEvaluator.Wname, '')) as Evaluator"),
                DB::raw("
                    CASE
                        WHEN ISNULL(te.erem, '') = 'Inactive' AND ISNULL(eh.ApprLevel, 0) <> 3 THEN 'CANCELLED'
                        WHEN eh.Final = 1 THEN 'DONE'
                        ELSE 'PENDING'
                    END AS Status
                "),
            ])
            ->leftJoin('tEmployee as te', 'te.EmpID', '=', 'eh.EmpID')
            ->leftJoin('tEmployee as firstEvaluator', 'firstEvaluator.EmpID', '=', 'eh.Firstevaluate')
            ->leftJoin('tEmployee as secondEvaluator', 'secondEvaluator.EmpID', '=', 'eh.Secondevaluate')
            ->leftJoin('tEmployee as thirdEvaluator', 'thirdEvaluator.EmpID', '=', 'eh.Thirdevaluate')
            ->leftJoin('tEmployee as forwardEvaluator', 'forwardEvaluator.EmpID', '=', 'eh.forwardto')
            ->where('eh.EmpID', $empid)
            ->orderByDesc('eh.postdate')
            ->orderByDesc('eh.Startperiod')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $evaluations,
        ]);
    }

    public function recopySingle(Request $request, EvaluatorCopyService $copyService)
    {
        $validated = $request->validate([
            'empid' => ['required', 'integer'],
            'prevtype' => ['required', 'string'],
            'prevto' => ['required', 'string'],
            'prevfrom' => ['required', 'string'],
            'etype' => ['required', 'string'],
            'to' => ['required', 'string'],
            'from' => ['required', 'string'],
            'post' => ['required', 'date'],
            'effectivity' => ['required', 'date'],
            'first' => ['required', 'integer'],
            'second' => ['required', 'integer'],
            'third' => ['required', 'integer'],
        ]);

        try {
            $copyService->copySingle($validated);

            return response()->json(['success' => true]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'message' => $error->getMessage(),
            ], 422);
        }
    }

    public function createSingle(Request $request, EvaluatorCopyService $copyService)
    {
        $validated = $request->validate([
            'empid' => ['required', 'integer'],
            'etype' => ['required', 'string'],
            'to' => ['required', 'string'],
            'from' => ['required', 'string'],
            'post' => ['required', 'date'],
            'effectivity' => ['required', 'date'],
            'first' => ['required', 'integer'],
            'second' => ['required', 'integer'],
            'third' => ['required', 'integer'],
        ]);

        try {
            $copyService->createSingle($validated);

            return response()->json(['success' => true]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'message' => $error->getMessage(),
            ], 422);
        }
    }

    public function getRecopyEmployees(Request $request)
    {
        $validated = $request->validate([
            'branch' => ['required', 'string'],
            'department' => ['required', 'string'],
            'prevtype' => ['nullable', 'string'],
            'prevto' => ['nullable', 'string'],
            'prevfrom' => ['nullable', 'string'],
        ]);

        $branch = trim($validated['branch']);
        $department = trim($validated['department']);
        $hasSourceFilters = !empty($validated['prevtype']) && !empty($validated['prevto']) && !empty($validated['prevfrom']);
        $startPeriod = $hasSourceFilters ? trim($validated['prevfrom']) : null;
        $endPeriod = $hasSourceFilters ? trim($validated['prevto']) : null;
        $evaluationType = $hasSourceFilters ? trim($validated['prevtype']) : null;

        $employees = EmployeeInformation::query()
            ->from('tEmployee as e')
            ->select([
                'e.EmpID',
                DB::raw("RTRIM(e.Wname) as Wname"),
                DB::raw("RTRIM(e.Positn) as Position"),
                DB::raw("RTRIM(e.Division) as Branch"),
                DB::raw("RTRIM(e.Department) as Department"),
                DB::raw("CAST(NULL AS varchar(50)) as SourceEvaluationType"),
                DB::raw("CAST(NULL AS varchar(20)) as SourceStartPeriod"),
                DB::raw("CAST(NULL AS varchar(20)) as SourceEndPeriod"),
            ])
            ->whereRaw('LTRIM(RTRIM(e.Division)) = ?', [$branch])
            ->whereRaw('LTRIM(RTRIM(e.Department)) = ?', [$department])
            ->whereRaw("LOWER(LTRIM(RTRIM(ISNULL(e.erem, '')))) = 'active'")
            ->whereExists(function ($query) use ($hasSourceFilters, $evaluationType, $startPeriod, $endPeriod) {
                $query->select(DB::raw(1))
                    ->from('tEvaluatorhead as eh')
                    ->whereColumn('eh.EmpID', 'e.EmpID');

                if ($hasSourceFilters) {
                    $query
                        ->whereRaw(
                            "LOWER(REPLACE(LTRIM(RTRIM(eh.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                            [$evaluationType]
                        )
                        ->where(function ($periodQuery) use ($startPeriod, $endPeriod) {
                            $periodQuery
                                ->where(function ($query) use ($startPeriod, $endPeriod) {
                                    $query
                                        ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                                        ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod]);
                                })
                                ->orWhere(function ($query) use ($startPeriod, $endPeriod) {
                                    $query
                                        ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$endPeriod])
                                        ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$startPeriod]);
                                });
                        });
                }
            });

        $employees = $employees
            ->groupBy([
                'e.EmpID',
                'e.Wname',
                'e.Positn',
                'e.Division',
                'e.Department',
            ])
            ->orderByRaw('RTRIM(e.Wname) ASC')
            ->get();

        $diagnostics = [
            'active_employee_count_for_branch_department' => EmployeeInformation::query()
                ->from('tEmployee as e')
                ->whereRaw('LTRIM(RTRIM(e.Division)) = ?', [$branch])
                ->whereRaw('LTRIM(RTRIM(e.Department)) = ?', [$department])
                ->whereRaw("LOWER(LTRIM(RTRIM(ISNULL(e.erem, '')))) = 'active'")
                ->count(),
            'source_evaluation_count' => $hasSourceFilters
                ? EvaluatorHead::query()
                    ->from('tEvaluatorhead as eh')
                    ->whereRaw(
                        "LOWER(REPLACE(LTRIM(RTRIM(eh.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                        [$evaluationType]
                    )
                    ->where(function ($periodQuery) use ($startPeriod, $endPeriod) {
                        $periodQuery
                            ->where(function ($query) use ($startPeriod, $endPeriod) {
                                $query
                                    ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                                    ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod]);
                            })
                            ->orWhere(function ($query) use ($startPeriod, $endPeriod) {
                                $query
                                    ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$endPeriod])
                                    ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$startPeriod]);
                            });
                    })
                    ->count()
                : null,
            'employees_with_evaluator_head_count' => EmployeeInformation::query()
                ->from('tEmployee as e')
                ->whereRaw('LTRIM(RTRIM(e.Division)) = ?', [$branch])
                ->whereRaw('LTRIM(RTRIM(e.Department)) = ?', [$department])
                ->whereRaw("LOWER(LTRIM(RTRIM(ISNULL(e.erem, '')))) = 'active'")
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                        ->from('tEvaluatorhead as eh')
                        ->whereColumn('eh.EmpID', 'e.EmpID');
                })
                ->count(),
            'employees_with_selected_source_evaluation_count' => $hasSourceFilters
                ? EmployeeInformation::query()
                    ->from('tEmployee as e')
                    ->whereRaw('LTRIM(RTRIM(e.Division)) = ?', [$branch])
                    ->whereRaw('LTRIM(RTRIM(e.Department)) = ?', [$department])
                    ->whereRaw("LOWER(LTRIM(RTRIM(ISNULL(e.erem, '')))) = 'active'")
                    ->whereExists(function ($query) use ($evaluationType, $startPeriod, $endPeriod) {
                        $query->select(DB::raw(1))
                            ->from('tEvaluatorhead as eh')
                            ->whereColumn('eh.EmpID', 'e.EmpID')
                            ->whereRaw(
                                "LOWER(REPLACE(LTRIM(RTRIM(eh.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                                [$evaluationType]
                            )
                            ->where(function ($periodQuery) use ($startPeriod, $endPeriod) {
                                $periodQuery
                                    ->where(function ($query) use ($startPeriod, $endPeriod) {
                                        $query
                                            ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                                            ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod]);
                                    })
                                    ->orWhere(function ($query) use ($startPeriod, $endPeriod) {
                                        $query
                                            ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$endPeriod])
                                            ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$startPeriod]);
                                    });
                            });
                    })
                    ->count()
                : null,
            'matched_employee_count' => $employees->count(),
        ];

        return response()->json([
            'data' => $employees,
            'filters' => [
                'branch' => $branch,
                'department' => $department,
                'prevtype' => $validated['prevtype'] ?? null,
                'prevto' => $validated['prevto'] ?? null,
                'prevfrom' => $validated['prevfrom'] ?? null,
            ],
            'diagnostics' => $diagnostics,
        ]);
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

    public function printEvaluationForm($head_id)
    {
        $payload = $this->buildPrintPayload($head_id);

        if (isset($payload['status'])) {
            return response()->json(['message' => $payload['message']], $payload['status']);
        }

        $pdf = Pdf::loadView('EmployeeEvaluation.print_evaluation_form', $payload)
            ->setPaper('letter', 'portrait');

        return $pdf->stream($payload['filename']);
    }

    private function buildPrintPayload(int|string $headId): array
    {
        $head = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                'eh.StartPeriod',
                'eh.EndPeriod',
                'eh.ProfAttrib',
                'eh.WorkAttrib',
                'eh.PerAttrib',
                'eh.Firstevaluate',
                'eh.Firstevaluatedate',
                'eh.Secondevaluate',
                'eh.Secondevaluatedate',
                'eh.Thirdevaluate',
                'eh.Thirdevaluatedate',
                DB::raw('RTRIM(eh.Type) as EvaluationType'),

                DB::raw('RTRIM(te.Wname) as EmployeeName'),
                DB::raw('RTRIM(te.Division) as Division'),
                DB::raw('RTRIM(te.Department) as Department'),
                DB::raw('RTRIM(te.Positn) as Position'),
                'te.dHired',
                'te.YearsinService',

                DB::raw("RTRIM(ISNULL(lb.Company, '')) as Company"),
                DB::raw("RTRIM(ISNULL(lb.BrLoc, te.Division)) as Branch"),
                DB::raw("RTRIM(ISNULL(lb.logo_img, '')) as BranchLogo"),
            ])
            ->leftJoin('tEmployee as te', 'te.EmpID', '=', 'eh.EmpID')
            ->leftJoin('lbBranch as lb', 'lb.BrLoc', '=', 'te.Division')
            ->where('eh.HeadID', '=', $headId)
            ->first();

        if (!$head) {
            return $this->errorPayload('Evaluation record not found.', 404);
        }

        $bodyRows = EvaluatorBody::query()
            ->select([
                'uid',
                'headuid',
                'head',
                'code',
                DB::raw("RTRIM(ISNULL(sub, '')) as sub"),
                DB::raw("RTRIM(ISNULL(attribute, '')) as attribute"),
                'punctual',
                'accuracy',
                'ordinal',
                'evaluatorremarks',
                'na',
            ])
            ->where('headuid', '=', $head->HeadID)
            ->orderBy('code', 'asc')
            ->orderByRaw('CASE WHEN head = 0 THEN uid ELSE head END ASC')
            ->orderBy('ordinal', 'asc')
            ->orderBy('uid', 'asc')
            ->get();

        $professionalSkillRows = EvaluatorBody::query()
            ->from('tEvaluatorbody as parent')
            ->select([
                'parent.uid as parent_uid',
                'parent.headuid as parent_headuid',
                'parent.head as parent_head',
                'parent.code as parent_code',
                DB::raw("RTRIM(ISNULL(parent.sub, '')) as parent_sub"),
                DB::raw("RTRIM(ISNULL(parent.attribute, '')) as parent_attribute"),
                'parent.punctual as parent_punctual',
                'parent.accuracy as parent_accuracy',
                'parent.ordinal as parent_ordinal',
                'parent.evaluatorremarks as parent_evaluatorremarks',
                'parent.na as parent_na',

                'child.uid as child_uid',
                'child.headuid as child_headuid',
                'child.head as child_head',
                'child.code as child_code',
                DB::raw("RTRIM(ISNULL(child.sub, '')) as child_sub"),
                DB::raw("RTRIM(ISNULL(child.attribute, '')) as child_attribute"),
                'child.punctual as child_punctual',
                'child.accuracy as child_accuracy',
                'child.ordinal as child_ordinal',
                'child.evaluatorremarks as child_evaluatorremarks',
                'child.na as child_na',
            ])
            ->leftJoin('tEvaluatorbody as child', function ($join) {
                $join->on('child.head', '=', 'parent.uid')
                    ->where('child.code', '=', 0);
            })
            ->where('parent.headuid', '=', $head->HeadID)
            ->where('parent.code', '=', 1)
            ->orderBy('parent.ordinal', 'asc')
            ->orderBy('parent.uid', 'asc')
            ->orderBy('child.ordinal', 'asc')
            ->orderBy('child.uid', 'asc')
            ->get();

        $remarks = DB::table('tEvaluatorremarks')
            ->where('headuid', '=', $head->HeadID)
            ->first();

        $evaluators = $this->buildEvaluators($head, $remarks);

        $summary = $this->buildSummaryRatings($head);

        return [
            'head' => [
                'id' => (int) $head->HeadID,
                'employee_name' => $this->clean($head->EmployeeName),
                'branch' => $this->clean($head->Branch ?: $head->Division),
                'department' => $this->clean($head->Department),
                'position' => $this->clean($head->Position),
                'period_covered' => $this->formatPeriodCovered($head->StartPeriod, $head->EndPeriod),
                'evaluation_type' => $this->clean($head->EvaluationType),
                'years_in_service' => $this->formatYearsInService($head->dHired, $head->YearsinService),
                'company' => $this->clean($head->Company),
            ],
            'logoPath' => $this->resolveLogoPath($head->Company, $head->BranchLogo),
            'professionalSkills' => $this->buildProfessionalSkills($professionalSkillRows),
            'workAttributes' => $this->buildAttributeRows($bodyRows, 2),
            'personalAttributes' => $this->buildAttributeRows($bodyRows, 3),
            'evaluators' => $evaluators,
            'commentEvaluators' => array_values(array_filter(
                $evaluators,
                fn(array $evaluator) => $evaluator['show_comments']
            )),
            'signatureEvaluators' => array_values(array_filter(
                $evaluators,
                fn(array $evaluator) => $evaluator['show_signature']
            )),
            'remarks' => [
                'employee_comments' => $this->clean($remarks?->comments ?? null),
                'other_areas_to_explore' => $this->clean($remarks?->suggestion ?? null),
                'transfer' => $this->clean($remarks?->transfer ?? null),
                'employment_status' => $this->clean($remarks?->status ?? null),
                'employment_status_options' => $this->buildEmploymentStatusOptions($remarks?->status ?? null),
                'transfer_options' => $this->buildTransferOptions($remarks?->transfer ?? null),
            ],
            'summary' => $summary,
            'filename' => 'performance_review_' . $head->HeadID . '.pdf',
            'runDate' => now()->format('j-F Y h:i a'),
        ];
    }

    private function buildProfessionalSkills($rows): array
    {
        return $rows
            ->groupBy(fn($row) => (int) ($row->parent_uid ?? 0))
            ->map(function ($parentRows) {
                $parent = $parentRows->first();

                $parentItem = [
                    'sub' => $this->clean($parent->parent_sub),
                    'attribute' => $this->clean($parent->parent_attribute),
                    'punctual' => (int) ($parent->parent_punctual ?? 0),
                    'accuracy' => (int) ($parent->parent_accuracy ?? 0),
                    'na' => (int) ($parent->parent_na ?? 0) === 1,
                    'evaluatorremarks' => $this->clean($parent->parent_evaluatorremarks),
                    'is_parent' => true,
                ];

                $children = collect();

                foreach ($parentRows as $row) {
                    if (empty($row->child_uid)) {
                        continue;
                    }

                    $children->push([
                        'sub' => $this->clean($row->child_sub),
                        'attribute' => $this->clean($row->child_attribute),
                        'punctual' => (int) ($row->child_punctual ?? 0),
                        'accuracy' => (int) ($row->child_accuracy ?? 0),
                        'na' => (int) ($row->child_na ?? 0) === 1,
                        'evaluatorremarks' => $this->clean($row->child_evaluatorremarks),
                        'is_parent' => false,
                    ]);
                }

                return [
                    'title' => $this->clean($parent->parent_attribute),
                    'ordinal' => (int) ($parent->parent_ordinal ?? 0),
                    'parent' => $parentItem,
                    'children' => $children,
                    'items' => collect([$parentItem])->merge($children)->all(),
                ];
            })
            ->values()
            ->all();
    }
    private function buildAttributeRows($rows, int $code): array
    {
        return $rows
            ->filter(fn($row) => (int) $row->code === $code)
            ->sortBy([
                ['ordinal', 'asc'],
                ['uid', 'asc'],
            ])
            ->values()
            ->map(fn($row) => [
                'sub' => $this->clean($row->sub),
                'attribute' => $this->clean($row->attribute),
                'accuracy' => (int) ($row->accuracy ?? 0),
            ])
            ->all();
    }

    private function buildEvaluators(object $head, ?object $remarks): array
    {
        $slots = [
            [
                'label' => 'First Evaluator',
                'employee_id' => $head->Firstevaluate,
                'date' => $head->Firstevaluatedate,
                'name_field' => 'firstevaluator',
                'strengths_field' => 'strengths1',
                'weaknesses_field' => 'weaknesses1',
                'recommendation_field' => 'recommendation1',
            ],
            [
                'label' => 'Second Evaluator',
                'employee_id' => $head->Secondevaluate,
                'date' => $head->Secondevaluatedate,
                'name_field' => 'secondevaluator',
                'strengths_field' => 'strengths',
                'weaknesses_field' => 'weaknesses',
                'recommendation_field' => 'recommendation',
            ],
            [
                'label' => 'Third Evaluator',
                'employee_id' => $head->Thirdevaluate,
                'date' => $head->Thirdevaluatedate,
                'name_field' => 'thirdevaluator',
                'strengths_field' => 'mstrength',
                'weaknesses_field' => 'mweaknesses',
                'recommendation_field' => 'mrecommendation',
            ],
        ];

        $employeeIds = collect($slots)
            ->pluck('employee_id')
            ->filter(fn($id) => filled($id) && (int) $id > 0)
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $employees = $employeeIds === []
            ? collect()
            : EmployeeInformation::query()
            ->select(
                'EmpID',
                DB::raw("RTRIM(Wname) as Wname"),
                DB::raw("RTRIM(Positn) as Positn")
            )
            ->whereIn('EmpID', $employeeIds)
            ->get()
            ->keyBy(fn($employee) => (int) $employee->EmpID);

        return collect($slots)->map(function (array $slot) use ($employees, $remarks) {
            $employeeId = filled($slot['employee_id']) ? (int) $slot['employee_id'] : 0;
            $employee = $employeeId > 0 ? $employees->get($employeeId) : null;

            $name = $this->clean($employee?->Wname ?? ($remarks?->{$slot['name_field']} ?? null));
            $position = $this->clean($employee?->Positn ?? null);
            $strengths = $this->clean($remarks?->{$slot['strengths_field']} ?? null);
            $weaknesses = $this->clean($remarks?->{$slot['weaknesses_field']} ?? null);
            $recommendations = $this->clean($remarks?->{$slot['recommendation_field']} ?? null);
            $date = $this->formatSignatureDate($slot['date']);

            return [
                'label' => $slot['label'],
                'name' => $name,
                'position' => $position,
                'date' => $date,
                'strengths' => $strengths,
                'weaknesses' => $weaknesses,
                'recommendations' => $recommendations,
                'show_comments' => filled($name) || filled($strengths) || filled($weaknesses) || filled($recommendations),
                'show_signature' => filled($name) || filled($position) || filled($date),
            ];
        })->all();
    }

    private function buildSummaryRatings(object $head): array
    {
        $professional = (int) ($head->ProfAttrib ?? 0);
        $work = (int) ($head->WorkAttrib ?? 0);
        $personal = (int) ($head->PerAttrib ?? 0);
        $total = $professional + $work + $personal;

        $adjectival = 'BELOW AVERAGE';

        if ($total >= 85) {
            $adjectival = 'VERY SATISFACTORY';
        } elseif ($total >= 75) {
            $adjectival = 'SATISFACTORY';
        } elseif ($total >= 60) {
            $adjectival = 'FAIR';
        }

        return [
            'professional' => $professional,
            'work' => $work,
            'personal' => $personal,
            'total' => $total,
            'adjectival' => $adjectival,
        ];
    }

    private function buildEmploymentStatusOptions(?string $status): array
    {
        $value = strtolower($this->clean($status));

        $options = [
            [
                'label' => 'For Regularization Status',
                'checked' => str_contains($value, 'regularization'),
            ],
            [
                'label' => 'For Continuation of Probationary Status',
                'checked' => str_contains($value, 'continuation of probationary'),
            ],
            [
                'label' => 'For Extension of 3 Months',
                'checked' => str_contains($value, 'extension of 3 month'),
            ],
            [
                'label' => 'End of Contract',
                'checked' => str_contains($value, 'end of contract'),
            ],
            [
                'label' => 'Recommended for the Position',
                'checked' => str_contains($value, 'recommended for the position'),
            ],
        ];

        $hasKnownMatch = collect($options)->contains(fn(array $option) => $option['checked']);

        if (filled($value) && !$hasKnownMatch) {
            $options[] = [
                'label' => $this->clean($status),
                'checked' => true,
            ];
        }

        return $options;
    }

    private function buildTransferOptions(?string $transfer): array
    {
        $value = strtoupper($this->clean($transfer));

        return [
            [
                'label' => 'YES',
                'checked' => $value === 'YES',
            ],
            [
                'label' => 'NO',
                'checked' => $value === 'NO',
            ],
        ];
    }

    private function resolveLogoPath(?string $company, ?string $branchLogo): string
    {
        $branchLogo = $this->clean($branchLogo);

        if (filled($branchLogo) && file_exists(public_path($branchLogo))) {
            return public_path($branchLogo);
        }

        $logos = [
            'VENTURES' => 'batven.png',
            'CREMATORY' => 'ecc_logo.png',
            'MORTUARY' => 'chapels.png',
            'KIA' => 'primelegacy.png',
            'GARDEN PAWS' => 'pawcrem.png',
        ];

        $company = trim((string) $company);
        $logo = $logos[$company] ?? 'eg_logo.png';

        return public_path($logo);
    }

    private function formatPeriodCovered(?string $startPeriod, ?string $endPeriod): string
    {
        try {
            $start = Carbon::createFromFormat('Y-m', trim((string) $startPeriod));
            $end = Carbon::createFromFormat('Y-m', trim((string) $endPeriod));

            return $start->format('F Y') . ' - ' . $end->format('F Y');
        } catch (\Throwable $error) {
            return $this->clean($startPeriod) . ' - ' . $this->clean($endPeriod);
        }
    }

    private function formatYearsInService($dateHired, $storedYears): string
    {
        try {
            if (filled($dateHired)) {
                $years = Carbon::parse($dateHired)->diffInYears(now());

                if ($years <= 0) {
                    return 'LESS THAN 1 YEAR';
                }

                return $years . ' ' . ($years === 1 ? 'YEAR' : 'YEARS');
            }
        } catch (\Throwable $error) {
            //
        }

        if (filled($storedYears) && is_numeric($storedYears)) {
            $years = (int) $storedYears;
            return $years . ' ' . ($years === 1 ? 'YEAR' : 'YEARS');
        }

        return '';
    }

    private function formatSignatureDate($value): string
    {
        if (!filled($value)) {
            return '';
        }

        try {
            return Carbon::parse($value)->format('F d, Y');
        } catch (\Throwable $error) {
            return $this->clean($value);
        }
    }

    private function clean($value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function errorPayload(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
