<?php

namespace App\Services\Tasks;

use App\Models\Tasks\BoxToolBody;
use Illuminate\Support\Facades\DB;

class BoxToolPrintService
{
    public function getIndividualPrintData(string|int|null $id): array
    {
        if (blank($id)) {
            return $this->error('No Data for this 9 Box Tool evaluation.', 400);
        }

        $head = $this->basePrintQuery()
            ->where('tBoxToolEval.id', '=', $id)
            ->first();

        if (empty($head)) {
            return $this->error('No Data for this 9 Box Tool evaluation.', 400);
        }

        return [
            'head' => $head,
            'filename' => '9BoxTools_evaluation_for_.' . $head->evaluated_name . '.pdf',
        ];
    }

    public function getOverallPrintData(string|int|null $headId): array
    {
        if (blank($headId)) {
            return $this->error('No Data for this 9 Box Tool evaluation.', 400);
        }

        $data = $this->basePrintQuery()
            ->where('tBoxToolEval.box_tool_head_id', '=', $headId)
            ->get();

        if ($data->count() === 0) {
            return $this->error('No Data for this 9 Box Tool evaluation.', 400);
        }

        return [
            'data' => $data,
            'filename' => '9BoxTools_Evaluation_ID#_.' . $headId . '.pdf',
        ];
    }

    private function basePrintQuery()
    {
        return BoxToolBody::select(
            DB::raw('RTRIM(evaluatee.wname) as evaluee_name'),
            DB::raw('RTRIM(evaluatee.positn) as positn'),
            DB::raw('RTRIM(evaluator.wname) as evaluated_name'),
            DB::raw('RTRIM(evaluator.positn) as evaluated_position'),
            'tBoxToolEval.*',
            'tBoxToolHead.year',
            'tBoxToolHead.period'
        )
            ->join('tBoxToolHead', 'tBoxToolHead.id', '=', 'tBoxToolEval.box_tool_head_id')
            ->join('tEmployee as evaluatee', 'evaluatee.empid', '=', 'tBoxToolHead.evaluee')
            ->join('tEmployee as evaluator', 'evaluator.empid', '=', 'tBoxToolEval.empid')
            ->where('tBoxToolEval.posted', '=', 1);
    }

    private function error(string $message, int $status): array
    {
        return [
            'message' => $message,
            'status' => $status,
        ];
    }
}
