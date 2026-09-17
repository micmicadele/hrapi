<?php

namespace App\Services\Common;

use DateTime;

/**
 * Daily overtime and night-differential computation.
 *
 * Phase 3 of the OT/ND refactor: this is a faithful port of the legacy
 * ComputationCtrl::computeOverTime / computeNightDiff and their helpers.
 * Method bodies are unchanged apart from mechanical renames and the
 * extraction of nightDiffFlag(); no bug fixes yet (those land in Phase 5).
 *
 * Selected at runtime by config('timekeeper.overtime_engine'); the legacy
 * methods on ComputationCtrl remain the rollback target.
 */
class TimekeepingOvertimeService
{
    /** Night differential runs 22:00–06:00. */
    private const ND_START_HOUR = 22;
    private const ND_END_HOUR = 6;

    /**
     * Work must extend past 22:15 to earn night differential from 22:00.
     * A shift that merely brushes 22:00–22:15 does not qualify.
     */
    private const ND_GRACE_UNTIL = '22:15';

    /** Night differential is capped at 8 hours per day. */
    private const ND_DAILY_CAP_MINUTES = 480;

    /** Overtime is credited only if the day's total reaches one hour. */
    private const MIN_OT_MINUTES = 60;

    /** Rest-day / holiday overtime spanning a full shift loses one meal break. */
    private const MEAL_BREAK_MINUTES = 60;

    /** Overtime start times round up to the next quarter hour. */
    private const OT_ROUNDING_MINUTES = 15;

    /**
     * Supervisors and above (LevelID <= 3) are credited overtime only if the
     * day's total reaches three hours.
     * TODO: confirm with HR — this is inconsistent with the per-filing version
     * of the same rule, which was disabled ("ayaw na nila mag adjustment").
     */
    private const SUPERVISOR_MAX_LEVEL = 3;
    private const SUPERVISOR_MIN_OT_MINUTES = 180;

    /**
     * "ND" when either endpoint falls inside the night-differential window,
     * otherwise null. Replaces ~24 identical inline ternaries in the ported
     * code.
     */
    private function nightDiffFlag(DateTime $a, DateTime $b): ?string
    {
        return $this->isWithinNightDiff($a->format('Y-m-d H:i')) || $this->isWithinNightDiff($b->format('Y-m-d H:i'))
            ? 'ND'
            : null;
    }

    private function getTotalHours($logs)
    {
        return app(TimekeepingMathService::class)->getTotalHours($logs);
    }

