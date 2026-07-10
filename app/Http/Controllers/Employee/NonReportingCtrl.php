<?php

namespace App\Http\Controllers\Employee;

use App\Services\Employee\NonReportingService;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class NonReportingCtrl extends Controller
{
    protected $rules = [
        'empid' => ['required'],
        'periodFrom'  => ['required'],
        'periodTo'  => ['required'],
        'days_gone'  => ['required'],
        'last_log'  => ['required'],
        'type'  => ['required'],
        'remarks'  => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'You are not authorized to do this!',
        'periodFrom.required' => 'Please indicate date period of non reporting.',
        'periodTo.required' => 'Please indicate date period of non reporting.',
        'days_gone.required' => 'Please indicate the number of days the employee has been away.',
        'last_log.required' => 'Please indicate the last day the employee has reported',
        'remarks.required' => 'Please indicate remarks',
        'type.required' => 'Please indicate filing status',
    ];

    public function getNonReporting(Request $request)
    {
        set_time_limit(0);

        return response()->json(
            app(NonReportingService::class)->extractNonReporting($request->UserID)
        );
    }

    public function getProfiled()
    {
        set_time_limit(0);

        return response()->json(
            app(NonReportingService::class)->buildDashboard()
        );
    }

    public function fetchDetails(Request $request)
    {
        return app(NonReportingService::class)->getDetails($request->uid);
    }

    private function validateData(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }
    }

    public function saveData(Request $request)
    {
        $this->validateData($request);

        $is_dup = app(NonReportingService::class)->checkIfDuplicate($request);

        if ($is_dup) {
            return response()->json(['message' => 'Duplicate entry found, please double check and try again!'], 422);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {
            app(NonReportingService::class)->saveNonReportingEmployees($request);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'Data has been successfully saved!']);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function printMemo(Request $request)
    {
        $uid = $request->uid;

        $data = app(NonReportingService::class)->fetchDetails($uid);

        if (empty($data)) {
            return response()->json(['message' => 'No Data found, please try again!'], 404);
        }

        $pdf = Pdf::loadView('NonReporting.print_non_reporting', ['head' => $data])->setPaper('letter', 'portrait');
        return $pdf->stream("Notice_of_non_reporting_control#_" . $uid . ".pdf");
    }

    public function cancelNotice(Request $request)
    {
        $uid = $request->uid;

        $data = app(NonReportingService::class)->fetchDetails($uid);

        if (empty($data)) {
            return response()->json(['message' => 'No Data found, please try again!'], 404);
        }

        DB::connection('sqlsrv')->beginTransaction();
        try {

            app(NonReportingService::class)->cancelMemo($uid);

            DB::connection('sqlsrv')->commit();
            return response()->json(['message' => 'You have successfully cancelled the notice!']);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['message' => $e->getMessage()], $e->getCode());
        }
    }

    public function getForApproval($empid)
    {
        $data = app(NonReportingService::class)->getForApproval($empid);

        return response()->json($data);
    }

    public function approveNonReporting(Request $request)
    {
        try {
            $data = app(NonReportingService::class)->approvalOfNonReporting($request);

            return response()->json(['message' => $data]);
        } catch (QueryException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
