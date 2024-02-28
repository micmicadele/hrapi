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
    public function computeFlexiTime(string $tr_date, string $employee_id)
    {

        $data_fetch = new DataFetchCtrl();
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);
        $overtime = $data_fetch->getOvertime($tr_date, $employee_id, $time_id_details['schedule']->NextDayLogOut);
        $isExecutive = false;

        if ($ee_info['data']->LevelID <= 2) {
            $isExecutive = true;
        }
        $ob = $data_fetch->getBusinessTrip($employee_id, $tr_date, $ee_info['data']->LevelID);
        $isFlexi = $data_fetch->isFlexi($ee_info['data']->TimeID);

        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:mm-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');
        }
        if ($isRestDay) {
            return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
        }

        if ($isFlexi && !$isAbsent && !$isNoLogOut) {
            $requiredMinLog = '';
            $requiredMaxLog = '';
            $minRendered = $rendered_logs['min_and_max_logs']['min'];
            $maxRendered = $rendered_logs['min_and_max_logs']['max'];
            $renderMinsInterval = '';

            if ($time_id_details['no_of_logs'] == 4) {
                $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
                $requiredMaxLog = $time_id_details['requierdLogs']['LOG4'];
            }
            if ($time_id_details['no_of_logs'] == 2) {
                $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
                $requiredMaxLog = $time_id_details['requiredLogs']['LOG2'];
            }

            if (!$isRestDay && empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $requiredMins = $this->computeFullOT($requiredMinLog, $requiredMaxLog, null, $tr_date, $employee_id);
            }

            if (!empty($ob)) {
                $renderMinsInterval = $minRendered->diff($maxRendered);

                $estNumDays = $ob[0]->EstNumDays;
                if ($estNumDays >= 1) {
                    return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                } elseif ($estNumDays < 1) {
                    $requiredMins = $this->computeFullOT($requiredMinLog, $requiredMaxLog, null, $tr_date, $employee_id) / 2;
                }
            }

            $renderedMins = $renderMinsInterval->format('%h') * 60 + $renderMinsInterval->format('%i');
            $flexiTimeObject = (object) [
                'isFlexi' => $isFlexi,
                'requiredMins' => $requiredMins,
                'renderedMins' => $renderedMins,
                'isAbsent' => 0
            ];
            return $flexiTimeObject;
        }

        if ($isFlexi && $isAbsent && !$isRestDay) {

            if (empty($ob)) {
                $flexiTimeObject = (object) [
                    'isFlexi' => 1,
                    'requiredMins' => 0,
                    'renderedMins' => 0,
                    'isAbsent' => 1
                ];
                return $flexiTimeObject;
            }
        }

        if ($isNoLogOut) {
            if (!empty($ob)) {
                $estNumDays = $ob[0]->EstNumDays;
                if ($estNumDays >= 1) {
                    return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
                }
            }

            $flexiTimeObject = (object) [
                'isFlexi' => 1,
                'requiredMins' => 400,
                'renderedMins' => 0,
                'isAbsent' => 0
            ];
            return $flexiTimeObject;
        }
        return (object) ['isFlexi' => 0, 'requiredMins' => 0, 'renderedMins' => 0, 'isAbsent' => 0];
    }

    public function computeNightDiff(string $tr_date, string $employee_id)
    {
        $total = 0;
        $date1 = null;
        $date2 = null;
        $data_fetch = new DataFetchCtrl();

        $startND = new DateTime($tr_date);
        $startND->setTime(22, 00);
        $isNextDay_and_same_date = 0;
        $timeIn_lessthan_timeout = 0;
        $is_next_day_log_out = 0;


        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $nextDay = $time_id_details['schedule']->NextDayLogOut;
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);

        $ob = $data_fetch->getBusinessTrip($employee_id, $tr_date, $ee_info['data']->TimeID);
        $overtime = $data_fetch->getOvertime($tr_date, $employee_id, $time_id_details['schedule']->NextDayLogOut);
        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isHoliday = $data_fetch->getHoliday($tr_date, $ee_info['data']->division);
        $isEarlyOT = false;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:m m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');
        }

        //check what is the last log depends on the time id
        $requiredMinLog = '';
        $requiredMaxLog = '';

        if ($time_id_details['no_of_logs'] == 4) {
            $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            $requiredMaxLog = $time_id_details['requierdLogs']['LOG4'];
        }
        if ($time_id_details['no_of_logs'] == 2) {
            $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            $requiredMaxLog = $time_id_details['requiredLogs']['LOG2'];
        }

        //check if has OT
        if (!is_null($overtime) && !empty($overtime) && !$isRestDay) {
            if ($overtime[0]->tTo >= $requiredMinLog) {
                $isEarlyOT = true;
            }
        }

        if (!$isAbsent && !empty($overtime) && !$nextDay && empty($ob)) {

            if (!$isNoLogOut) {
                $current_date = new DateTime($tr_date);
                $ot_date1 = new DateTime($overtime[0]->tFrom);
                $ot_date2 = new DateTime($overtime[0]->tTo);
                $renderedMaxLog = $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');

                if ($renderedMaxLog >= $ot_date2) {
                    $date1 = $startND;
                    $date2 = $ot_date2;
                    if ($date2->format('H') > 22) {
                        $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                        if ($total >= 480) {
                            $total = 480;
                        }
                        return $total;
                    }
                }

                if ($ot_date2->format('m-d-y') > $current_date->format('m-d-y') && $ot_date2 >= $renderedMaxLog) {
                    $date1 = $startND;
                    $date2 = $renderedMaxLog;

                    $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);

                    if ($total >= 480) {
                        $total = 480;
                    }
                    return $total;
                }

                if ($ot_date2->format('m-d-y') > $current_date->format('m-d-y')) {

                    $date1 = $startND;
                    $date2 = $ot_date2;

                    $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);

                    if ($total >= 480) {
                        $total = 480;
                    }
                    return $total;
                }
            }
        }

        if (!$isRestDay && !$isAbsent && (is_null($overtime[0]->tTo) || $isEarlyOT)) {

            if ($requiredMaxLog->format('H') > 22) {
                $date1 = $startND;
                $date2 = $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');

                if ($requiredMaxLog < $date2) {
                    $date2 = $requiredMaxLog;
                }
                $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                if ($total >= 480) {
                    $total = 480;
                }
                return $total;
            }
        }

        if (!$isRestDay && !$isAbsent && !empty($ob) && !empty($overtime)) {

            $earlyNd = 0;
            $lateNd = 0;

            $ob_time1 = new DateTime($ob[0]->dDepTime);
            $ob_time2 = new DateTime($ob[0]->dArvTime);
            $current_date = new DateTime($tr_date);
            if (
                $current_date->format('m-d-y') <= $ob_time2->format('m-d-y') &&
                $current_date->format('m-d-y') > $ob_time1->format('m-d-y')
            ) {
                $ot_date1 = new DateTime($overtime[0]->tFrom);
                $ot_date2 = new DateTime($overtime[0]->tTo);
                if ($ot_date1 >= $ob_time1 && $ot_date2 <= $ob_time2) {
                    $date1 = $startND;
                    $endND = new DateTime($ot_date2->format('Y-m-d H:i'));
                    $date2 = $endND;
                    $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);

                    if ($total >= 480) {
                        $total = 480;
                    }
                    return $total;
                }
            }
        }

        if (!$isRestDay && $ob && $overtime && !$isAbsent) {

            $earlyNd = 0;
            $lateNd = 0;
            $ob_time1 = new DateTime($ob[0]->dDepTime);
            $ob_time2 = new DateTime($ob[0]->dArvTime);
            $ob_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);

            $current_date = (new DateTime($tr_date))->format('m-d-y');
            $otStartDate = $ot_date1->format('m-d-y');
            $otEndDate = $ot_date2->format('m-d-y');
            $endND = new DateTime($startND->format('Y-m-d H:i'));

            $endND->setTime(06, 00);

            if ($current_date === $otStartDate && $current_date < $otEndDate) {
                $endND->modify('+1 day');

                $date1 = $startND;

                if ($endND >= $ot_date2) {
                    $date2 = $ot_date2;
                } else {
                    $date2 = $endND;
                }

                $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);

                if ($total >= 480) {
                    $total = 480;
                }
                return $total;
            }
        }

        if ($isHoliday && !$isAbsent && !empty($overtime)) {

            $ot_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);

            $renderedMaxLog = $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');

            if ($renderedMaxLog->format('H') > 22) {
                $date1 = $startND;
                $date2 = $renderedMaxLog;

                if ($renderedMaxLog >= $ot_date2) {
                    $date2 = $ot_date2;
                }

                $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                if ($total >= 480) {
                    $total = 480;
                }
                return $total;
            }
        }

        if (($isAbsent || $isNoLogOut) && $ob && $overtime) {

            $earlyNd = 0;
            $lateNd = 0;
            $ob_time1 = new DateTime($ob[0]->dDepTime);
            $ob_time2 = new DateTime($ob[0]->dArvTime);

            $ob_date1 = new DateTime($overtime[0]->tFrom);
            $ob_date2 = new DateTime($overtime[0]->tTo);
            $current_date = (new DateTime($tr_date))->format('m-d-y');
            $otStartDate = $ot_date1->format('m-d-y');
            $otEndDate = $ot_date2->format('m-d-y');
            $endND = new DateTime($startND->format('Y-m-d H:i'));

            $endND->setTime(06, 00);

            if ($ob_time2->format('H') > 22) {
                $date1 = $startND;
                $date2 = $ob_time2;

                $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                if ($total >= 480) {
                    $total = 480;
                }
                return $total;
            }

            if ($current_date === $otStartDate && $current_date < $otEndDate) {
                $endND->modify('+1 day');

                $date1 = $startND;

                if ($endND >= $ot_date2) {
                    $date2 = $ot_date2;
                } else {
                    $date2 = $endND;
                }

                $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                if ($total >= 480) {
                    $total = 480;
                }
                return $total;
            }
        }

        if (!$isRestDay && $ob && $isAbsent) {
            $earlyNd = 0;
            $lateNd = 0;
            $ob_time1 = new DateTime($ob[0]->dDepTime);
            $ob_time2 = new DateTime($ob[0]->dArvTime);

            $endND = $nextDay ? new DateTime($requiredMaxLog->format('Y-m-d H:i')) : new DateTime($startND->format('Y-m-d H:i'));
            $endND->setTime(06, 00);

            $current_date = (new DateTime($tr_date))->format('m-d-y');

            $obStartDate = $ob_time1->format('m-d-y');
            $obEndDate = $ob_time1->format('m-d-y');

            if ($current_date === $obStartDate) {
                if ($ob_time1 < $requiredMinLog) {
                    $date1 = $ob_time1;
                    $date2 = $endND;
                    $earlyNd = $this->computeFullOT($date1, $ob_date2, null, $tr_date, $employee_id);
                }

                if ($ob_time2 > $requiredMaxLog) {
                    if ($ob_time2->format('H') >= 22) {
                        $date1 = $startND;
                        $date2 = $ob_time2;
                        $lateNd = $this->computeFullOT($date1, $ob_date2, null, $tr_date, $employee_id);
                    }
                }
            } elseif ($current_date > $obStartDate && $current_date < $obEndDate) {
            } elseif ($current_date === $obEndDate) {
            }
            return $earlyNd + $lateNd;
        }

        if (!$isAbsent && !empty($overtime) && $ob) {

            if ($requiredMinLog >= $overtime[0]->tFrom) {
                $endND = $nextDay ? new DateTime($requiredMaxLog->format('Y-m-d H:i')) : new DateTime($startND->format('Y-m-d H:i'));
                $endND->setTime(06, 00);
                if ($overtime[0]->tFrom <= $endND) {
                    $date1 = new DateTime($overtime[0]->tFrom);
                    $date2 = $endND;
                    $newND = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);

                    if ($newND >= 480) {
                        $newND = 480;
                    }
                }
                return $newND;
            }
        }

        if (!$nextDay && is_null($overtime[0]->tTo)) {
            return 0;
        }
        if (!$nextDay && !$this->isBetweenNightDiff($overtime[0]->tFrom) && !$this->isBetweenNightDiff($overtime[0]->tTo)) {
            return 0;
        }

        if ($time_id_details['no_of_logs'] || $rendered_logs['no_of_logs']) {

            $isFlexi = $data_fetch->isFlexi($ee_info['data']->TimeID);

            if ($isFlexi !== false) {
                $isFlexi = true;
            } else {
                $isFlexi = false;
            }

            if ($time_id_details['min_and_max_logs']['max']) {

                $endND = $nextDay ? new DateTime($time_id_details['min_and_max_logs']['max']->format('Y-m-d H:i')) : new DateTime($startND->format('Y-m-d H:i'));
                $endND->setTime(06, 00);

                if ($startND->format("y-m-d") == $endND->format('Y-m-d')) {
                    $endND->modify('+1 day');
                }

            } else {
                if (!$time_id_details['no_of_logs']) {
                    $endND = new DateTime($current_date->format('Y-m-d'));
                    $endND->modify('+1 day');
                    $endND->setTime(06, 00);
                }
            }
        }

        if (!$rendered_logs['min_and_max_logs']['min']) {
            return 0;
        }

        $maxRendered = $rendered_logs['min_and_max_logs']['max'];
        $minRendered = $rendered_logs['min_and_max_logs']['min'];

        if (($minRendered->format('Y-m-d H:i') < $startND->format('Y-m-d H:i') || ($minRendered->format('Y-m-d H') == $startND->format('Y-m-d H'))) && $maxRendered->format('Y-m-d H:i') > $startND->format('Y-m-d H:i')) {
            $date1 = $startND;

            $lateInFirstLog = $data_fetch->computeOTLates($minRendered->format('i'));

            if ($lateInFirstLog > 0 && $startND->format('H') == $minRendered->format('H')) {
                $date1->setTime(22, 60 - $lateInFirstLog);
            }

            if ($maxRendered > $endND && $endND->format('H') < 6) {
                $date2 = $maxRendered;
            } else {
                $date2 = $endND;

                if ($maxRendered <= $endND) {
                    $date2 = $maxRendered;
                }
                if ($isHoliday) {
                    $pref_date = $maxRendered >= $overtime[0]->tTo ? $overtime[0]->tTo : $maxRendered;
                    $date2 = $pref_date;
                }
            }

            if ($overtime[0]->tTo) {

                if ($overtime[0]->tTo->format('Y-m-d') == $date2->format('Y-m-d')) {
                    if ($overtime[0]->tTo < $date2 && $startND < $overtime[0]->tTo) {

                        $date2 = $overtime[0]->tTo;
                        $date2 = ($nextDay) ? $maxRendered : $date2;
                    }
                }

                if ($overtime[0]->tTo <= $maxRendered) {
                    $date2 = $maxRendered;
                }
            }
            if (empty($date1) || empty($date2)) {
                return 0;
            }
            $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
        } else {

            ///Compute Early Night Diff
            $tmpEndND = $endND;

            $tmpEndND->modify('-1 day');

            if ($minRendered < $tmpEndND) {

                if ($overtime[0]->tFrom) {
                    if ($minRendered < $overtime[0]->tFrom) {
                        $date1 = $overtime[0]->tFrom;
                    } else {
                        $date1 = $minRendered;
                    }
                } else {
                    if ($time_id_details['min_and_max_logs']['min'] < $tmpEndND || $isNextDay_and_same_date) {
                        if ($time_id_details['min_and_max_logs']['min']) {
                            $date1 = $time_id_details['min_and_max_logs']['min'];
                        } else {
                            $date1 = $minRendered;
                        }
                    }
                }

                if ($maxRendered > $tmpEndND) {
                    $date2 = $tmpEndND;
                } else {
                    $date2 = $maxRendered;
                }

                if (empty($date1) || empty($date2)) {
                    return 0;
                }

                if ($date1 < $date2) {
                    $total += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                }
            }
        }

        if ($total > 480) {
            $total = 480;
        }

        return $total;

    }

    public function computeOverTime(string $tr_date, string $employee_id)
    {
        $current_date = new DateTime($tr_date);

        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);
        $ob = $data_fetch->getBusinessTrip($employee_id, $tr_date, $ee_info['data']->LevelID);
        $isHoliday = $data_fetch->getHoliday($tr_date, $ee_info['data']->division);

        $overtime = $data_fetch->getOvertime($tr_date, $employee_id, $time_id_details['schedule']->NextDayLogOut);
        $isWFH = $data_fetch->getWFH($employee_id, $tr_date);

        $isRestDay = $time_id_details['no_of_logs'] == 0;
        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';
        $totalOt = 0;

        //checks if ot is less than 1 hour (POLICY STATES THAT OVERTIME MUST BE ATLEAST 60 MINUTES)
        if (!empty($overtime)) {
            $ot_date1_new = new DateTime($overtime[0]->tFrom);
            $ot_date2_new = new DateTime($overtime[0]->tTo);
            $checkOt = $this->computeFullOT($ot_date1_new, $ot_date2_new, null, $tr_date, $employee_id);

            if ($checkOt < 60) {
                return 0;
            }
        } else {
            return 0;
        }

        // Check if user is absent and there is no log out
        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:m m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');
        }

        // Initialize variables for required minimum and maximum logs
        $requiredMinLog = '';
        $requiredMaxLog = '';

        if ($time_id_details['no_of_logs'] == 4) {
            $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            $requiredMaxLog = $time_id_details['requiredLogs']['LOG4'];
        }
        if ($time_id_details['no_of_logs'] == 2) {
            $requiredMinLog = $time_id_details['requiredLogs']['LOG1'];
            $requiredMaxLog = $time_id_details['requiredLogs']['LOG2'];
        }

        // Check if there is no log out and no OB
        if ($isNoLogOut && !$ob) {
            return 0;
        }

        // Calculate overtime even without logs
        if ($ob && $overtime && ($isHoliday || $isRestDay)) {
            $ob_date1 = new DateTime($ob->dDepDate);
            $ob_date2 = new DateTime($ob->dArvDate);

            $ob_time1 = new DateTime($ob->dDepTime);
            $ob_time2 = new DateTime($ob->dArvTime);

            $ot_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);

            //OB SAME DAY
            if ($ob_date1->format('m-d-y') === $ob_date2->format('m-d-y')) {
                if ($ob_date2 <= $ot_date2) {
                    $ot1 = $ot_date1;
                    $ot2 = $ob_time2;

                    if (!$isAbsent) {
                        if ($rendered_logs['min_and_max_logs']['min'] <= $ob_time1 && $rendered_logs['min_and_max_logs']['min'] <= $ot_date1) {
                            $ot1 = $ot_date1;
                        } else {
                            $ot1 = $rendered_logs['min_and_max_logs']['min'];
                        }

                        if ($rendered_logs['min_and_max_logs']['max'] >= $ot_date2 && $rendered_logs['min_and_max_logs']['max'] >= $ob_time2) {
                            $ot2 = $ot_date2;
                        }
                    }

                    $totalOt += $this->computeFullOT($ot1, $ot2, null, $tr_date, $employee_id);
                    return $totalOt;
                }
            }

            //OB WITH DATE RANGE FROM DEPT DATE TO ARV DATE
            else {
                $ob_date1->setTime(0, 0);
                $ob_date2->setTime(0, 0);

                if (!$isAbsent) {
                    if ($current_date >= $ob_date1 && $current_date <= $ob_date2 && $rendered_logs['min_and_max_logs']['max'] <= $ot_date2 && $rendered_logs['min_and_max_logs']['min'] >= $ot_date1) {

                        if (!$isNoLogOut) {
                            $totalOt += $this->computeFullOT($rendered_logs['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['max'], null, $tr_date, $employee_id);
                        } else {
                            if ($ob_date2 >= $ot_date2) {
                                $totalOt += $this->computeFullOT($rendered_logs['min_and_max_logs']['min'], $ot_date2, null, $tr_date, $employee_id);
                            }
                        }
                        return $totalOt;
                    }
                }
                if ($current_date >= $ob_date1 && $current_date <= $ob_date2) {
                    $totalOt += $this->computeFullOT($ot_date1, $ot_date2, null, $tr_date, $employee_id);
                    return $totalOt;
                }
            }
        } elseif (!$isRestDay && $ob && $overtime && $isAbsent) {
            //NO RENDERED LOGS, NOT RESTDAY BUT HAS OB AND OT, OB as RENDERED LOGS

            $earlyOt = 0;
            $lateOt = 0;
            $totalOt = 0;

            $ob_date1 = new DateTime($ob->dDepDate);
            $ob_date2 = new DateTime($ob->dArvDate);

            $ob_time1 = new DateTime($ob->dDepTime);
            $ob_time2 = new DateTime($ob->dArvTime);


            $ot_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);


            if ($ot_date1 <= $ob_date2 && $ot_date1 >= $ob_date1 && $ot_date2 <= $ob_date2) {
                // If required mininum log is greater than ob time = EARLY OT
                //changed code from full ot to early and late ot cuz sometimes d naman restday
                //tapos nagiging whole day ung minutes.
                if ($requiredMinLog >= $ot_date1) {
                    $date1 = $ot_date1;
                    $date2 = $requiredMinLog;
                    $earlyOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                }

                // If required maximum log is less than ob end = LATE OT
                if ($requiredMaxLog <= $ot_date2) {
                    $date1 = $requiredMaxLog;
                    $date2 = $ot_date2;
                    $lateOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                }
                return $earlyOt + $lateOt;

            }

            if ($current_date > $ob_date1 && $current_date == $ob_date2) {
                return $this->computeFullOT($ot_date1, $ot_date2, null, $tr_date, $employee_id);
            }

            // If required mininum log is greater than ob time = EARLY OT
            if ($requiredMinLog >= $ob_time1) {
                $date1 = $ob_time1;
                $date2 = $requiredMinLog;
                $earlyOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required mininum log is greater than ob time = EARLY OT
            if ($requiredMinLog >= $ot_date1) {
                $date1 = $ot_date1;
                $date2 = $requiredMinLog;
                $earlyOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required maximum log is less than ob end = LATE OT
            if ($requiredMaxLog <= $ob_time2) {
                $date1 = $requiredMaxLog;
                $date2 = $ob_time2;
                $lateOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required maximum log is less than ob end = LATE OT
            if ($requiredMaxLog <= $ot_date2) {
                $date1 = $requiredMaxLog;
                $date2 = $ot_date2;
                $lateOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            return $earlyOt + $lateOt;
        } elseif ($isNoLogOut && $ob && $overtime) {
            //ONLY TIME IN, NO TIME OUT. USE END OB AS LAST REQUIRED LOGS, ADDED 8/17/2022 Jess
            $earlyOt = 0;
            $lateOt = 0;
            $totalOt = 0;

            $renderedMinLog = $rendered_logs['min_and_max_logs']['min'];

            $ob_time1 = new DateTime($ob->dDepTime);
            $ob_time2 = new DateTime($ob->dArvTime);

            $ot_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);

            //COMPUTATION OF EARLY OT WITH EARLY OB AND FILED OT
            if ($ob_time1 < $requiredMinLog) {
                //IF OT IS LESS THAN RENDERED MIN LOG BUT HAS EARLY OB ---- USE OT AS STARTING DATE

                if ($ot_date1 <= $renderedMinLog && $ob_time1 <= $ot_date1 || $renderedMinLog < $ot_date1 && $ob_time1 <= $ot_date1 || $ot_date1 >= $renderedMinLog) {
                    $date1 = $ot_date1;
                    $date2 = $requiredMinLog;

                    //IF OB IS GREaTER THAN OT START THEN MAKE OB AS STARTING DATE
                } elseif ($ot_date1 <= $renderedMinLog && $ob_time1 > $ot_date1) {
                    $date1 = $ob_time1;
                    $date2 = $requiredMinLog;
                }
                $earlyOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            //COMPUTATION OF LATE OT WITH OB AND FILED OT
            if ($ob_time2 >= $requiredMaxLog) {
                $date1 = $requiredMaxLog;
                if ($ob_time2 <= $ot_date1) {
                    $date2 = $ob_time2;
                } else {
                    $date2 = $ot_date2;
                }

                $lateOt = $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            return $earlyOt + $lateOt;
        } elseif (!$overtime || !$rendered_logs['min_and_max_logs']['min'] && !$isWFH) {
            return 0;
        }

        // Loop through each filed overtime
        foreach ($overtime as $ot) {
            $from = new DateTime($ot->tFrom);
            $to = new DateTime($ot->tTo);
            $date1 = null;
            $date2 = null;
            $OT_FROM = null;
            $OT_TO = null;
            // Get the minimum and maximum logs of the employee
            // But, what if WFH?

            $userIn = ($isWFH) ? $from : $rendered_logs['min_and_max_logs']['min'];
            $userOut = ($isWFH) ? $to : $rendered_logs['min_and_max_logs']['max'];

            // Check if restday or not
            if (!$time_id_details['no_of_logs'] || $isHoliday) {
                // Restday or Holiday
                // Initialize the value of $date1 and $date2
                // Set $date1 value
                if ($userIn > $from) {
                    $date1 = $userIn;
                } else {
                    $date1 = $from;
                }

                // Set $date2 value
                if ($userOut > $to) {
                    $date2 = $to;
                } else {
                    $date2 = $userOut;
                }

                // Compute ot using $date1 and $date2

                $totalOt += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            } else {
                // Regularday OT
                $requiredIn = $time_id_details['min_and_max_logs']['min'];
                $requiredOut = $time_id_details['min_and_max_logs']['max'];


                // Check for early OT
                if ($from < $requiredIn) {
                    // This code is for early ot
                    if ($from <= $userIn) {
                        $date1 = $userIn;
                    } else {
                        $date1 = $from;
                    }

                    //ot yesterday morning then compute ot for today (for night shift)
                    if ($from < $userIn && $to <= $userIn) {
                        $date1 = $from;
                        $date2 = $to;
                    }

                    if ($to <= $requiredIn) {
                        if ($to <= $userOut) {
                            $date2 = $to;
                        } else {
                            $date2 = $userOut;
                        }
                    } else {
                        // Force $to to be the required in, why?
                        // $date2 = $requiredIn;
                        $date2 = $requiredIn;
                    }
                    // END OF EARLY OT


                    // Bug Fix sa bitin na OT computation
                    // kapang ang req in/out is e.g: 1pm-10pm
                    // then nag OT nang 10am-12am
                    //... ang na cocompute na ot lang is yung 10am-1pm (minOt-$reqIn)

                    $tempFixed = false;
                    if ($to > $requiredOut) {
                        $extra_ot_start = $requiredOut;
                        $extra_ot_end = $userOut <= $to ? $userOut : $to;

                        $OT_TO = $extra_ot_end;
                        $OT_FROM = $extra_ot_start;

                        $tempFixed = true;

                        $totalOt += $this->computeFullOT($extra_ot_start, $extra_ot_end, null, $tr_date, $employee_id);
                    }


                    $totalOt += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);


                    //exit;
                    // FIX BUG ON FULL FILED OT e.g: 5am - 12am (next day)
                    if ($userOut > $requiredOut && $OT_FROM->format('A') == "PM" && !$tempFixed) {
                        // set date1
                        $date1 = $requiredOut;
                        // set date2
                        if ($to > $userOut) {
                            $date2 = $userOut;
                        } else {
                            $date2 = $to;
                        }


                        $OT_FROM = $date1;
                        $OT_TO = $date2;


                        $totalOt += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                    }
                } else {
                    // This code is for Late OT
                    if ($userOut > $requiredOut) {
                        // Set $date1
                        if ($from > $requiredOut) {
                            $date1 = $from;
                        } else {
                            $date1 = $requiredOut;
                        }

                        // Set $date2
                        if ($to > $userOut) {
                            $date2 = $userOut;
                        } else {
                            $date2 = $to;
                        }
                        // END OF LATE OT
                        $OT_FROM = $date1;
                        $OT_TO = $date2;

                        $totalOt += $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                    }
                }
            }
        }

        return $totalOt;
    }

    public function computeFullOT(DateTime $from, DateTime $to, string $type = null, string $tr_date, string $employee_id)
    {
        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $holiday = $data_fetch->getHoliday($tr_date, $ee_info['data']->division);

        $ot = 0;

        $from = new DateTime($from->format('Y-m-d H:i'));

        $to = new DateTime($to->format('Y-m-d H:i'));
        $interval = $from->diff($to);
        $interval = $from->diff($to);

        if ($from > $to) {
            return 0;
        }

        // Check if $from and $to have the same minutes
        if ($from->format('i') == $to->format('i')) {
            // compute ot and undertime minutes
            $ot += $interval->format('%h') * 60;
        } elseif ($from->format('i') < $to->format('i')) {
            $ot += $interval->format('%h') * 60;
            $base = $to->format('i') - $from->format('i');
            $ot += $this->computeOTUndertime($base);
        } else {
            $ot += $interval->format('%h') * 60;
            $ot += (60 - $this->computeOTLates($from->format('i')));
            $ot += $this->computeOTUndertime($to->format('i'));
        }

        if (!$time_id_details['no_of_logs'] || $holiday && is_null($type)) {
            // Less 1 hour break if rendered hours is greater than 4
            if ($interval->format('%h') >= 5 && $type !== "ND") {
                $ot -= 60;
            }
        }

        return max($ot, 0);
    }

    public function computeOBT(string $tr_date, $employee_id)
    {
        $data_fetch = new DataFetchCtrl();

        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);

        $isExecutive = $ee_info['data']->LeveID <= 2;

        $ob = $data_fetch->getBusinessTrip($employee_id, $tr_date, $ee_info['data']->LevelID);

        if (!$ob) {
            return 0;
        } else {
            if (floatval($ob->EstNumDays) == 0.5) {
                return 0.5;
            } else {
                $d1 = new Carbon($ob->dDepTime);
                $d2 = new Carbon($ob->dArvTime);

                if ($isExecutive) {
                    $d2 = new Carbon($ob->ExecArvDate);
                }

                $interval = $d1->diff($d2);

                if ($d2 > $d1 && $d2->format('m-d-y') != $d1->format('m-d-y')) {
                    return 1;
                }

                if ($d2 > $d1 && $interval->format('%h') <= 5 && $interval->format('%d') <= 1) {
                    return 0.5;
                }

                if (strpos($ob->EstNumDays, '.5') !== false) {
                    if ($rendered_logs['no_of_logs'] > 0) {
                        if ($this->getTotalHours($rendered_logs['min_and_max_logs']) <= 5) {
                            return 0.5;
                        } else {
                            return 1;
                        }
                    } else {
                        return 1;
                    }
                } else {
                    return 1;
                }
            }
        }
    }

    public function computeAbsent(string $tr_date, $employee_id)
    {
        $date = new DateTime($tr_date);
        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:m m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');
        }

        $isTaApprove = $data_fetch->approvedTimeAdjustment($employee_id, $tr_date);

        if ($isNoLogOut && !empty($isTaApprove) && $isTaApprove->status == 3) {
            return 0;
        }

        $dateHired = new Carbon($ee_info['data']->dHired);
        if ($dateHired->greaterThan($date)) {
            return 1;
        }

        if (!$time_id_details['no_of_logs'] || $data_fetch->getSuspension($employee_id, $tr_date) || $data_fetch->isFlexi($ee_info['data']->TimeID)) {
            return 0;
        }

        $absent = 0;
        $renderedHours = (int) $this->getTotalHours($rendered_logs['min_and_max_logs']);

        if ($rendered_logs['no_of_logs'] <= 1) {
            return 1;
        }

        if ($rendered_logs['no_of_logs'] > 1) {
            if ($renderedHours <= (int) $this->getTotalHours($time_id_details['min_and_max_logs'] - 3)) {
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

    public function computeUnderTime(string $tr_date, string $employee_id)
    {

        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $holiday = $data_fetch->getHoliday($tr_date, $ee_info['data']->division);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);

        $isAbsent = $rendered_logs['no_of_logs'] == 0;
        $isNoLogOut = '';

        if (!$isAbsent) {
            $isNoLogOut = $rendered_logs['min_and_max_logs']['min']->format('H:m m-d-y') == $rendered_logs['min_and_max_logs']['max']->format('H:m m-d-y');
        }

        if ($isNoLogOut && $data_fetch->approvedTimeAdjustment($employee_id, $tr_date)->status == 3) {
            return 120;
        }

        if ($data_fetch->getWFH($employee_id, $tr_date)) {
            return 0;
        }

        $totalUnderTime = 0;

        if ($isNoLogOut && $time_id_details['no_of_logs'] == 0) {
            return 0;
        }

        if ($time_id_details['no_of_logs'] == 0 || $rendered_logs['no_of_logs'] <= 1 || !$rendered_logs['min_and_max_logs']['min'] || ($holiday['is_holiday'])) {
            return 0;
        }

        if ($time_id_details['no_of_logs'] == 4) {
            if ($ee_info['data']->LevelID < 4) {
                if ($time_id_details['no_of_logs'] == 4) {
                    if ($rendered_logs['no_of_logs'] < 4) {
                        if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                            $base = $rendered_logs['min_and_max_logs']['max'] <= $time_id_details['requiredLogs']['LOG2'] ? $time_id_details['requiredLogs']['LOG2'] : $time_id_details['min_and_max_logs']['max'];
                            $totalUnderTime += $this->computeMinutes($base, $rendered_logs['min_and_max_logs']['max']);
                        } else {
                            $totalUnderTime += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_logs['min_and_max_logs']['max']);
                        }
                    }
                } else {
                    if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                        $totalUnderTime += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_logs['min_and_max_logs']['max']);
                    }
                }
            } else {
                if ($rendered_logs['no_of_logs'] < 4) {
                    if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                        $totalUnderTime += $this->computeMinutes($time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2']);
                    } else {
                        $totalUnderTime += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_logs['min_and_max_logs']['max']);
                    }
                } else {
                    $totalUnderTime += $this->computeMinutes($$time_id_details['requiredLogs']['LOG2'], $rendered_logs['renderedLogs']['LOG2']);
                    $totalUnderTime += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_logs['min_and_max_logs']['max']);
                }
            }
        } else {
            $totalUnderTime += $this->computeMinutes($time_id_details['min_and_max_logs']['max'], $rendered_logs['min_and_max_logs']['max']);
        }

        return $totalUnderTime;
    }

    public function computeLates(string $tr_date, string $employee_id)
    {
        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id);
        $holiday = $data_fetch->getHoliday($tr_date, $ee_info['data']->division);
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info['data']->TimeID);

        $totalLates = 0;

        if ($time_id_details['no_of_logs'] == 0 || $time_id_details['renderedLogs'] <= 1 || ($holiday['is_holiday'])) {
            // If Restday
            return 0;
        }

        if ($time_id_details['no_of_logs'] == 4) {
            if ($ee_info['data']->LevelID < 4) {
                if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                    $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['min']);
                } else {
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $rendered_logs['min_and_max_logs']['min']);
                }
            } else {
                if ($rendered_logs['no_of_logs'] < 4) {
                    if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                        $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['min']);
                    } else {
                        $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $rendered_logs['min_and_max_logs']['min']);
                    }
                } else {
                    $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['min']);
                    $totalLates += $this->computeMinutes($time_id_details['requiredLogs']['LOG3'], $this->thirdLog());
                }
            }
        } else {
            if (!$time_id_details['min_and_max_logs']['min']) {
                return 0;
            }
            if ($rendered_logs['min_and_max_logs']['min']->format('A') == "AM") {
                $totalLates += $this->computeMinutes($time_id_details['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['min']);
            } else {
                $totalLates += $this->computeMinutes($rendered_logs['no_of_logs'] == 2 ? $time_id_details['requiredLogs']['LOG1'] : $time_id_details['requiredLogs']['LOG3'], $rendered_logs['min_and_max_logs']['min']);
            }
        }

        return $totalLates;
    }

    public function getTotalHours($logs)
    {
        $date1 = $logs['min'];
        $date2 = $logs['max'];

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