    public function computeNightDiff(string $tr_date, object $ee_info, $rendered_logs, $required_logs, $ob, $overtime, $isHoliday, $isFlexi)
    {
        $total = 0;
        $date1 = null;
        $date2 = null;
        $computed_nd_in_regular_day = false;
        $isNoLogOut = '';

        $startND = new DateTime($tr_date);
        $startND->setTime(self::ND_START_HOUR, 0);
        $endND = new DateTime($startND->format('Y-m-d H:i'));
        $endND->setTime(self::ND_END_HOUR, 0);

        $nextDay = $required_logs['schedule']->NextDayLogOut == 1 ? true : false;

        $isRestDay = $required_logs['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;

        $maxRequiredLogs = $required_logs['min_and_max_logs']['max'];
        $minRequiredLogs = $required_logs['min_and_max_logs']['min'];

        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');
        }

        // return zero if 2 of them is missing // must be restday and holiday
        if ((int) $isAbsent + empty($ob) + (count($overtime) == 0) > 1 && ($isRestDay || $isHoliday)) {
            return 0;
        }

        // remove duplicate tFrom and tTo
        // use unique as collection manipulation that targets the duplicate tfrom and tto
        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        // check first if time logs is within the nd
        if (!$isRestDay && !$isHoliday && !$isAbsent) {

            $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
            $temp_endND->modify('+1 day');

            // this will act as nd regular day if ee have ob but no logout
            if (!empty($ob) && $isNoLogOut) {
                $ob_time1 = new DateTime($ob->dDepTime);
                $ob_time2 = new DateTime($ob->dArvTime);

                $date1 = $minRequiredLogs >= $ob_time1 ? $minRequiredLogs : $ob_time1;
                $date2 = $maxRequiredLogs <= $ob_time2 ? $maxRequiredLogs : $ob_time2;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

            // late night out regular day sched of nd
            if ($this->isWithinNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') > 21) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // morning out, next day regular sched of nd
            else if ($this->isWithinNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date2 >= $endND) {
                    $date2 = $startND;
                }

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // check if regular day is beyond the night diff
            else if ($minRequiredLogs <= $startND && $maxRequiredLogs >= $temp_endND) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // check if regular day early night diff
            else if ($this->isWithinNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $minRequiredLogs < $endND && $maxRequiredLogs > $endND) {
                $date1 = $minRenderedLogs > $minRequiredLogs ? $minRenderedLogs : $minRequiredLogs;
                $date2 = $endND;

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }
            // chec if regular day morning nd logout
            else if ($this->isWithinNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs < $startND ? $startND : $minRequiredLogs;
                $date2 = $maxRequiredLogs;

                $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

            // check if total is greater than 0
            if ($total > 0) {
                $computed_nd_in_regular_day = true;
            }
        }

        if (count($overtime) > 0) {

            foreach ($overtime as $ot) {

                $ot_from = new DateTime($ot->tFrom);
                $ot_to = new DateTime($ot->tTo);

                $isEarlyOTND = false;
                $isLateOTND = false;
                $inBetweenND = false;
                $isNextDayOTND = false;

                $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
                $temp_endND->modify('+1 day');

                if ($ot_from->format('Y-m-d') == $tr_date) {

                    if ($this->isWithinNightDiff($ot->tFrom) && $this->isWithinNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        // this is have rendered
                        $isEarlyOTND = $this->isWithinNightDiff($ot->tFrom) && $this->isWithinNightDiff($minRenderedLogs->format('Y-m-d H:i')) ? 1 : 0;
                        $isLateOTND = $this->isWithinNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        // this is no rendered
                        $isEarlyOTND = $this->isWithinNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isWithinNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

                    // this will check if time is in between night diff
                    if ($inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from > $date1) {
                                $date1 = $ot_from;
                            }

                            if ($ot_to < $date2) {
                                $date2 = $ot_to;
                            }
                        }

                        if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

                    // this will check if time within night diff and above 6am
                    if ($isEarlyOTND && $ot_from->format('H') < 6 && !$inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from >= $date1) {
                                $date1 = $ot_from;
                            }

                            $date2 = $ot_to <= $date2 ? $ot_to : $date2;

                            if ($date2 > $endND && $date2->format('Y-m-d') > $tr_date) {
                                $date2 = new DateTime($endND->format('Y-m-d H:i'));
                                $date2->modify('+1 day'); // +1d
                            } else if ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isWithinNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            //if there are rendered logs
                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }

                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    // this will check if time is below night diff (10pm) and within night diff
                    if ($isLateOTND && !$inBetweenND) {

                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isWithinNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0 || $rendered_logs['no_of_logs'] == 1) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot_from >= $ob_from ? $ot_from : $ob_from;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                            $date2 = $date2 > $temp_endND ? $temp_endND : $date2;

                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($isNextDayOTND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isWithinNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            //if there are rendered logs
                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $date1 = $ot_from;
                            $date2 = $ot_to;

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot->tFrom >= $ob_from ? $ob_from : $ot->tFrom;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot->tTo <= $ob_to ? $ob_to : $ot->tTo;
                            $date2 = $startND >= $date2 ? $startND : $date2;

                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($rendered_logs['no_of_logs'] > 0) {
                        // this will check if OT exceeds below 10pm and above 6am nextday -kerbs
                        if (($ot_from <= $startND && $ot_to >= $temp_endND) && ($minRenderedLogs <= $startND && $maxRenderedLogs >= $temp_endND)) {
                            $total += $this->computeSpanMinutes($startND, $temp_endND, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }

                if ($ot_from->format('Y-m-d') == $temp_endND->format('Y-m-d')) {

                    if ($this->isWithinNightDiff($ot->tFrom) && $this->isWithinNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        // this is have rendered
                        $isEarlyOTND = $this->isWithinNightDiff($ot->tFrom);
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        // this is no rendered
                        $isEarlyOTND = $this->isWithinNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isWithinNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

                    // this will check if time is in between night diff
                    if ($inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from > $date1) {
                                $date1 = $ot_from;
                            }

                            if ($ot_to < $date2) {
                                $date2 = $ot_to;
                            }
                        }

                        if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

                    // this will check if time within night diff and above 6am
                    if ($isEarlyOTND && $ot_from->format('H') < 6 && !$inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {

                            if ($ot_from >= $date1) {
                                $date1 = $ot_from;
                            }

                            $date2 = $ot_to <= $date2 ? $ot_to : $date2;

                            if ($date2 > $endND && $date2->format('Y-m-d') > $tr_date) {
                                $date2 = new DateTime($endND->format('Y-m-d H:i'));
                                $date2->modify('+1 day'); // +1d
                            } else if ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isWithinNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            //if there are rendered logs
                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } else if ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            //if there are no rendered logs
                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            // no need to check if below start night diff
                            // because it's already indicated that this is early ot nd - kerbs

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }
                            $total += $this->computeSpanMinutes($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }
            }
        } else {

            if ($nextDay == true && $computed_nd_in_regular_day == false) {

                $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
                $temp_endND->modify('+1 day');

                if (!$isAbsent && $temp_endND->format('Y-m-d') == $maxRenderedLogs->format('Y-m-d')) {
                    //if there are rendered logs
                    $date1 = $minRenderedLogs <= $startND ? $startND : $minRenderedLogs;
                    $date2 = $maxRenderedLogs >= $temp_endND ? $temp_endND : $maxRenderedLogs;

                    $total += $this->computeSpanMinutes($minRenderedLogs, $maxRenderedLogs, 'ND', $required_logs, $isHoliday);
                } else if ($isAbsent) {
                    //if there are no rendered logs
                    if (empty($ob)) {
                        return $total;
                    }

                    //if there are no rendered logs
                    $ob_from = new DateTime($ob->dDepTime);
                    $ob_to = new DateTime($ob->dArvTime);

                    $isEarlyND = $this->isWithinNightDiff($ob_from->format('Y-m-d H:i')) ? true : false;
                    $isLateND = $this->isWithinNightDiff($ob_to->format('Y-m-d H:i')) ? true : false;

                    if ($isEarlyND || $isLateND) {
                        $total += $this->computeSpanMinutes($ob_from, $ob_to, 'ND', $required_logs, $isHoliday);
                    }
                }
            }
        }

        if ($total > self::ND_DAILY_CAP_MINUTES) {
            return self::ND_DAILY_CAP_MINUTES;
        }

        return $total;
    }

    public function computeOverTime(string $tr_date, $required_logs, $rendered_logs, $ob, $isHoliday, $overtime, $isWFH, $ee_info, $leave)
    {
        $recordLookup = app(TimekeepingRecordLookupService::class);

        // CHECKER OF LEAVE IF THERES LEAVE CREDIT
        $leave_credits = 1;

        // get leaves
        $obt = app(TimekeepingCreditService::class)->computeBusinessTrip($ee_info, $ob, $rendered_logs, $tr_date);
        $sick_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'SICK'), $leave->sl, $obt, $overtime);
        $vacation_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'VACATION'), $leave->vl, $obt, $overtime);
        $emergency_leave = app(TimekeepingCreditService::class)->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'EMERGENCY'), $leave->vl, $obt, $overtime);

        if ($emergency_leave > 0 && $leave->el > 5) {
            $leave_credits = 0;
        }

        if ($sick_leave > 0 && $leave->sl <= 0) {
            $leave_credits = 0;
        }

        if ($vacation_leave > 0 && $leave->vl <= 0) {
            $leave_credits = 0;
        }

        $current_date = new DateTime($tr_date);

        $isRestDay = $required_logs['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = false;
        $totalOt = 0;
        $total_Ot = 0;
        // added next day out -kerbs
        $nextDay = $required_logs['schedule']->NextDayLogOut == 1;
        $nextday_required_out = $required_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['max']->format('Y-m-d') != $tr_date;

        // Check if user is absent and there is no log out
        if (!$isAbsent) {
            $formatted_min_rendered = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y');
            $formatted_max_rendered = $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');

            $rendered_no_of_logs = $rendered_logs['no_of_logs'];

            // condition tells us that no. of logs already are 3
            if ($rendered_no_of_logs == 3) {

                $logs = [
                    $rendered_logs['renderedLogs']['LOG1'],
                    $rendered_logs['renderedLogs']['LOG2'],
                    $rendered_logs['renderedLogs']['LOG3'],
                    $rendered_logs['renderedLogs']['LOG4'],
                ];

                $valid_logs = array_filter($logs, function ($log) {
                    return $log !== null;
                });

                // check if one of the logs are the same to other one
                for ($i = 0; $i < count($valid_logs) - 1; $i++) {
                    $current_log = $logs[$i];
                    $next_log = $logs[$i + 1];

                    if ($current_log->format('H') == $next_log->format('H')) {
                        $rendered_no_of_logs = 2;
                    }
                }
            }

            if ($rendered_no_of_logs == 3 && (int) $ee_info->LevelID == 4 ||  $formatted_min_rendered == $formatted_max_rendered) {
                $isNoLogOut = 1;
            }
        }

        // Initialize variables for required minimum and maximum logs
        $requiredMinLog = $required_logs['min_and_max_logs']['min'];
        $requiredMaxLog = $required_logs['min_and_max_logs']['max'];
        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if ($rendered_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['min']) {
            $required_max_by_hour = $required_logs['min_and_max_logs']['max']->format('H:i');
            $required_min_by_hour = $required_logs['min_and_max_logs']['min']->format('H:i');
        }

        $log1 = $rendered_logs['renderedLogs']['LOG1'];
        $log2 = $rendered_logs['renderedLogs']['LOG2'];
        $log3 = $rendered_logs['renderedLogs']['LOG3'];
        $log4 = $rendered_logs['renderedLogs']['LOG4'];

        $total_hours_rendered = $this->getTotalHours($rendered_logs['min_and_max_logs']);

        if ($required_logs['no_of_logs'] == 4) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG4'];
        }
        if ($required_logs['no_of_logs'] == 2) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG2'];
        }

        if (!$isRestDay && !$isHoliday) {
            // Check if there is no log out and no OB
            if ($isNoLogOut && !$ob) {
                return 0;
            }
        }

        // remove duplicate tFrom and tTo
        // use unique as collection manipulation that targets the duplicate tfrom and tto
        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        // no ob, and is absent / no rendered logs
        if ($isAbsent && !$ob && !$isWFH) {
            return 0;
        }

        if (count($overtime) == 0) {
            return 0;
        }

        if (count($overtime) > 0) {

            $check_total_ot = 0;

            //checks if ot is less than 1 hour (POLICY STATES THAT OVERTIME MUST BE ATLEAST 60 MINUTES)
            foreach ($overtime as $ot) {
                $ot_date1 = new DateTime($ot->tFrom);
                $ot_date2 = new DateTime($ot->tTo);

                $check_total_ot = $this->computeSpanMinutes($ot_date1, $ot_date2, null, $required_logs, $isHoliday);
            }

            // move checker for overtime
            if ($check_total_ot < self::MIN_OT_MINUTES) {
                return 0;
            }

            // check if supervisor or higher rank and ot is less than 3 hrs -kerbs remove cuz ayaw na nila mag adjustment for promotions, maybe prevent nalang this on filing
            // if ($ee_info->LevelID <= 3 && $check_total_ot < 180) {
            //     return 0;
            // }

            $temp_nextday = new DateTime($tr_date);
            $temp_nextday->modify('+1 day');

            // starts ot computation
            foreach ($overtime as $ot) {
                $totalOt = 0;
                $date1 = null;
                $date2 = null;
                $is_night_diff = false;

                $earlyOt = 0;
                $lateOt = 0;

                $ot_date1 = new DateTime($ot->tFrom);
                $ot_date2 = new DateTime($ot->tTo);

                if ($ot_date1->format('Y-m-d') == $current_date->format('Y-m-d')) {

                    if (!empty($ob)) {
                        $date1 = $ot_date1;
                        $date2 = $ot_date2;

                        $ob_time1 = new DateTime($ob->dDepTime);
                        $ob_time2 = new DateTime($ob->dArvTime);

                        // kapag may ot ob rendered?
                        if (!$isAbsent) {

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            // check if ob is greater or less
                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            // $maxRenderedLogs < $requiredMaxLog why?
                            // matik naman na may ob na, ngayon dapat siguraduhin na walang logout si ee
                            // and dapat ang ob ay lagpas sa required logs
                            if ($maxRenderedLogs && $requiredMaxLog && $maxRenderedLogs < $requiredMaxLog && ($ob_time1 > $maxRenderedLogs && $ob_time1 > $requiredMaxLog)) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            $total_ob_hours = 0;
                            $interval = $ob_time1->diff($ob_time2);
                            $total_ob_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);

                            // case: jun 12, 2025 - Balinton (1489)
                            // if walang login or logout si ee, official business trip ang basehan ng logs
                            // yung isang log lang ang basehan, dito i-identify if yung only log is logout or login
                            if ($rendered_no_of_logs == 1 && $ob && ($isRestDay || $isHoliday)) {
                                if ($total_ob_hours <= 24) {
                                    if ($minRenderedLogs > $ob_time2) {
                                        $date1 = $ob_time1; // considered as login
                                        $date2 = $minRenderedLogs; // considered as logout
                                    }

                                    if ($minRenderedLogs < $ob_time1) {
                                        $date1 = $minRenderedLogs; // considered as login
                                        $date2 = $ob_time2; // considered as logout
                                    }
                                } else {
                                    $date1 = $ot_date1;
                                    $date2 = $ot_date2;
                                }
                            }

                            if ($total_ob_hours <= 24) {

                                // case of mendoza (329) june
                                if ((!$isRestDay || !$isHoliday) && $minRenderedLogs && $requiredMinLog) {
                                    // early ob and overtime
                                    if ($minRenderedLogs > $requiredMinLog) {
                                        if ($ob_time1 < $requiredMinLog) {
                                            $date1 = $ob_time1;
                                        }
                                        $date2 = $maxRenderedLogs;
                                    }

                                    // late ob and overtime
                                    if ($maxRenderedLogs < $requiredMaxLog) {
                                        if ($ob_time2 > $requiredMaxLog) {
                                            $date2 = $ob_time2;

                                            if ($maxRenderedLogs < $ob_time2) {
                                                $date2 = $maxRenderedLogs;
                                            }
                                        }
                                        $date1 = $minRenderedLogs;
                                    }
                                }

                                // case of lumanglas (1395) june
                                if (($isHoliday || $isRestDay) && ($minRenderedLogs && $maxRenderedLogs)) {

                                    if ($minRenderedLogs != $maxRenderedLogs) {
                                        // early ob
                                        if ($ob_time1 < $minRenderedLogs && $ob_time2 < $maxRenderedLogs) {
                                            if ($ob_time1 < $minRenderedLogs) {
                                                $date1 = $ot_date1;
                                            }
                                            $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                        }

                                        // late ob
                                        if ($ob_time2 > $maxRenderedLogs && $ob_time1 > $minRenderedLogs) {
                                            if ($ot_date2 > $ob_time2) {
                                                $date2 = $ob_time2; // here is the issue

                                                if ($maxRenderedLogs > $date2) {
                                                    $date2 = $maxRenderedLogs;
                                                }
                                            }
                                            $date1 = $minRenderedLogs;
                                        }
                                    }
                                }
                            }
                        } else if ($isAbsent) {
                            // use this if no rendered
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        // has ot, ob, and not rd
                        if (!$isRestDay && !$isHoliday) {
                            // IS NO LOGOUT
                            if ($rendered_logs['no_of_logs'] == 0) {

                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            } else if ($isNoLogOut && $rendered_logs['no_of_logs'] == 1) {

                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    // condition for ff: MARIANO, SAMSON (1144) MAR 15, 2025
                                    // if next day ang overtime out ni ee
                                    // if in between ang overtime out ni ee sa required logs
                                    // we add this bcause hindi dapat kasama sa overtime ang next day regular logs
                                    if ($nextday_required_out && $date2->format('H:i') > $required_min_by_hour  &&  $date2->format('H:i') < $required_max_by_hour) {
                                        $date2 = $requiredMinLog->modify('+1 day');
                                    }

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                            // HAVE COMPLETE LOGS
                            else if ($rendered_logs['no_of_logs'] > 1) {

                                // OLD CODE
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                                if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                    // check the breaks of middle logs to see of the ot is separated from required logs
                                    $logs = ['min' => $log2, 'max' => $log3];

                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->overtimeIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->overtimeIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }

                                // half day leave then nag overtime
                                if ($leave_credits && $total_hours_rendered < 8 && $total_hours_rendered >= 5) {
                                    // EARLY OT
                                    if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                        $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                        $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                        $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                    }

                                    // LATE OT
                                    if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                        $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                        $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                        $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                    }
                                }
                            }
                        }
                        // ee's restday or holi
                        else {
                            $is_night_diff = $this->nightDiffFlag($date1, $date2);
                            $totalOt = $this->computeSpanMinutes($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                    // no ob, just a regular ot
                    else {

                        // also check wfh
                        if (count($isWFH) >= 1) {
                            $date1 = $ot_date1;
                            $date2 = $ot_date2;
                        } else {
                            if ($isAbsent) {
                                return 0;
                            }

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;
                        }

                        if ($isRestDay || $isHoliday) {
                            $is_night_diff = $this->nightDiffFlag($date1, $date2);

                            // remove this because computation of overtime by schedule nextday out is not necessary here
                            // need lang lowest time_from and highest time_to
                            // check if next day out
                            // if ($nextDay) $is_night_diff = "ND";
                            $totalOt = $this->computeSpanMinutes($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {

                            // OLD CODE
                            // EARLY OT
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // LATE OT
                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                            // sample case: 1619 HILARIO RYAN - EC BATANGAS
                            // WHOLE DAY OT; MUST CHECK BY LOGS
                            if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                // check the breaks of middle logs to see of the ot is separated from required logs
                                $logs = ['min' => $log2, 'max' => $log3];

                                // also check if log1 != log2 is same hour && log3 != log4
                                // case ni boss abi lopez, naninigurado ng logs
                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->overtimeIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->overtimeIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            // half day leave then nag overtime
                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                }

                // here we will check nextdayout and also ot
                else if ($ot_date1->format('Y-m-d') == $temp_nextday->format('Y-m-d')) {
                    if (!empty($ob)) {
                        $date1 = $ot_date1;
                        $date2 = $ot_date2;

                        $ob_time1 = new DateTime($ob->dDepTime);
                        $ob_time2 = new DateTime($ob->dArvTime);

                        // kapag may ot ob rendered?
                        // ot vs
                        if (!$isAbsent) {
                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            // check if ob is greater or less
                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                // ob vs ot
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                // prio logs
                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }
                        } else if ($isAbsent) {
                            // use this if no rendered
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        // has ot, ob, and not rd
                        if (!$isRestDay && !$isHoliday) {
                            // IS NO LOGOUT
                            if ($isNoLogOut) {

                                $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;
                                $is_night_diff = $this->nightDiffFlag($date1, $date2);

                                $totalOt = $this->computeSpanMinutes($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            } else {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        }
                        // ee's restday or holi
                        else {
                            $is_night_diff = $this->nightDiffFlag($date1, $date2);
                            $totalOt += $this->computeSpanMinutes($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                    // no ob, just a regular ot
                    else {
                        // also check wfh
                        if (count($isWFH) >= 1) {
                            $date1 = $ot_date1;
                            $date2 = $ot_date2;
                        } else {
                            if ($isAbsent) {
                                return 0;
                            }

                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;
                        }

                        if ($isRestDay || $isHoliday) {
                            $is_night_diff = $this->nightDiffFlag($date1, $date2);
                            // check if next day out
                            if ($nextDay) $is_night_diff = "ND";
                            $totalOt = $this->computeSpanMinutes($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {

                            // OLD CODE
                            // EARLY OT
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // LATE OT
                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);
                                $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            // nag overtime ng early/late pero ang break ng required logs is more that 1hr
                            if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                // check the breaks of middle logs to see of the ot is separated from required logs
                                $logs = ['min' => $log2, 'max' => $log3];

                                // also check if log1 != log2 is same hour && log3 != log4
                                // case ni boss abi lopez, naninigurado ng logs
                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->overtimeIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->overtimeIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            // half day leave then nag overtime
                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                // EARLY OT
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

                                    $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                // LATE OT
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                                    $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }

                            $totalOt += $earlyOt + $lateOt;
                        }
                    }
                }

                $total_Ot += $totalOt;
            }

            // para sure
            if ($total_Ot < self::MIN_OT_MINUTES) {
                return 0;
            }

            // check if supervisor or higher rank and ot is less than 3 hrs (180mins)
            if ($ee_info->LevelID <= self::SUPERVISOR_MAX_LEVEL && $total_Ot < self::SUPERVISOR_MIN_OT_MINUTES) {
                return 0;
            }

            return $total_Ot;
        }
    }

    private function computeSpanMinutes(DateTime $from, DateTime $to, ?string $type, $time_id_details, $holiday)
    {
        $timekeepingMath = app(TimekeepingMathService::class);

        $ot = 0;

        $datetime_from = new DateTime($from->format('Y-m-d H:i'));

        $datetime_to = new DateTime($to->format('Y-m-d H:i'));

        $interval = $datetime_from->diff($datetime_to);

        if ($datetime_from->format('Y-m-d H:i') > $datetime_to->format('Y-m-d H:i')) {
            return 0;
        }

        if ((int) $interval->days > 0) {
            $ot += ((int) $interval->days * 24) * 60;
        }

        // manipulate datetime_from, this will round up to the nearest 15min mark
        if ((int) $interval->i > self::OT_ROUNDING_MINUTES) {
            $from_minutes = (int) $datetime_from->format('i'); // 20m
            $from_hours = (int) $datetime_from->format('H'); // 17h
            $from_rounded = ceil($from_minutes / self::OT_ROUNDING_MINUTES) * self::OT_ROUNDING_MINUTES;

            if ($from_rounded === 60) {
                $datetime_from->setTime($from_hours + 1, 0);
            } else {
                $datetime_from->setTime($from_hours, $from_rounded);
            }
        }

        // Check if $datetime_from and $datetime_to have the same minutes
        if ((int) $datetime_from->format('i') == (int) $datetime_to->format('i')) {
            // compute ot and undertime minutes
            $ot += (int) $interval->format('%h') * 60;
        } elseif ((int) $datetime_from->format('i') < (int) $datetime_to->format('i')) {
            $ot += (int) $interval->format('%h') * 60;
            $base = (int) $datetime_to->format('i') - (int) $datetime_from->format('i');
            $ot += (int) $timekeepingMath->computeOTUndertime($base);
        } else {
            $ot += (int) $interval->format('%h') * 60;
            $ot += (60 - (int) $timekeepingMath->computeOTLates($datetime_from->format('i')));
            $ot += (int) $timekeepingMath->computeOTUndertime($datetime_to->format('i'));
        }

        // this is for restday or holiday or night diff
        if (($time_id_details['no_of_logs'] == 0 || $holiday) && is_null($type)) {
            // Less 1 hour break if rendered hours is greater than 4
            if ($interval->format('%h') >= 5 && $type !== "ND") {
                $ot -= self::MEAL_BREAK_MINUTES;
            }

            // added if ot interval day is more than zero
            if ((int) $interval->days > 0) {
                $ot -= (int) $interval->days * 60;
            }
        }

        return ($ot > 0) ? $ot : 0;
    }

    public function isWithinNightDiff($tr_date)
    {
        // Hours 22, 23, 00-05 — i.e. ND_START_HOUR..23 and 00..ND_END_HOUR-1.
        $nightdiff_time = [1, 2, 3, 4, 5, 22, 23, 00];

        $date = new DateTime($tr_date);
        $time = $date->format('H:i');
        $hour = $date->format('H');

        // A shift that only brushes 22:00-22:15 does not earn ND from 22:00.
        if ($time <= self::ND_GRACE_UNTIL && $date->format('H') == "22") {
            return false;
        }

        return in_array((int) $hour, $nightdiff_time);
    }

    private function overtimeIntervalsByLogs(DateTime $start, DateTime $end, DateTime $ot_date1, DateTime $ot_date2, $required_logs, $holiday)
    {

        $req_min = new DateTime($required_logs['min_and_max_logs']['min']->format('Y-m-d H:i'));
        $req_max = new DateTime($required_logs['min_and_max_logs']['max']->format('Y-m-d H:i'));

        // reminder: partner ang log1 and log2 / log3 and log4
        // # check ob - if may ob, walang logs, ob vs ot
        // # check logs - if may logs, regardless na ob, logs vs ot
        // # check ot - ob/logs vs ot
        // check kung ano mas mataas before regular time and mas mababa after regular time

        $ot = 0;
        $earlyOt = 0;
        $lateOt = 0;
        $date1 = $start;
        $date2 = $end;

        // EARLY OT
        if ($date1 < $req_min && $date1 <= $req_max) {
            $temp_date2 = $req_min <= $ot_date2 ? $req_min : $ot_date2;
            $is_night_diff = $this->nightDiffFlag($date1, $temp_date2);

            $req_max_this_day = clone $req_max;
            $req_max_this_day->modify('-1 day');

            if ($date1 < $req_min && $date1 < $req_max_this_day) {
                $date1 = $req_max_this_day;
            }

            $earlyOt = $this->computeSpanMinutes($date1, $temp_date2, $is_night_diff, $required_logs, $holiday);
        }

        // LATE OT
        if ($date2 >= $req_min && $date2 >= $req_max) {

            if ($ot_date2 > $req_max) {
                $temp_date1 = $req_max >= $ot_date1 ? $req_max : $ot_date1;
                $is_night_diff = $this->nightDiffFlag($temp_date1, $date2);

                $lateOt = $this->computeSpanMinutes($temp_date1, $date2, $is_night_diff, $required_logs, $holiday);
            }
        }

        $ot += $earlyOt + $lateOt;

        return $ot;
    }
}
