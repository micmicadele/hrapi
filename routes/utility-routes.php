<?php

use App\Http\Controllers\Payroll\ManagersAttendanceCtrl;
use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Timekeeper\FaceRecogCtrl;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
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
                Route::post('/update-remarks', [UtilityCtrl::class, 'updateRemarks']);
                Route::post('/update-logs', [UtilityCtrl::class, 'updateLogs']);
                Route::post('/update-mass-logs', [UtilityCtrl::class, 'updateMassLogs']);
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
                Route::get('/getTotalEL/{employee_id}/{start_date}', [DataFetchCtrl::class, 'getTotalEL']);
                Route::post('/check-unextracted-dtr', [ComputationCtrl::class, 'checkUnextracted']);
                Route::post('/finalize-dtr', [ComputationCtrl::class, 'finalizeData']);
                Route::post('/sort-logs', [UtilityCtrl::class, 'sortLogs']);
            }
        );

        //printing dtr
        Route::group(
            ['prefix' => '/managers-attendance'],
            function () {
                Route::get('/get-logs/{year}/{month}/{EmpID}', [ManagersAttendanceCtrl::class, 'getMonth']);
                Route::get('/access/{EmpID}', [ManagersAttendanceCtrl::class, 'getManagersAttendanceEncoder']);
                Route::post('/calculate', [ManagersAttendanceCtrl::class, 'finalizationOfManagersAttendance']);
                Route::post('/save-logs', [ManagersAttendanceCtrl::class, 'saveManagersLogs']);
            }
        );

        //printing dtr
        Route::group(
            ['prefix' => '/print'],
            function () {
                Route::get('/generate-timekeeper/{employee_id}/{month}/{year}', [UtilityCtrl::class, 'printTimekeeper']);
                Route::get('/generate-attendance/{month}/{year}/{division}/{pay_freq}', [UtilityCtrl::class, 'printSummaryOfAttendance']);
                Route::get('/generate-managers-attendance/{EmpID}/{month}/{year}', [ManagersAttendanceCtrl::class, 'printManagersAttendance']);
                Route::get('/generate-final-report/{employee_id}/{start_period}/{end_period}', [UtilityCtrl::class, 'printFinalReport']);
            }
        );

        Route::group(
            ['prefix' => '/test'],
            function () {
                Route::get('/calculate/{employee_id}/{month}/{year}/{UserID}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/lates/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeLates']);
                Route::get('/undertime/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeUndertime']);
                Route::get('/nightdiff/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeNightDiff']);
                Route::get('/absents/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeAbsent']);
                Route::get('/leave/{tr_date}/{employee_id}', [DataFetchCtrl::class, 'computeLeave']);
                Route::get('/overtime/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeOvertime']);
                Route::get('/requiredLogs/{tr_date}/{employee_id}', [DataFetchCtrl::class, 'getRequiredLogs']);
                Route::get('/getOvertime/{tr_date}/{employee_id}', [DataFetchCtrl::class, 'getOvertime']);
                Route::get('/test/{tr_date}/{employee_id}', [DataFetchCtrl::class, 'getOvertime']);
                Route::post('/calculate', [ManagersAttendanceCtrl::class, 'finalizationOfManagersAttendance']);
                Route::get('/generate-managers-attendance/{EmpID}/{month}/{year}', [ManagersAttendanceCtrl::class, 'printManagersAttendance']);
            }
        );
    }
);
