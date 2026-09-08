<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Employee\EvaluatorBody;
use App\Models\Employee\EvaluatorHead;
use App\Models\Employee\EmployeeInformation;
use App\Models\Tasks\EvaluationDeleteRequest;
use App\Models\Libraries\ExecutivePositions;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\Position;
use App\Models\Other\Menu;
use App\Models\Other\Notification;
use App\Services\Common\EmployeeLookupService;
use App\Services\Common\TransactionHistoryService;
use App\Services\Tasks\EvaluatorCopyService;
use App\Services\Tasks\EvaluationProfessionalSkillDuplicateRemovalService;
use App\Services\Tasks\EvaluationPostingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class EvalMonitoringCtrl extends Controller
{
    private const HISTORY_PROGRAM_NAME = 'PeopleHub Performance Evaluation';
    private const EVALUATION_DELETE_REQUEST_APPROVER = 350;
    private const EVALUATION_DELETE_REQUEST_NOTIFICATION_TYPE = 20;

    public function __construct(
        private EvaluationPostingService $evaluationPostingService,
        private EvaluationProfessionalSkillDuplicateRemovalService $professionalSkillDuplicateRemoval
    ) {
    }

    public function index($year)
    {
        $data = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                'eh.StartPeriod',
                'eh.EndPeriod',
                'eh.ApprLevel',
                'eh.ProfAttrib',
                'eh.Final',
                'eh.Posted',
                'eh.PostDate',
                'eh.Thirdevaluatedate',

                DB::raw('COALESCE(eh.Forwardto, 0) as Forwardto'),
                DB::raw('CAST(COALESCE(eh.is_deleted, 0) AS int) as is_deleted'),
                DB::raw('RTRIM(eh.Type) as Type'),
                DB::raw('RTRIM(eh.Final) as status'),
                DB::raw("
                    CASE
                        WHEN COALESCE(eh.Forwardto, 0) = 0 THEN ''
                        WHEN NULLIF(RTRIM(ISNULL(forwardEvaluator.Wname, '')), '') IS NULL THEN 'N/A'
                        ELSE RTRIM(forwardEvaluator.Wname)
                    END as Evaluator
                "),
                DB::raw("
                    CASE
                        WHEN COALESCE(eh.Forwardto, 0) = 0 THEN ''
                        WHEN NULLIF(RTRIM(ISNULL(forwardEvaluator.Wname, '')), '') IS NULL THEN 'N/A'
                        ELSE RTRIM(forwardEvaluator.Wname)
                    END as forwarded_to
                "),

                'te.Division',
                DB::raw('RTRIM(te.Positn) as Positn'),
                DB::raw('lp.PosID as PosID'),
                DB::raw('lp.PosID as PositionID'),
                DB::raw('RTRIM(te.Department) as Department'),
                DB::raw('RTRIM(te.PayFreq) as PayFreq'),
                'te.EmpID as EmployeeEmpID',
                'te.erem',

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
            ->leftJoin('tEmployee as forwardEvaluator', 'forwardEvaluator.EmpID', '=', 'eh.Forwardto')
            ->leftJoin(
                'lbPositn as lp',
                DB::raw('RTRIM(lp.Positn)'),
                '=',
                DB::raw('RTRIM(te.Positn)')
            )

            ->where('eh.StartPeriod', '>=', $year . '-01')
            ->where('eh.StartPeriod', '<=', $year . '-12')
            ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0])

            ->orderBy('eh.StartPeriod', 'desc')
            ->orderBy('te.Division', 'asc')
            ->orderBy('te.Department', 'asc')
            ->orderBy('Wname', 'asc')

            ->get();

        return response()->json($data);
    }

    public function pendingAssessments($empid)
    {
        $validator = Validator::make(['empid' => $empid], [
            'empid' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid employee ID.',
                'data' => [],
            ], 422);
        }

        $employeeId = (int) $validator->validated()['empid'];

        $data = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                'eh.StartPeriod',
                'eh.EndPeriod',
                'eh.ApprLevel',
                'eh.ProfAttrib',
                'eh.Final',
                'eh.Posted',
                'eh.PostDate',

                DB::raw('COALESCE(eh.Forwardto, 0) as Forwardto'),
                DB::raw('COALESCE(eh.Forwardto, 0) as forwardto'),
                DB::raw('CAST(COALESCE(eh.is_deleted, 0) AS int) as is_deleted'),
                DB::raw('RTRIM(eh.Type) as Type'),
                DB::raw('RTRIM(eh.Final) as status'),
                DB::raw('ISNULL(eh.Posted, 0) as posted'),
                DB::raw('eh.PostDate as postdate'),

                'te.Division',
                DB::raw('RTRIM(ISNULL(eh.Position, te.Positn)) as Position'),
                DB::raw('RTRIM(te.Positn) as Positn'),
                DB::raw('RTRIM(te.Department) as Department'),
                DB::raw('RTRIM(te.PayFreq) as PayFreq'),
                'te.EmpID as EmployeeEmpID',
                'te.erem',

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
            ->whereRaw('ISNULL(eh.Forwardto, 0) = ?', [$employeeId])
            ->whereRaw('ISNULL(eh.Posted, 0) = 1')
            ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0])
            ->whereRaw("(eh.PostDate IS NOT NULL AND LTRIM(RTRIM(CAST(eh.PostDate AS varchar(30)))) <> '')")
            ->orderByDesc('eh.PostDate')
            ->orderByDesc('eh.HeadID')
            ->get();

        if ($data->isEmpty()) {
            return response()->json([
                'message' => 'No pending assessments found.',
                'data' => [],
            ]);
        }

        return response()->json([
            'data' => $data,
        ]);
    }

    public function postDueEvaluations(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer'],
            'today' => ['nullable', 'date'],
        ]);

        $result = $this->evaluationPostingService->postDueEvaluations(
            isset($validated['year']) ? (int) $validated['year'] : null,
            $validated['today'] ?? null
        );

        return response()->json([
            'success' => true,
            'updated' => $result['updated'],
            'head_ids' => $result['head_ids'],
        ]);
    }


    public function postEvaluation(Request $request)
    {
        $validated = $request->validate([
            'HeadID' => ['required', 'integer'],
            'postdate' => ['required', 'date'],
            'UserID' => ['required'],
        ]);

        $head = $this->getEvaluationHeadForHistory($validated['HeadID']);

        if (!$head) {
            return response()->json([
                'success' => false,
                'message' => 'Evaluation record was not found.',
            ], 404);
        }

        $updated = EvaluatorHead::query()
            ->where('HeadID', $validated['HeadID'])
            ->whereRaw('ISNULL(Posted, 0) = 0')
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->whereRaw("(postdate IS NULL OR LTRIM(RTRIM(CAST(postdate AS varchar(30)))) = '')")
            ->update([
                'postdate' => $validated['postdate'],
                'Posted' => 1,
                'lastupdate' => now(),
            ]);

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Evaluation already has a Post Date or is already posted.',
            ], 422);
        }

        $this->recordHistory(
            $validated['UserID'],
            $head->EmpID,
            'Posting of Evaluation of Employee # ' . $head->EmpID
                . ' with ID ' . $head->HeadID
                . ', period cover [' . $this->formatHistoryPeriod($head) . ']'
                . ' and evaluation type [' . $this->clean($head->Type) . ']'
        );

        return response()->json([
            'success' => true,
            'message' => 'Evaluation posted successfully.',
        ]);
    }


    public function reassignEvaluators(Request $request)
    {
        $validated = $request->validate([
            'HeadID' => ['required', 'integer'],
            'first' => ['nullable', 'integer', 'min:0'],
            'second' => ['required', 'integer', 'min:0'],
            'third' => ['required', 'integer', 'min:1'],
            'forwardto' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
            'UserID' => ['required'],
        ]);

        $head = EvaluatorHead::query()
            ->where('HeadID', $validated['HeadID'])
            ->first();

        if (!$head) {
            return response()->json([
                'success' => false,
                'message' => 'Evaluation record was not found.',
            ], 404);
        }

        if ((int) ($head->Final ?? 0) === 1) {
            return response()->json([
                'success' => false,
                'message' => 'Final evaluations can no longer be reassigned.',
            ], 422);
        }

        $firstEvaluator = (int) ($validated['first'] ?? 0);
        $secondEvaluator = (int) $validated['second'];
        $thirdEvaluator = (int) $validated['third'];
        $oldEvaluators = [
            'first' => (int) ($head->Firstevaluate ?? 0),
            'second' => (int) ($head->Secondevaluate ?? 0),
            'third' => (int) ($head->Thirdevaluate ?? 0),
            'forwardto' => (int) ($head->Forwardto ?? 0),
        ];
        $forwardTo = $this->resolveReassignedForwardTo($oldEvaluators, [
            'first' => $firstEvaluator,
            'second' => $secondEvaluator,
            'third' => $thirdEvaluator,
        ], (int) ($validated['forwardto'] ?? 0));

        $lockedSlotMessage = $this->lockedEvaluatorSlotMessage($head, [
            'first' => $firstEvaluator,
            'second' => $secondEvaluator,
            'third' => $thirdEvaluator,
        ]);

        if ($lockedSlotMessage !== null) {
            return response()->json([
                'success' => false,
                'message' => $lockedSlotMessage,
            ], 422);
        }

        if ($forwardTo <= 0 || !in_array($forwardTo, [$firstEvaluator, $secondEvaluator, $thirdEvaluator], true)) {
            $forwardTo = $this->firstAssignedEvaluatorId($firstEvaluator, $secondEvaluator, $thirdEvaluator);
        }

        if ($forwardTo <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Please assign at least one evaluator.',
            ], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {
            EvaluatorHead::query()
                ->where('HeadID', $head->HeadID)
                ->whereRaw("COALESCE(NULLIF(Final, ''), 0) = 0")
                ->update([
                    'Firstevaluate' => $firstEvaluator,
                    'Secondevaluate' => $secondEvaluator,
                    'Thirdevaluate' => $thirdEvaluator,
                    'Forwardto' => $forwardTo,
                    'ApprLevel' => $this->approvalLevelForForwardTo($forwardTo, $firstEvaluator, $secondEvaluator, $thirdEvaluator),
                    'lastupdate' => now(),
                ]);

            $historyHead = $this->getEvaluationHeadForHistory($head->HeadID);
            $newEvaluators = [
                'first' => $firstEvaluator,
                'second' => $secondEvaluator,
                'third' => $thirdEvaluator,
                'forwardto' => $forwardTo,
            ];

            $this->recordHistory(
                $validated['UserID'],
                $head->EmpID,
                'Reassign Evaluators of Employee # ' . $head->EmpID
                    . ' with ID ' . $head->HeadID
                    . ', period cover [' . $this->formatHistoryPeriod($historyHead ?? $head) . ']'
                    . ' and evaluation type [' . $this->clean($historyHead?->Type ?? $head->Type ?? '') . ']'
                    . '. Old [' . $this->formatEvaluatorAssignmentHistory($oldEvaluators) . ']'
                    . '. New [' . $this->formatEvaluatorAssignmentHistory($newEvaluators) . ']'
                    . '. Reason [' . $this->clean($validated['reason']) . ']'
            );

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Evaluators updated successfully.',
                'data' => [
                    'HeadID' => (int) $head->HeadID,
                    'first' => $firstEvaluator,
                    'second' => $secondEvaluator,
                    'third' => $thirdEvaluator,
                    'forwardto' => $forwardTo,
                ],
            ]);
        } catch (\Throwable $error) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json([
                'success' => false,
                'message' => $error->getMessage(),
            ], 400);
        }
    }

    public function extractExcel(Request $request)
    {
        $validated = $request->validate([
            'period_from' => ['required', 'string'],
            'period_to' => ['required', 'string'],
            'branch' => ['nullable', 'string'],
            'evaluation_type' => ['nullable', 'string'],
            'UserID' => ['required'],
        ]);

        $accessLevel = Menu::where('emp_id', $validated['UserID'])
            ->value('access_level');

        if ((int) $accessLevel !== 1) {
            return response()->json([
                'message' => 'Extraction is for HR access only.',
            ], 403);
        }

        $params = [
            $validated['period_from'],
            $validated['period_to'],
        ];

        $branchCondition = '';

        if (!empty($validated['branch'])) {
            $branchCondition = "\n    AND tEmployee.Division = ?";
            $params[] = $validated['branch'];
        }

        $typeCondition = '';

        if (!empty($validated['evaluation_type'])) {
            $typeCondition = "\n    AND LOWER(REPLACE(LTRIM(RTRIM(tEvaluatorhead.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))";
            $params[] = $validated['evaluation_type'];
        }

        $query = "
SELECT
    REPLACE(tEmployee.Wname, ',', ' - ') AS Wname,

    tEvaluatorhead.Position,
    tEmployee.Department,
    tEmployee.Division,
    tEvaluatorhead.Type,
    tEvaluatorhead.Startperiod,
    tEvaluatorhead.Endperiod,

    LTRIM(RTRIM(
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.weaknesses1 AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN ISNULL(NULLIF(CAST(tEvaluatorremarks.weaknesses1 AS VARCHAR(MAX)), ''), '') <> ''
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.weaknesses AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.weaknesses AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN (
                    ISNULL(NULLIF(CAST(tEvaluatorremarks.weaknesses1 AS VARCHAR(MAX)), ''), '') <> ''
                    OR ISNULL(NULLIF(CAST(tEvaluatorremarks.weaknesses AS VARCHAR(MAX)), ''), '') <> ''
                 )
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.mweaknesses AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.mweaknesses AS VARCHAR(MAX)), ',', ' - '), ''), '')
    )) AS Weaknesses,

    LTRIM(RTRIM(
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.strengths1 AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN ISNULL(NULLIF(CAST(tEvaluatorremarks.strengths1 AS VARCHAR(MAX)), ''), '') <> ''
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.strengths AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.strengths AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN (
                    ISNULL(NULLIF(CAST(tEvaluatorremarks.strengths1 AS VARCHAR(MAX)), ''), '') <> ''
                    OR ISNULL(NULLIF(CAST(tEvaluatorremarks.strengths AS VARCHAR(MAX)), ''), '') <> ''
                 )
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.mstrength AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.mstrength AS VARCHAR(MAX)), ',', ' - '), ''), '')
    )) AS Strengths,

    LTRIM(RTRIM(
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.recommendation1 AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN ISNULL(NULLIF(CAST(tEvaluatorremarks.recommendation1 AS VARCHAR(MAX)), ''), '') <> ''
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.recommendation AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.recommendation AS VARCHAR(MAX)), ',', ' - '), ''), '') +
        CASE
            WHEN (
                    ISNULL(NULLIF(CAST(tEvaluatorremarks.recommendation1 AS VARCHAR(MAX)), ''), '') <> ''
                    OR ISNULL(NULLIF(CAST(tEvaluatorremarks.recommendation AS VARCHAR(MAX)), ''), '') <> ''
                 )
                 AND ISNULL(NULLIF(CAST(tEvaluatorremarks.mrecommendation AS VARCHAR(MAX)), ''), '') <> ''
            THEN ' - ' ELSE ''
        END +
        ISNULL(NULLIF(REPLACE(CAST(tEvaluatorremarks.mrecommendation AS VARCHAR(MAX)), ',', ' - '), ''), '')
    )) AS Recommendations,
