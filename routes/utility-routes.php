<?php

use App\Http\Controllers\Timekeeper\ComputationCtrl;
use App\Http\Controllers\Timekeeper\DataFetchCtrl;
use Illuminate\Support\Facades\Route;

//COE
Route::group(
    ['prefix' => 'utility'],
    function () {
        //Libraries
        Route::group(
            ['prefix' => '/libraries'],
            function () {
                Route::get('/time-schedules', [DataFetchCtrl::class, 'getAllTimeID']);


            }
        );

        //employee
        Route::group(
            ['prefix' => '/employee-information'],
            function () {
                Route::get('/get-all-employees/{status}', [DataFetchCtrl::class, 'getAllEmployees']);
                Route::get('/get-employee-information/{employee_id}', [DataFetchCtrl::class, 'getEmployeeInformation']);
                Route::get('/get-branch-employees/{division}/{pay_freq}/{status}', [DataFetchCtrl::class, 'getEmployeesByBranch']);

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


        //extract dtr
        Route::group(
            ['prefix' => '/dtr-extraction'],
            function () {
                Route::get('/calculate/{employee_id}/{month}/{year}', [ComputationCtrl::class, 'processDTR']);
                Route::get('/test/{trdate}/{employee_id}', [ComputationCtrl::class, 'computeNightDiff']);
            }
        );

    }
);
