<?php

namespace App\Http\Controllers\Timekeeper;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\TDTRBranch;
use App\Models\PayrollExtraction\TKRemarks;
use Carbon\Carbon;
use DateInterval;
use DatePeriod;
use DateTime;
use Illuminate\Http\Request;

class ComputationCtrl extends Controller
{
    public function resetValue(&$value, $condition)
    {
        if ($condition) {
            $value = 0;
        } elseif ($value == 0.5 && $condition) {
            $value = 0;
        }
    }

    public function processDTR(string $employee_id, $month, $year)
    {
        set_time_limit(0);
        $helper = new HelpersCtrl();
        $data_fetch = new DataFetchCtrl();
        $date_periods = $helper->dateRangeHandler((int) $year, (int) $month);

        //check if there is finalized data
        $is_finalized = $this->getFinalizedDTR($employee_id, $date_periods);

        if (!empty($is_finalized)) {
            return $is_finalized;
        }

        //continue
        $start_period = new DateTime($date_periods->start_period);
        $end_period = new DateTime($date_periods->end_period);

        $days = new DatePeriod(
            $start_period,
            new DateInterval('P1D'),
            $end_period,
            DatePeriod::INCLUDE_END_DATE
        );

        $final_array = array();

        $employee_details = $data_fetch->getEmployeeInformation($employee_id)->getData();

        //get total credits remaining
        $total_emergency_leave = (float) $data_fetch->getTotalEL($employee_id, $start_period->format('Y-m-d'));
        $total_vacation_leave = (float) $employee_details->VL;
        $total_sick_leave = (float) $employee_details->SL;

        //to monitor max BL
        $used_bereavement_leave = 0;

        $date_hired = $employee_details->dHired;

        foreach ($days as $key => $value) {
            $tr_date = $value->format('Y-m-d');
            $dtr_details = $data_fetch->getRenderedLogs($tr_date, $employee_id);

            $year = $helper->getInfoBetweenDate($date_hired, $tr_date);

            $with_paid_leave = true;

            if ($year->y <= 0) {
                $with_paid_leave = false;
            }

            $late = $this->computeLates($tr_date, $employee_id);
            $undertime = $this->computeUnderTime($tr_date, $employee_id);
            $overtime = $data_fetch->computeOverTime($tr_date, $employee_id);
            $early_dismissal = $data_fetch->getDismissal($tr_date, $employee_details->Division);
            $holiday = $data_fetch->getHoliday($tr_date, $employee_details->Division);
            $obt = $data_fetch->getBusinessTrip($employee_id, $tr_date, $employee_details->LevelID);
            $sick_leave = $data_fetch->getLeave($employee_id, $tr_date, 'SICK');
            $vacation_leave = $data_fetch->getLeave($employee_id, $tr_date, 'VACATION');
            $emergency_leave = $data_fetch->getLeave($employee_id, $tr_date, 'EMERGENCY');
            $pm_ternity_leave = $data_fetch->getLeave($employee_id, $tr_date, 'ATERNITY');
            $bereavement_leave = $data_fetch->getLeave($employee_id, $tr_date, 'BEREAVEMENT');
            $business_lunch = $data_fetch->getBusinessLunch($tr_date,$employee_id);
            $suspension = $data_fetch->getSuspension($employee_id, $tr_date);
            $work_from_home = $data_fetch->getWFH($employee_id, $tr_date);

            $absent = 0;

            //checking
            // EL, SL, VL reset
            $this->resetValue($emergency_leave, $absent >= 0.5);
            $this->resetValue($sick_leave, $absent >= 0.5);
            $this->resetValue($vacation_leave, $absent >= 0.5);

            // Update absent based on flexiTime
            if ($flexiTime->isFlexi) {
                if ($flexiTime->isAbsent) {
                    $absent = 1;
                } elseif ($flexiTime->requiredMins <= $flexiTime->renderedMins) {
                    $undertime = 0;
                    $absent = 0;
                    $lates = 0;
                } elseif ($flexiTime->requiredMins > $flexiTime->renderedMins) {
                    $requiredMins = $flexiTime->requiredMins;
                    $halfRequiredMins = $requiredMins - 120;
                    $renderedMins = $flexiTime->renderedMins;
                    $undertime = $requiredMins - $renderedMins;

                    if ($undertime >= $halfRequiredMins) {
                        $absent = 1;
                        $undertime = 0;
                    } elseif ($undertime >= 120) {
                        $undertime = 0;
                        $absent = 0.5;
                    } elseif ($undertime < 120) {
                        $absent = 0;
                    }

                    if ($flexiTime->late >= 120) {
                        $absent = 0.5;
                    }
                    $lates = 0;
                }
            }

            // Adjust absent value for early dismissal
            if ($early_dismissal->isDismissed) {
                if ($early_dismissal->renderedLogs === 0 && (!$vacation_leave || $sick_leave)) {
                    $absent = 0.5;
                } elseif ($total_vacation_leave || $total_sick_leave) {
                    if ($vacation_leave === 0.5 && $absent === 0.5) {
                        $absent = 0;
                    } elseif ($sick_leave === 0.5 && $absent === 0.5) {
                        $absent = 0;
                    }
                }
            }

            // Adjust absent value based on total logs
            if ($totalLogs < 8 && $totalLogs >= 5) {
                if ($vacation_leave || $emergency_leave || $sick_leave) {
                    if ($undertime || $lates) {
                        $sick_leave = $sick_leave;
                        $vacation_leave = $vacation_leave;
                        $emergency_leave = $emergency_leave;
                        $undertime = 0;
                        $lates = 0;
                    }
                }
            } elseif ($totalLogs >= 8) {
                if ($vacation_leave || $emergency_leave || $sick_leave) {
                    if ($undertime || $lates) {
                        $sick_leave = $sick_leave;
                        $vacation_leave = $vacation_leave;
                        $emergency_leave = $emergency_leave;
                        $undertime = 0;
                        $lates = 0;
                    } else {
                        $sick_leave = 0;
                        $vacation_leave = 0;
                        $emergency_leave = 0;
                    }
                }
            }

            // Reset values for WFH
            if ($work_from_home > 0) {
                $lates = 0;
                $undertime = 0;
                $absent = 0;
            }

            // Adjust absent based on suspension
            if ($suspension) {
                $absent = 0;
                $sick_leave = 0;
                $vacation_leave = 0;
                $emergency_leave = 0;
            }

            // Reset leave values if no required logs
            if ($dtr_details['no_of_logs'] == 0) {
                $sick_leave = 0;
                $vacation_leave = 0;
                $emergency_leave = 0;
                $pm_ternity_leave = 0;
            }

            // Adjust absent value for filed OB lunch without logs for out
            if ($absent > 0 && $business_lunch > 0) {
                if (is_null($dtr_details['renderedLogs']['LOG4']) || is_null($dtr_details['renderedLogs']['LOG3'])) {
                    $absent = 0.5;
                }
            }

            // Update values for BL, PML
            $this->resetValue($bereavement_leave, $absent >= 0.5);
            $this->resetValue($pm_ternity_leave, $absent >= 0.5);

            $data = (array) [];

            array_push($final_array, $tr_date);
        }

        return ($final_array);
    }

