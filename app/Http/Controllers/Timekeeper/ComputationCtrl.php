<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;

class ComputationCtrl extends Controller
{   

    public function processDTR()
    {

    }
    
    public function computeAbsent(string $tr_date)
    {
        $date = new DateTime($tr_date);

        $isAbsent = $this->renderedLogs == 0;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $this->getMinRenderedLogs()->format('H:m m-d-y') == $this->getMaxRenderedLogs()->format('H:m m-d-y');
        }

        $isTaApprove = $this->isTimeAdjustmentApprove();
        if ($isNoLogOut && !empty($isTaApprove) && $isTaApprove[0]->status == 3) {
            return 0;
        }

        $dateHired = new Carbon($this->dateHired);
        if ($dateHired->greaterThan($date)) {
            return 1;
        }

        if (!$this->requiredLogs || $this->getSuspension() || $this->isFlexible()) {
            return 0;
        }

        $absent = 0;
        $renderedHours = (int) $this->totalRenderedHours();

        if ($this->renderedLogs <= 1) {
            return 1;
        }

        if ($this->renderedLogs > 1) {
            if ($renderedHours <= (int) $this->totalRequiredHours() - 3) {
                if ($renderedHours >= 1 && $renderedHours < 3) {
                    $absent = 1;
                } else {
                    $absent = 0.5;
                }
            } else {
                $absent = 0;
            }
        }

        return $absent;
    }

    public function computeUnderTime(array $logs)
    {
        $isAbsent = $this->renderedLogs == 0;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $this->getMinRenderedLogs()->format('H:m m-d-y') == $this->getMaxRenderedLogs()->format('H:m m-d-y');
        }

        if ($isNoLogOut && $this->isTimeAdjustmentApprove()[0]->status == 3) {
            return 120;
        }

        if ($this->getWFH()) {
            return 0;
        }

        $totalUnderTime = 0;

        if ($isNoLogOut && $this->requiredLogs == 0) {
            return 0;
        }

        if ($this->requiredLogs == 0 || $this->renderedLogs <= 1 || !$this->getMinRenderedLogs() || $this->holiday) {
            return 0;
        }

        if ($this->requiredLogs == 4) {
            if ($this->level < 4) {
                if ($this->requiredLogs == 4) {
                    if ($this->renderedLogs < 4) {
                        if ($this->getMinRenderedLogs()->format('A') == "AM") {
                            $base = $this->getMaxRenderedLogs() <= $this->requiredLog2() ? $this->requiredLog2() : $this->getMaxRequiredLogs();
                            $totalUnderTime += $this->calculateUnderTime($base, $this->getMaxRenderedLogs());
                        } else {
                            $totalUnderTime += $this->calculateUnderTime($this->getMaxRequiredLogs(), $this->getMaxRenderedLogs());
                        }
                    }
                } else {
                    if ($this->getMinRenderedLogs()->format('A') == "AM") {
                        $totalUnderTime += $this->calculateUnderTime($this->getMaxRequiredLogs(), $this->getMaxRenderedLogs());
                    }
                }
            } else {
                if ($this->renderedLogs < 4) {
                    if ($this->getMinRenderedLogs()->format('A') == "AM") {
                        $totalUnderTime += $this->calculateUnderTime($this->requiredLog2(), $this->secondLog);
                    } else {
                        $totalUnderTime += $this->calculateUnderTime($this->getMaxRequiredLogs(), $this->getMaxRenderedLogs());
                    }
                } else {
                    $totalUnderTime += $this->calculateUnderTime($this->requiredLog2(), $this->secondLog);
                    $totalUnderTime += $this->calculateUnderTime($this->getMaxRequiredLogs(), $this->getMaxRenderedLogs());
                }
            }
        } else {
            $totalUnderTime += $this->calculateUnderTime($this->getMaxRequiredLogs(), $this->getMaxRenderedLogs());
        }

        return $totalUnderTime;
    }

    public function computeLates(string $tr_date)
    {
        $totalLates = 0;

        if ($this->requiredLogs == 0 || $this->renderedLogs <= 1 || $this->holiday) {
            // If Restday
            return 0;
        }

        if ($this->requiredLogs == 4) {
            if ($this->level < 4) {
                if ($this->getMinRenderedLogs()->format('A') == "AM") {
                    $totalLates += $this->calculateLates($this->getMinRequiredLogs(), $this->getMinRenderedLogs());
                } else {
                    $totalLates += $this->calculateLates($this->requiredLog3(), $this->getMinRenderedLogs());
                }
            } else {
                if ($this->renderedLogs < 4) {
                    if ($this->getMinRenderedLogs()->format('A') == "AM") {
                        $totalLates += $this->calculateLates($this->getMinRequiredLogs(), $this->getMinRenderedLogs());
                    } else {
                        $totalLates += $this->calculateLates($this->requiredLog3(), $this->getMinRenderedLogs());
                    }
                } else {
                    $totalLates += $this->calculateLates($this->getMinRequiredLogs(), $this->getMinRenderedLogs());
                    $totalLates += $this->calculateLates($this->requiredLog3(), $this->thirdLog());
                }
            }
        } else {
            if (!$this->getMinRenderedLogs()) {
                return 0;
            }
            if ($this->getMinRenderedLogs()->format('A') == "AM") {
                $totalLates += $this->calculateLates($this->getMinRequiredLogs(), $this->getMinRenderedLogs());
            } else {
                $totalLates += $this->calculateLates($this->renderedLogs == 2 ? $this->requiredLog1() : $this->requiredLog3(), $this->getMinRenderedLogs());
            }
        }

        return $totalLates;
    }

    public function getTotalHours($logs)
    {
        $date1 = $logs->min;
        $date2 = $logs->max;

        if (empty($date1) || empty($date2)) {
            return 0;
        }
        $interval = $date1->diff($date2);
        return $interval->format('%h');
    }

    public function computeMinutes($base_time, $end_time)
    {
        $minutes = 0;

        $date1 = new DateTime($base_time->format('Y-m-d H:i'));
        $date2 = new DateTime($end_time->format('Y-m-d H:i'));
        $interval = $date1->diff($date2);
        $minutes += $interval->format('%i');
        $minutes += $interval->format('%h') * 60;

        return $minutes;
    }

    public function isBetweenNightDiff(string $tr_date)
    {

        $nightdiff_time = [1, 2, 3, 4, 5, 6, 22, 23, 00];

        $date = new DateTime($tr_date);
        $time = $date->format('H');

        return in_array((int) $time, $nightdiff_time);
    }


}
