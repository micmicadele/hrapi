<?php

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use Illuminate\Support\Facades\Route;

Route::group(
    ['prefix' => 'utility'],
    function () {
        //Libraries
        Route::group(
            ['prefix' => '/libraries'],
            function () {
                Route::get('/time-schedules', [DataFetchCtrl::class, 'getAllTimeID']);
                Route::post('/update-single-time-id', [UtilityCtrl::class, 'setTimeIDforDate']);
                Route::post('/update-range-time-id', [UtilityCtrl::class, 'setTimeIDforDateRange']);
                Route::post('/update-remarks', [UtilityCtrl::class, 'updateRemarks']);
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
                Route::get('/calculate/{employee_id}/{month}/{year}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/getTotalEL/{employee_id}/{start_date}', [DataFetchCtrl::class, 'getTotalEL']);
            }
        );

        //night diff
        Route::group(
            ['prefix' => '/compute-night-diff'],
            function () {
                Route::get('/calculate/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeNightDiff']);
                Route::get('/calculate/{employee_id}/{month}/{year}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/{tr_date}/{employee_id}/{is_next_day_log_out}', [DataFetchCtrl::class, 'getOvertimeForNightDiff']);
            }
        );

        //compute ot
        Route::group(
            ['prefix' => '/compute-ot'],
            function () {
                Route::get('/computeOverTime/{tr_date}/{employee_id}', [ComputationCtrl::class, 'computeOverTime']);
            }
        );
    }
);
