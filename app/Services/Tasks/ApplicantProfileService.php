<?php

namespace App\Services\Tasks;

use App\Models\Tasks\ApplicantMonitoring;
use App\Models\Tasks\ManpowerRequest;
use DateTime;

class ApplicantProfileService
{
    public function getApplicantDetails(string|int|null $id): ?object
    {
        if (blank($id)) {
            return null;
        }

        $applicant = ApplicantMonitoring::where('id', $id)->first();

        if (empty($applicant)) {
            return null;
        }

        $mrfDetails = ManpowerRequest::select('rsdate', 'position', 'branch', 'lbBranch.BrAddress', 'lbBranch.Company')
            ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tmrf.branch')
            ->where('rsno', '=', str_pad((int) $applicant->mrfID, 8, '0', STR_PAD_LEFT))
            ->first();

        if (!empty($mrfDetails)) {
            $applicant->position = $mrfDetails->position;
            $applicant->branch = $mrfDetails->branch;
            $applicant->Company = $mrfDetails->Company;
            $applicant->BrAddress = $mrfDetails->BrAddress;
        }

        if (!empty($mrfDetails) && filled($applicant->dateHired)) {
            $mrfDate = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', (string) $mrfDetails->rsdate)));
            $dateHired = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', (string) $applicant->dateHired)));

            $interval = (new DateTime($mrfDate))->diff(new DateTime($dateHired));

            $applicant->dateHired = $dateHired;
            $applicant->no_of_days = $interval->format('%a');
        }

        return $applicant;
    }
}
