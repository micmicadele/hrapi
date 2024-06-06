<?php

use App\Http\Controllers\Reports\WeeklyAccompReportCtrl;
use Illuminate\Support\Facades\Route;


Route::group(
    ['prefix' => 'reports/weekly-accomp-report'],
    function () {
        Route::get('/show/{EmpID}/{tr_date}', [WeeklyAccompReportCtrl::class, 'show']);
        Route::post('/save', [WeeklyAccompReportCtrl::class, 'store']);

        //printing
        Route::group(
            ['prefix' => '/print'],
            function () {

                Route::get('/individual/{date_from}/{date_to}/{EmpID}/{UserID}', [WeeklyAccompReportCtrl::class, 'printReport']);
                Route::get('/department/{date_from}/{date_to}/{department}/{division}/{UserID}', [WeeklyAccompReportCtrl::class, 'printDepartmentReport']);
            }
        );
        //end print
    }
);
