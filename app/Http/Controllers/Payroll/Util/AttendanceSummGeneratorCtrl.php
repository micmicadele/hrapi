<?php

namespace App\Http\Controllers\Payroll\Util;

use Exception;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\DTRFinal;
use App\Models\PayrollExtraction\OTDetails;
use App\Models\PayrollExtraction\AttendanceSummary;
use App\Http\Controllers\Payroll\Helpers\AttendanceSummHelperCtrl;
use App\Services\Common\EmployeeLookupService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;

class AttendanceSummGeneratorCtrl extends Controller
{

    public function __construct(
        private AttendanceSummHelperCtrl $attendanceHelper,
    ) {}

    public function completeAttendanceHistory(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');
        $final_array = array();

        $validator = Validator::make(
            $request->all(),
            ['employee_id' => 'required'],
            ['employee_id.required' => 'Please select an employee!']
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $employee = EmployeeInformation::find($request->employee_id);

        if (empty($employee)) {
            return response()->json(['message' => 'Invalid employee selected, no data was found. please try again!'], 422);
        }

        $months_employed = DTRFinal::selectRaw('LEFT(CAST(trdate as date),7) as date')
            ->where('empid', $request->employee_id)
            ->orderBy(DB::raw("LEFT(CAST(trdate as date),7)"), 'asc')
            ->distinct()
            ->get();

        try {
            foreach ($months_employed as $period) {
                $start_period = $period->date . '-01';
                $end_period = date('Y-m-t', strtotime($start_period));
                $pay_month = date('F', strtotime('+1 month ' . $start_period));
                $pay_year = date('Y', strtotime('+1 month ' . $start_period));

                //start
                $attendance = AttendanceSummary::where('pmonth', $pay_month)
                    ->where('pyear', $pay_year)
                    ->where('empid', $request->employee_id)
                    ->first();

                if (empty($attendance)) {
                    $params = (object) [
                        'employee_id' => $request->employee_id,
                        'start_period' => $start_period,
                        'end_period' => $end_period,
                        'pay_year' => $pay_year,
                        'pay_month' => $pay_month,
                    ];

                    $attendance = $this->attendanceHelper->generateSummary($params);
                }

                $attendance->start_period = $start_period;

                $monthly_days_work_to_pay = 0;

                $ot = OTDetails::where('pmonth', '=', $pay_month)
                    ->where('pyear', '=', $pay_year)
                    ->where('empid', '=', $request->employee_id)
                    ->get();

                $monthly_days_work_to_pay = (floatval($attendance->days_work) +
                    floatval($attendance->official_business) + floatval($attendance->magna_carta_leave) + floatval($attendance->work_from_home) +
                    floatval($attendance->vacation_leave) + floatval($attendance->sick_leave) +
                    floatval($attendance->bereavement_leave) +
                    floatval($attendance->emergency_leave));

                if (trim($attendance->pay_freq) == 'Semi-Monthly') {
                    $monthly_days_work_to_pay += (floatval($attendance->rendered_SH) +
                        floatval($attendance->rendered_LH) +
                        floatval($attendance->unrendered_LH));
                }

                $final_array[] = (array) ['attendance' => $attendance, 'ot' => $ot, 'monthly_days_work_to_pay' => $monthly_days_work_to_pay];
            }

            $signatories = (object) [
                'preparedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails($request->UserID),
                'notedBy' => app(EmployeeLookupService::class)->getPrintSignatoryDetails(350),
            ];


            $pdf = Pdf::loadView('TimeKeeper.print_attendance_summary', ['head' => $employee, 'data' => $final_array, 'signatories' => $signatories])->setPaper('legal', 'landscape');
            return $pdf->stream('Summary_Of_Attendance_.' . trim($employee->Wname) . ".pdf");
        } catch (QueryException | Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
