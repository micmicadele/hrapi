<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\AccidentType;
use App\Models\Libraries\TimeSchedLibrary;
use App\Models\Reports\WAIRBody;
use App\Models\Reports\WAIRHead;
use App\Services\Reports\ReportDocumentPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WAIRCtrl extends Controller
{
    //
    protected $rules = [
        'establishment' => 'required',
        'nature_of_business' => 'required',
        'name_of_employer' => 'required',
        'address' => 'required',
        'no_of_male_employees' => 'required',
        'no_of_female_employees' => 'required',
        'date_of_incident' => 'required|date',
        // 'agency_involved' => 'required',
        // 'agency_part_involved' => 'required',
        // 'accident_type' => 'required',
        // 'unsafe_condition' => 'required',
        // 'unsafe_act' => 'required',
        // 'contributing_factor' => 'required',
        // 'preventive_measures' => 'required',
        // 'protective_equipment' => 'required',
        // 'protective_equipment_is_used' => 'required',
        // 'control_measures_engineering' => 'required',
        // 'control_measures_administrative' => 'required',
        // 'control_measures_others' => 'required',
        // 'control_measures_cost_engineering' => 'required',
        // 'control_measures_cost_administrative' => 'required',
        // 'control_measures_cost_others' => 'required',
        // 'compensation' => 'required',
        // 'medical_and_hospitalization' => 'required',
        // 'burial_expenses' => 'required',
        // 'time_lost_on_day_of_accident_hours' => 'required',
        // 'time_lost_on_day_of_accident_mins' => 'required',
        // 'time_lost_on_subsequent_days_hours' => 'required',
        // 'time_lost_on_subsequent_days_mins' => 'required',
        // 'time_on_light_work_percentage' => 'required',
        // 'time_on_light_work_days' => 'required',
        // 'damage_on_machinery' => 'required',
        // 'cost_of_repair' => 'required',
        // 'lost_production' => 'required',
        // 'lost_production_cost' => 'required',
        // 'damage_to_materials' => 'required',
        // 'cost_of_materials' => 'required',
        // 'lost_production_materials' => 'required',
        // 'lost_production_materials_cost' => 'required',
        // 'damage_to_equipment' => 'required',
        // 'cost_of_equipment' => 'required',
        // 'lost_production_equipment' => 'required',
        // 'lost_production_equipment_cost' => 'required',
        // 'status' => 'required',
    ];

    protected $messages = [
        'required' => 'The :attribute field is required.',
    ];

    public function index($year)
    {
        $data = WAIRHead::whereYear('date_of_incident', $year)
            ->where('status', '!=', 3)
            ->orderBy('date_of_incident', 'desc')
            ->get();

        return response()->json($data);
    }

    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkifDuplicate((object) $request->all());

        if ($is_duplicate) {
            return response()->json(['message' => 'Incident Report has already been filed, please double check and try again!'], 400);
        }

        DB::connection('sqlsrv')->beginTransaction();

        try {

            $headData = $request->except(['uid', 'status', 'involvedEmployees']);

            $numericFields = [
                'no_of_male_employees', 'no_of_female_employees',
                'time_lost_on_day_of_accident_hours', 'time_lost_on_day_of_accident_mins',
                'time_lost_on_subsequent_days_hours', 'time_lost_on_subsequent_days_mins',
                'time_on_light_work_percentage', 'time_on_light_work_days',
                'lost_production', 'lost_production_materials', 'lost_production_equipment',
                'control_measures_cost_engineering', 'control_measures_cost_administrative', 'control_measures_cost_others',
                'compensation', 'medical_and_hospitalization', 'burial_expenses',
                'cost_of_repair', 'lost_production_cost',
                'cost_of_materials', 'lost_production_materials_cost',
                'cost_of_equipment', 'lost_production_equipment_cost',
            ];

            foreach ($numericFields as $field) {
                if (array_key_exists($field, $headData) && ($headData[$field] === '' || $headData[$field] === null)) {
                    $headData[$field] = 0;
                }
            }

            $head = WAIRHead::updateOrCreate(
                ['uid' => $request->uid],
                $headData,
            );

            //add employees involved
            WAIRBody::where('head_id', $head->uid)
                ->delete();

            $dateFields = ['date_of_illness', 'date_returned_to_work_due_to_illness', 'date_of_accident', 'date_returned_to_work_due_to_disability'];
            foreach ($request->involvedEmployees as $employees) {
                foreach ($dateFields as $field) {
                    if (isset($employees[$field]) && $employees[$field] === '') {
                        $employees[$field] = null;
                    }
                }
                WAIRBody::create($employees + ['head_id' => $head->uid]);
            }

            DB::connection('sqlsrv')->commit();

            return response()->json(['message' => 'Work incident report has been filed.']);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }


    public function show($id)
    {
        try {
            $data = WAIRHead::find($id);

            if (!$data) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            if ($data->status == 3) {
                return response()->json(['message' => 'Record has been deleted'], 400);
            }

            // Convert all 0.00 values to float 0.0
            foreach ($data->getAttributes() as $key => $value) {
                if ($value == '0.00' || $value == 0.00) {
                    $data->$key = floatval($value);
                }
            }

            $data->involvedEmployees = WAIRBody::where('head_id', $id)
                ->orderBy('name', 'asc')
                ->get();

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function delete($id)
    {
        try {
            DB::connection('sqlsrv')->beginTransaction();
            $data = WAIRHead::find($id);

            if (empty($data)) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            if ($data->status === 3) {
                return response()->json(['message' => 'Record has already been deleted'], 400);
            }

            $data->update(['status' => 3]);

            WAIRBody::where('head_id', $id)
                ->update(['status' => 3]);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'WAIR has been deleted successfully']);
        } catch (QueryException $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function printWAIRForm($id)
    {
        return $this->streamWairPdf($id, 'WAIR.wair-form', 'portrait', 'WAIR_FORM_A_');
    }

    public function printWAIREmployees($id)
    {
        return $this->streamWairPdf($id, 'WAIR.wair-employees', 'landscape', 'WAIR_FORM_EMPLOYEES_');
    }

    public function printWAIRFormPost(Request $request)
    {
        return $this->streamWairPdf($request->id ?? $request->uid, 'WAIR.wair-form', 'portrait', 'WAIR_FORM_A_');
    }

    public function printWAIREmployeesPost(Request $request)
    {
        return $this->streamWairPdf($request->id ?? $request->uid, 'WAIR.wair-employees', 'landscape', 'WAIR_FORM_EMPLOYEES_');
    }

    private function streamWairPdf($id, string $view, string $orientation, string $filenamePrefix)
    {
        if (blank($id)) {
            return response()->json(['message' => 'WAIR record ID is required.'], 400);
        }

        $printData = app(ReportDocumentPrintService::class)->getWAIRPrintData($id);

        if (isset($printData['message'])) {
            return response()->json(['message' => $printData['message']], $printData['status']);
        }

        $pdf = Pdf::loadView($view, ['data' => $printData['data']])
            ->setPaper('legal', $orientation);

        return $pdf->stream($filenamePrefix . date('mdY') . '.pdf');
    }

    public function getAccidentTypes(string|int $type)
    {
        $types = AccidentType::where('type', (int) $type)
            ->orderBy('code', 'asc')
            ->get();

        return response()->json($types);
    }

    public function getPersonnels()
    {
        $personnels = EmployeeInformation::select(
            'wname as name',
            'empid',
            'age',
            'sex',
            'CStatus as civil_status',
            'Positn as occupation',
            'eSSSstat as employment_status',
            'taon as length_of_service',
            'timeid',
            DB::raw("CONCAT(hunit, ' ', hbuilding, ' ', hlot, ' ', hstreet, ' ', hsubd, ' ', hbrgy, ' ', hcity, ' ', hprovince) as address"),
        )
            ->where('eRem', '=', "Active")
            ->orderBy('wname', 'asc')
            ->get();

        foreach ($personnels as $personnel) {
            $total_hours = $this->getTimeSchedOfEmployee($personnel->timeid);

            if (!empty($personnel->length_of_service)) {
                // Match "X year(s) and Y month(s)"
                if (preg_match('/(\d+)\s*year\(s\)?(?:\s*and\s*(\d+)\s*month\(s\))?/i', $personnel->length_of_service, $matches)) {
                    $years = isset($matches[1]) ? (int)$matches[1] : 0;
                    $months = isset($matches[2]) ? (int)$matches[2] : 0;
                    $personnel->length_of_service = (int)($years + floor($months / 12));
                } else {
                    $personnel->length_of_service = 0;
                }
            } else {
                $personnel->length_of_service = 0;
            }

            $personnel->name = trim($personnel->name);
            $personnel->civil_status = trim($personnel->civil_status);
            $personnel->occupation = trim($personnel->occupation);
            $personnel->employment_status = trim($personnel->employment_status);

            $personnel->hours_worked_per_day = $total_hours->daily_total;
            $personnel->hours_worked_per_week = $total_hours->weekly_total;
        }

        return response()->json($personnels);
    }

    public function getTimeSchedOfEmployee($timeid)
    {
        $time_sched = TimeSchedLibrary::select(
            //monday
            'timein1',
            'timeout1',
            'timein2',
            'timeout2',
            //tuesday
            'timeintue1',
            'timeouttue1',
            'timeintue2',
            'timeouttue2',
            //wednesday
            'timeinwed1',
            'timeoutwed1',
            'timeinwed2',
            'timeoutwed2',
            //thursday
            'timeinthu1',
            'timeoutthu1',
            'timeinthu2',
            'timeoutthu2',
            //friday
            'timeinfri1',
            'timeoutfri1',
            'timeinfri2',
            'timeoutfri2',
            //saturday
            'timeinsat1',
            'timeoutsat1',
            'timeinsat2',
            'timeoutsat2',
            //sunday
            'timeinsun1',
            'timeoutsun1',
            'timeinsun2',
            'timeoutsun2',
        )
            ->where('timeid', $timeid)
            ->first();


        $daily_total = 0;

        if ($time_sched) {
            // First shift
            if ($time_sched->timein1 && $time_sched->timeout1) {
                $start = new DateTime($time_sched->timein1);
                $end = new DateTime($time_sched->timeout1);

                if ($start && $end) {
                    $interval = $start->diff($end);
                    $daily_total += $interval->h + $interval->i / 60;
                }
            }

            // Second shift
            if ($time_sched->timein2 && $time_sched->timeout2) {
                $start = new DateTime($time_sched->timein2);
                $end = new DateTime($time_sched->timeout2);

                if ($start && $end) {
                    $interval = $start->diff($end);
                    $daily_total += $interval->h + $interval->i / 60;
                }
            }
        }

        $weekly_total = 0;

        if (!$time_sched) {
            return (object) [
                'daily_total' => $daily_total,
                'weekly_total' => $weekly_total,
            ];
        }

        $days = [
            ['timein1', 'timeout1', 'timein2', 'timeout2'], // Monday
            ['timeintue1', 'timeouttue1', 'timeintue2', 'timeouttue2'], // Tuesday
            ['timeinwed1', 'timeoutwed1', 'timeinwed2', 'timeoutwed2'], // Wednesday
            ['timeinthu1', 'timeoutthu1', 'timeinthu2', 'timeoutthu2'], // Thursday
            ['timeinfri1', 'timeoutfri1', 'timeinfri2', 'timeoutfri2'], // Friday
            ['timeinsat1', 'timeoutsat1', 'timeinsat2', 'timeoutsat2'], // Saturday
            ['timeinsun1', 'timeoutsun1', 'timeinsun2', 'timeoutsun2'], // Sunday
        ];

        foreach ($days as $day) {
            // First shift
            if ($time_sched->{$day[0]} && $time_sched->{$day[1]}) {
                $start = new DateTime($time_sched->{$day[0]});
                $end = new DateTime($time_sched->{$day[1]});

                if ($start && $end) {
                    $interval = $start->diff($end);
                    $weekly_total += $interval->h + ($interval->i / 60);
                }
            }

            // Second shift
            if ($time_sched->{$day[2]} && $time_sched->{$day[3]}) {
                $start = new DateTime($time_sched->{$day[2]});
                $end = new DateTime($time_sched->{$day[3]});

                if ($start && $end) {
                    $interval = $start->diff($end);
                    $weekly_total += $interval->h + ($interval->i / 60);
                }
            }
        }

        $total_hours = (object) [
            'daily_total' => $daily_total,
            'weekly_total' => $weekly_total,
        ];

        return $total_hours;
    }

    public function getEmployees()
    {
        $employees = EmployeeInformation::select(
            'wname as label'
        )
            ->where('eRem', '=', "Active")
            ->orderBy('wname', 'asc')
            ->get();

        return response()->json($employees);
    }

    public function getPersonnelInvolvedCount($id)
    {
        $count = WAIRBody::where('head_id', $id)->count();
        return response()->json(['count' => $count]);
    }

    private function checkifDuplicate($data)
    {
        if (empty($data->establishment) || empty($data->date_of_incident) || empty($data->name_of_employer)) {
            return false;
        }

        $query = WAIRHead::where('establishment', $data->establishment)
            ->where('date_of_incident', $data->date_of_incident)
            ->where('name_of_employer', $data->name_of_employer)
            ->where('status', '!=', 3);

        if (!empty($data->uid)) {
            $query = $query->where('uid', '!=', $data->uid);
        }

        return $query->exists();
    }
}
