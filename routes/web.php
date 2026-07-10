<?php

use App\Http\Controllers\Employee\COECtrl;
use App\Http\Controllers\Tasks\AcknowledgementLetterCtrl;
use App\Http\Controllers\Timekeeper\UtilityCtrl;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
//printing routes

Route::group(
    ['prefix' => 'print'],
    function () {
        Route::get('/generate-coe/{id}', [COECtrl::class, 'printCoe']);

    }
);


Route::get('/', function () {
    return view('welcome');
});
