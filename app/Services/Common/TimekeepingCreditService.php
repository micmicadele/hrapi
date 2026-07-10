<?php

namespace App\Services\Common;

use DateTime;

class TimekeepingCreditService
{
    public function computeWFH($result, $timeIdDetails, object $employeeInfo)
    {
        $isRestDay = $timeIdDetails['no_of_logs'] == 0;

        if (count($result) == 0 && $isRestDay) {
            return 0;
        }

        foreach ($result as $value) {
            if (((int) explode('_', $value->Projcode)[0]) == $employeeInfo->EmpID) {
                return number_format((float) $value->noofday, 1);
            }

            return 0;
        }
    }

    public function computeLeave($timeIdDetails, $dtrDetails, $leave, $credit, $businessTrip, $overtime)
    {
        $isRestDay = $timeIdDetails['no_of_logs'] == 0;

        if (count($leave) == 0 || $isRestDay) {
            return 0;
        }

        if ($credit == 0.5) {
            return 0.5;
        }

        if (strpos($leave[0]->NumDays, '0.5') !== false && count($leave) == 1) {
            $numOfLogs = $timeIdDetails['no_of_logs'] >= 2;
            $totalHours = app(TimekeepingMathService::class)->getTotalHours($dtrDetails['min_and_max_logs']);
            $halfDayDtr = $totalHours <= 6 && $totalHours > 0;

            if (($halfDayDtr && $numOfLogs) || (float) $businessTrip == 0.5 || count($overtime) > 0) {
                return 0.5;
            } elseif ($leave[0]->NumDays == 0.5 && !$halfDayDtr) {
                return 0.5;
            }

            return 0;
        }

        return 1;
    }

    public function computeBusinessTrip(object $employeeInfo, $officialBusiness, $dtrDetails, string $transactionDate)
    {
        if (!$officialBusiness) {
            return 0;
        }

        if ($officialBusiness?->EstNumDays == 0.5) {
            return 0.5;
        }

        $departure = new DateTime($officialBusiness?->dDepTime);
        $arrival = ($employeeInfo->LevelID <= 2)
            ? new DateTime($officialBusiness?->ExecArvDate)
            : new DateTime($officialBusiness?->dArvTime);

        if ($arrival > $departure) {
            if ($arrival->format('m-d-y') != $departure->format('m-d-y')) {
                if ($transactionDate == $arrival->format('Y-m-d')) {
                    $startOfArrivalDay = (clone $arrival)->setTime(0, 0);
                    $nextdayInterval = $startOfArrivalDay->diff($arrival);

                    if ($nextdayInterval->format('%h') < 4) {
                        return 0;
                    }
                }

                return 1;
            }

            $interval = $departure->diff($arrival);

            if ($interval->format('%h') <= 5 && $interval->format('%d') <= 1) {
                return 0.5;
            }
        }

        if (strpos($officialBusiness?->EstNumDays, '.5') !== false) {
            if ($dtrDetails['no_of_logs'] > 0 && app(TimekeepingMathService::class)->getTotalHours($dtrDetails['min_and_max_logs']) <= 5) {
                return 0.5;
            }
        }

        return 1;
    }

    public function getOTCodes($requiredLogs, $holiday, $workSuspension)
    {
        $sum = 0;
        $code = 0;

        if ($holiday['is_holiday']) {
            $sum += ($requiredLogs['is_required']) ? 0 : 2;
            $sum += ($holiday['details']->HolType == 'Legal') ? 3 : 0;
            $sum += ($holiday['details']->HolType == 'Special') ? 6 : 0;
        } elseif (!empty($workSuspension)) {
            $sum += 1;
        } else {
            $sum += ($requiredLogs['no_of_logs'] > 0) ? 1 : 2;
        }

        switch ($sum) {
            case 1:
                $code = 1;
                break;
            case 2:
                $code = 2;
                break;
            case 3:
                $code = 3;
                break;
            case 6:
                $code = 6;
                break;
            case 8:
                $code = 5;
                break;
            case 5:
                $code = 4;
                break;
            case 9:
                $code = 7;
                break;
            case 11:
                $code = 8;
                break;
            default:
                $code = 0;
                break;
        }

        return $code;
    }
}
