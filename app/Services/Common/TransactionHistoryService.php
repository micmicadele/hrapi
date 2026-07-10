<?php

namespace App\Services\Common;

use App\Models\Other\HistoryTracker;

class TransactionHistoryService
{
    public function record(object|array $data): void
    {
        $payload = is_array($data) ? (object) $data : $data;

        HistoryTracker::create([
            'program_name' => $payload->program_name,
            'action_type' => $payload->action_type,
            'dateandtime' => date('Y-m-d H:i:s'),
            'empid' => $payload->UserID,
            'employee' => $payload->employee ?? null,
            'transaction_date' => $payload->transaction_date ?? null,
        ]);
    }
}
