<?php

namespace App\Services\Common;

use App\Models\Libraries\LateArrivalConsiderationHist;
use Carbon\Carbon;
use DateTime;

class TimekeepingComputationService
{
    public function computeFlexiTime($time_id_details, $rendered_logs, $ob, $isFlexi, $isHoliday)
    {
        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';

        $minRenderedLogs = $rendered_logs['min_and_max_logs']['min'];
        $maxRenderedLogs = $rendered_logs['min_and_max_logs']['max'];

        if (!$isAbsent) {
            $isNoLogOut = $minRenderedLogs->format('H:i m-d-y') == $maxRenderedLogs->format('H:i m-d-y');
        }

        if ($isRestDay) {
            return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
        }

        if ($isFlexi && !$isAbsent && !$isNoLogOut && !$isHoliday) {
            $minRendered = $rendered_logs['min_and_max_logs']['min'];
            $maxRendered = $rendered_logs['min_and_max_logs']['max'];
            $renderMinsInterval = '';

            if (!$isRestDay && empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $requiredMins = $this->computeRequiredHours($time_id_details);
            }

            if (!empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $estNumDays = $ob->EstNumDays;
                if ($estNumDays >= 0.5) {
                    return (object) ['isFlexi' => 1, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                } elseif ($estNumDays < 1) {
                    $requiredMins = $this->computeRequiredHours($time_id_details) / 2;
                }
            }

            $renderedMins = $renderMinsInterval->format('%h') * 60 + $renderMinsInterval->format('%i');
            return (object) [
                'isFlexi' => $isFlexi,
                'requiredMins' => $requiredMins,
                'renderedMins' => $renderedMins,
                'isAbsent' => 0,
            ];
        }

        if ($isFlexi && $isAbsent && !$isRestDay && !$isHoliday) {
            if (empty($ob)) {
                return (object) [
                    'isFlexi' => 1,
                    'requiredMins' => 0,
                    'renderedMins' => 0,
                    'isAbsent' => 1,
                ];
            }
        }

        if ($isFlexi && $isAbsent && $isHoliday) {
            if (empty($ob)) {
                return (object) [
                    'isFlexi' => 1,
                    'requiredMins' => 0,
                    'renderedMins' => 0,
                    'isAbsent' => 0,
                ];
            }
        }

        if ($isNoLogOut) {
            if (!empty($ob)) {
                $estNumDays = $ob->EstNumDays;
                if ($estNumDays >= 0.5) {
                    return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                }
            }

            return (object) [
                'isFlexi' => 1,
                'requiredMins' => 400,
                'renderedMins' => 0,
                'isAbsent' => 0,
            ];
        }

        return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
    }

    public function computeNightDiff(string $tr_date, object $ee_info, $rendered_logs, $required_logs, $ob, $overtime, $isHoliday, $isFlexi)
    {
        $total = 0;
        $date1 = null;
        $date2 = null;
        $computed_nd_in_regular_day = false;
        $current_date = new DateTime($tr_date);
        $isNoLogOut = '';

        $startND = new DateTime($tr_date);
        $startND->setTime(22, 00);
        $endND = new DateTime($startND->format('Y-m-d H:i'));
        $endND->setTime(06, 00);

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

        if ((int) $isAbsent + empty($ob) + (count($overtime) == 0) > 1 && ($isRestDay || $isHoliday)) {
            return 0;
        }

        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        if (!$isRestDay && !$isHoliday && !$isAbsent) {
            $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
            $temp_endND->modify('+1 day');

            if (!empty($ob) && $isNoLogOut) {
                $ob_time1 = new DateTime($ob->dDepTime);
                $ob_time2 = new DateTime($ob->dArvTime);

                $date1 = $minRequiredLogs >= $ob_time1 ? $minRequiredLogs : $ob_time1;
                $date2 = $maxRequiredLogs <= $ob_time2 ? $maxRequiredLogs : $ob_time2;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

            if ($this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') > 21) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date1 <= $startND) {
                    $date1 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            } elseif ($this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                if ($date2 >= $endND) {
                    $date2 = $startND;
                }

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            } elseif ($minRequiredLogs <= $startND && $maxRequiredLogs >= $temp_endND) {
                $date1 = $minRequiredLogs >= $minRenderedLogs ? $minRequiredLogs : $minRenderedLogs;
                $date2 = $maxRequiredLogs <= $maxRenderedLogs ? $maxRequiredLogs : $maxRenderedLogs;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            } elseif ($this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i')) && $minRequiredLogs < $endND && $maxRequiredLogs > $endND) {
                $date1 = $minRenderedLogs > $minRequiredLogs ? $minRenderedLogs : $minRequiredLogs;
                $date2 = $endND;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            } elseif ($this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i')) && $maxRequiredLogs->format('H') < 6) {
                $date1 = $minRequiredLogs < $startND ? $startND : $minRequiredLogs;
                $date2 = $maxRequiredLogs;

                $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
            }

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
                    if ($this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($minRenderedLogs->format('Y-m-d H:i')) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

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
                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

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
                                $date2->modify('+1 day');
                            } elseif ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } elseif ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($isLateOTND && !$inBetweenND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {
                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } elseif ($rendered_logs['no_of_logs'] == 0 || $rendered_logs['no_of_logs'] == 1) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot_from >= $ob_from ? $ot_from : $ob_from;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                            $date2 = $date2 > $temp_endND ? $temp_endND : $date2;

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($isNextDayOTND) {
                        $date1 = $minRenderedLogs;
                        $date2 = $maxRenderedLogs;

                        if ($rendered_logs['no_of_logs'] > 1) {
                            if ($computed_nd_in_regular_day && !empty($maxRequiredLogs) && $this->isBetweenNightDiff($maxRequiredLogs->format('Y-m-d H:i'))) {
                                $date1 = $maxRequiredLogs;
                            }

                            $date1 = $ot_from >= $date1 ? $ot_from : $date1;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            if ($ot_to <= $date2) {
                                $date2 = $ot_to;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } elseif ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $date1 = $ot_from;
                            $date2 = $ot_to;

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $date1 = $ot->tFrom >= $ob_from ? $ob_from : $ot->tFrom;
                            $date1 = $startND >= $date1 ? $startND : $date1;

                            $date2 = $ot->tTo <= $ob_to ? $ob_to : $ot->tTo;
                            $date2 = $startND >= $date2 ? $startND : $date2;

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }

                    if ($rendered_logs['no_of_logs'] > 0) {
                        if (($ot_from <= $startND && $ot_to >= $temp_endND) && ($minRenderedLogs <= $startND && $maxRenderedLogs >= $temp_endND)) {
                            $total += $this->computeFullOT($startND, $temp_endND, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }

                if ($ot_from->format('Y-m-d') == $temp_endND->format('Y-m-d')) {
                    if ($this->isBetweenNightDiff($ot->tFrom) && $this->isBetweenNightDiff($ot->tTo)) {
                        if (($ot_from >= $startND && $ot_from < $temp_endND) && ($ot_to > $startND && $ot_to <= $temp_endND)) {
                            $inBetweenND = true;
                        }
                    }

                    if (!$isAbsent) {
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom);
                        $isNextDayOTND = $maxRenderedLogs > $temp_endND && $ot_to > $temp_endND ? 1 : 0;
                    } else {
                        $isEarlyOTND = $this->isBetweenNightDiff($ot->tFrom) ? 1 : 0;
                        $isLateOTND = $this->isBetweenNightDiff($ot->tTo) ? 1 : 0;
                        $isNextDayOTND = $ot_to > $temp_endND ? 1 : 0;
                    }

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
                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;
                        }

                        $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                    }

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
                                $date2->modify('+1 day');
                            } elseif ($date2 > $endND) {
                                $date2 = $endND;
                            }

                            if ($computed_nd_in_regular_day && !empty($minRequiredLogs) && $this->isBetweenNightDiff($minRequiredLogs->format('Y-m-d H:i'))) {
                                $date2 = $minRequiredLogs;
                            }

                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        } elseif ($rendered_logs['no_of_logs'] == 0) {
                            if (empty($ob)) {
                                return $total;
                            }

                            $ob_from = new DateTime($ob->dDepTime);
                            $ob_to = new DateTime($ob->dArvTime);

                            $ot_from = new DateTime($ot->tFrom);
                            $ot_to = new DateTime($ot->tTo);

                            $date1 = $ob_from >= $ot_from ? $ob_from : $ot_from;
                            $date2 = $ot_to <= $ob_to ? $ot_to : $ob_to;

                            if ($date2 >= $endND) {
                                $date2 = $endND;
                            }
                            $total += $this->computeFullOT($date1, $date2, 'ND', $required_logs, $isHoliday);
                        }
                    }
                }
            }
        } else {
            if ($nextDay == true && $computed_nd_in_regular_day == false) {
                $temp_endND = new DateTime($endND->format('Y-m-d H:i'));
                $temp_endND->modify('+1 day');

                if (!$isAbsent && $temp_endND->format('Y-m-d') == $maxRenderedLogs->format('Y-m-d')) {
                    $date1 = $minRenderedLogs <= $startND ? $startND : $minRenderedLogs;
                    $date2 = $maxRenderedLogs >= $temp_endND ? $temp_endND : $maxRenderedLogs;

                    $total += $this->computeFullOT($minRenderedLogs, $maxRenderedLogs, 'ND', $required_logs, $isHoliday);
                } elseif ($isAbsent) {
                    if (empty($ob)) {
                        return $total;
                    }

                    $ob_from = new DateTime($ob->dDepTime);
                    $ob_to = new DateTime($ob->dArvTime);

                    $isEarlyND = $this->isBetweenNightDiff($ob_from->format('Y-m-d H:i')) ? true : false;
                    $isLateND = $this->isBetweenNightDiff($ob_to->format('Y-m-d H:i')) ? true : false;

                    if ($isEarlyND || $isLateND) {
                        $total += $this->computeFullOT($ob_from, $ob_to, 'ND', $required_logs, $isHoliday);
                    }
                }
            }
        }

        if ($total > 480) {
            return 480;
        }

        return $total;
    }

    public function computeOverTime(string $tr_date, $required_logs, $rendered_logs, $ob, $isHoliday, $overtime, $isWFH, $ee_info, $leave)
    {
        $recordLookup = app(TimekeepingRecordLookupService::class);
        $timekeepingCredit = app(TimekeepingCreditService::class);

        $leave_credits = 1;

        $obt = $timekeepingCredit->computeBusinessTrip($ee_info, $ob, $rendered_logs, $tr_date);
        $sick_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'SICK'), $leave->sl, $obt, $overtime);
        $vacation_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'VACATION'), $leave->vl, $obt, $overtime);
        $emergency_leave = $timekeepingCredit->computeLeave($required_logs, $rendered_logs, $recordLookup->getLeave($ee_info->EmpID, $tr_date, 'EMERGENCY'), $leave->vl, $obt, $overtime);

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
        $nextDay = $required_logs['schedule']->NextDayLogOut == 1;
        $nextday_required_out = $required_logs['min_and_max_logs']['max'] && $required_logs['min_and_max_logs']['max']->format('Y-m-d') != $tr_date;

        if (!$isAbsent) {
            $formatted_min_rendered = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y');
            $formatted_max_rendered = $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');

            $rendered_no_of_logs = $rendered_logs['no_of_logs'];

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

                for ($i = 0; $i < count($valid_logs) - 1; $i++) {
                    $current_log = $logs[$i];
                    $next_log = $logs[$i + 1];

                    if ($current_log->format('H') == $next_log->format('H')) {
                        $rendered_no_of_logs = 2;
                    }
                }
            }

            if ($rendered_no_of_logs == 3 && (int) $ee_info->LevelID == 4 || $formatted_min_rendered == $formatted_max_rendered) {
                $isNoLogOut = 1;
            }
        }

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

        $breaktime1 = 0;
        $breaktime2 = 0;

        if ($required_logs['no_of_logs'] == 4) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG4'];

            $breaktime1 = $required_logs['requiredLogs']['LOG2'];
            $breaktime2 = $required_logs['requiredLogs']['LOG3'];
        }
        if ($required_logs['no_of_logs'] == 2) {
            $requiredMinLog = $required_logs['requiredLogs']['LOG1'];
            $requiredMaxLog = $required_logs['requiredLogs']['LOG2'];
        }

        if (!$isRestDay && !$isHoliday) {
            if ($isNoLogOut && !$ob) {
                return 0;
            }
        }

        if (count($overtime) > 1) {
            $overtime = $overtime->unique(function ($item) {
                return $item['tFrom'] . $item['tTo'];
            });
        }

        if ($isAbsent && !$ob && !$isWFH) {
            return 0;
        }

        if (count($overtime) == 0) {
            return 0;
        }

        if (count($overtime) > 0) {
            $check_total_ot = 0;

            foreach ($overtime as $ot) {
                $ot_date1 = new DateTime($ot->tFrom);
                $ot_date2 = new DateTime($ot->tTo);

                $check_total_ot = $this->computeFullOT($ot_date1, $ot_date2, null, $required_logs, $isHoliday);
            }

            if ($check_total_ot < 60) {
                return 0;
            }

            if ($ee_info->LevelID <= 3 && $check_total_ot < 180) {
                return 0;
            }

            $temp_nextday = new DateTime($tr_date);
            $temp_nextday->modify('+1 day');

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

                        if (!$isAbsent) {
                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            if ($maxRenderedLogs && $requiredMaxLog && $maxRenderedLogs < $requiredMaxLog && ($ob_time1 > $maxRenderedLogs && $ob_time1 > $requiredMaxLog)) {
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }

                            $total_ob_hours = 0;
                            $interval = $ob_time1->diff($ob_time2);
                            $total_ob_hours = ($interval->days * 24) + $interval->h + ($interval->i / 60);

                            if ($rendered_no_of_logs == 1 && $ob && ($isRestDay || $isHoliday)) {
                                if ($total_ob_hours <= 24) {
                                    if ($minRenderedLogs > $ob_time2) {
                                        $date1 = $ob_time1;
                                        $date2 = $minRenderedLogs;
                                    }

                                    if ($minRenderedLogs < $ob_time1) {
                                        $date1 = $minRenderedLogs;
                                        $date2 = $ob_time2;
                                    }
                                } else {
                                    $date1 = $ot_date1;
                                    $date2 = $ot_date2;
                                }
                            }

                            if ($total_ob_hours <= 24) {
                                if ((!$isRestDay || !$isHoliday) && $minRenderedLogs && $requiredMinLog) {
                                    if ($minRenderedLogs > $requiredMinLog) {
                                        if ($ob_time1 < $requiredMinLog) {
                                            $date1 = $ob_time1;
                                        }
                                        $date2 = $maxRenderedLogs;
                                    }

                                    if ($maxRenderedLogs < $requiredMaxLog) {
                                        if ($ob_time2 > $requiredMaxLog) {
                                            $date2 = $ob_time1;
                                        }
                                        $date1 = $minRenderedLogs;
                                    }
                                }

                                if (($isHoliday || $isRestDay) && ($minRenderedLogs && $maxRenderedLogs)) {
                                    if ($minRenderedLogs != $maxRenderedLogs) {
                                        if ($ob_time1 < $minRenderedLogs && $ob_time2 < $maxRenderedLogs) {
                                            if ($ob_time1 < $minRenderedLogs) {
                                                $date1 = $ob_time1;
                                            }
                                            $date2 = $maxRenderedLogs;
                                        }

                                        if ($ob_time2 > $maxRenderedLogs && $ob_time1 > $minRenderedLogs) {
                                            if ($ot_date2 > $ob_time2) {
                                                $date2 = $ob_time2;

                                                if ($maxRenderedLogs > $date2) {
                                                    $date2 = $maxRenderedLogs;
                                                }
                                            }
                                            $date1 = $minRenderedLogs;
                                        }
                                    }
                                }
                            }
                        } elseif ($isAbsent) {
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        if (!$isRestDay && !$isHoliday) {
                            if ($rendered_logs['no_of_logs'] == 0) {
                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            } elseif ($isNoLogOut && $rendered_logs['no_of_logs'] == 1) {
                                $date1 = $ob_time1 >= $ot_date1 && $ob_time1 <= $ot_date2 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;

                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    if ($nextday_required_out && $date2->format('H:i') > $required_min_by_hour && $date2->format('H:i') < $required_max_by_hour) {
                                        $date2 = $requiredMinLog->modify('+1 day');
                                    }

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            } elseif ($rendered_logs['no_of_logs'] > 1) {
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($rendered_logs['no_of_logs'] >= 4) {
                                    $logs = ['min' => $log2, 'max' => $log3];

                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }

                                if ($leave_credits && $total_hours_rendered < 8 && $total_hours_rendered >= 5) {
                                    if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                        $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                        $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                        $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                    }

                                    if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                        $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                        $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                        $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                    }
                                }
                            }
                        } else {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    } else {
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
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            if ($rendered_logs['no_of_logs'] >= 4 && count($overtime) == 1) {
                                $logs = ['min' => $log2, 'max' => $log3];

                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        }

                        $totalOt += $earlyOt + $lateOt;
                    }
                } elseif ($ot_date1->format('Y-m-d') == $temp_nextday->format('Y-m-d')) {
                    if (!empty($ob)) {
                        $date1 = $ot_date1;
                        $date2 = $ot_date2;

                        $ob_time1 = new DateTime($ob->dDepTime);
                        $ob_time2 = new DateTime($ob->dArvTime);

                        if (!$isAbsent) {
                            $date1 = $ot_date1 > $minRenderedLogs ? $ot_date1 : $minRenderedLogs;
                            $date2 = $ot_date2 <= $maxRenderedLogs ? $ot_date2 : $maxRenderedLogs;

                            if ($rendered_logs['no_of_logs'] < $required_logs['no_of_logs']) {
                                $date2 = $ot_date2 <= $ob_time2 ? $ot_date2 : $ob_time2;

                                if ($maxRenderedLogs > $requiredMaxLog) {
                                    $date2 = $maxRenderedLogs <= $ot_date2 ? $maxRenderedLogs : $ot_date2;
                                }
                            }
                        } elseif ($isAbsent) {
                            $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                            $date2 = $ob_time2 <= $ot_date2 ? $ob_time2 : $ot_date2;
                        }

                        if (!$isRestDay && !$isHoliday) {
                            if ($isNoLogOut) {
                                $date1 = $ob_time1 >= $ot_date1 ? $ob_time1 : $ot_date1;
                                $date2 = $ob_time2 <= $ot_date2 && $ob_time2 >= $ot_date1 ? $ob_time2 : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            } else {
                                if ($date1 < $requiredMinLog && $date1 < $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $date2 ? $requiredMinLog : $date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog >= $date1 ? $requiredMaxLog : $date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }
                        } else {
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;
                            $totalOt += $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        }

                        $totalOt += $earlyOt + $lateOt;
                    } else {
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
                            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;
                            if ($nextDay) {
                                $is_night_diff = 'ND';
                            }
                            $totalOt = $this->computeFullOT($date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                        } else {
                            if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                $temp_date1 = $requiredMaxLog >= $ot_date1 ? $requiredMaxLog : $ot_date1;
                                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;
                                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                            }

                            if ($rendered_logs['no_of_logs'] >= 4) {
                                $logs = ['min' => $log2, 'max' => $log3];

                                if ($log1->format('H') != $log2->format('H') && $log3->format('H') != $log4->format('H')) {
                                    if ($this->getTotalHours($logs) > 1) {
                                        $earlyOt = $this->getOTIntervalsByLogs($log1, $log2, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                        $lateOt = $this->getOTIntervalsByLogs($log3, $log4, $ot_date1, $ot_date2, $required_logs, $isHoliday);
                                    }
                                }
                            }

                            if ($leave_credits && ($total_hours_rendered < 8 && $total_hours_rendered >= 5)) {
                                if ($date1 < $requiredMinLog && $date1 <= $requiredMaxLog) {
                                    $temp_date2 = $requiredMinLog <= $ot_date2 ? $requiredMinLog : $ot_date2;
                                    $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $isHoliday);
                                }

                                if ($date2 >= $requiredMinLog && $date2 >= $requiredMaxLog) {
                                    $temp_date1 = $requiredMaxLog <= $maxRenderedLogs ? $requiredMaxLog : $ot_date1;
                                    $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                                    $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $isHoliday);
                                }
                            }

                            $totalOt += $earlyOt + $lateOt;
                        }
                    }
                }

                $total_Ot += $totalOt;
            }

            if ($total_Ot < 60) {
                return 0;
            }

            if ($ee_info->LevelID <= 3 && $total_Ot < 180) {
                return 0;
            }

            return $total_Ot;
        }
    }

    public function computeFullOT(DateTime $from, DateTime $to, string $type = null, $time_id_details, $holiday)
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

        if ((int) $interval->i > 15) {
            $from_minutes = (int) $datetime_from->format('i');
            $from_hours = (int) $datetime_from->format('H');
            $from_rounded = ceil($from_minutes / 15) * 15;

            if ($from_rounded === 60) {
                $datetime_from->setTime($from_hours + 1, 0);
            } else {
                $datetime_from->setTime($from_hours, $from_rounded);
            }
        }

        if ((int) $datetime_from->format('i') == (int) $datetime_to->format('i')) {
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

        if (($time_id_details['no_of_logs'] == 0 || $holiday) && is_null($type)) {
            if ($interval->format('%h') >= 5 && $type !== 'ND') {
                $ot -= 60;
            }

            if ((int) $interval->days > 0) {
                $ot -= (int) $interval->days * 60;
            }
        }

        return ($ot > 0) ? $ot : 0;
    }

    public function computeAbsent(string $tr_date, object $ee_info, $time_id_details, $rendered_logs, $time_adjustment, $suspension, $is_Flexi, $isHoliday, $ob, $ot)
    {
        $date = new DateTime($tr_date);

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isNoLogOut = '';
        $incomplete_logs = '';

        if (($isHoliday || $isRestDay) && (empty($ob) || count($ot) == 0)) {
            return 0;
        }

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:i m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:i m-d-y');

            if ($ee_info->LevelID < 4 && $rendered_logs['no_of_logs'] == 2 && (int) $this->getTotalHours($rendered_logs['min_and_max_logs']) == 0) {
                $isNoLogOut = true;
            }
        }

        if (empty($ob) && $rendered_logs['no_of_logs'] != $time_id_details['no_of_logs']) {
            if ($ee_info->LevelID < 4) {
                $incomplete_logs = $rendered_logs['no_of_logs'] != 2;
            }

            if ((int) $ee_info->LevelID == 4) {
                $incomplete_logs = $rendered_logs['no_of_logs'] != 4;
            }
        }

        $isTaApprove = $time_adjustment;

        if (($isNoLogOut || $incomplete_logs) && !is_null($isTaApprove)) {
            if ($isTaApprove?->status == 3) {
                return 0;
            }
        }

        $dateHired = new Carbon($ee_info->dHired);
        if ($dateHired->greaterThan($date)) {
            return 1;
        }

        if ($time_id_details['no_of_logs'] == 0 || count($suspension) > 0) {
            return 0;
        }

        $absent = 0;
        $renderedHours = (float) $this->getTotalHours($rendered_logs['min_and_max_logs']);

        if ($rendered_logs['no_of_logs'] <= 1) {
            return 1;
        }

        if ($rendered_logs['no_of_logs'] > 1) {
            if ($renderedHours <= (int) ($this->getTotalHours($time_id_details['min_and_max_logs']) - 3)) {
                if ($renderedHours >= 0 && $renderedHours < 2) {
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

    public function computeUnderTime(object $ee_info, $time_id_details, $holiday, $rendered_logs, $WFH, $time_adjustment, $ob_lunch, $overtime, $ob)
    {
        $req_no_of_logs = $time_id_details['no_of_logs'];
        $req_max = $time_id_details['min_and_max_logs']['max'];

        $ren_no_of_logs = $rendered_logs['no_of_logs'];
        $ren_min = $rendered_logs['min_and_max_logs']['min'];
        $ren_max = $rendered_logs['min_and_max_logs']['max'];

        $ob1 = null;
        $ob2 = null;
        $end_time = $ren_max;

        if ($ob) {
            $ob1 = new DateTime($ob?->dDepTime);
            $ob2 = new DateTime($ob?->dArvTime);
        }

        if (($ob1 && $ob2 && $req_max) && $ob2 >= $req_max && $ob1 < $req_max) {
            $end_time = $ob2;
        }

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = false;

        if ($req_no_of_logs == 1) {
            foreach ($time_id_details['requiredLogs'] as $key => $logs) {
                $time_id_details['requiredLogs'][$key] = $time_id_details['min_and_max_logs']['min'];
            }
        }

        if (!$isAbsent) {
            $isNoLogOut = $ren_min->format('H:i m-d-y') == $ren_max->format('H:i m-d-y');
        }

        if ($isNoLogOut && !empty($time_adjustment)) {
            if ($time_adjustment?->status == '3' || $time_adjustment?->status == 3) {
                return 120;
            }
        }

        if ($req_no_of_logs === 4 && $ren_no_of_logs === 3 && !empty($time_adjustment)) {
            if ($time_adjustment?->status == '3' || $time_adjustment?->status == 3) {
                return 120;
            }
        }

        if (count($WFH) > 0) {
            return 0;
        }

        $totalUnderTime = 0;

        if ($isNoLogOut && $req_no_of_logs == 0) {
            return 0;
        }

        if ($req_no_of_logs == 0 || $ren_no_of_logs <= 1 || !$ren_min || ($holiday['is_holiday'])) {
            return 0;
        }

        if ($req_no_of_logs == 4) {
            if ($ee_info->LevelID < 4) {
                if ($req_no_of_logs == 4) {
                    if ($ren_no_of_logs < 4) {
                        if ($ren_min->format('A') == 'AM') {
                            $base = $end_time <= $time_id_details['requiredLogs']['LOG2'] ? $time_id_details['requiredLogs']['LOG2'] : $req_max;
                            $totalUnderTime += $this->computeMinutes($base, $end_time, 2);
                        } else {
                            $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                        }
                    }
                } else {
                    if ($ren_min->format('A') == 'AM') {
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                }
            } else {
                if ($ren_no_of_logs < 4) {
                    if ($ren_min->format('A') == 'AM') {
                        $base = $end_time <= $time_id_details['requiredLogs']['LOG2'] ? $time_id_details['requiredLogs']['LOG2'] : $req_max;
                        $totalUnderTime += $this->computeMinutes($base, $end_time, 2);
                    } else {
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                } else {
                    if (count($overtime) > 0) {
                        if ($overtime[0]->tTo <= $time_id_details['requiredLogs']['LOG1']) {
                            if ($rendered_logs['renderedLogs']['LOG2'] > $time_id_details['requiredLogs']['LOG1']) {
                                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                                $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                            }
                        } else {
                            $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                            $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                        }
                    } else {
                        $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
                        $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
                    }
                }
            }
        } else {
            if ($req_no_of_logs == 2 && $ren_no_of_logs > 2) {
                $totalUnderTime += $this->computeMinutes($req_max, $end_time, 2);
            } elseif (!$rendered_logs['renderedLogs']['LOG1'] && !$rendered_logs['renderedLogs']['LOG2']) {
                $totalUnderTime += $this->computeMinutes($req_max, $rendered_logs['renderedLogs']['LOG4'], 2);
            } elseif (!$rendered_logs['renderedLogs']['LOG2'] && !$rendered_logs['renderedLogs']['LOG3']) {
                $totalUnderTime += $this->computeMinutes($req_max, $rendered_logs['renderedLogs']['LOG4'], 2);
            } elseif ($req_no_of_logs == 2 && !$rendered_logs['renderedLogs']['LOG2']) {
                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG3'], 2);
            } else {
                $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2'], 2);
            }
        }

        if (!empty($ob_lunch)) {
            if ($req_no_of_logs === 4 && $ren_no_of_logs > 0) {
                return 0;
            }
        }

        return $totalUnderTime;
    }

    public function computeLates(object $employee_details, $holiday, $rendered_logs, $time_id_details, $ob)
    {
        $isConsidered = LateArrivalConsiderationHist::where('EmpId', $employee_details->EmpID)
            ->where('trdate', $rendered_logs['dtr_info']->trdate)
            ->where('FinalStatus', 1)
            ->first();

        if (!empty($isConsidered)) {
            return 0;
        }

        $totalLates = 0;
        $req_no_of_logs = $time_id_details['no_of_logs'];
        $timeid_min = $time_id_details['min_and_max_logs']['min'];

        $rendered_min = $rendered_logs['min_and_max_logs']['min'];
        $rendered_max = $rendered_logs['min_and_max_logs']['max'];
        $ren_no_of_logs = $rendered_logs['no_of_logs'];

        $ob1 = null;
        $ob2 = null;
        $start_time = $rendered_min;

        if ($ob) {
            $ob1 = new DateTime($ob?->dDepTime);
            $ob2 = new DateTime($ob?->dArvTime);
        }

        if (($ob1 && $ob2 && $timeid_min) && $ob1 <= $timeid_min) {
            $start_time = $ob1;
        }

        if ($req_no_of_logs == 1) {
            foreach ($time_id_details['requiredLogs'] as $key => $logs) {
                $time_id_details['requiredLogs'][$key] = $timeid_min;
            }
        }

        if ($req_no_of_logs == 0 || $ren_no_of_logs <= 1 || ($holiday['is_holiday'])) {
            return 0;
        }

        if ($req_no_of_logs == 4) {
            if ($employee_details->LevelID < 4) {
                if ($start_time->format('A') == 'AM') {
                    $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                } else {
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $start_time, 1);
                }
            } else {
                if ($ren_no_of_logs < 4) {
                    if ($start_time->format('A') == 'AM') {
                        $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                    } else {
                        $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $start_time, 1);
                    }
                } else {
                    $totalLates += $this->computeMinutes($timeid_min, $start_time, 1);
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $rendered_logs['renderedLogs']['LOG3'], 1);
                }
            }
        } else {
            if (!$start_time) {
                return 0;
            }

            if ($start_time->format('A') == 'AM') {
                if ($time_id_details['schedule']->isNextDayLogOut == '1') {
                    $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_max, 1);
                } else {
                    $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $start_time, 1);
                }
            } else {
                $totalLates += $this->computeMinutes($req_no_of_logs == 2 ? $time_id_details['requiredLogs']['LOG1'] : $time_id_details['requiredLogs']['LOG3'], $rendered_min, 1);
            }
        }

        return $totalLates;
    }

    public function getTotalHours($logs)
    {
        return app(TimekeepingMathService::class)->getTotalHours($logs);
    }

    public function computeMinutes($base_time, $end_time, $type)
    {
        $minutes = 0;

        $date1 = new DateTime($base_time->format('Y-m-d H:i'));
        $date2 = new DateTime($end_time->format('Y-m-d H:i'));
        $interval = $date1->diff($date2);
        $minutes += $interval->format('%i');
        $minutes += $interval->format('%h') * 60;

        if ($date1->format('Y-m-d H:i') > $date2->format('Y-m-d H:i')) {
            if ($type == 1) {
                return 0;
            } elseif ($type == 2) {
                return $minutes;
            }
        } else {
            if ($type == 1) {
                return $minutes;
            } elseif ($type == 2) {
                return 0;
            }
        }
    }

    public function isBetweenNightDiff($tr_date)
    {
        $nightdiff_time = [1, 2, 3, 4, 5, 22, 23, 00];

        $date = new DateTime($tr_date);
        $time = $date->format('H:i');
        $hour = $date->format('H');

        if ($time <= '22:15' && $date->format('H') == '22') {
            return false;
        }

        return in_array((int) $hour, $nightdiff_time);
    }

    public function isBetweenRequiredLogs($tr_date, $required_logs)
    {
        $regular_log_time = [];

        for (
            $h = $required_logs['min_and_max_logs']['min']->format('H');
            $h < $required_logs['min_and_max_logs']['max']->format('H');
            $h++
        ) {
            $regular_log_time[] = (int) $h;
        }

        $date = new DateTime($tr_date);
        $time = $date->format('H');

        return in_array((int) $time, $regular_log_time);
    }

    public function getOTIntervalsByLogs(DateTime $start, DateTime $end, DateTime $ot_date1, DateTime $ot_date2, $required_logs, $holiday)
    {
        $req_min = new DateTime($required_logs['min_and_max_logs']['min']->format('Y-m-d H:i'));
        $req_max = new DateTime($required_logs['min_and_max_logs']['max']->format('Y-m-d H:i'));

        $ot = 0;
        $earlyOt = 0;
        $lateOt = 0;
        $date1 = $start;
        $date2 = $end;

        if ($date1 < $req_min && $date1 <= $req_max) {
            $temp_date2 = $req_min <= $ot_date2 ? $req_min : $ot_date2;
            $is_night_diff = $this->isBetweenNightDiff($date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($temp_date2->format('Y-m-d H:i')) == true ? 'ND' : null;

            $req_max_this_day = clone $req_max;
            $req_max_this_day->modify('-1 day');

            if ($date1 < $req_min && $date1 < $req_max_this_day) {
                $date1 = $req_max_this_day;
            }

            $earlyOt = $this->computeFullOT($date1, $temp_date2, $is_night_diff, $required_logs, $holiday);
        }

        if ($date2 >= $req_min && $date2 >= $req_max) {
            if ($ot_date2 > $req_max) {
                $temp_date1 = $req_max >= $ot_date1 ? $req_max : $ot_date1;
                $is_night_diff = $this->isBetweenNightDiff($temp_date1->format('Y-m-d H:i')) == true || $this->isBetweenNightDiff($date2->format('Y-m-d H:i')) == true ? 'ND' : null;

                $lateOt = $this->computeFullOT($temp_date1, $date2, $is_night_diff, $required_logs, $holiday);
            }
        }

        $ot += $earlyOt + $lateOt;

        return $ot;
    }

    public function computeRequiredHours($time_id_details)
    {
        $totalRequiredHours = 0;

        $minLog = $time_id_details['min_and_max_logs']['min'];
        $maxLog = $time_id_details['min_and_max_logs']['max'];

        $interval = $minLog->diff($maxLog);

        $totalRequiredHours += (int) $interval->format('%h') * 60;
        $totalRequiredHours += (int) $interval->format('%i');

        return $totalRequiredHours - 60;
    }
}
