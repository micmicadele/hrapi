<?php

use App\Http\Controllers\Employee\DailyLogsRecordCtrl;
use App\Http\Controllers\Other\CPMC;
use App\Http\Controllers\Payroll\ManagersAttendanceCtrl;
use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Timekeeper\FaceRecogCtrl;
use App\Http\Controllers\Timekeeper\ManagersLogsEncodingCtrl;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use App\Http\Controllers\Utilities\HelpersCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'utility'],
    function () {
        //Libraries
        Route::group(
            ['prefix' => '/libraries'],
            function () {
                Route::get('/employee-information/{employee_id}', [FaceRecogCtrl::class, 'getEmployeeInformation']);
                Route::get('/time-schedules', [DataFetchCtrl::class, 'getAllTimeID']);
                Route::post('/update-single-time-id', [UtilityCtrl::class, 'setTimeIDforDate']);
                Route::post('/update-range-time-id', [UtilityCtrl::class, 'setTimeIDforDateRange']);
                Route::post('/update-mass-logs', [UtilityCtrl::class, 'updateMassLogs']);
                Route::post('/approve-crd-edit', [UtilityCtrl::class, 'approveCRDEdit']);
                Route::post('/update-remarks', [UtilityCtrl::class, 'updateRemarks']);
                Route::post('/update-logs', [UtilityCtrl::class, 'updateLogs']);
            }
        );

        //employee
        Route::group(
            ['prefix' => '/employee-information'],
            function () {
                Route::get('/get-all-employees/{status}', [DataFetchCtrl::class, 'getAllEmployees']);
                Route::get('/get-employee-information/{employee_id}', [DataFetchCtrl::class, 'getEmployeeInformation']);
                Route::get('/get-branch-employees/{division}/{pay_freq}/{status}/{employee_id}', [DataFetchCtrl::class, 'getEmployeesByBranch']);
            }
        );

        //pending applications
        Route::group(
            ['prefix' => '/pending-applications'],
            function () {
                Route::get('/get-crd-edit-for-approval/{employee_id}', [UtilityCtrl::class, 'fetchCRDEditforApproval']);
                Route::get('/get-pending-ob/{employee_id}/{month}/{year}', [DataFetchCtrl::class, 'getPendingOB']);
                Route::get('/get-unedited-ob/{employee_id}/{month}/{year}', [DataFetchCtrl::class, 'getUneditedOB']);
                Route::get('/get-pending-leave/{employee_id}/{month}/{year}/{type}', [DataFetchCtrl::class, 'getPendingLeave']);
            }
        );

        //filed applications
        Route::group(
            ['prefix' => '/approved-applications'],
            function () {
                Route::get('/get-approved-wfh/{employee_id}/{tr_date}', [UtilityCtrl::class, 'fetchWFHForDate']);
                Route::get('/get-approved-ob/{employee_id}/{tr_date}', [UtilityCtrl::class, 'fetchOBForDate']);
                Route::get('/get-approved-overtime/{employee_id}/{tr_date}', [UtilityCtrl::class, 'fetchOvertimeForDate']);
                Route::get('/get-approved-leave/{employee_id}/{tr_date}', [UtilityCtrl::class, 'fetchLeaveForDate']);
            }
        );

        //extract dtr
        Route::group(
            ['prefix' => '/dtr-extraction'],
            function () {
                Route::get('/calculate/{employee_id}/{month}/{year}/{UserID}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/getTotalEL/{employee_id}/{start_date}/{Division}', [DataFetchCtrl::class, 'getTotalEL']);
                Route::post('/arrange-dtr/{employee_id}/{start_period}/{end_period}', [UtilityCtrl::class, 'arrangeLogs']);
                Route::post('/check-unextracted-dtr', [ComputationCtrl::class, 'checkUnextracted']);
                Route::post('/upload-dtr-excel', [HelpersCtrl::class, 'uploadLogs']);
                Route::post('/finalize-dtr', [ComputationCtrl::class, 'finalizeData']);
            }
        );

        //printing dtr
        Route::group(
            ['prefix' => '/managers-attendance'],
            function () {
                Route::get('/get-logs/{year}/{month}/{EmpID}', [ManagersAttendanceCtrl::class, 'getMonth']);
                Route::get('/get-cutoff/{empd}', [ManagersAttendanceCtrl::class, 'getCutOff']);
                Route::get('/access/{EmpID}', [ManagersAttendanceCtrl::class, 'getManagersAttendanceEncoder']);
                Route::post('/extract-summary', [ManagersAttendanceCtrl::class, 'extractExcelData']);
                Route::post('/re-calculate', [ManagersAttendanceCtrl::class, 'reExtractManagersAttendance']);
                Route::post('/calculate', [ManagersAttendanceCtrl::class, 'finalizationOfManagersAttendance']);
                Route::post('/save-logs', [ManagersAttendanceCtrl::class, 'saveManagersLogs']);
            }
        );

        //managers logs
        Route::group(
            ['prefix' => '/managers-logs'],
            function () {
                Route::get('/get-listed-managers/{empid}/{is_hr}', [ManagersLogsEncodingCtrl::class, 'getManagers']);
                Route::post('/initialize-form', [ManagersLogsEncodingCtrl::class, 'initializeForm']);
                Route::post('/save-logs', [ManagersLogsEncodingCtrl::class, 'store']);
            }
        );

        //printing dtr
        Route::group(
            ['prefix' => '/print'],
            function () {
                Route::get('/generate-managers-attendance-date-range/{EmpID}/{start_period}/{end_period}', [ManagersAttendanceCtrl::class, 'printManagersAttendanceDateRange']);
                Route::get('/generate-final-report/{employee_id}/{start_period}/{end_period}', [UtilityCtrl::class, 'printFinalReport']);
                Route::get('/generate-attendance/{month}/{year}/{division}/{pay_freq}', [UtilityCtrl::class, 'printSummaryOfAttendance']);
                Route::get('/generate-managers-attendance/{EmpID}/{month}/{year}', [ManagersAttendanceCtrl::class, 'printManagersAttendance']);
                Route::get('/generate-timekeeper/{employee_id}/{month}/{year}', [UtilityCtrl::class, 'printTimekeeper']);
                Route::get('/generate-managers-attendance-range/{EmpID}', [ManagersAttendanceCtrl::class, 'printManagersAttendanceRange']);
                Route::post('/generate-daily-time-record-branch', [DailyLogsRecordCtrl::class, 'printBranchDTR']);
                Route::post('/generate-daily-time-record', [DailyLogsRecordCtrl::class, 'printDTR']);
            }
        );

        Route::group(
            ['prefix' => '/test'],
            function () {
                Route::get('/calculate/{employee_id}/{month}/{year}/{UserID}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/overtime/{empid}/{tr_date}', [ComputationCtrl::class, 'computeOvertime']);
                Route::get('/nightdiff/{empid}/{tr_date}', [ComputationCtrl::class, 'computeNightDiff']);
            }
        );
    }
);

Route::group(
    ['prefix' => '/extract-excel'],
    function () {
        Route::post('/cpmc-logs', [CPMC::class, 'extractLogs']);
        Route::post('/cpmc-ees', [CPMC::class, 'extractEmployees']);
    }
);
