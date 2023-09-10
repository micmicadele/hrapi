<?php

use App\Http\Controllers\Tasks\ApplicantCtrl;
use App\Http\Controllers\Library\HolidayCtrl;
use App\Http\Controllers\Other\LibraryCtrl;
use App\Http\Controllers\Other\MenuCreatorCtrl;
use App\Http\Controllers\Payroll\AttendanceSummaryCtrl;
use App\Http\Controllers\Tasks\ManpowerRequestCtrl;
use Illuminate\Support\Facades\Route;

// Get Menu
Route::group(
    ['prefix' => 'init'],
    function () {
        Route::get('/getUAC/{empid}', [MenuCreatorCtrl::class, 'show']);
    }
);

//mrf
Route::group(
    ['prefix' => 'mrf'],
    function () {
        Route::get('/', [ManpowerRequestCtrl::class, 'index']);
        Route::get('/{id}', [ManpowerRequestCtrl::class, 'show']);
        Route::get('/print/{id}', [ManpowerRequestCtrl::class, 'printManpowerRequest']);
        Route::get('/requestor/{id}', [ManpowerRequestCtrl::class, 'getManpowerRequestByRequestor']);
        Route::post('/save', [ManpowerRequestCtrl::class, 'store']);
        Route::patch('/delete/{id}', [ManpowerRequestCtrl::class, 'destroy']);
        Route::patch('/update/{id}', [ManpowerRequestCtrl::class, 'update']);
    }
);

//applicant
Route::group(
    ['prefix' => 'applicant-monitoring'],
    function () {
        Route::get('/{mrfID}', [ApplicantCtrl::class, 'index']);
        Route::get('/applicant/{id}', [ApplicantCtrl::class, 'show']);
        Route::get('/print/{id}', [ApplicantCtrl::class, 'printManpowerRequest']);
        Route::post('/save', [ApplicantCtrl::class, 'store']);
        Route::patch('/update/{id}', [ApplicantCtrl::class, 'update']);
    }
);


//payroll processing
Route::group(
    ['prefix' => 'dtr'],
    function () {
        Route::get('/cutoff', [AttendanceSummaryCtrl::class, 'getCutOff']);
        Route::post('/finalize', [AttendanceSummaryCtrl::class, 'finalizationOfDTR']);
    }
);

//jd
Route::get('utility/libraries/jd/{id}', [LibraryCtrl::class, 'getJobDescription']);

//holiday
Route::resource('libraries/holiday', HolidayCtrl::class);

//applicant monitoring
Route::resource('applicants', ApplicantCtrl::class);

//branches
Route::get('utility/libraries/branches', [LibraryCtrl::class, 'getBranches']);

//employees
Route::get('utility/employees/active', [LibraryCtrl::class, 'getActiveEmployees']);

//cutoff
Route::get('utility/attendance/cutoffs', [LibraryCtrl::class, 'getCutoffs']);

//department
Route::get('utility/libraries/departments', [LibraryCtrl::class, 'getDepartments']);

//position
Route::get('utility/libraries/positions', [LibraryCtrl::class, 'getPositions']);

//executives
Route::get('utility/libraries/executives', [LibraryCtrl::class, 'getExecutives']);