tEvaluatorhead.ProfAttrib,
tEvaluatorhead.WorkAttrib,
tEvaluatorhead.PerAttrib,
    tEvaluatorhead.TotalRate

FROM tEvaluatorhead
INNER JOIN tEvaluatorremarks
    ON tEvaluatorhead.HeadID = tEvaluatorremarks.headuid
INNER JOIN tEmployee
    ON tEvaluatorhead.EmpID = tEmployee.EmpID

WHERE
    tEvaluatorhead.StartPeriod=? AND tEvaluatorhead.Endperiod = ?
    AND tEmployee.eRem = 'active'
    AND COALESCE(tEvaluatorhead.is_deleted, 0) = 0
    AND tEvaluatorhead.Final = 1{$branchCondition}{$typeCondition}

ORDER BY tEmployee.Division,  tEmployee.Department, tEvaluatorhead.Type,  tEmployee.Lname";

        $data = DB::select($query, $params);

        return response()->json([
            'message' => 'Employee evaluation data extracted successfully.',
            'data' => $data,
        ]);
    }

    public function extractPdf(Request $request)
    {
        $validated = $request->validate([
            'period_from' => ['required', 'string'],
            'period_to' => ['required', 'string'],
            'branch' => ['nullable', 'string'],
            'evaluation_type' => ['nullable', 'string'],
            'UserID' => ['required'],
        ]);

        $accessLevel = Menu::where('emp_id', $validated['UserID'])
            ->value('access_level');

        if ((int) $accessLevel !== 1) {
            return response()->json([
                'message' => 'Printing is for HR access only.',
            ], 403);
        }

        $params = [
            $validated['period_from'],
            $validated['period_to'],
        ];

        $branchCondition = '';

        if (!empty($validated['branch'])) {
            $branchCondition = "\n    AND tEmployee.Division = ?";
            $params[] = $validated['branch'];
        }

        $typeCondition = '';

        if (!empty($validated['evaluation_type'])) {
            $typeCondition = "\n    AND LOWER(REPLACE(LTRIM(RTRIM(tEvaluatorhead.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))";
            $params[] = $validated['evaluation_type'];
        }

        $rows = DB::select("
SELECT
    tEvaluatorhead.HeadID,
    tEvaluatorhead.EmpID,
    tEvaluatorhead.TotalRate,
    tEvaluatorhead.StartPeriod,
    tEvaluatorhead.EndPeriod,
    RTRIM(tEvaluatorhead.Position) AS Position,
    RTRIM(tEvaluatorhead.Type) AS Type,
    RTRIM(tEmployee.Wname) AS Wname,
    RTRIM(tEmployee.Division) AS Division,
    RTRIM(tEmployee.Department) AS Department,
    tEmployee.dHired,
    tEmployee.YearsinService,
    RTRIM(ISNULL(lbBranch.Company, '')) AS Company,
    RTRIM(ISNULL(lbBranch.logo_img, '')) AS BranchLogo,
    CAST(tEvaluatorremarks.recommendation1 AS VARCHAR(MAX)) AS recommendation1,
    CAST(tEvaluatorremarks.recommendation AS VARCHAR(MAX)) AS recommendation,
    CAST(tEvaluatorremarks.mrecommendation AS VARCHAR(MAX)) AS mrecommendation,
    CAST(tEvaluatorremarks.comments AS VARCHAR(MAX)) AS comments
FROM tEvaluatorhead
INNER JOIN tEmployee
    ON tEmployee.EmpID = tEvaluatorhead.EmpID
INNER JOIN tEvaluatorremarks
    ON tEvaluatorhead.EmpID = tEvaluatorremarks.EmpID
    AND tEvaluatorhead.StartPeriod = tEvaluatorremarks.StartPeriod
LEFT JOIN lbBranch
    ON lbBranch.BrLoc = tEmployee.Division
WHERE
    tEvaluatorhead.StartPeriod = ?
    AND tEvaluatorhead.EndPeriod = ?
    AND tEmployee.eRem = 'active'
    AND COALESCE(tEvaluatorhead.is_deleted, 0) = 0
    AND tEvaluatorhead.Final = 1{$branchCondition}{$typeCondition}
ORDER BY tEmployee.Wname", $params);

        $totalRatings = 0;
        $ratedCount = 0;
        $reportRows = [];

        foreach ($rows as $row) {
            $totalRate = (float) ($row->TotalRate ?? 0);
            $roundedTotalRate = round($totalRate);
            $rating = $this->buildExtractPdfRating($roundedTotalRate);
            $totalRatings += $roundedTotalRate;
            $ratedCount++;

            $reportRows[] = [
                'name' => $this->clean($row->Wname),
                'position' => $this->clean($row->Position),
                'years_in_position' => $this->formatYearsInCurrentPosition($row->dHired, $row->YearsinService, $row->EndPeriod),
                'total_rate' => $roundedTotalRate,
                'rating' => $rating,
                'recommendation1' => $this->clean($row->recommendation1),
                'recommendation' => $this->clean($row->recommendation),
                'mrecommendation' => $this->clean($row->mrecommendation),
                'comments' => $this->clean($row->comments),
            ];
        }

        $grandTotal = $ratedCount > 0 ? round($totalRatings / $ratedCount) : 0;
        $grandRating = $this->buildExtractPdfRating($grandTotal);
        $branch = $this->clean($validated['branch'] ?? '') ?: ($this->clean($rows[0]->Division ?? '') ?: 'All Branches');
        $company = $this->clean($rows[0]->Company ?? '');
        $approvedBy = app(EmployeeLookupService::class)->getCompanyApprover($company);
        $logoPath = $this->resolveLogoPath($company, $rows[0]->BranchLogo ?? null);
        $period = $this->formatPeriodCovered($validated['period_from'], $validated['period_to']);
        $runDate = now()->format('j-F Y h:i a');
        $preparedBy = DB::table('tEmployee')
            ->select([
                DB::raw("
                    LTRIM(RTRIM(
                        RTRIM(ISNULL(Fname, '')) + ' ' +
                        CASE
                            WHEN RTRIM(ISNULL(Mname, '')) = '' THEN ''
                            ELSE RTRIM(Mname) + ' '
                        END +
                        RTRIM(ISNULL(Lname, ''))
                    )) as FullName
                "),
                DB::raw("RTRIM(ISNULL(Positn, '')) as Position"),
            ])
            ->where('EmpID', $validated['UserID'])
            ->first();
        $preparedName = $this->clean($preparedBy?->FullName);
        $preparedPosition = $this->clean($preparedBy?->Position);
        $approvedName = $this->clean($approvedBy['Wname'] ?? '');
        $approvedPosition = $this->clean($approvedBy['Positn'] ?? '');

        return Pdf::loadView('EmployeeEvaluation.partials.evaluation_monitoring_results_summary', [
            'approvedName' => $approvedName,
            'approvedPosition' => $approvedPosition,
            'branch' => $branch,
            'grandRating' => $grandRating,
            'grandTotal' => $grandTotal,
            'logoPath' => $logoPath,
            'period' => $period,
            'preparedName' => $preparedName,
            'preparedPosition' => $preparedPosition,
            'reportRows' => $reportRows,
            'runDate' => $runDate,
        ])
            ->setPaper('a4', 'landscape')
            ->stream('employee-evaluation-report.pdf');
    }

    public function getEvaluationHistory(Request $request, $empid)
    {
        $excludeHeadId = $request->query('exclude_headid');

        $evaluations = EvaluatorHead::query()
            ->from('tEvaluatorhead as eh')
            ->select([
                'eh.HeadID',
                'eh.EmpID',
                'eh.Final',
                'eh.ProfAttrib',
                'eh.ApprLevel',
                DB::raw("RTRIM(eh.Position) as Position"),
                DB::raw("previousPosition.PosID as PositionID"),
                DB::raw("RTRIM(eh.Type) as Type"),
                'eh.Startperiod',
                'eh.Endperiod',
                'eh.Firstevaluate',
                'eh.Secondevaluate',
                'eh.Thirdevaluate',
                'eh.Posted',
                'eh.postdate',
                'eh.forwardto',
                'te.erem',
                DB::raw("RTRIM(ISNULL(te.Wname, '')) as Wname"),
                DB::raw("RTRIM(ISNULL(te.Positn, eh.Position)) as CurrentPosition"),
                DB::raw("currentPosition.PosID as CurrentPositionID"),
                DB::raw("RTRIM(ISNULL(te.Department, '')) as Department"),
                DB::raw("RTRIM(ISNULL(te.Division, '')) as Branch"),
                DB::raw("RTRIM(ISNULL(lb.Company, '')) as Company"),
                DB::raw("RTRIM(ISNULL(firstEvaluator.Wname, '')) as FirstEvaluator"),
                DB::raw("RTRIM(ISNULL(secondEvaluator.Wname, '')) as SecondEvaluator"),
                DB::raw("RTRIM(ISNULL(thirdEvaluator.Wname, '')) as ThirdEvaluator"),
                DB::raw("RTRIM(ISNULL(forwardEvaluator.Wname, '')) as Evaluator"),
                DB::raw("
                    CASE
                        WHEN ISNULL(te.erem, '') = 'Inactive' AND ISNULL(eh.ApprLevel, 0) <> 3 THEN 'CANCELLED'
                        WHEN eh.Final = 1 AND ISNULL(eh.ProfAttrib, 0) = 0 THEN 'UNRATED'
                        WHEN eh.Final = 1 THEN 'DONE'
                        ELSE 'PENDING'
                    END AS Status
                "),
            ])
            ->leftJoin('tEmployee as te', 'te.EmpID', '=', 'eh.EmpID')
            ->leftJoin(
                'lbPositn as currentPosition',
                DB::raw('LTRIM(RTRIM(currentPosition.Positn))'),
                '=',
                DB::raw('LTRIM(RTRIM(ISNULL(te.Positn, eh.Position)))')
            )
            ->leftJoin(
                'lbPositn as previousPosition',
                DB::raw('LTRIM(RTRIM(previousPosition.Positn))'),
                '=',
                DB::raw('LTRIM(RTRIM(eh.Position))')
            )
            ->leftJoin('lbBranch as lb', 'lb.BrLoc', '=', 'te.Division')
            ->leftJoin('tEmployee as firstEvaluator', 'firstEvaluator.EmpID', '=', 'eh.Firstevaluate')
            ->leftJoin('tEmployee as secondEvaluator', 'secondEvaluator.EmpID', '=', 'eh.Secondevaluate')
            ->leftJoin('tEmployee as thirdEvaluator', 'thirdEvaluator.EmpID', '=', 'eh.Thirdevaluate')
            ->leftJoin('tEmployee as forwardEvaluator', 'forwardEvaluator.EmpID', '=', 'eh.forwardto')
            ->where('eh.EmpID', $empid)
            ->when($excludeHeadId, function ($query) use ($excludeHeadId) {
                $query->where('eh.HeadID', '!=', $excludeHeadId);
            })
            ->orderByDesc('eh.postdate')
            ->orderByDesc('eh.Startperiod')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $evaluations,
        ]);
    }

    public function getJobDescriptionHierarchy($empid)
    {
        $employee = EmployeeInformation::query()
            ->from('tEmployee as e')
            ->select([
                'e.EmpID',
                DB::raw("RTRIM(ISNULL(e.Wname, '')) as Wname"),
                DB::raw("RTRIM(ISNULL(e.Positn, '')) as Positn"),
                'p.PosID',
            ])
            ->leftJoin(
                'lbPositn as p',
                DB::raw('LTRIM(RTRIM(p.Positn))'),
                '=',
                DB::raw('LTRIM(RTRIM(e.Positn))')
            )
            ->where('e.EmpID', '=', $empid)
            ->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee record was not found.'], 404);
        }

        if (blank($employee->PosID)) {
            return response()->json([
                'data' => [],
                'should_encode_job_description' => true,
                'message' => 'No profiled position was found for this employee.',
            ]);
        }

        $hasExistingEvaluationForPosition = EvaluatorHead::query()
            ->where('EmpID', '=', $empid)
            ->whereRaw('LTRIM(RTRIM(Position)) = ?', [$employee->Positn])
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->exists();

        if ($hasExistingEvaluationForPosition) {
            return response()->json([
                'message' => 'This employee already has an evaluation for the same position. Please use Recopy Evaluation instead.',
                'has_existing_evaluation' => true,
            ], 409);
        }

        $resolved = $this->getPositionJd(
            (int) $employee->PosID,
            $this->clean($employee->Positn)
        );

        if (!empty($resolved['data'])) {
            return response()->json($resolved);
        }

        return response()->json([
            'data' => [],
            'should_encode_job_description' => true,
            'message' => 'No job description found for this position.',
        ]);
    }

    public function getPositionJobDescription(Request $request)
    {
        $validated = $request->validate([
            'position_id' => ['nullable', 'integer'],
            'position' => ['nullable', 'string'],
        ]);

        $position = $this->findPosition(
            $validated['position_id'] ?? null,
            $validated['position'] ?? null
        );

        if (!$position) {
            $positionName = $this->clean($validated['position'] ?? null);
            $fallbackRows = $positionName !== ''
                ? $this->getJdByActingTitle($positionName)
                : collect();

            return response()->json([
                'position_id' => null,
                'position' => $positionName,
                'source' => $fallbackRows->isNotEmpty() ? 'latest_evaluation' : null,
                'data' => $fallbackRows->isNotEmpty()
                    ? $this->buildEvaluatorBodyJobDescriptionTree($fallbackRows)
                    : [],
                'should_encode_job_description' => $fallbackRows->isEmpty(),
                'message' => $fallbackRows->isEmpty()
                    ? 'No job description found for this position.'
                    : null,
            ]);
        }

        $resolved = $this->getPositionJd(
            (int) $position->PosID,
            $this->clean($position->Positn)
        );

        return response()->json([
            'position_id' => (int) $position->PosID,
            'position' => $this->clean($position->Positn),
            'source' => $resolved['source'],
            'data' => $resolved['data'],
            'should_encode_job_description' => empty($resolved['data']),
            'message' => empty($resolved['data'])
                ? 'No job description found for this position.'
                : null,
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
            'post' => ['nullable', 'date'],
            'effectivity' => ['required', 'date'],
            'first' => ['required', 'integer'],
            'second' => ['required', 'integer'],
            'third' => ['required', 'integer', 'min:1'],
            'UserID' => ['required'],
            'jd_override' => ['nullable', 'array'],
            'jd_override.responsibilities' => ['nullable', 'array'],
            'jd_override.responsibilities.*.description' => ['nullable', 'string'],
            'jd_override.responsibilities.*.attribute' => ['nullable', 'string'],
            'jd_override.responsibilities.*.title' => ['nullable', 'string'],
            'jd_override.responsibilities.*.desc' => ['nullable', 'string'],
            'jd_override.responsibilities.*.order' => ['nullable', 'integer'],
            'jd_override.responsibilities.*.ordinal' => ['nullable', 'integer'],
            'jd_override.responsibilities.*.children' => ['nullable', 'array'],
            'jd_override.responsibilities.*.children.*.description' => ['nullable', 'string'],
            'jd_override.responsibilities.*.children.*.attribute' => ['nullable', 'string'],
            'jd_override.responsibilities.*.children.*.title' => ['nullable', 'string'],
            'jd_override.responsibilities.*.children.*.desc' => ['nullable', 'string'],
            'jd_override.responsibilities.*.children.*.order' => ['nullable', 'integer'],
            'jd_override.responsibilities.*.children.*.ordinal' => ['nullable', 'integer'],
            'jd_responsibilities' => ['nullable', 'array'],
            'jd_responsibilities.*.description' => ['nullable', 'string'],
            'jd_responsibilities.*.attribute' => ['nullable', 'string'],
            'jd_responsibilities.*.title' => ['nullable', 'string'],
            'jd_responsibilities.*.desc' => ['nullable', 'string'],
            'jd_responsibilities.*.order' => ['nullable', 'integer'],
            'jd_responsibilities.*.ordinal' => ['nullable', 'integer'],
            'jd_responsibilities.*.children' => ['nullable', 'array'],
            'jd_responsibilities.*.children.*.description' => ['nullable', 'string'],
            'jd_responsibilities.*.children.*.attribute' => ['nullable', 'string'],
            'jd_responsibilities.*.children.*.title' => ['nullable', 'string'],
            'jd_responsibilities.*.children.*.desc' => ['nullable', 'string'],
            'jd_responsibilities.*.children.*.order' => ['nullable', 'integer'],
            'jd_responsibilities.*.children.*.ordinal' => ['nullable', 'integer'],
        ]);

        try {
            $headId = $copyService->copySingle($validated);
            $head = $this->getEvaluationHeadForHistory($headId);

            if ($head && $this->hasEvaluationJobDescriptionRows($validated)) {
                $this->replaceEvaluationJobDescriptionRows(
                    $head,
                    $this->evaluationJobDescriptionRows($validated)
                );
            }

            $this->recordHistory(
                $validated['UserID'],
                $validated['empid'],
                $this->formatEvaluationHistoryAction('Recopy Evaluation', $head, $validated)
            );

            return response()->json([
                'success' => true,
                'HeadID' => $headId,
                'head_id' => $headId,
                'data' => [
                    'HeadID' => $headId,
                ],
            ]);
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
            'post' => ['nullable', 'date'],
            'effectivity' => ['required', 'date'],
            'first' => ['required', 'integer'],
            'second' => ['required', 'integer'],
            'third' => ['required', 'integer', 'min:1'],
            'UserID' => ['required'],
        ]);

        try {
            $headId = $copyService->createSingle($validated);
            $head = $this->getEvaluationHeadForHistory($headId);

            $this->recordHistory(
                $validated['UserID'],
                $validated['empid'],
                $this->formatEvaluationHistoryAction('New Evaluation', $head, $validated)
            );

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
                DB::raw("p.PosID as PositionID"),
                DB::raw("RTRIM(e.Division) as Branch"),
                DB::raw("RTRIM(e.Department) as Department"),
                DB::raw("CAST(NULL AS varchar(50)) as SourceEvaluationType"),
                DB::raw("CAST(NULL AS varchar(20)) as SourceStartPeriod"),
                DB::raw("CAST(NULL AS varchar(20)) as SourceEndPeriod"),
            ])
            ->leftJoin(
                'lbPositn as p',
                DB::raw('LTRIM(RTRIM(p.Positn))'),
                '=',
                DB::raw('LTRIM(RTRIM(e.Positn))')
            )
            ->whereRaw('LTRIM(RTRIM(e.Division)) = ?', [$branch])
            ->whereRaw('LTRIM(RTRIM(e.Department)) = ?', [$department])
            ->whereRaw("LOWER(LTRIM(RTRIM(ISNULL(e.erem, '')))) = 'active'")
            ->whereExists(function ($query) use ($hasSourceFilters, $evaluationType, $startPeriod, $endPeriod) {
                $query->select(DB::raw(1))
                    ->from('tEvaluatorhead as eh')
                    ->whereColumn('eh.EmpID', 'e.EmpID')
                    ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0]);

                if ($hasSourceFilters) {
                    $query
                        ->whereRaw(
                            "LOWER(REPLACE(LTRIM(RTRIM(eh.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                            [$evaluationType]
                        )
                        ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                        ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod]);
                }
            });

        $employees = $employees
            ->groupBy([
                'e.EmpID',
                'e.Wname',
                'e.Positn',
                'p.PosID',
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
                ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod])
                ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0])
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
                        ->whereColumn('eh.EmpID', 'e.EmpID')
                        ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0]);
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
                        ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0])
                        ->whereRaw(
                            "LOWER(REPLACE(LTRIM(RTRIM(eh.Type)), '-', ' ')) = LOWER(REPLACE(?, '-', ' '))",
                            [$evaluationType]
                        )
                        ->whereRaw('RTRIM(eh.StartPeriod) = ?', [$startPeriod])
                        ->whereRaw('RTRIM(eh.EndPeriod) = ?', [$endPeriod]);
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
        'HeadID' => ['required'],
        'UserID' => ['required'],
    ];

    protected $messages = [
        'HeadID.required' => 'Please choose valid evaluation ID!',
        'UserID.required' => 'No logged-in user found.',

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

        if ((int) ($data->is_deleted ?? 0) === 1) {
            return response()->json(['message' => "No record found."], 404);
        }

        if ((int) ($data->Final ?? 0) === 1) {
            return response()->json([
                'message' => 'This evaluation has already been finalized. To delete it, you must submit a deletion request for approval.',
                'requires_approval' => true,
            ], 409);
        }

        DB::connection("sqlsrv")->beginTransaction();

        try {
            $headId = $data->HeadID;
            $historyData = $this->getEvaluationHeadForHistory($headId);
            $isPosted = (int) ($data->Posted ?? 0) === 1;

            if ($isPosted) {
                $data->update(['is_deleted' => 1]);
            } else {
                $this->deleteEvaluationRows($headId);
                $data->delete();
            }

            if ($historyData) {
                $action = $isPosted ? 'Soft Delete Evaluation of Employee # ' : 'Delete Evaluation of Employee # ';

                $this->recordHistory(
                    $request->UserID,
                    $historyData->EmpID,
                    $action . $historyData->EmpID
                        . ' with ID ' . $historyData->HeadID
                        . ', period cover [' . $this->formatHistoryPeriod($historyData) . ']'
                        . ' and evaluation type [' . $this->clean($historyData->Type) . ']'
                );
            }

            DB::connection("sqlsrv")->commit();

            return response()->json(['message' => "Evaluation deleted successfully."], 200);
        } catch (\Exception $error) {
            DB::connection("sqlsrv")->rollBack();

            return response()->json(['message' => $error->getMessage()], 400);
        }
    }


    public function requestDeleteEvaluation(Request $request)
    {
        $validated = $request->validate([
            'HeadID' => ['required', 'integer'],
            'EmpID' => ['nullable', 'integer'],
            'UserID' => ['required'],
            'date_requested' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $head = EvaluatorHead::query()
            ->where('HeadID', $validated['HeadID'])
            ->first();

        if (!$head) {
            return response()->json(['message' => 'No record found.'], 404);
        }

        if ((int) ($head->is_deleted ?? 0) === 1) {
            return response()->json(['message' => 'No record found.'], 404);
        }

        if ((int) ($head->Final ?? 0) !== 1) {
            return response()->json([
                'message' => 'This evaluation is not finalized. Please use direct delete instead.',
            ], 422);
        }

        $existingRequest = EvaluationDeleteRequest::query()
            ->where('HeadID', $head->HeadID)
            ->first();

        if ($existingRequest) {
            return response()->json([
                'message' => 'There is already a delete request for this evaluation.',
            ], 409);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {
            $requestDate = $validated['date_requested'] ?? now()->toDateString();
            $approverId = self::EVALUATION_DELETE_REQUEST_APPROVER;
            $deleteRequest = EvaluationDeleteRequest::create([
                'HeadID' => $head->HeadID,
                'EmpID' => $validated['EmpID'] ?? $head->EmpID,
                'requested_by' => $validated['UserID'],
                'date_requested' => $requestDate,
                'reason' => $this->clean($validated['reason']),
                'forwarded_to' => $approverId,
                'status' => 0,
            ]);

            Notification::create([
                'EmpID' => $approverId,
                'transaction_id' => $deleteRequest->id,
                'transaction_type' => self::EVALUATION_DELETE_REQUEST_NOTIFICATION_TYPE,
                'remarks' => 'Evaluation Delete Request for Approval!',
                'status' => 0,
            ]);

            $historyData = $this->getEvaluationHeadForHistory($head->HeadID);
            $this->recordHistory(
                $validated['UserID'],
                $historyData->EmpID ?? $head->EmpID,
                'Request Delete Evaluation of Employee # ' . ($historyData->EmpID ?? $head->EmpID)
                    . ' with ID ' . $head->HeadID
                    . ', period cover [' . $this->formatHistoryPeriod($historyData ?? $head) . ']'
                    . ' and evaluation type [' . $this->clean($historyData?->Type ?? $head->Type ?? '') . ']'
                    . '. Reason [' . $this->clean($validated['reason']) . ']'
                    . '. Status [Pending Approval]'
            );

            DB::connection('sqlsrv')->commit();

            return response()->json([
                'message' => 'Delete request submitted for approval.',
                'data' => [
                    'id' => $deleteRequest->id,
                    'HeadID' => (int) $deleteRequest->HeadID,
                    'EmpID' => (int) $deleteRequest->EmpID,
                    'requested_by' => $deleteRequest->requested_by,
                    'date_requested' => $deleteRequest->date_requested,
                    'reason' => $deleteRequest->reason,
                    'status' => 'Pending Approval',
                ],
            ], 201);
        } catch (\Throwable $error) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json(['message' => $error->getMessage()], 400);
        }
    }

    public function getDeleteRequestsForApproval(string $empid)
    {
        $data = EvaluationDeleteRequest::query()
            ->from('tbl_evaluation_delete_requests as dr')
            ->select([
                'dr.*',
                DB::raw('RTRIM(tEmployee.Wname) as employee_name'),
                DB::raw('RTRIM(requestedBy.Wname) as requested_by_name'),
                DB::raw('RTRIM(eh.Type) as evaluation_type'),
                'eh.StartPeriod',
                'eh.EndPeriod',
            ])
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'dr.EmpID')
            ->leftJoin('tEmployee as requestedBy', 'requestedBy.EmpID', '=', 'dr.requested_by')
            ->leftJoin('tEvaluatorhead as eh', 'eh.HeadID', '=', 'dr.HeadID')
            ->where('dr.status', '=', 0)
            ->where('dr.forwarded_to', '=', $empid)
            ->orderBy('dr.created_at', 'desc')
            ->get()
            ->map(function ($item) {
                $item->evaluation_period = $this->formatDeleteRequestPeriod($item->StartPeriod ?? null, $item->EndPeriod ?? null);
                $item->date_requested = $this->formatDeleteRequestDate($item->date_requested ?? null);
                $item->status_text = 'Pending Approval';

                return $item;
            });

        return response()->json($data);
    }

    public function approveDeleteEvaluationRequests(Request $request)
    {
        $validated = $request->validate([
            'Data' => ['required', 'array'],
            'action' => ['required', 'string'],
            'UserID' => ['required'],
        ]);

        DB::connection('sqlsrv')->beginTransaction();

        try {
            foreach ($validated['Data'] as $value) {
                $id = (int) ($value['id'] ?? 0);
                $action = $value['action'] ?? $validated['action'];
                $deleteRequest = EvaluationDeleteRequest::query()
                    ->where('id', $id)
                    ->where('status', 0)
                    ->first();

                if (!$deleteRequest) {
                    continue;
                }

                $head = EvaluatorHead::query()
                    ->where('HeadID', $deleteRequest->HeadID)
                    ->first();
                $historyData = $head ? $this->getEvaluationHeadForHistory($head->HeadID) : null;
                $status = 0;

                if ($action === 'Approved') {
                    $status = 1;

                    if ($head) {
                        $head->update(['is_deleted' => 1]);
                    }
                } elseif ($action === 'Disapproved') {
                    $status = 3;
                }

                $deleteRequest->update([
                    'status' => $status,
                    'approved_by' => $validated['UserID'],
                    'approved_at' => now(),
                    'forwarded_to' => self::EVALUATION_DELETE_REQUEST_APPROVER,
                ]);

                Notification::where('transaction_type', '=', self::EVALUATION_DELETE_REQUEST_NOTIFICATION_TYPE)
                    ->where('transaction_id', '=', $id)
                    ->update(['status' => 1]);

                $employeeId = $historyData->EmpID ?? $deleteRequest->EmpID;
                $this->recordHistory(
                    $validated['UserID'],
                    $employeeId,
                    $action . ' Evaluation Delete Request of Employee # ' . $employeeId
                        . ' with ID ' . $deleteRequest->HeadID
                        . ($historyData ? ', period cover [' . $this->formatHistoryPeriod($historyData) . ']' : '')
                        . ($historyData ? ' and evaluation type [' . $this->clean($historyData->Type) . ']' : '')
                        . '. Reason [' . $this->clean($deleteRequest->reason) . ']'
                );
            }

            DB::connection('sqlsrv')->commit();

            return response()->json(['message' => 'Evaluation Delete Requests has been ' . $validated['action']]);
        } catch (\Throwable $error) {
            DB::connection('sqlsrv')->rollBack();

            return response()->json(['message' => $error->getMessage()], 400);
        }
    }
    public function printEvaluationForm(Request $request, $head_id)
    {
        $payload = $this->buildPrintPayload($head_id);

        if (isset($payload['status'])) {
            return response()->json(['message' => $payload['message']], $payload['status']);
        }

        if ($request->filled('UserID')) {
            $this->recordHistory(
                $request->UserID,
                $payload['head']['employee_id'] ?? null,
                'Print Evaluation Form with record # ' . $head_id
            );
        }

        $pdf = Pdf::loadView('EmployeeEvaluation.partials.print_evaluation_form', $payload)
            ->setPaper('letter', 'portrait');

        return $pdf->stream($payload['filename']);
    }

    public function showEvaluationForm($head_id, $empid = null)
    {
        if (!is_null($empid)) {
            $head = EvaluatorHead::query()
                ->select('HeadID', 'Forwardto', 'Posted', 'postdate')
                ->where('HeadID', $head_id)
                ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
                ->first();

            if (!$head) {
                return response()->json(['message' => 'Evaluation record not found.'], 404);
            }

            $hasValidPostDate = filled(trim((string) ($head->postdate ?? '')));

            if (
                trim((string) $empid) !== trim((string) ($head->Forwardto ?? '')) ||
                (int) ($head->Posted ?? 0) !== 1 ||
                !$hasValidPostDate
            ) {
                return response()->json(['message' => 'Unauthorized evaluation access.'], 403);
            }
        }

        $payload = $this->buildPrintPayload($head_id);

        if (isset($payload['status'])) {
            return response()->json(['message' => $payload['message']], $payload['status']);
        }

        unset($payload['logoPath'], $payload['filename'], $payload['runDate']);

        return response()->json($payload);
    }

    public function saveEvaluationForm(Request $request, $head_id)
    {
        $jdOnlySave = $request->has('jd_override')
            || $request->has('jd_responsibilities')
            || $request->has('removed_jd_responsibilities')
            || $request->boolean('update_position_profile')
            || $request->boolean('apply_to_position_profile');
        $validated = $this->validateEvaluationFormState($request, !$jdOnlySave);
        $isManualEvaluation = $this->isManualEvaluationRequest($request);

        $head = EvaluatorHead::query()
            ->where('HeadID', $head_id)
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->first();

        if (!$head) {
            return response()->json(['message' => 'Evaluation record not found.'], 404);
        }

        if (!$jdOnlySave && ($message = $this->validateEmploymentAction($validated, $head, true))) {
            return response()->json(['message' => $message], 422);
        }

        $evaluatorSlot = $this->resolveEvaluatorSlot($head, (int) ($validated['evaluator_slot'] ?? 2));

        if (!$jdOnlySave && !$isManualEvaluation && $this->isThirdEvaluatorSlot($evaluatorSlot)) {
            if (blank($validated['password'] ?? null)) {
                return response()->json(['message' => 'Please enter the employee password.'], 422);
            }

            $employee = EmployeeInformation::query()
                ->select('EmpID', DB::raw("RTRIM(ISNULL(PinCde, '')) as PinCde"))
                ->where('EmpID', $head->EmpID)
                ->first();

            if (!$employee || trim((string) $employee->PinCde) !== trim((string) $validated['password'])) {
                return response()->json(['message' => 'Employee password is incorrect.'], 422);
            }

            $employeeRemarks = $validated['employeeRemarks'] ?? [];

            if (
                blank($employeeRemarks['comments'] ?? null)
                || blank($employeeRemarks['suggestion'] ?? null)
                || blank($employeeRemarks['transfer'] ?? null)
            ) {
                foreach (['comments', 'suggestion', 'transfer'] as $field) {
                    if (blank($employeeRemarks[$field] ?? null)) {
                        return response()->json([
                            'message' => $this->evaluationFormValidationLabel("employeeRemarks.{$field}") . ' is required.',
                        ], 422);
                    }
                }
            }
        }

        $this->persistEvaluationFormState($validated, $head, !$jdOnlySave);

        if (!$jdOnlySave && $isManualEvaluation) {
            $this->completeManualEvaluation($request, $head);
        }

        $head->refresh();

        return response()->json([
            'message' => 'Evaluation saved successfully.',
            'approval_level' => (int) ($head->ApprLevel ?? 0),
            'forward_to' => (int) ($head->Forwardto ?? 0),
            'final' => (int) ($head->Final ?? 0),
            'professionalSkills' => $this->savedProfessionalSkillsPayload($head),
        ]);
    }

    public function autosaveEvaluationForm(Request $request, $head_id)
    {
        $validated = $this->validateEvaluationFormState($request, false);

        $head = EvaluatorHead::query()
            ->where('HeadID', $head_id)
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->first();

        if (!$head) {
            return response()->json(['message' => 'Evaluation record not found.'], 404);
        }

        if ($message = $this->validateEmploymentAction($validated, $head, false)) {
            return response()->json(['message' => $message], 422);
        }

        if ((int) ($head->Final ?? 0) === 1) {
            return response()->json(['message' => 'Evaluation is already posted.'], 409);
        }

        $this->persistEvaluationFormState($validated, $head, false);

        $head->refresh();

        return response()->json([
            'message' => 'Changes saved.',
            'professionalSkills' => $this->savedProfessionalSkillsPayload($head),
        ]);
    }


    private function savedProfessionalSkillsPayload(EvaluatorHead $head): array
    {
        $payload = $this->buildPrintPayload($head->HeadID);

        if (isset($payload['status'])) {
            return [];
        }

        return $payload['professionalSkills'] ?? [];
    }

    private function isManualEvaluationRequest(Request $request): bool
    {
        return $request->boolean('manual_evaluation')
            || $request->boolean('manualEvaluation')
            || $request->boolean('bypass_forwardto')
            || $request->input('audit_trail.module') === 'Manual Evaluation'
            || $request->input('manual_evaluation_audit.module') === 'Manual Evaluation';
    }

    private function completeManualEvaluation(Request $request, EvaluatorHead $head): void
    {
        DB::connection('sqlsrv')->transaction(function () use ($request, $head) {
            $completedAt = $this->manualEvaluationCompletedAt($request);
            $userId = $request->input('UserID')
                ?? $request->input('manual_evaluation_by')
                ?? $request->input('audit_trail.UserID')
                ?? $request->input('manual_evaluation_audit.UserID');
            $userName = $this->employeeDisplayName($userId) ?: ('Employee #' . $userId);
            $auditRemark = 'Completed via Manual Evaluation by '
                . $userName
                . ' on '
                . $completedAt->format('F j, Y \a\t g:i A')
                . '.';

            $head->update([
                'Final' => 1,
                'Forwardto' => 0,
                'ApprLevel' => 1,
                'lastupdate' => now(),
            ]);

            $this->recordHistory(
                $userId,
                $head->EmpID,
                $auditRemark . ' Evaluation ID ' . $head->HeadID
            );
        });
    }

    private function manualEvaluationCompletedAt(Request $request): Carbon
    {
        $value = $request->input('manual_evaluation_at')
            ?? $request->input('audit_trail.performed_at')
            ?? $request->input('manual_evaluation_audit.performed_at');

        try {
            return filled($value) ? Carbon::parse($value) : now();
        } catch (\Throwable $error) {
            return now();
        }
    }

    private function employeeDisplayName($employeeId): string
    {
        if (blank($employeeId)) {
            return '';
        }

        $employee = EmployeeInformation::query()
            ->select(DB::raw('RTRIM(Wname) as Wname'))
            ->where('EmpID', $employeeId)
            ->first();

        return $this->clean($employee?->Wname ?? '');
    }
    private function validateEvaluationFormState(Request $request, bool $requireComplete): array
    {
        $required = $requireComplete ? 'required' : 'nullable';
        $ratingRange = $requireComplete ? 'between:1,4' : 'between:0,4';
        $remarksRule = $this->minimumWordRule($requireComplete);

        return $request->validate(
            [
                'professionalSkills' => ['array'],
                'professionalSkills.*.uid' => ['nullable', 'integer'],
                'professionalSkills.*.attribute' => ['nullable', 'string'],
                'professionalSkills.*.title' => ['nullable', 'string'],
                'professionalSkills.*.client_key' => ['nullable', 'string'],
                'professionalSkills.*.ordinal' => ['nullable', 'integer'],
                'professionalSkills.*.action' => ['nullable', 'in:update,insert,delete'],
                'professionalSkills.*.children' => ['nullable', 'array'],
                'professionalSkills.*.children.*.uid' => ['nullable', 'integer'],
                'professionalSkills.*.children.*.head' => ['nullable', 'integer'],
                'professionalSkills.*.children.*.parent_uid' => ['nullable', 'integer'],
                'professionalSkills.*.children.*.parent_client_key' => ['nullable', 'string'],
                'professionalSkills.*.children.*.client_key' => ['nullable', 'string'],
                'professionalSkills.*.children.*.attribute' => ['nullable', 'string'],
                'professionalSkills.*.children.*.title' => ['nullable', 'string'],
                'professionalSkills.*.children.*.ordinal' => ['nullable', 'integer'],
                'professionalSkills.*.children.*.action' => ['nullable', 'in:update,insert,delete'],
                'professionalSkills.*.children.*.punctual' => ['nullable', 'integer', 'between:0,4'],
                'professionalSkills.*.children.*.accuracy' => ['nullable', 'integer', 'between:0,4'],
                'professionalSkills.*.children.*.na' => ['nullable', 'boolean'],
                'professionalSkills.*.children.*.remarks' => ['nullable', 'string'],
                'professionalSkills.*.children.*.evaluatorremarks' => ['nullable', 'string'],
                'professionalSkills.*.punctual' => ['nullable', 'integer', 'between:0,4'],
                'professionalSkills.*.accuracy' => ['nullable', 'integer', 'between:0,4'],
                'professionalSkills.*.na' => ['nullable', 'boolean'],
                'professionalSkills.*.remarks' => ['nullable', 'string'],
                'professionalSkills.*.evaluatorremarks' => ['nullable', 'string'],
                'removed_jd_responsibilities' => ['nullable', 'array'],
                'removed_jd_responsibilities.*.uid' => ['nullable', 'integer'],
                'jd_override' => ['nullable', 'array'],
                'jd_override.update_position_profile' => ['nullable', 'boolean'],
                'jd_override.responsibilities' => ['nullable', 'array'],
                'jd_override.responsibilities.*.uid' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.description' => ['nullable', 'string'],
                'jd_override.responsibilities.*.attribute' => ['nullable', 'string'],
                'jd_override.responsibilities.*.title' => ['nullable', 'string'],
                'jd_override.responsibilities.*.desc' => ['nullable', 'string'],
                'jd_override.responsibilities.*.client_key' => ['nullable', 'string'],
                'jd_override.responsibilities.*.order' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.ordinal' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.children' => ['nullable', 'array'],
                'jd_override.responsibilities.*.children.*.uid' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.children.*.head' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.children.*.parent_uid' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.children.*.parent_client_key' => ['nullable', 'string'],
                'jd_override.responsibilities.*.children.*.description' => ['nullable', 'string'],
                'jd_override.responsibilities.*.children.*.attribute' => ['nullable', 'string'],
                'jd_override.responsibilities.*.children.*.title' => ['nullable', 'string'],
                'jd_override.responsibilities.*.children.*.desc' => ['nullable', 'string'],
                'jd_override.responsibilities.*.children.*.order' => ['nullable', 'integer'],
                'jd_override.responsibilities.*.children.*.ordinal' => ['nullable', 'integer'],
                'jd_responsibilities' => ['nullable', 'array'],
                'jd_responsibilities.*.uid' => ['nullable', 'integer'],
                'jd_responsibilities.*.description' => ['nullable', 'string'],
                'jd_responsibilities.*.attribute' => ['nullable', 'string'],
                'jd_responsibilities.*.title' => ['nullable', 'string'],
                'jd_responsibilities.*.desc' => ['nullable', 'string'],
                'jd_responsibilities.*.client_key' => ['nullable', 'string'],
                'jd_responsibilities.*.order' => ['nullable', 'integer'],
                'jd_responsibilities.*.ordinal' => ['nullable', 'integer'],
                'jd_responsibilities.*.children' => ['nullable', 'array'],
                'jd_responsibilities.*.children.*.uid' => ['nullable', 'integer'],
                'jd_responsibilities.*.children.*.head' => ['nullable', 'integer'],
                'jd_responsibilities.*.children.*.parent_uid' => ['nullable', 'integer'],
                'jd_responsibilities.*.children.*.parent_client_key' => ['nullable', 'string'],
                'jd_responsibilities.*.children.*.description' => ['nullable', 'string'],
                'jd_responsibilities.*.children.*.attribute' => ['nullable', 'string'],
                'jd_responsibilities.*.children.*.title' => ['nullable', 'string'],
                'jd_responsibilities.*.children.*.desc' => ['nullable', 'string'],
                'jd_responsibilities.*.children.*.order' => ['nullable', 'integer'],
                'jd_responsibilities.*.children.*.ordinal' => ['nullable', 'integer'],
                'update_position_profile' => ['nullable', 'boolean'],
                'apply_to_position_profile' => ['nullable', 'boolean'],
                'UserID' => ['nullable', 'string'],
                'workAttributes' => ['array'],
                'workAttributes.*.uid' => ['required', 'integer'],
                'workAttributes.*.punctual' => ['nullable', 'integer', 'between:0,4'],
                'workAttributes.*.accuracy' => [$required, 'integer', $ratingRange],
                'personalAttributes' => ['array'],
                'personalAttributes.*.uid' => ['required', 'integer'],
                'personalAttributes.*.punctual' => ['nullable', 'integer', 'between:0,4'],
                'personalAttributes.*.accuracy' => [$required, 'integer', $ratingRange],
                'evaluationRemarks.strengths' => [$required, 'string', $remarksRule],
                'evaluationRemarks.weaknesses' => [$required, 'string', $remarksRule],
                'evaluationRemarks.recommendations' => [$required, 'string', $remarksRule],
                'evaluationRemarks.employmentAction' => ['nullable', 'string'],
                'evaluator_slot' => ['nullable', 'integer', 'between:0,2'],
                'employeeRemarks.comments' => ['nullable', 'string', $remarksRule],
                'employeeRemarks.suggestion' => ['nullable', 'string', $remarksRule],
                'employeeRemarks.transfer' => ['nullable', 'in:YES,NO'],
                'employeeRemarks.status' => ['nullable', 'string'],
                'password' => ['nullable', 'string'],
            ],
            [
                'evaluationRemarks.strengths.required' => ':attribute is required.',
                'evaluationRemarks.weaknesses.required' => ':attribute is required.',
                'evaluationRemarks.recommendations.required' => ':attribute is required.',
                'employeeRemarks.comments.required' => ':attribute is required.',
                'employeeRemarks.suggestion.required' => ':attribute is required.',
                'employeeRemarks.transfer.required' => ':attribute is required.',
                'employeeRemarks.status.required' => ':attribute is required.',
            ],
            $this->evaluationFormValidationAttributes()
        );
    }

    private function minimumWordRule(bool $required): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($required) {
            if (!$required && blank($value)) {
                return;
            }

            $words = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
            $count = collect($words)
                ->filter(fn($word) => preg_match('/[\pL\pN]/u', $word))
                ->count();

            if ($count < 2) {
                $fail($this->evaluationFormValidationLabel($attribute) . ' must have at least 2 words.');
            }
        };
    }

    private function evaluationFormValidationAttributes(): array
    {
        return [
            'professionalSkills.*.remarks' => 'Professional Skills Remarks',
            'professionalSkills.*.evaluatorremarks' => 'Professional Skills Evaluator Remarks',
            'evaluationRemarks.strengths' => "Among subject's strengths, I appreciate the most his/her",
            'evaluationRemarks.weaknesses' => "Among subject's weaknesses, the most limiting or least appreciated is his/her",
            'evaluationRemarks.recommendations' => 'Recommendations',
            'evaluationRemarks.employmentAction' => 'Employment Action',
            'employeeRemarks.comments' => 'Comments of the employee',
            'employeeRemarks.suggestion' => 'Other areas/department that you would want to explore at work',
            'employeeRemarks.transfer' => 'Are you willing to relocate or transfer to another branch',
            'employeeRemarks.status' => 'Employment Status Recommendation',
        ];
    }

    private function evaluationFormValidationLabel(string $attribute): string
    {
        return $this->evaluationFormValidationAttributes()[$attribute] ?? str_replace(['.', '_'], ' ', $attribute);
    }

    private function persistEvaluationFormState(array $validated, EvaluatorHead $head, bool $postFinal): void
    {
        DB::connection('sqlsrv')->transaction(function () use ($validated, $head, $postFinal) {
            $evaluatorSlot = $this->resolveEvaluatorSlot($head, (int) ($validated['evaluator_slot'] ?? 2));
            $remarkFields = $this->evaluatorRemarkFields($evaluatorSlot);
            $isThirdEvaluator = $this->isThirdEvaluatorSlot($evaluatorSlot);
            $parentUidByClientKey = [];

            if (!array_key_exists('professionalSkills', $validated) && $this->hasEvaluationJobDescriptionRows($validated)) {
                $this->replaceEvaluationJobDescriptionRows(
                    $head,
                    $this->evaluationJobDescriptionRows($validated)
                );
            }

            foreach ($validated['removed_jd_responsibilities'] ?? [] as $row) {
                if (empty($row['uid'])) {
                    continue;
                }

                EvaluatorBody::query()
                    ->where('headuid', $head->HeadID)
                    ->where('uid', $row['uid'])
                    ->delete();
            }

            foreach ($validated['professionalSkills'] ?? [] as $index => $row) {
                $notApplicable = !empty($row['na']);
                $attribute = trim((string) ($row['attribute'] ?? $row['title'] ?? ''));

                if (($row['action'] ?? null) === 'delete') {
                    if (!empty($row['uid'])) {
                        EvaluatorBody::query()
                            ->where('headuid', $head->HeadID)
                            ->where('head', $row['uid'])
                            ->delete();

                        EvaluatorBody::query()
                            ->where('headuid', $head->HeadID)
                            ->where('uid', $row['uid'])
                            ->delete();
                    }

                    continue;
                }

                if (empty($row['uid'])) {
                    if ($attribute === '') {
                        continue;
                    }

                    $createdParent = EvaluatorBody::query()->create([
                        'empid' => $head->EmpID,
                        'headuid' => $head->HeadID,
                        'head' => 0,
                        'code' => 1,
                        'sub' => 0,
                        'attribute' => $attribute,
                        'remarks' => '',
                        'type' => $head->Type,
                        'punctual' => $notApplicable ? 0 : (int) ($row['punctual'] ?? 0),
                        'accuracy' => $notApplicable ? 0 : (int) ($row['accuracy'] ?? 0),
                        'startperiod' => $head->Startperiod,
                        'endperiod' => $head->Endperiod,
                        'ordinal' => (int) ($row['ordinal'] ?? ($index + 1)),
                        'evaluatorremarks' => (string) ($row['evaluatorremarks'] ?? $row['remarks'] ?? ''),
                        'na' => $notApplicable ? 1 : 0,
                    ]);

                    $createdParentUid = (int) $createdParent->getKey();

                    if (!empty($row['client_key'])) {
                        $parentUidByClientKey[(string) $row['client_key']] = $createdParentUid;
                    }

                    $this->persistProfessionalSkillChildren(
                        $row['children'] ?? [],
                        $head,
                        $createdParentUid,
                        $parentUidByClientKey
                    );

                    continue;
                }

                $bodyUpdate = [
                    'punctual' => $notApplicable ? 0 : (int) ($row['punctual'] ?? 0),
                    'accuracy' => $notApplicable ? 0 : (int) ($row['accuracy'] ?? 0),
                    'na' => $notApplicable ? 1 : 0,
                ];

                if ($attribute !== '') {
                    $bodyUpdate['attribute'] = $attribute;
                    $bodyUpdate['ordinal'] = (int) ($row['ordinal'] ?? ($index + 1));
                }

                if (array_key_exists('evaluatorremarks', $row) || array_key_exists('remarks', $row)) {
                    $bodyUpdate['evaluatorremarks'] = (string) ($row['evaluatorremarks'] ?? $row['remarks'] ?? '');
                }

                EvaluatorBody::query()
                    ->where('headuid', $head->HeadID)
                    ->where('uid', $row['uid'])
                    ->update($bodyUpdate);

                $this->persistProfessionalSkillChildren(
                    $row['children'] ?? [],
                    $head,
                    (int) $row['uid'],
                    $parentUidByClientKey
                );
            }

            $this->pruneOrphanProfessionalSkillChildren($head);
            $this->professionalSkillDuplicateRemoval->deleteDuplicateParents((int) $head->HeadID);

            if (
                !empty($validated['update_position_profile']) ||
                !empty($validated['apply_to_position_profile']) ||
                !empty($validated['jd_override']['update_position_profile'])
            ) {
                $this->replacePositionProfileJobDescription($head, $validated);
            }

            foreach ($validated['workAttributes'] ?? [] as $row) {
                EvaluatorBody::query()
                    ->where('headuid', $head->HeadID)
                    ->where('uid', $row['uid'])
                    ->where('code', 2)
                    ->update([
                        'punctual' => (int) ($row['punctual'] ?? 0),
                        'accuracy' => (int) ($row['accuracy'] ?? 0),
                    ]);
            }

            foreach ($validated['personalAttributes'] ?? [] as $row) {
                EvaluatorBody::query()
                    ->where('headuid', $head->HeadID)
                    ->where('uid', $row['uid'])
                    ->where('code', 3)
                    ->update([
                        'punctual' => (int) ($row['punctual'] ?? 0),
                        'accuracy' => (int) ($row['accuracy'] ?? 0),
                    ]);
            }

            $remarkUpdates = [
                'empid' => $head->EmpID,
                'type' => $head->Type,
                'startperiod' => $head->Startperiod,
                'endperiod' => $head->Endperiod,
                $remarkFields['strengths'] => $validated['evaluationRemarks']['strengths'] ?? '',
                $remarkFields['weaknesses'] => $validated['evaluationRemarks']['weaknesses'] ?? '',
                $remarkFields['recommendations'] => $validated['evaluationRemarks']['recommendations'] ?? '',
                $remarkFields['evaluator'] => $this->evaluatorEmployeeId($head, $evaluatorSlot),
            ];

            if ($this->requiresEmploymentAction($head->Type)) {
                $remarkUpdates['status'] = $this->resolveEmploymentAction($validated['evaluationRemarks'] ?? []);
            }

            if ($isThirdEvaluator) {
                $remarkUpdates = array_merge($remarkUpdates, [
                    'comments' => $validated['employeeRemarks']['comments'] ?? '',
                    'suggestion' => $validated['employeeRemarks']['suggestion'] ?? '',
                    'transfer' => $validated['employeeRemarks']['transfer'] ?? '',
                ]);

                if (!$this->requiresEmploymentAction($head->Type)) {
                    $remarkUpdates['status'] = $validated['employeeRemarks']['status'] ?? '';
                }
            }

            DB::connection('sqlsrv')
                ->table('tEvaluatorremarks')
                ->updateOrInsert(
                    [
                        'headuid' => $head->HeadID,
                    ],
                    $remarkUpdates
                );

            $workflowUpdates = $postFinal
                ? $this->evaluationWorkflowUpdates(
                    $head,
                    $evaluatorSlot,
                    true
                )
                : [];

            $scores = $this->calculateEvaluationScores($head->HeadID);

            $updates = array_merge([
                'ProfAttrib' => $scores['professional'],
                'WorkAttrib' => $scores['work'],
                'PerAttrib' => $scores['personal'],
                'TotalRate' => $scores['total'],
                'lastupdate' => now(),
            ], $workflowUpdates);

            $head->update($updates);
        });
    }

    private function hasEvaluationJobDescriptionRows(array $validated): bool
    {
        return array_key_exists('responsibilities', $validated['jd_override'] ?? [])
            || array_key_exists('jd_responsibilities', $validated);
    }

    private function evaluationJobDescriptionRows(array $validated): array
    {
        $rows = $validated['jd_override']['responsibilities']
            ?? $validated['jd_responsibilities']
            ?? [];

        return collect($rows)
            ->map(function ($row, $index) {
                $description = $this->extractJobDescriptionText($row);

                if ($description === '') {
                    return null;
                }

                $children = collect($row['children'] ?? $row['subDescription'] ?? $row['sub_description'] ?? [])
                    ->map(function ($child, $childIndex) {
                        $childDescription = $this->extractJobDescriptionText($child);

                        if ($childDescription === '') {
                            return null;
                        }

                        return [
                            'description' => $childDescription,
                            'order' => (int) ($child['order'] ?? $child['ordinal'] ?? ($childIndex + 1)),
                        ];
                    })
                    ->filter()
                    ->unique(fn($child) => strtolower($child['description']))
                    ->values()
                    ->all();

                return [
                    'description' => $description,
                    'order' => (int) ($row['order'] ?? $row['ordinal'] ?? ($index + 1)),
                    'children' => $children,
                ];
            })
            ->filter()
            ->unique(fn($row) => strtolower($row['description']))
            ->values()
            ->all();
    }

    private function replaceEvaluationJobDescriptionRows(object $head, array $rows): void
    {
        DB::connection('sqlsrv')->transaction(function () use ($head, $rows) {
            EvaluatorBody::query()
                ->where('headuid', $head->HeadID)
                ->whereIn('code', [0, 1])
                ->delete();

            foreach ($rows as $parentIndex => $row) {
                $parentUid = EvaluatorBody::query()->insertGetId([
                    'empid' => $head->EmpID,
                    'headuid' => $head->HeadID,
                    'head' => 0,
                    'code' => 1,
                    'sub' => 0,
                    'attribute' => $row['description'],
                    'remarks' => '',
                    'type' => $head->Type,
                    'punctual' => 0,
                    'accuracy' => 0,
                    'startperiod' => $head->StartPeriod ?? $head->Startperiod,
                    'endperiod' => $head->EndPeriod ?? $head->Endperiod,
                    'ordinal' => (int) ($row['order'] ?? ($parentIndex + 1)),
                    'evaluatorremarks' => '',
                    'na' => 0,
                ]);

                foreach ($row['children'] ?? [] as $childIndex => $child) {
                    EvaluatorBody::query()->create([
                        'empid' => $head->EmpID,
                        'headuid' => $head->HeadID,
                        'head' => $parentUid,
                        'code' => 0,
                        'sub' => 0,
                        'attribute' => $child['description'],
                        'remarks' => '',
                        'type' => $head->Type,
                        'punctual' => 0,
                        'accuracy' => 0,
                        'startperiod' => $head->StartPeriod ?? $head->Startperiod,
                        'endperiod' => $head->EndPeriod ?? $head->Endperiod,
                        'ordinal' => (int) ($child['order'] ?? ($childIndex + 1)),
                        'evaluatorremarks' => '',
                        'na' => 0,
                    ]);
                }
            }
        });
    }

    private function pruneOrphanProfessionalSkillChildren(EvaluatorHead $head): void
    {
        $parentUids = EvaluatorBody::query()
            ->where('headuid', $head->HeadID)
            ->where('code', 1)
            ->pluck('uid')
            ->map(fn($uid) => (int) $uid)
            ->all();

        EvaluatorBody::query()
            ->where('headuid', $head->HeadID)
            ->where('code', 0)
            ->when(
                !empty($parentUids),
                fn($query) => $query->whereNotIn('head', $parentUids),
                fn($query) => $query
            )
            ->delete();
    }

    private function persistProfessionalSkillChildren(
        array $children,
        EvaluatorHead $head,
        int $parentUid,
        array $parentUidByClientKey = []
    ): void {
        foreach ($children as $index => $row) {
            $notApplicable = !empty($row['na']);
            $attribute = trim((string) ($row['attribute'] ?? $row['title'] ?? ''));
            $resolvedParentUid = $parentUid;

            if (!empty($row['parent_client_key']) && isset($parentUidByClientKey[(string) $row['parent_client_key']])) {
                $resolvedParentUid = (int) $parentUidByClientKey[(string) $row['parent_client_key']];
            } elseif (!empty($row['parent_uid'])) {
                $resolvedParentUid = (int) $row['parent_uid'];
            } elseif (!empty($row['head'])) {
                $resolvedParentUid = (int) $row['head'];
            }

            if (($row['action'] ?? null) === 'delete') {
                if (!empty($row['uid'])) {
                    EvaluatorBody::query()
                        ->where('headuid', $head->HeadID)
                        ->where('uid', $row['uid'])
                        ->delete();
                }

                continue;
            }

            if (empty($row['uid'])) {
                if ($attribute === '') {
                    continue;
                }

                EvaluatorBody::query()->create([
                    'empid' => $head->EmpID,
                    'headuid' => $head->HeadID,
                    'head' => $resolvedParentUid,
                    'code' => 0,
                    'sub' => 0,
                    'attribute' => $attribute,
                    'remarks' => '',
                    'type' => $head->Type,
                    'punctual' => $notApplicable ? 0 : (int) ($row['punctual'] ?? 0),
                    'accuracy' => $notApplicable ? 0 : (int) ($row['accuracy'] ?? 0),
                    'startperiod' => $head->Startperiod,
                    'endperiod' => $head->Endperiod,
                    'ordinal' => (int) ($row['ordinal'] ?? ($index + 1)),
                    'evaluatorremarks' => (string) ($row['evaluatorremarks'] ?? $row['remarks'] ?? ''),
                    'na' => $notApplicable ? 1 : 0,
                ]);

                continue;
            }

            $bodyUpdate = [
                'punctual' => $notApplicable ? 0 : (int) ($row['punctual'] ?? 0),
                'accuracy' => $notApplicable ? 0 : (int) ($row['accuracy'] ?? 0),
                'na' => $notApplicable ? 1 : 0,
            ];

            if ($attribute !== '') {
                $bodyUpdate['attribute'] = $attribute;
                $bodyUpdate['ordinal'] = (int) ($row['ordinal'] ?? ($index + 1));
            }

            if (array_key_exists('evaluatorremarks', $row) || array_key_exists('remarks', $row)) {
                $bodyUpdate['evaluatorremarks'] = (string) ($row['evaluatorremarks'] ?? $row['remarks'] ?? '');
            }

            EvaluatorBody::query()
                ->where('headuid', $head->HeadID)
                ->where('uid', $row['uid'])
                ->update($bodyUpdate);
        }
    }

    private function replacePositionProfileJobDescription(EvaluatorHead $head, array $validated): void
    {
        $positionName = trim((string) ($head->Position ?? ''));

        if ($positionName === '') {
            return;
        }

        $position = Position::query()
            ->whereRaw('RTRIM(LTRIM(Positn)) = ?', [$positionName])
            ->first();

        if (!$position) {
            return;
        }

        $rows = $validated['jd_override']['responsibilities']
            ?? $validated['jd_responsibilities']
            ?? $validated['professionalSkills']
            ?? [];

        $hierarchy = $this->normalizePositionProfileJobDescriptionHierarchy($rows);

        if (empty($hierarchy)) {
            return;
        }

        $hasExistingRows = JobDescription::query()
            ->where('position_id', $position->PosID)
            ->exists();

        if ($hasExistingRows) {
            JobDescription::query()
                ->where('position_id', $position->PosID)
                ->delete();
        }

        $this->insertPositionProfileJobDescriptionHierarchy(
            (int) $position->PosID,
            $hierarchy,
            $validated['UserID'] ?? null
        );
    }

    private function normalizePositionProfileJobDescriptionHierarchy($rows): array
    {
        return collect($rows)
            ->map(function ($row, $index) {
                $description = $this->extractJobDescriptionText($row);

                if ($description === '') {
                    return null;
                }

                $children = collect($row['children'] ?? $row['subDescription'] ?? $row['sub_description'] ?? [])
                    ->map(function ($child, $childIndex) {
                        $childDescription = $this->extractJobDescriptionText($child);

                        if ($childDescription === '') {
                            return null;
                        }

                        return [
                            'description' => $childDescription,
                            'order' => (int) ($child['order'] ?? $child['ordinal'] ?? ($childIndex + 1)),
                        ];
                    })
                    ->filter()
                    ->unique(fn($child) => strtolower($child['description']))
                    ->sortBy('order')
                    ->values()
                    ->all();

                return [
                    'description' => $description,
                    'order' => (int) ($row['order'] ?? $row['ordinal'] ?? ($index + 1)),
                    'children' => $children,
                ];
            })
            ->filter()
            ->unique(fn($row) => strtolower($row['description']))
            ->sortBy('order')
            ->values()
            ->all();
    }

    private function extractJobDescriptionText($row): string
    {
        return trim((string) (
            $row['description']
            ?? $row['attribute']
            ?? $row['title']
            ?? $row['desc']
            ?? ''
        ));
    }

    private function insertPositionProfileJobDescriptionHierarchy(int $positionId, array $hierarchy, $userId): void
    {
        foreach ($hierarchy as $parentIndex => $parent) {
            $parentId = JobDescription::query()->insertGetId([
                'position_id' => $positionId,
                'head' => 0,
                'type' => 1,
                'order' => (int) ($parent['order'] ?? ($parentIndex + 1)),
                'desc' => $parent['description'],
                'remarks' => '',
                'added_by' => $userId,
            ]);

            foreach ($parent['children'] ?? [] as $childIndex => $child) {
                JobDescription::query()->create([
                    'position_id' => $positionId,
                    'head' => $parentId,
                    'type' => 2,
                    'order' => (int) ($child['order'] ?? ($childIndex + 1)),
                    'desc' => $child['description'],
                    'remarks' => '',
                    'added_by' => $userId,
                ]);
            }
        }
    }

    private function resolveEvaluatorSlot(EvaluatorHead $head, int $fallbackSlot): int
    {
        $forwardTo = (int) ($head->Forwardto ?? 0);

        if ((int) ($head->ApprLevel ?? -1) === 3 && $forwardTo > 0 && $forwardTo === (int) ($head->Firstevaluate ?? 0)) {
            return 0;
        }

        if ((int) ($head->ApprLevel ?? -1) === 2 && $forwardTo > 0 && $forwardTo === (int) ($head->Secondevaluate ?? 0)) {
            return 1;
        }

        if ((int) ($head->ApprLevel ?? -1) === 1 && $forwardTo > 0 && $forwardTo === (int) ($head->Thirdevaluate ?? 0)) {
            return 2;
        }

        if ($forwardTo > 0 && $forwardTo === (int) ($head->Firstevaluate ?? 0)) {
            return 0;
        }

        if ($forwardTo > 0 && $forwardTo === (int) ($head->Secondevaluate ?? 0)) {
            return 1;
        }

        if ($forwardTo > 0 && $forwardTo === (int) ($head->Thirdevaluate ?? 0)) {
            return 2;
        }

        return $fallbackSlot;
    }

    private function evaluationWorkflowUpdates(EvaluatorHead $head, int $slot, bool $postFinal): array
    {
        $signatureUpdates = $this->evaluationDateUpdate($slot);

        if ($postFinal && $this->isFinalEvaluatorSlot($head, $slot)) {
            return array_merge($signatureUpdates, [
                'Final' => 1,
                'Forwardto' => 0,
                'ApprLevel' => 1,
            ]);
        }

        $nextSlot = $this->nextEvaluatorSlot($head, $slot);
        $forwardTo = $nextSlot === null ? 0 : $this->evaluatorEmployeeId($head, $nextSlot);

        return array_merge(
            $signatureUpdates,
            [
                'Forwardto' => $forwardTo,
            ],
            $this->approvalStateFromEvaluatorSlot($nextSlot)
        );
    }

    private function evaluationDateUpdate(int $slot): array
    {
        $today = now()->toDateString();

        return match ($slot) {
            1 => ['Secondevaluatedate' => $today],
            2 => ['Thirdevaluatedate' => $today],
            default => ['Firstevaluatedate' => $today],
        };
    }

    private function nextEvaluatorSlot(EvaluatorHead $head, int $slot): ?int
    {
        $evaluatorIds = [
            (int) ($head->Firstevaluate ?? 0),
            (int) ($head->Secondevaluate ?? 0),
            (int) ($head->Thirdevaluate ?? 0),
        ];

        foreach ($evaluatorIds as $index => $evaluatorId) {
            if ($index > $slot && $evaluatorId > 0) {
                return $index;
            }
        }

        return null;
    }

    private function approvalStateFromEvaluatorSlot(?int $slot): array
    {
        return match ($slot) {
            0 => ['ApprLevel' => 3],
            1 => ['ApprLevel' => 2],
            2 => ['ApprLevel' => 1],
            default => [
                'ApprLevel' => 1,
                'Final' => 0,
            ],
        };
    }

    private function evaluatorEmployeeId(EvaluatorHead $head, int $slot): int
    {
        return match ($slot) {
            1 => (int) ($head->Secondevaluate ?? 0),
            2 => (int) ($head->Thirdevaluate ?? 0),
            default => (int) ($head->Firstevaluate ?? 0),
        };
    }

    private function finalEvaluatorSlot(EvaluatorHead $head): int
    {
        if ((int) ($head->Thirdevaluate ?? 0) > 0) {
            return 2;
        }

        if ((int) ($head->Secondevaluate ?? 0) > 0) {
            return 1;
        }

        return 0;
    }

    private function isFinalEvaluatorSlot(EvaluatorHead $head, int $slot): bool
    {
        return $slot === $this->finalEvaluatorSlot($head);
    }

    private function isThirdEvaluatorSlot(int $slot): bool
    {
        return $slot === 2;
    }




    private function resolveReassignedForwardTo(array $oldEvaluators, array $newEvaluators, int $requestedForwardTo): int
    {
        $oldForwardTo = (int) ($oldEvaluators['forwardto'] ?? 0);
        $newEvaluatorIds = [
            (int) ($newEvaluators['first'] ?? 0),
            (int) ($newEvaluators['second'] ?? 0),
            (int) ($newEvaluators['third'] ?? 0),
        ];

        foreach (['first', 'second', 'third'] as $slot) {
            if ($oldForwardTo > 0 && $oldForwardTo === (int) ($oldEvaluators[$slot] ?? 0)) {
                $slotForwardTo = (int) ($newEvaluators[$slot] ?? 0);

                return $slotForwardTo > 0
                    ? $slotForwardTo
                    : $this->firstAssignedEvaluatorId(...$newEvaluatorIds);
            }
        }

        if ($requestedForwardTo > 0 && in_array($requestedForwardTo, $newEvaluatorIds, true)) {
            return $requestedForwardTo;
        }

        if ($oldForwardTo > 0 && in_array($oldForwardTo, $newEvaluatorIds, true)) {
            return $oldForwardTo;
        }

        return $this->firstAssignedEvaluatorId(...$newEvaluatorIds);
    }

    private function lockedEvaluatorSlotMessage(EvaluatorHead $head, array $newEvaluators): ?string
    {
        $firstEvaluated = $this->hasEvaluationDate($head->Firstevaluatedate ?? null);
        $secondEvaluated = $this->hasEvaluationDate($head->Secondevaluatedate ?? null);
        $thirdEvaluated = $this->hasEvaluationDate($head->Thirdevaluatedate ?? null);
        $slots = [
            'first' => [
                'label' => 'First evaluator',
                'locked' => $firstEvaluated || $secondEvaluated || $thirdEvaluated,
                'old' => (int) ($head->Firstevaluate ?? 0),
                'new' => (int) ($newEvaluators['first'] ?? 0),
            ],
            'second' => [
                'label' => 'Second evaluator',
                'locked' => $secondEvaluated || $thirdEvaluated,
                'old' => (int) ($head->Secondevaluate ?? 0),
                'new' => (int) ($newEvaluators['second'] ?? 0),
            ],
            'third' => [
                'label' => 'Final evaluator',
                'locked' => $thirdEvaluated,
                'old' => (int) ($head->Thirdevaluate ?? 0),
                'new' => (int) ($newEvaluators['third'] ?? 0),
            ],
        ];

        foreach ($slots as $slot) {
            if ($slot['locked'] && $slot['old'] !== $slot['new']) {
                return $slot['label'] . ' can no longer be changed because this or a later evaluation is already completed.';
            }
        }

        return null;
    }

    private function hasEvaluationDate($value): bool
    {
        $dateValue = trim((string) ($value ?? ''));

        return $dateValue !== '' && $dateValue !== '-';
    }

    private function firstAssignedEvaluatorId(int ...$evaluatorIds): int
    {
        foreach ($evaluatorIds as $evaluatorId) {
            if ($evaluatorId > 0) {
                return $evaluatorId;
            }
        }

        return 0;
    }

    private function approvalLevelForForwardTo(int $forwardTo, int $firstEvaluator, int $secondEvaluator, int $thirdEvaluator): int
    {
        if ($forwardTo > 0 && $forwardTo === $firstEvaluator) {
            return 3;
        }

        if ($forwardTo > 0 && $forwardTo === $secondEvaluator) {
            return 2;
        }

        if ($forwardTo > 0 && $forwardTo === $thirdEvaluator) {
            return 1;
        }

        return 1;
    }

    private function formatEvaluatorAssignmentHistory(array $assignment): string
    {
        $employeeIds = collect($assignment)
            ->filter(fn($employeeId, $slot) => $slot !== 'forwardto' && (int) $employeeId > 0)
            ->map(fn($employeeId) => (int) $employeeId)
            ->unique()
            ->values()
            ->all();

        $employees = $employeeIds === []
            ? collect()
            : EmployeeInformation::query()
            ->select('EmpID', DB::raw('RTRIM(Wname) as Wname'))
            ->whereIn('EmpID', $employeeIds)
            ->get()
            ->keyBy(fn($employee) => (int) $employee->EmpID);

        $formatSlot = function (string $label, int $employeeId) use ($employees): string {
            if ($employeeId <= 0) {
                return $label . ': Not Assigned';
            }

            $name = $this->clean($employees->get($employeeId)?->Wname ?? '');

            return $label . ': ' . ($name ?: ('Employee #' . $employeeId));
        };

        return implode(', ', [
            $formatSlot('First', (int) ($assignment['first'] ?? 0)),
            $formatSlot('Second', (int) ($assignment['second'] ?? 0)),
            $formatSlot('Final', (int) ($assignment['third'] ?? 0)),
            'Forwardto: ' . (int) ($assignment['forwardto'] ?? 0),
        ]);
    }


    private function deleteEvaluationRows(int $headId): void
    {
        DB::connection('sqlsrv')
            ->table('tEvaluatorremarks')
            ->where('headuid', $headId)
            ->delete();

        EvaluatorBody::where('headuid', '=', $headId)->delete();
    }

    private function formatDeleteRequestPeriod($startPeriod, $endPeriod): string
    {
        $start = $this->formatDeleteRequestDate($startPeriod, 'F Y');
        $end = $this->formatDeleteRequestDate($endPeriod, 'F Y');

        return trim(implode(' - ', array_filter([$start, $end]))) ?: '-';
    }

    private function formatDeleteRequestDate($value, string $format = 'Y-m-d'): string
    {
        $dateValue = trim((string) ($value ?? ''));

        if ($dateValue === '') {
            return '';
        }

        try {
            return Carbon::parse($dateValue)->format($format);
        } catch (\Throwable $error) {
            return $dateValue;
        }
    }
    private function recordHistory($userId, $employeeId, string $actionType): void
    {
        app(TransactionHistoryService::class)->record((object) [
            'program_name' => self::HISTORY_PROGRAM_NAME,
            'action_type' => $actionType,
            'UserID' => $userId,
            'employee' => $employeeId,
        ]);
    }

    private function getEvaluationHeadForHistory(int|string $headId): ?object
    {
        return EvaluatorHead::query()
            ->select([
                'HeadID',
                'EmpID',
                'StartPeriod',
                'EndPeriod',
                DB::raw('RTRIM(Type) as Type'),
            ])
            ->where('HeadID', $headId)
            ->first();
    }

    private function formatHistoryPeriod(object $head): string
    {
        return $this->clean($head->StartPeriod) . ' to ' . $this->clean($head->EndPeriod);
    }

    private function formatEvaluationHistoryAction(string $action, ?object $head, array $fallback): string
    {
        $employeeId = $head?->EmpID ?? $fallback['empid'];
        $headId = $head?->HeadID ?? '';
        $periodCover = $head
            ? $this->formatHistoryPeriod($head)
            : $this->clean($fallback['to'] ?? '') . ' to ' . $this->clean($fallback['from'] ?? '');
        $evaluationType = $this->clean($head?->Type ?? $fallback['etype'] ?? '');

        return $action . ' for Employee # ' . $employeeId
            . ' with ID ' . $headId
            . ', period cover [' . $periodCover . ']'
            . ' and evaluation type [' . $evaluationType . ']';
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
                'eh.Final',
                'eh.ApprLevel',
                'eh.Forwardto',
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
            ->whereRaw('COALESCE(eh.is_deleted, 0) = ?', [0])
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
                'employee_id' => (int) $head->EmpID,
                'employee_name' => $this->clean($head->EmployeeName),
                'branch' => $this->clean($head->Branch ?: $head->Division),
                'division' => $this->clean($head->Division),
                'department' => $this->clean($head->Department),
                'position' => $this->clean($head->Position),
                'period_covered' => $this->formatPeriodCovered($head->StartPeriod, $head->EndPeriod),
                'evaluation_type' => $this->clean($head->EvaluationType),
                'years_in_service' => $this->formatYearsInCurrentPosition(
                    $head->dHired,
                    $head->YearsinService,
                    $head->EndPeriod
                ),
                'company' => $this->clean($head->Company),
                'is_posted' => (int) ($head->Final ?? 0) === 1,
                'status' => (int) ($head->Final ?? 0),
                'approval_level' => (int) ($head->ApprLevel ?? 0),
                'forward_to' => (int) ($head->Forwardto ?? 0),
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
                'employmentAction' => $this->normalizeEmploymentAction($remarks?->status ?? null),
                'employment_status_options' => $this->buildEmploymentStatusOptions($remarks?->status ?? null),
                'transfer_options' => $this->buildTransferOptions($remarks?->transfer ?? null),
            ],
            'summary' => $summary,
            'personnelActionSignatory' => $this->personnelActionSignatory($head->Company),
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
                    'uid' => (int) $parent->parent_uid,
                    'attribute' => $this->clean($parent->parent_attribute),
                    'ordinal' => (int) ($parent->parent_ordinal ?? 0),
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
                        'uid' => (int) $row->child_uid,
                        'attribute' => $this->clean($row->child_attribute),
                        'ordinal' => (int) ($row->child_ordinal ?? 0),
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
                'uid' => (int) $row->uid,
                'ordinal' => (int) ($row->ordinal ?? 0),
                'sub' => $this->clean($row->sub),
                'attribute' => $this->clean($row->attribute),
                'punctual' => (int) ($row->punctual ?? 0),
                'accuracy' => (int) ($row->accuracy ?? 0),
            ])
            ->all();
    }

    private function ratingWeight(int|string|null $rating): float
    {
        return match ((int) $rating) {
            1 => 6.5,
            2 => 7.5,
            3 => 8.5,
            4 => 10.0,
            default => 0.0,
        };
    }

    private function roundScore(float|int $value): float
    {
        return round((float) $value, 2);
    }

    private function wholeScore(float|int $value): int
    {
        return (int) $value;
    }

    private function calculateProfessionalScore(int $headId): float
    {
        $rows = EvaluatorBody::query()
            ->where('headuid', $headId)
            ->where(function ($query) {
                $query->where('code', 0)
                    ->orWhere(function ($parentQuery) {
                        $parentQuery->where('code', 1)
                            ->whereNotExists(function ($childQuery) {
                                $childQuery->select(DB::raw(1))
                                    ->from('tEvaluatorbody as child')
                                    ->whereColumn('child.headuid', 'tEvaluatorbody.headuid')
                                    ->whereColumn('child.head', 'tEvaluatorbody.uid')
                                    ->where('child.code', 0);
                            });
                    });
            })
            ->where(function ($query) {
                $query->whereNull('na')
                    ->orWhere('na', '!=', 1);
            })
            ->get(['punctual', 'accuracy']);

        $scoreBase = $rows->count() * 2 * 10;

        if ($scoreBase === 0) {
            return 0.0;
        }

        $totalCode = $rows->sum(
            fn($row) => $this->ratingWeight($row->punctual) + $this->ratingWeight($row->accuracy)
        );

        $score = round($totalCode * 0.6, 2);
        $scoreDivided = round($score / $scoreBase, 2);
        $totalScore = $scoreDivided * 100;

        return $this->roundScore($totalScore);
    }

    private function calculateAttributeScore(int $headId, int $code): float
    {
        $rows = EvaluatorBody::query()
            ->where('headuid', $headId)
            ->where('code', $code)
            ->get(['accuracy']);

        // $totalCode = $rows->sum(fn($row) => $this->ratingWeight($row->accuracy));

        //di ko gets why divided by 90 pa, this is very weird.
        // $score = round($totalCode * 0.2, 2);
        // $scoreDivided = round($score / 90, 2);
        // $totalScore = $scoreDivided * 100;

        $totalScore = $this->computeWeightedScoreForWorkAndPersonalAttrib($rows, 20); // 20% ung cap

        return $this->roundScore($totalScore);
    }

    private function computeWeightedScoreForWorkAndPersonalAttrib(Collection $rows, float $sectionWeight = 20): float
    {
        $totalScore = $rows->sum(
            fn($row) => $this->ratingWeight($row->accuracy)
        ); // convert scores muna into their respective rating na tunay

        $maxScore = $rows->count() * 10; // assume the perfect score. so 10 naman yung max rating multiplied by dami ng questions para makuha perfect na score

        return $maxScore > 0
            ? round(($totalScore / $maxScore) * $sectionWeight, 2) // tapos score na nakuha divided by the perfect multiplied by 20% para makuha ung tama.
            : 0;
    }

    private function calculateEvaluationScores(int $headId): array
    {
        $professional = $this->calculateProfessionalScore($headId);
        $work = $this->calculateAttributeScore($headId, 2);
        $personal = $this->calculateAttributeScore($headId, 3);

        return [
            'professional' => $this->wholeScore($professional),
            'work' => $this->wholeScore($work),
            'personal' => $this->wholeScore($personal),
            'total' => min(
                $this->wholeScore($professional + $work + $personal),
                100
            ),
        ];
    }

    public function computeEvaluationScores()
    {
        $data = [];

        $affected = EvaluatorHead::select('HeadID')
            ->where('PerAttrib', '>', 20)
            ->orderBy('HeadID', 'desc')
            ->get();

        foreach ($affected as $row) {

            $scores = $this->calculateEvaluationScores($row->HeadID);

            $data[] =
                array_merge([
                    'headid' => $row->HeadID,

                ], (array) $scores);

            $fixer = (array) $scores;
            //fix scores on head id.
            // EvaluatorHead::where('HeadID', $row->HeadID)
            //     ->update(
            //         [
            //             'ProfAttrib' => $fixer['professional'],
            //             'WorkAttrib' => $fixer['work'],
            //             'PerAttrib' => $fixer['personal'],
            //             'TotalRate' => $fixer['total'],
            //         ]
            //     );
        }

        return response()->json($data);
    }

    private function buildEvaluators(object $head, ?object $remarks): array
    {
        $slots = [
            [
                'label' => 'First Evaluator',
                'slot' => 0,
                'employee_id' => $head->Firstevaluate,
                'date' => $head->Firstevaluatedate,
                'name_field' => 'firstevaluator',
                'strengths_field' => 'strengths1',
                'weaknesses_field' => 'weaknesses1',
                'recommendation_field' => 'recommendation1',
            ],
            [
                'label' => 'Second Evaluator',
                'slot' => 1,
                'employee_id' => $head->Secondevaluate,
                'date' => $head->Secondevaluatedate,
                'name_field' => 'secondevaluator',
                'strengths_field' => 'strengths',
                'weaknesses_field' => 'weaknesses',
                'recommendation_field' => 'recommendation',
            ],
            [
                'label' => 'Third Evaluator',
                'slot' => 2,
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
                'slot' => $slot['slot'],
                'employee_id' => $employeeId,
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

    private function evaluatorRemarkFields(int $slot): array
    {
        return match ($slot) {
            1 => [
                'strengths' => 'strengths',
                'weaknesses' => 'weaknesses',
                'recommendations' => 'recommendation',
                'evaluator' => 'secondevaluator',
            ],
            2 => [
                'strengths' => 'mstrength',
                'weaknesses' => 'mweaknesses',
                'recommendations' => 'mrecommendation',
                'evaluator' => 'thirdevaluator',
            ],
            default => [
                'strengths' => 'strengths1',
                'weaknesses' => 'weaknesses1',
                'recommendations' => 'recommendation1',
                'evaluator' => 'firstevaluator',
            ],
        };
    }

    private function buildSummaryRatings(object $head): array
    {
        $scores = $this->calculateEvaluationScores((int) $head->HeadID);
        $professional = $scores['professional'];
        $work = $scores['work'];
        $personal = $scores['personal'];
        $total = $scores['total'];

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

    private function buildExtractPdfRating(float|int $totalRate): array
    {
        $rate = round($totalRate);
        $style = 'color:black;';

        if ($rate >= 85) {
            $adjectival = 'VERY SATISFACTORY';
        } elseif ($rate >= 75) {
            $adjectival = 'SATISFACTORY';
        } elseif ($rate >= 60) {
            $adjectival = 'FAIR';
        } else {
            $adjectival = 'BELOW AVERAGE';
            $style = 'color:red;';
        }

        return [
            'adjectival' => $adjectival,
            'style' => $style,
        ];
    }

    private function employmentActionOptionsForType(?string $type): array
    {
        return match (strtolower($this->clean($type))) {
            '2nd month', '3rd month', '5th month' => [
                'For Continuation of Probationary Status',
                'For Regularization Status',
                'End of Contract',
            ],
            'for promotion', 'promotion' => [
                'For Extension of 3 Months',
                'Recommended for the Position',
            ],
            default => [],
        };
    }

    private function requiresEmploymentAction(?string $type): bool
    {
        return $this->employmentActionOptionsForType($type) !== [];
    }

    private function normalizeEmploymentAction(?string $action): string
    {
        $value = $this->clean($action);

        return match (strtolower($value)) {
            'for extension of 3 months' => 'For Extension of 3 Months',
            default => $value,
        };
    }

    private function resolveEmploymentAction(array $evaluationRemarks): string
    {
        return $this->normalizeEmploymentAction(
            $evaluationRemarks['employmentAction'] ?? null
        );
    }

    private function validateEmploymentAction(array &$validated, EvaluatorHead $head, bool $requireComplete): ?string
    {
        $options = $this->employmentActionOptionsForType($head->Type);

        if ($options === []) {
            return null;
        }

        $action = $this->resolveEmploymentAction($validated['evaluationRemarks'] ?? []);

        if (blank($action)) {
            if ($requireComplete) {
                return 'Employment Action is required.';
            }

            $validated['evaluationRemarks']['employmentAction'] = '';
            return null;
        }

        if (!in_array($action, $options, true)) {
            return 'Employment Action is invalid for this evaluation type.';
        }

        $validated['evaluationRemarks']['employmentAction'] = $action;

        return null;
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

    private function personnelActionSignatory(?string $company): array
    {
        $president = ExecutivePositions::select(
            DB::raw('RTRIM(name) as name'),
            'position'
        )
            ->where('company', '=', trim($this->clean($company)))
            ->where('position', 'like', '%PRESIDENT%')
            ->orderBy('EmpID', 'asc')
            ->first();

        return [
            'name' => $this->clean($president?->name ?? 'NUMERIANO B. RODRIN'),
            'position' => $this->clean($president?->position ?? 'President & COO'),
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

    private function formatYearsInCurrentPosition($dateHired, $storedYears, $endPeriod = null): string
    {
        try {
            if (filled($dateHired)) {
                $start = Carbon::parse($dateHired)->startOfDay();
                $end = filled($endPeriod)
                    ? Carbon::createFromFormat('Y-m', trim((string) $endPeriod))->endOfMonth()
                    : now();

                if ($end->lt($start)) {
                    return '0 MONTHS';
                }

                $years = $start->diffInYears($end);
                $months = $start->copy()->addYears($years)->diffInMonths($end);

                return $this->formatYearMonthDuration($years, $months);
            }
        } catch (\Throwable $error) {
            //
        }

        if (filled($storedYears) && is_numeric($storedYears)) {
            $years = (int) $storedYears;
            return $this->formatYearMonthDuration($years, 0);
        }

        return '';
    }

    private function formatYearMonthDuration(int $years, int $months): string
    {
        $parts = [];

        if ($years > 0) {
            $parts[] = $years . ' ' . ($years === 1 ? 'YEAR' : 'YEARS');
        }

        if ($months > 0 || $parts === []) {
            $parts[] = $months . ' ' . ($months === 1 ? 'MONTH' : 'MONTHS');
        }

        return implode(' AND ', $parts);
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

    private function buildJobDescriptionTree($rows): array
    {
        $parents = $rows
            ->filter(fn($row) => (int) $row->type === 1 || (int) $row->head === 0)
            ->sortBy([
                ['order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $children = $rows
            ->filter(fn($row) => (int) $row->type === 2 && (int) $row->head !== 0)
            ->groupBy(fn($row) => (int) $row->head);

        return $parents
            ->map(function ($parent) use ($children) {
                $parentChildren = $children
                    ->get((int) $parent->id, collect())
                    ->sortBy([
                        ['order', 'asc'],
                        ['id', 'asc'],
                    ])
                    ->values()
                    ->map(fn($child) => [
                        'id' => (int) $child->id,
                        'head' => (int) $child->head,
                        'type' => (int) $child->type,
                        'order' => (int) $child->order,
                        'desc' => $this->clean($child->desc),
                    ])
                    ->all();

                return [
                    'id' => (int) $parent->id,
                    'head' => (int) $parent->head,
                    'type' => (int) $parent->type,
                    'order' => (int) $parent->order,
                    'desc' => $this->clean($parent->desc),
                    'children' => $parentChildren,
                ];
            })
            ->all();
    }

    private function findPosition($positionId = null, ?string $positionName = null)
    {
        $query = Position::query();

        if (filled($positionId)) {
            $query->where('PosID', '=', $positionId);
        } else {
            $positionName = $this->clean($positionName);

            if ($positionName === '') {
                return null;
            }

            $query->whereRaw('LTRIM(RTRIM(Positn)) = ?', [$positionName]);
        }

        return $query->first();
    }

    private function getPositionJd(int $positionId, string $positionName): array
    {
        $profileRows = JobDescription::query()
            ->select([
                'id',
                'head',
                'type',
                'order',
                DB::raw("RTRIM(ISNULL([desc], '')) as [desc]"),
            ])
            ->where('position_id', '=', $positionId)
            ->orderByRaw('CASE WHEN head = 0 THEN [order] ELSE (SELECT [order] FROM lb_jobDescription parent WHERE parent.id = lb_jobDescription.head) END ASC')
            ->orderBy('type', 'asc')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($profileRows->isNotEmpty()) {
            return [
                'source' => 'position_profile',
                'data' => $this->buildJobDescriptionTree($profileRows),
            ];
        }

        $fallbackRows = $this->getJdByActingTitle($positionName);

        if ($fallbackRows->isNotEmpty()) {
            return [
                'source' => 'latest_evaluation',
                'data' => $this->buildEvaluatorBodyJobDescriptionTree($fallbackRows),
            ];
        }

        return [
            'source' => null,
            'data' => [],
        ];
    }

    private function getLatestEvalJdRows(string $position)
    {
        $latestEvaluation = EvaluatorHead::query()
            ->select('HeadID')
            ->whereRaw('LTRIM(RTRIM(Position)) = ?', [$position])
            ->whereRaw('COALESCE(is_deleted, 0) = ?', [0])
            ->orderByDesc('HeadID')
            ->first();

        if (!$latestEvaluation) {
            return collect();
        }

        return EvaluatorBody::query()
            ->select([
                'uid',
                'head',
                'code',
                'ordinal',
                DB::raw("RTRIM(ISNULL(attribute, '')) as attribute"),
            ])
            ->where('headuid', '=', $latestEvaluation->HeadID)
            ->whereNotIn('code', [2, 3])
            ->orderByRaw('CASE WHEN head = 0 THEN ordinal ELSE (SELECT ordinal FROM tEvaluatorbody parent WHERE parent.uid = tEvaluatorbody.head) END ASC')
            ->orderBy('code', 'desc')
            ->orderBy('ordinal', 'asc')
            ->orderBy('uid', 'asc')
            ->get();
    }

    private function getJdByActingTitle(string $position)
    {
        foreach ($this->getActingTitleNames($position) as $positionAlias) {
            $rows = $this->getLatestEvalJdRows($positionAlias);

            if ($rows->isNotEmpty()) {
                return $rows;
            }
        }

        return collect();
    }

    private function getActingTitleNames(string $position): array
    {
        $position = $this->clean($position);

        if ($position === '') {
            return [];
        }

        $withoutActing = preg_replace('/^acting(?:\s*[-\/]\s*|\s+)/i', '', $position);
        $aliases = [$position];

        if ($withoutActing !== $position) {
            $aliases[] = $withoutActing;
        } else {
            $aliases[] = 'ACTING ' . $position;
        }

        return array_values(array_unique(array_filter($aliases)));
    }

    private function buildEvaluatorBodyJobDescriptionTree($rows): array
    {
        $parents = $rows
            ->filter(fn($row) => (int) $row->code === 1 || (int) $row->head === 0)
            ->sortBy([
                ['ordinal', 'asc'],
                ['uid', 'asc'],
            ])
            ->values();

        $children = $rows
            ->filter(fn($row) => (int) $row->code !== 1 && (int) $row->head !== 0)
            ->groupBy(fn($row) => (int) $row->head);

        return $parents
            ->map(function ($parent, $parentIndex) use ($children) {
                $parentChildren = $children
                    ->get((int) $parent->uid, collect())
                    ->sortBy([
                        ['ordinal', 'asc'],
                        ['uid', 'asc'],
                    ])
                    ->values()
                    ->map(fn($child, $childIndex) => [
                        'id' => (int) $child->uid,
                        'head' => (int) $parent->uid,
                        'type' => 2,
                        'order' => (int) ($child->ordinal ?: $childIndex + 1),
                        'desc' => $this->clean($child->attribute),
                    ])
                    ->all();

                return [
                    'id' => (int) $parent->uid,
                    'head' => 0,
                    'type' => 1,
                    'order' => (int) ($parent->ordinal ?: $parentIndex + 1),
                    'desc' => $this->clean($parent->attribute),
                    'children' => $parentChildren,
                ];
            })
            ->all();
    }

    private function errorPayload(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
