<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Employee\EmployeeViolations;
use App\Models\Employee\LeaveHistHist;
use App\Models\Libraries\LBUsers;
use App\Models\Libraries\LeaveHistory;
use App\Models\Other\HistoryTracker;
use App\Models\Others\LBPrivateMessage;
use App\Models\Others\TBLPrivateMessage;
use App\Models\PayrollExtraction\Adjustment;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\LVMgt;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\PayMaster;
use App\Models\PayrollExtraction\SMAdjustment;
use App\Models\PayrollExtraction\SMPayMaster;
use App\Models\PayrollExtraction\TempDTRFinal;
use App\Models\PayrollExtraction\tEmployee;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Validator;

use Illuminate\Support\Facades\Log;

use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class HelpersCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function getDays($date_hired)
    {
        $end_of_hire_month = date('Y-m-t', strtotime($date_hired));

        $datetime1 = new DateTime($date_hired);
        $datetime2 = new DateTime($end_of_hire_month);
        $interval = $datetime1->diff($datetime2);
        $elapsed = $interval->format('%d');

        return (int) $elapsed;
    }

    public function getMonths($date_hired, $end_period)
    {
        $datetime1 = new DateTime($date_hired);
        $datetime2 = new DateTime($end_period);
        $interval = $datetime1->diff($datetime2);
        $elapsed = $interval->format('%m');

        return (int) $elapsed;
    }

    public function quarterDateRangeHandler($pay_year, $quarter)
    {
        //define post data
        $pay_year = (int) $pay_year;

        $dates = (object)
        [
            'start_period' => '',
            'end_period' => '',
        ];

        switch ($quarter) {
            case 1: // First quarter (January to March)
                $dates->start_period = date('Y-m-d', strtotime('January 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('March 31 ' . $pay_year));
                break;
            case 2: // Second quarter (April to June)
                $dates->start_period = date('Y-m-d', strtotime('April 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('June 30 ' . $pay_year));
                break;
            case 3: // Third quarter (July to September)
                $dates->start_period = date('Y-m-d', strtotime('July 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('September 30 ' . $pay_year));
                break;
            case 4: // Fourth quarter (October to December)
                $dates->start_period = date('Y-m-d', strtotime('October 1 ' . $pay_year));
                $dates->end_period = date('Y-m-d', strtotime('December 31 ' . $pay_year));
                break;
            default:
                return response()->json(['message' => 'Invalid Quarter']);
        }
        //return object
        return $dates;
    }

    public function dateRangeHandler($pay_year, $pay_month)
    {
        //define post data
        $pay_year = (int) $pay_year;

        //date range (start and end) on chosen month
        $start_period = date('Y-m-01', strtotime($pay_year . '-' . $pay_month . '-' . '01'));
        $end_period = date('Y-m-t', strtotime($start_period));

        //return object
        return (object) ['start_period' => $start_period, 'end_period' => $end_period];
    }

    public function getImageSource(string $employee_id)
    {
        $server = 'http://172.28.1.2';
        $supportedExtensions = ['.png', '.jpg', '.jpeg'];
        $hasImage = false;
        $type = '';

        foreach ($supportedExtensions as $extension) {
            $imgsrc = $server . '/Photo/' . $employee_id . $extension;
            if (file_exists($imgsrc)) {
                $hasImage = true;
                $type = $extension;
                break;
            }
        }

        return [
            'source' => $hasImage ? $imgsrc : null,
            'has_image' => $hasImage,
            'type' => $type
        ];
    }

    public function getInfoBetweenDate($date1, $date2)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        //set time to 00:00 both to avoid time diff
        $d1->setTime(0, 0, 0);
        $d2->setTime(0, 0, 0);

        $diff = $d2->diff($d1);

        return $diff;
    }

    public function saveTransactionHistory(object $data)
    {
        //save history of action with date and time and program name (add empid in future)
        HistoryTracker::create([
            'program_name' => $data->program_name,
            'action_type' => $data->action_type,
            'dateandtime' => date('Y-m-d H:i:s'),
            'empid' => $data->UserID,
            'employee' => isset($data?->employee) ? $data?->employee : null,
            'transaction_date' => isset($data?->transaction_date) ? $data?->transaction_date : null,
        ]);
    }

    public function getApproverData(string $EmpID)
    {
        $approvers = LBUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $EmpID)
            ->first();

        $data = [
            $approvers?->Supervisor => $approvers?->Supervisor,
            $approvers->Supervisor => $approvers?->Manager,
            $approvers?->Manager => $approvers?->Executive1,
            $approvers?->Executive1 => $approvers?->Executive2,
            $approvers?->Executive3 => 0,
        ];

        foreach ($data as $key => $value) {
            // Check if the value is 0, and if so, replace it with the next level approver
            if ($value === 0 && isset($data[$key])) {
                $data[$key] = $data[$data[$key]];
            }
        }

        return ['Approver' => $data, 'User_Data' => $approvers];
    }

    public function getEmployeeDetails($EmpID)
    {
        $data = tEmployee::select(
            'EmpID',
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',LEFT(Mname,1), '.') as Wname"),
            DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname), ' ',RTRIM(Mname)) as FullName"),
            DB::raw("CONCAT(RTRIM(Fname), ' ',LEFT(Mname,1), '.' ,RTRIM(Lname)) as NameOtherFormat"),
            DB::raw(
                'RTRIM(Positn) as Positn'
            ),
            DB::raw(
                'RTRIM(Division) as Division'
            ),
            DB::raw(
                'RTRIM(Department) as Department'
            ),
            'LevelID',
        )
            ->where('EmpID', $EmpID)
            ->first();

        return $data;
    }

    public function loadLeaveLedger()
    {
        $sample = [];

        $last_monthly_credits = PayMaster::select('empid', 'sl', 'vl', DB::raw("'Monthly' as freq"))
            ->where('pmonth', '=', 'June')
            ->where('pyear', '=', '2025')
            ->where('empid', '<', 4000)
            ->get()
            ->toArray();

        $last_semi_credits = SMPayMaster::selectRaw("empid, slleft as sl, vlleft as vl, 'Semi-Monthly' as freq")
            ->where('pmonth', '=', 'June')
            ->where('pyear', '=', '2025')
            ->where('empid', '<', 4000)
            ->get()
            ->toArray();

        $all_employees = array_merge($last_monthly_credits, $last_semi_credits);

        foreach ($all_employees as $ee) {
            //
            $old_vl = $ee['vl'];
            $old_sl = $ee['sl'];

            $hist = LeaveHistory::select('uid', 'vlearned', 'slearned')
                ->where('empid', '=', $ee['empid'])
                ->where('nyear', '=', 2025)
                ->first();

            if (!empty($hist)) {

                $vl_used = $hist->vlearned - $old_vl;
                $sl_used = $hist->slearned - $old_sl;
                // then tag used for this payroll

                $july_payroll = AttendanceSummary::select('vacation_leave', 'emergency_leave', 'sick_leave')
                    ->where('empid', '=', $ee['empid'])
                    ->where('pmonth', '=', 'July')
                    ->where('pyear', '=', '2025')
                    ->first();

                if (!empty($july_payroll)) {
                    $july_vl = $july_payroll->vacation_leave + $july_payroll->emergency_leave;
                    $july_sl = $july_payroll->sick_leave;

                    $vl_used += $july_vl;
                    $sl_used += $july_sl;

                    $rem_vl = $hist->vlearned - $vl_used;
                    $rem_sl = $hist->slearned - $sl_used;

                    //update leavehist
                    LeaveHistory::where('uid', '=', $hist->uid)
                        ->update(
                            [
                                'vlused' => $vl_used,
                                'slused' => $sl_used,
                                'vlbalance' => $rem_vl,
                                'slbalance' => $rem_sl,
                            ]
                        );

                    if ($ee['freq'] == 'Monthly') {
                        PayMaster::where('pmonth', '=', 'July')
                            ->where('pyear', '=', '2025')
                            ->where('empid', '=', $ee['empid'])
                            ->update(
                                ['vl' => $rem_vl, 'sl' => $rem_sl]
                            );
                    } else {
                        SMPayMaster::where('pmonth', '=', 'July')
                            ->where('pyear', '=', '2025')
                            ->where('empid', '=', $ee['empid'])
                            ->update(
                                ['vlleft' => $rem_vl, 'slleft' => $rem_sl]
                            );
                    }

                    $sample[] = [
                        'empid' => $ee['empid'],
                        'vlearned' => $hist->vlearned,
                        'slearned' => $hist->slearned,
                        'slused' => $sl_used,
                        'vlused' => $vl_used,
                        'remaining_vl' => $rem_vl,
                        'remaining_sl' => $rem_sl,
                    ];
                }
            }
        }

        return $sample;
    }

    public function utilRoute()
    {
        $data = DTRFinal::select('empid', DB::raw('SUM(el) as el_count'))
            ->whereBetween('trdate', ['2024-08-01', '2024-08-31'])
            ->where('el', '>', 0)
            ->groupBy('empid')
            ->orderBy('empid', 'asc')
            ->get();

        foreach ($data as $value) {

            $el = floatval($value->el_count);
            $empid = $value->empid;

            $get_leave_credits = LeaveHistory::find($empid);

            $vl_balance = (float) $get_leave_credits->vlbalance;
            $vl_used = (float) $get_leave_credits->vlused;

            $vl_balance -= ($el);
            $vl_used += ($el);

            $get_leave_credits->update([
                'vlbalance' => $vl_balance,
                'vlused' => $vl_used,
            ]);
        }

        return response()->json(['message' => 'EL has been updated! ']);
    }

    public function exitInterviewQuestions($language)
    {
        $questions = (array) [
            'ENGLISH' => (array) [
                1 => "1. What made you decide to leave this company? Please check your answer/s.",
                2 => "2. If Another job:",
                3 => "3. Since when had you thought of resigning?",
                4 => "4. What could have been done to prevent your leaving?",
                5 => "5. Were you happy or proud on your job in this company?",
                6 => "6. Was the work given challenging and interesting? if not, why?",
                7 => "7. Did you receive adequate job instructions?",
                8 => "8. Was your job fully explained and properly defined?",
                9 => "9. How would you evaluate the kind of training you got?",
                10 => "10. What aspect of training or additional training program do you think should have been given to you that could have helped you do your job?",
                11 => "11. What are your thoughts on the amount of work expected of you?",
                12 => "12. Did you have enough opportunities to use and develop your capabilities to perform your job?",
                13 => "13. Did you feel a sense of achievement in your accomplishments?",
                14 => "14. If so, were you given due recognition for your achievements/contributions to the department/branch or the company as a whole?",
                15 => "15. How was the recognition expressed?",
                16 => "16. How do you feel about your progress in the company?",
                17 => "17. Were promotions or job upgrading frequent enough?",
                18 => "18. Do you think you were fairly rated in your performance review/appraisal? if no, explain.",
                19 => "19. Was your salary commensurate to your job responsibilities and competence?",
                20 => "20. Were salary increases fair, adequate enough?",
                21 => "21. How is the morale in your department/branch?",
                22 => "22. Do your fellow employee get job satisfaction and do they like the company?",
                23 => "23. If not, list the major complaints and reasons for low morale.",
                24 => "24. Were you satisfied with the management style of your supervisor?",
                25 => "25. Do you think the company and its supervisors were concerned about individual growth and progress?",
                26 => "26. If you had problems with your boss, were you able to discuss these with him/her?",
                27 => "27. Did you supervisor handle your complaints fairly?",
                28 => "28. If you could work with this company again, would you work for the same supervisor?",
                29 => "29. Were there obstacles, other than those already mentioned, that prevented you from doing your job well, if any?",
                30 => "30. Do you think that the benefit program of the company is competitive and adequate?",
                31 => "31. Are current policies and procedures communicated and understood?",
                32 => "32. Are they applied fairly across the board? If no, which policy/ies or procedure/s?",
                33 => "33. Do they improve or hamper productivity? How?",
                34 => "34. What improvements in policies and procedures would you suggest?",
                35 => "35. In general, were working conditions satisfactory? If not, do you have any suggestions so that corrective action can be taken?",
                36 => "36. Would you recommend the company to a friend? If not, what suggestions do you have which will make this company a better place to work in?",
                37 => "37. Do you think top management practice were fair? If not, in what aspect/s?",
                38 => "38. Do you wish to point out a wrong committed to you in the past by Management, your supervisor or peers, so that it will not be repeated in the future?",
                39 => "39. If you could tell the president of this company exactly how you feel about the way the department / branch / company, as a whole, is run, what would you tell him?",
            ],
            'TAGALOG' => (array) [
                1 => "1. Ano ang dahllan ng iyong pagbibitiw sa trabaho?",
                2 => "2. Kung may bagong trabaho:",
                3 => "3. Kailan mo pa naisipang magbitiw sa trabaho?",
                4 => "4. Ano kaya ang bagay na nakapigil sa iyong pagbibitiw?",
                5 => "5. Naging masaya ka ba sa naging trabahong mo dito sa kumpanya?",
                6 => "6. Naging hamon at kawill-wili ba ang trabahong naibigay sayo? Kung hindi, bakit?",
                7 => "7.  Nabigyan ka bang sapat na direksiyon sa pagtatrabaho?",
                8 => "8.  Naipaunawa at naipaliwanag ba ng lubos ang iyong trabaho?",
                9 => "9. Paano mo susukatin ang pagsasanay na iyong naranasan?",
                10 => "10. Anong klaseng pagsasanay ang sa tingin mong dapat naibigay sayo upang mapagbuti ang iyong pagtatrabaho?",
                11 => "11. Sa tingin mo, ang trabahong inasa sayo ay..",
                12 => "12. Nagkaroon ka ba ng sapat na pagkakataon upang magamit at mahasa ang iyong kakayahan sa trabaho?",
                13 => "13. Nakaramdam ka bang saya sa mga natapos mong trabaho?",
                14 => "14. Kung oo, nabigyan ka ba ng sapat na pagkilala sa mga kontribusyong iyong naibahagi?",
                15 => "15. Paano naipahayag ang nasabing pagkilala?",
                16 => "16. Ano ang masasabi mo sa iyong pag-unlad sa kumpanya?",
                17 => "17. Madalas ba ang pagtaas ng posisyon?",
                18 => "18. Sa tingin mo ba ay naging patas ang nagawang paghusga ukol sa trabahong iyong napakita? Kung hindl, bakit?",
                19 => "19. Naaayon ba ang sinasahod mo sa iyong kakayahan at tungkulin sa trabaho?",
                20 => "20. Sapat ba ang pagtaas ng sahod? Kung hindi, bakit?",
                21 => "21. Ano ang masasabi mo sa moral ng lyong departamento/sangay?",
                22 => "22. Nakakaramdam bang kasiyahan sa trabaho at kumpanya and iyong ibang kasamahan?",
                23 => "23. Kung hindi, itala ang mga pangunahing reklamo at dahilan sa pagkakaroon ng mababang moral",
                24 => "24. Kuntento ka ba sa uri ng pamamahala ng iyong superior?",
                25 => "25. Sa tingin mo ba ay may malasakit tungkol sa pag-unlad ng empleyado and kumpanya at superior?",
                26 => "26. Nagkaroon ka bang problema sa iyong boss at naiparating mo ba ito sa kanya?",
                27 => "27. Napangasiwaan ba ng supervisor mo ang iyong mga reklamo?",
                28 => "28. Kung nabigyan ka ng pagkakataon na makapagtrabaho muli sa kumpanyang ito, nanaisin mo ba na siya parin ang maging supervisor mo?",
                29 => "29. Bukod sa mga nabanggit na dahilan, mayroon pa bang ibang bagay na naghadlang sayo upang gawin ng mahusay ang iyong trabaho? Ano Ito?",
                30 => "30. Sa tingin mo ba ay sapat at naaayon ang benepisyong ibinibigay ng kumpanya?",
                31 => "31. Nababatld at naiintindihan ba ang mga patakaran at alltuntunln ng kumpanya?",
                32 => "32. Naipapatupad ba ito ng patas para sa lahat?",
                33 => "33. Nakatutulong ba o nakakaabala sa pagtatrabaho ang mga patakaran at alituntunin? Paano?",
                34 => "34. Anong mga pagbabago sa patakaran at alituntunin ang iyong maipapayo?",
                35 => "35. Sa kabuuan, naging maayos ba ang kundisyon ng iyong pinagtatrabahuhan? Kung hindi, mayroon ka bang suhestiyon?",
                36 => "36. Ipagpapaalam mo ba ang kumpanyang ito sa ibang tao?",
                37 => "37. Sa tingin mo ba ay naging patas ang pamamalakad ng top management?",
                38 => "38. May nais ka bang linawin tungkol sa pagkakamaling nagawa sayo ng management, supervisor, o kasamahan upang hindi na ito maulit?",
                39 => "39. Kung mabibigyan ka ng pagkakataon na iparating sa presidente ng kumpanya ang iyong saloobin ukol sa pamamahayag ng buong kumpanya, anong bagay ang iyong sasabihin sa kanya?",
            ]
        ];

        return $questions[$language];
    }


    public function extractExcel(Request $request)
    {
        // Get the uploaded file
        $file = $request->file('file');

        // Load the Excel file
        $spreadsheet = IOFactory::load($file);

        $sheet = $spreadsheet->getActiveSheet();

        $data = $sheet->toArray(null, true, true, true);  // null to include all rows, true for headers as keys

        $headers = array_shift($data);

        // Combine each row with headers
        $associativeData = array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $data);

        return response()->json($associativeData);
    }

    public function extractLeaveDetails($year)
    {
        set_time_limit(0);
        $data = LeaveHistory::selectRaw('RTRIM(tEmployee.Wname) as Name, tEmployee.EmpID, CAST(vlearned as float) as starting_vl, CAST(slearned as float) as starting_sl')
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'hr_tbl_leavehist.empid')
            ->where('nyear', '=', $year)
            ->where('Division', '!=', 'Eternal Gardens - Head Office')
            ->where('PayFreq', '!=', 'Monthly')
            ->orderBy('tEmployee.Wname', 'asc')
            ->orderBy('tEmployee.Division', 'asc')
            ->get();

        foreach ($data as &$val) {
            $val->starting_vl = round($val->starting_vl, 2);
            $val->starting_sl = round($val->starting_sl, 2);

            $query = DB::connection('sqlsrv')->table(DB::raw("(SELECT DISTINCT
            DTRFinal.empid as empid,
            tEmployee.Division,
            DTRFinal.trdate,
            tEmployee.PayFreq,
            COALESCE(DTRFinal.sl,0) as total_sl,
            COALESCE(DTRFinal.vl,0) as total_vl,
            COALESCE(DTRFinal.el,0) as total_el
            FROM DTRFinal
            LEFT JOIN tEmployee
            ON DTRFinal.empid = tEmployee.EmpID
            WHERE tEmployee.EmpID = ? and DTRFinal.trdate between ? and ? group by DtrFinal.empid,tEmployee.PayFreq,division,trdate,dtrfinal.sl,dtrfinal.vl,dtrfinal.el
            ) as unique_entries"));

            $query->selectRaw(
                'SUM(total_sl) as total_sl,SUM(total_vl) as total_vl,SUM(total_el) as total_el'
            );

            $compiled = $query->setBindings([$val->EmpID, '2024-01-01', '2024-12-31'])
                ->first();

            if (!empty($compiled)) {
                $val->ending_vl = round($val->starting_vl - (floatval($compiled->total_vl) + floatval($compiled->total_el)), 2);
                $val->ending_sl = round($val->starting_sl - (floatval($compiled->total_sl)), 2);

                $val->used_vl += round(floatval($compiled->total_vl) + floatval($compiled->total_el), 2);
                $val->used_sl += round(floatval($compiled->total_sl), 2);

                $val->filed_vl = '';
                $val->filed_el = '';
                $val->filed_sl = '';

                $filed_leaves = LVMgt::selectRaw('cast(dfrom as date) as date, lvtype')
                    ->where('empid', '=', $val->EmpID)
                    ->whereBetween('dFrom', ['2024-01-01', '2024-12-31'])
                    ->whereBetween('dTo', ['2024-01-01', '2024-12-31'])
                    ->get();

                foreach ($filed_leaves as $lv) {
                    if ($lv->lvtype == 'VACATION LEAVE') {
                        $val->filed_vl .= $lv->date . ',';
                    }

                    if ($lv->lvtype == 'SICK LEAVE') {
                        $val->filed_sl .= $lv->date . ',';
                    }

                    if ($lv->lvtype == 'EMERGENCY LEAVE') {
                        $val->filed_el .= $lv->date . ',';
                    }
                }
            }
        }

        return $data;
    }

    public function getYearsWorked()
    {
        $currentDate = new DateTime();
        $employees = EmployeeInformation::selectRaw("EmpID, CONCAT(RTRIM(Lname), ', ',RTRIM(Fname)) as Name, CAST(dHired as date) as Date_Hired, RTRIM(Division) as Division")
            ->where('EmpID', '<', 4000)
            ->whereDate('dHired', '<', '2025-02-01')
            ->orderBy('Division', 'asc')
            ->orderBy('Wname', 'asc')
            ->get();

        foreach ($employees as $ee) {

            $dateHired = new DateTime($ee->Date_Hired);

            $interval = $this->getInfoBetweenDate($dateHired->format('Y-m-d'), $currentDate->format('Y-m-d'));

            $monthDiff = $interval->format('%m');
            $yearDiff = $interval->format('%y');

            $ee->Years_Worked = round($yearDiff + ($monthDiff / 12), 3);
        }

        return $employees;
    }

    // helper to round to nearest .5
    function roundToHalf($val)
    {
        return floor($val * 2) / 2;
    }

    public function getAdjustments(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'empid',
            'name',
            'division',
            'previous',
            'new'
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            DB::connection('sqlsrv')->beginTransaction();
            try {
                $newArr = [];

                foreach ($data_from_excel as $data) {
                    $EmpID = is_array($data) ? $data['empid'] : $data->empid;
                    $Name = is_array($data) ? $data['name'] : $data->name;
                    $Division = is_array($data) ? $data['division'] : $data->division;


                    if ($EmpID == null) {
                        continue; //skip if no empid
                    }

                    $info = EmployeeInformation::select('EmpID', 'PayFreq')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    if (empty($info)) {
                        continue; //skip if no empid found
                    }

                    $overtime = TempDTRFinal::select('late', 'ut', 'nd', 'ot', 'otcode')
                        ->where('empid', '=', $EmpID)
                        ->whereBetween(DB::raw('CAST(trdate as date)'), ['2025-10-01', '2025-10-04'])
                        ->orderBy('trdate', 'asc')
                        ->get();

                    $regularOTUnder8 = 0;
                    $restDayOTUnder8 = 0;
                    $regularOTOver8 = 0;
                    $restDayOTOver8 = 0;
                    $late = 0;
                    $ut = 0;
                    $nd = 0;

                    foreach ($overtime as $ot) {
                        $late += (float) $ot->late;
                        $ut += (float) $ot->ut;
                        $nd += (float) $ot->nd;

                        $under = (float) $ot->ot;
                        $excess = 0;
                        if ($under > 480) {
                            $excess = $under - 480;
                            $under = 480;
                        }
                        if (in_array($ot->otcode, ['1', 1])) {
                            $regularOTUnder8 += $under;
                            $regularOTOver8 += $excess;
                        } elseif (in_array($ot->otcode, ['2', 2])) {
                            $restDayOTUnder8 += $under;
                            $restDayOTOver8 += $excess;
                        }
                    }

                    $newArr[] = [
                        'EmpID' => $EmpID,
                        'Name' => $Name,
                        'Division' => $Division,
                        'PayFreq' => $info->PayFreq,
                        'LatesMINS' =>  $late,
                        'UndertimeMINS' =>  $ut,
                        'NightDiffMINS' =>  $nd,
                        'RegularOTMINSUnder8' => $regularOTUnder8,
                        'RestDayOTMINSUnder8' => $restDayOTUnder8,
                        'RegulatOTMINSOver8' => $regularOTOver8,
                        'RestDayOTMINSOver8' => $restDayOTOver8,
                    ];
                }

                DB::connection('sqlsrv')->commit();
                return $newArr;
            } catch (QueryException $e) {
                DB::connection('sqlsrv')->rollBack();
                Log::error("Failed to update or create LeaveHistory: " . $e->getMessage());
                return response()->json(['message' => "Failed to update or create LeaveHistory for EmpID {$EmpID}"], 500);
            }

            return response()->json(['message' => 'Leave History has been updated! ']);
        }
    }

    public function generateVLSL(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'EmpID',
            'VLREMAINING',
            'VLEARNED'
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            $final = [];

            foreach ($data_from_excel as $data) {

                $data_array = [
                    'EmpID' => (is_array($data) && isset($data['EmpID']))
                        ? $data['EmpID']
                        : ((is_object($data) && isset($data->EmpID)) ? $data->EmpID : null),

                    'Name' => '',
                    'Division' => '',
                    // DATA FROM LAST YEAR
                    'VLLeftLastYear' => (is_array($data) && isset($data['VLREMAINING']))
                        ? (float) $data['VLREMAINING']
                        : ((is_object($data) && isset($data->VLREMAINING))
                            ? (($data->VLREMAINING !== null && $data->VLREMAINING !== '' && $data->VLREMAINING !== '-') ? (float) $data->VLREMAINING : 0)
                            : 0),
                    'VLUsedJanFebMar' => 0,
                    // DATA FROM THIS YEAR
                    'VLEarned' => (is_array($data) && isset($data['VLEARNED']))
                        ? (float) $data['VLEARNED']
                        : ((is_object($data) && isset($data->VLEARNED))
                            ? (($data->VLEARNED !== null && $data->VLEARNED !== '' && $data->VLEARNED !== '-') ? (float) $data->VLEARNED : 0)
                            : 0),
                    'VLUsedToDate' => 0,
                    'VLFinal' => (is_array($data) && isset($data['VLEARNED']))
                        ? (float) $data['VLEARNED']
                        : ((is_object($data) && isset($data->VLEARNED))
                            ? (($data->VLEARNED !== null && $data->VLEARNED !== '' && $data->VLEARNED !== '-') ? (float) $data->VLEARNED : 0)
                            : 0),
                ];

                $EmpID = $data_array['EmpID'];

                if ($EmpID != null) {
                    //check if existing on key on final empid
                    if (in_array($EmpID, array_column($final, 'EmpID'))) {
                        continue; //skip if existing
                    }

                    if (in_array($EmpID, [1470, 1253, 997, 1253])) {
                        $data_array['VLLeftLastYear'] += 7;
                    }

                    $name = tEmployee::select(DB::raw("CONCAT(RTRIM(Lname), ', ',RTRIM(Fname)) as Name"), 'Division')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    $data_array['Name'] = $name?->Name ?? 'No Name Found';
                    $data_array['Division'] = trim($name?->Division) ?? 'No Division Found';

                    //credits from this period will be deducted from vl last year and excess will be deducted to earned
                    $used_first_quarter = AttendanceSummary::selectRaw('empid, COALESCE(SUM(vacation_leave + emergency_leave),0) as used_vl')
                        ->where('empid', '=', $EmpID)
                        ->whereIn('pmonth', ['February', 'March', 'April',])
                        ->where('pyear', '=', '2025')
                        ->groupBy('empid')
                        ->first();

                    //will be deducted from earned because this is the actual used to date after april pmonth
                    $used_to_date = AttendanceSummary::selectRaw('empid, COALESCE(SUM(vacation_leave + emergency_leave),0) as used_vl')
                        ->where('empid', '=', $EmpID)
                        ->whereIn('pmonth', ['May', 'June', 'July', 'August', 'September'])
                        ->where('pyear', '=', '2025')
                        ->groupBy('empid')
                        ->first();

                    //if vl left from last year is greater than 0.5 (usable) then deduct credits from first quarter then the excess will be added to the used to date, also default to 0 if the queries return null

                    $data_array['VLUsedJanFebMar'] = $used_first_quarter?->used_vl ?? 0;
                    $data_array['VLUsedToDate'] = $used_to_date?->used_vl ?? 0;
                    $carried_over = 0;

                    if ($data_array['VLLeftLastYear'] >= 0.5) {
                        if ($data_array['VLLeftLastYear'] >= $data_array['VLUsedJanFebMar']) {
                            // deduct all used credits from last year (in .5 increments)
                            $deduct = $this->roundToHalf($data_array['VLUsedJanFebMar']);
                            $data_array['VLLeftLastYear'] -= $deduct;
                        } else {
                            // deduct the remaining credits from earned
                            $deduct = $this->roundToHalf($data_array['VLLeftLastYear']);
                            $excess = $this->roundToHalf($data_array['VLUsedJanFebMar'] - $deduct);

                            $data_array['VLUsedToDate'] += $excess;
                            $data_array['VLLeftLastYear'] = 0;
                            $data_array['VLUsedJanFebMar'] = $this->roundToHalf($data_array['VLUsedJanFebMar'] - $excess);
                        }
                    } elseif ($data_array['VLLeftLastYear'] < 0) {
                        // if last year is negative, deduct that from final later
                        $carried_over = abs($data_array['VLLeftLastYear']);
                        $deduct = $this->roundToHalf($data_array['VLUsedJanFebMar']);
                        $data_array['VLUsedToDate'] += $deduct + $carried_over;
                        $data_array['VLLeftLastYear'] = 0;
                        $data_array['VLUsedJanFebMar'] = 0;
                    } else {
                        // deduct all used credits to earned
                        $deduct = $this->roundToHalf($data_array['VLUsedJanFebMar']);
                        $data_array['VLUsedToDate'] += $deduct;
                        $data_array['VLUsedJanFebMar'] = 0;
                    }

                    // final balance in .5 increments
                    $data_array['VLFinal'] = $data_array['VLEarned'] - $data_array['VLUsedToDate'];

                    $final[] = $data_array;
                }
            }

            return response()->json($final);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    public function extractBestInAttendance(Request $request)
    {
        $final_arr = [];

        $employees = EmployeeInformation::select('EmpID', 'Wname', 'Division', 'Positn', 'dHired', 'dob', 'LevelID')
            ->where('EmpID', '<', 4000)
            ->where('eRem', 'Active')
            ->where('dHired', '<=', '2024-07-01')
            ->where('LevelID', '>', 2)
            ->orderBy('Wname', 'asc')
            ->get();

        //check records for anomalies
        foreach ($employees as $employee) {
            $data = (array) [
                'Name' => trim($employee->Wname),
                'Rank' => (int) $employee->LevelID == 3 ? 'Supervisor' : 'Rank & File',
                'DateHired' => $employee->dHired ? (new DateTime($employee->dHired))->format('Y-m-d') : 'Not Defined',
                'Age' => $employee->dob ? (new DateTime($employee->dob))->diff(new DateTime())->y : 0,
                'LengthOfService' => $employee->dHired ? $this->getInfoBetweenDate($employee->dHired, '2025-06-30')->format('%y years, %m months') : 'Not Defined',
                'Branch' => trim($employee->Division),
                'Position' => trim($employee->Positn),
                'TotalTardiness' => 0,
                'TotalSL' => 0,
                'TotalEL' => 0,
            ];

            $getTotals = DTRFinal::selectRaw('SUM(late) as total_tardiness')
                ->where('empid', '=', $employee->EmpID)
                ->whereBetween('trdate', ['2024-07-01', '2025-06-30'])
                ->first();

            if (floatval($getTotals->total_tardiness) > 60) {
                continue; //skip if has tardiness
            }

            $data['TotalTardiness'] = round(floatval($getTotals->total_tardiness), 2);

            $leave = LVMgt::selectRaw('LvType, NumDays')
                ->where('empid', '=', $employee->EmpID)
                ->where(DB::raw('COALESCE(is_deleted,0)'), '=', 0)
                ->whereBetween('dFrom', ['2024-07-01', '2025-06-30'])
                ->get();

            $total_leave = 0;

            foreach ($leave as $lv) {
                if (trim($lv->LvType) == 'SICK LEAVE') {
                    $data['TotalSL'] += floatval($lv->NumDays);
                }

                //emergency leave
                if (trim($lv->LvType) == 'EMERGENCY LEAVE') {
                    $data['TotalEL'] += floatval($lv->NumDays);
                }

                //check if with long vacation
                if (trim($lv->LvType) == 'VACATION LEAVE' || trim($lv->LvType) == 'MATERNITY LEAVE') {
                    $total_leave += floatval($lv->NumDays);

                    if ((float) $lv->NumDays > 5) {
                        continue 2; //skip if with more than 5 days of vl and ml
                    }
                }
            }

            if ((float) $data['TotalSL'] > 5) {
                continue; //skip if with more than 5 days of sl and el
            }

            //round to 2
            $data['TotalSL'] = round((float) $data['TotalSL'], 2);

            if ((float) $data['TotalEL'] > 1) {
                continue; //skip if with more than 5 days of sl and el
            }

            //round to 2
            $data['TotalEL'] = round((float) $data['TotalEL'], 2);

            //if with da
            $with_da = EmployeeViolations::select('empid')
                ->where('empid', '=', $employee->EmpID)
                ->whereBetween('vdate', ['2024-07-01', '2025-06-30'])
                ->where('cancel', '=', 0)
                ->first();

            if (!empty($with_da)) {
                continue; //skip if has da
            }

            $final_arr[] = $data;
        }

        return $final_arr;
    }

    public function loadMessage(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'empid',
            'salary',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            $final = [];

            try {
                DB::connection('sysdev')->beginTransaction();

                foreach ($data_from_excel as $data) {

                    $EmpID = is_array($data) ? $data['empid'] : $data->empid;

                    $salary = is_array($data) ? $data['salary'] : $data->salary;

                    // if ($EmpID != 1347) {
                    //     continue; //skip all except empid 1347 for testing
                    // }

                    if ($EmpID == null) {
                        continue; //skip if no empid
                    }

                    $name = EmployeeInformation::select(DB::raw("RTRIM(Fname) as Name"), 'PayFreq')
                        ->where('EmpID', '=', $EmpID)
                        ->first();

                    $oldSalary = DB::connection('sqlsrv')->table('zxBSAmt_old')
                        ->select('zxBSAmt_old.BSAmt')
                        ->where('zxBSAmt_old.EmpID', '=', $EmpID)
                        ->orderBy('zxBSAmt_old.SalID', 'desc')
                        ->first();

                    $per = $name?->PayFreq == 'Monthly' ? 'month' : 'day';

                    $message = "\rDear " . ucwords(strtolower(trim($name?->Name))) . ",\r\r
                    Effective November 1, 2025, a merit increase and salary adjustment in your salary has been approved as follows:\r
                    From: P " . number_format(floatval($oldSalary?->BSAmt), 2) . " per " . $per . "\r
                    To: P " . number_format(floatval($salary), 2) . " per " . $per . "\r
                    Amount of Adjustment: P " . number_format(floatval($salary) - floatval($oldSalary?->BSAmt), 2) . " " . $per . "\r \r

                    Thank you!\r
                    Management.";

                    $lb_id = (array) [
                        'id1' => 350,
                        'id2' => $EmpID
                    ];

                    $saveConvo = LBPrivateMessage::where('id1', '=', 350)
                        ->where('id2', '=', $EmpID)
                        ->first();

                    if (empty($saveConvo)) {
                        $saveConvo = LBPrivateMessage::create($lb_id);
                    }

                    $lb_pm[] = (array) [
                        'lb_uid' => $saveConvo?->uid ?? null,
                        'sender' => 350,
                        'msg' => $message,
                        'msgsent' => date('Y-m-d H:i:s'),
                    ];

                    TBLPrivateMessage::insert($lb_pm);
                }

                DB::connection('sysdev')->commit();
                return response()->json($final);
            } catch (Exception $e) {
                DB::connection('sysdev')->rollBack();
                Log::error("Failed to update or create: " . $e->getMessage());
                return response()->json(['message' => $e->getMessage()], 500);
            }
        }
    }

    public function updateCredits(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'empid',
            'vlbalance',
            'slbalance'
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            $final = [];

            foreach ($data_from_excel as $data) {
                $EmpID = is_array($data) ? $data['empid'] : $data->empid;

                $slbalance = is_array($data) ? $data['slbalance'] : $data->slbalance;
                $vlbalance = is_array($data) ? $data['vlbalance'] : $data->vlbalance;

                $data_array = [
                    'empid' => $EmpID,
                    'vlused' => 0,
                    'vlearned' => $vlbalance,
                    'vlbalance' => $vlbalance,
                    'slearned' => $slbalance,
                    'slused' => 0,
                    'slbalance' => $slbalance,
                    'nyear' => 2026,
                    'remarks' => 'Temporary Credits 2026'
                ];

                $existing = LeaveHistory::select(
                    'vlbalance',
                    'vlused',
                    'vlearned',
                    'slearned',
                    'slused',
                    'slbalance',
                    'empid',
                    'nyear',
                    'remarks'
                )
                    ->where('empid', $EmpID)
                    ->where('nyear', 2025)
                    ->first();

                LeaveHistory::where('empid', '=', $EmpID)->update($data_array);

                if ($existing) {

                    $is_in_hist = LeaveHistHist::select('empid')
                        ->where('empid', '=', $EmpID)
                        ->where('nyear', '=', 2025)
                        ->first();

                    if (!empty($is_in_hist)) {
                        continue;
                    }

                    LeaveHistHist::create([
                        'vlbalance' => $existing->vlbalance,
                        'vlused' => $existing->vlused,
                        'vlearned' => $existing->vlearned,
                        'slearned' => $existing->slearned,
                        'slused' => $existing->slused,
                        'slbalance' => $existing->slbalance,
                        'empid' => $existing->empid,
                        'nyear' => $existing->nyear,
                    ]);

                    LeaveHistory::where('empid', '=', $EmpID)
                        ->where('nyear', '2025')
                        ->delete();
                }

                $final[] = $data_array;
            }

            return response()->json(['data' => $data_from_excel, 'final' => $final]);
        }
    }

    public function uploadLogs(Request $request)
    {
        $helper = new HelpersCtrl();

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $helper->extractExcel($request)->getData();

        $requiredHeaders = [
            'empid',
            'transactiontime',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            $grouped = [];

            foreach ($data_from_excel as $row) {
                $empid = is_array($row) ? $row['empid'] : $row->empid;
                $transactiontime = is_array($row) ? $row['transactiontime'] : $row->transactiontime;

                if (!$empid || !$transactiontime) {
                    continue;
                }

                $datetime = Carbon::parse($transactiontime);
                $date = $datetime->toDateString();

                $grouped[$empid][$date][] = $datetime;
            }

            // ===============================
            // PROCESS EACH EMPLOYEE PER DAY
            // ===============================
            $final = [];

            foreach ($grouped as $empid => $dates) {
                foreach ($dates as $date => $logs) {

                    // Sort logs ascending
                    usort($logs, function ($a, $b) {
                        return $a->timestamp <=> $b->timestamp;
                    });

                    // Remove logs less than 10 minutes apart
                    $filteredLogs = [];
                    $lastLog = null;

                    foreach ($logs as $log) {
                        if (!$lastLog || $log->diffInMinutes($lastLog) >= 10) {
                            $filteredLogs[] = $log;
                            $lastLog = $log;
                        }
                    }

                    // Prepare record structure
                    $record = [
                        'empid' => $empid,
                        'date' => $date,
                        'in1' => null,
                        'out1' => null,
                        'in2' => null,
                        'out2' => null,
                    ];

                    // Assign sequentially
                    foreach ($filteredLogs as $index => $log) {

                        if ($index == 0) $record['in1'] = $log->format('H:i:s');
                        if ($index == 1) $record['out1'] = $log->format('H:i:s');
                        if ($index == 2) $record['in2'] = $log->format('H:i:s');
                        if ($index == 3) $record['out2'] = $log->format('H:i:s');

                        // Ignore logs beyond 4
                        if ($index >= 3) break;
                    }

                    $final[] = $record;
                }
            }

            return response()->json(['data' => $data_from_excel, 'final' => $final]);
        }
    }
}