    public function getFinalizedDTR(string $employee_id, object $date_periods)
    {
        $final_array = array();

        $data = DTRFinal::where('empid', '=', $employee_id)
            ->whereBetween('trdate', [$date_periods->start_period, $date_periods->end_period])
            ->orderBy('trdate', 'asc')
            ->get();

        if (count($data) > 0) {

            foreach ($data as $value) {

                $has_rem = false;

                $has_remarks = TKRemarks::where('empid', '=', $employee_id)
                    ->whereDate('dateModified', '=',  date('Y-m-d', strtotime($value['trdate'])))
                    ->first();

                if (!empty($has_remarks)) {
                    $has_rem = true;
                }

                $value['has_remarks'] = $has_rem;

                array_push($final_array, $value);
            }

            return response()->json($final_array);
        }
    }

    public function computeFlexiTime()
    {
    }

    public function computeNightDiff()
    {
    }

    public function computeOverTime(string $tr_date, string $employee_id)
    {
        $current_date = new DateTime($tr_date);

        $data_fetch = new DataFetchCtrl();

        $time_id_details = $data_fetch->getRequiredLogs($tr_date, $employee_id);
        $ee_info = $data_fetch->getEmployeeInformation($employee_id)->getData();
        $rendered_logs = $data_fetch->getRenderedLogs($tr_date, $employee_id, $ee_info->TimeID);
        $ob = $data_fetch->getBusinessTrip($employee_id, $tr_date, $ee_info->LevelID);
        $isHoliday = $data_fetch->getHoliday($tr_date, $ee_info->division);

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

            $ob_time1 =  new DateTime($ob->dDepTime);
            $ob_time2 = new DateTime($ob->dArvTime);

            $ot_date1 = new DateTime($overtime[0]->tFrom);
            $ot_date2 = new DateTime($overtime[0]->tTo);

            //OB SAME DAY
            if ($ob_date1->format('m-d-y') === $ob_date2->format('m-d-y')) {
                if ($ob_date2 <= $ot_date2) {
                    $ot1 = $ot_date1;
                    $ot2 = $ob_time2;

                    if (!$isAbsent) {
                        if ($rendered_logs['min_and_max_logs']['min'] <= $ob_time1 &&  $rendered_logs['min_and_max_logs']['min'] <= $ot_date1) {
                            $ot1 = $ot_date1;
                        } else {
                            $ot1 =  $rendered_logs['min_and_max_logs']['min'];
                        }

                        if ($rendered_logs['min_and_max_logs']['max'] >= $ot_date2 && $rendered_logs['min_and_max_logs']['max'] >= $ob_time2) {
                            $ot2 = $ot_date2;
                        }
                    }

                    $totalOt +=  $this->computeFullOT($ot1, $ot2, null, $tr_date, $employee_id);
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
                            $totalOt +=  $this->computeFullOT($rendered_logs['min_and_max_logs']['min'], $rendered_logs['min_and_max_logs']['max'], null, $tr_date, $employee_id);
                        } else {
                            if ($ob_date2 >= $ot_date2) {
                                $totalOt +=  $this->computeFullOT($rendered_logs['min_and_max_logs']['min'], $ot_date2, null, $tr_date, $employee_id);
                            }
                        }
                        return $totalOt;
                    }
                }
                if ($current_date >= $ob_date1 && $current_date <= $ob_date2) {
                    $totalOt +=  $this->computeFullOT($ot_date1, $ot_date2, null, $tr_date, $employee_id);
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

            $ob_time1 =  new DateTime($ob->dDepTime);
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
                    $earlyOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                }

