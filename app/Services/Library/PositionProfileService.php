<?php

namespace App\Services\Library;

use App\Models\Libraries\JobDescription;
use App\Models\Libraries\Position;

class PositionProfileService
{
    public function getProfileData(string|int|null $positionId): ?array
    {
        if (blank($positionId)) {
            return null;
        }

        $position = Position::find($positionId);

        if (empty($position)) {
            return null;
        }

        $jobDescription = JobDescription::where('position_id', '=', $position->PosID)
            ->where('type', '=', 1)
            ->orderBy('position_id')
            ->orderBy('order')
            ->get();

        foreach ($jobDescription as $jobDescriptionItem) {
            $jobDescriptionItem->subDescription = JobDescription::where('position_id', '=', $position->PosID)
                ->where('head', '=', $jobDescriptionItem->id)
                ->where('type', '=', 2)
                ->orderBy('position_id')
                ->orderBy('order')
                ->get();
        }

        return [
            'position' => $position,
            'job_description' => $jobDescription,
            'filename' => 'jobDescription_' . $position->PosID . '.pdf',
        ];
    }
}