                // If required maximum log is less than ob end = LATE OT
                if ($requiredMaxLog <= $ot_date2) {
                    $date1 = $requiredMaxLog;
                    $date2 = $ot_date2;
                    $lateOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
                }
                return $earlyOt + $lateOt;
            }

            if ($current_date > $ob_date1 && $current_date == $ob_date2) {
                return  $this->computeFullOT($ot_date1, $ot_date2, null, $tr_date, $employee_id);
            }

            // If required mininum log is greater than ob time = EARLY OT
            if ($requiredMinLog >= $ob_time1) {
                $date1 = $ob_time1;
                $date2 = $requiredMinLog;
                $earlyOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required mininum log is greater than ob time = EARLY OT
            if ($requiredMinLog >= $ot_date1) {
                $date1 = $ot_date1;
                $date2 = $requiredMinLog;
                $earlyOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required maximum log is less than ob end = LATE OT
            if ($requiredMaxLog <= $ob_time2) {
                $date1 = $requiredMaxLog;
                $date2 = $ob_time2;
                $lateOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            // If required maximum log is less than ob end = LATE OT
            if ($requiredMaxLog <= $ot_date2) {
                $date1 = $requiredMaxLog;
                $date2 = $ot_date2;
                $lateOt =  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
            }

            return $earlyOt + $lateOt;
        } elseif ($isNoLogOut && $ob && $overtime) {
            //ONLY TIME IN, NO TIME OUT. USE END OB AS LAST REQUIRED LOGS, ADDED 8/17/2022 Jess
            $earlyOt = 0;
            $lateOt = 0;
            $totalOt = 0;

            $renderedMinLog = $rendered_logs['min_and_max_logs']['min'];

            $ob_time1 =  new DateTime($ob->dDepTime);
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
            $userOut =  ($isWFH) ? $to : $rendered_logs['min_and_max_logs']['max'];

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

                $totalOt +=  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);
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


                    $totalOt +=  $this->computeFullOT($date1, $date2, null, $tr_date, $employee_id);


                    //exit;
                    // FIX BUG ON FULL FILED OT e.g: 5am - 12am (next day)
                    if ($userOut > $requiredOut &&  $OT_FROM->format('A') == "PM"  && !$tempFixed) {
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

                if ($d2 > $d1 && $interval->format('%h') <= 5 &&  $interval->format('%d') <= 1) {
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
            if ($renderedHours <= (int)  $this->getTotalHours($time_id_details['min_and_max_logs'] - 3)) {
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

        if ($time_id_details['no_of_logs']  == 4) {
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
                $totalLates += $this->computeMinutes($rendered_logs['no_of_logs'] == 2 ? $time_id_details['requiredLogs']['LOG1'] :  $time_id_details['requiredLogs']['LOG3'], $rendered_logs['min_and_max_logs']['min']);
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
