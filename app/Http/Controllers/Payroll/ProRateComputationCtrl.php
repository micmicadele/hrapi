<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProRateComputationCtrl extends Controller
{
    //
    public function index(Request $request)
    {
        //show all computed data with status if approved and disapproved
    }

    //save data first, * increase info either per employee or per group
    public function store(Request $request)
    {
        $this->validateData($request->all());

        //save data
        DB::connection('sqlsrv')->beginTransaction();
        try {
            //data saving logic here


            DB::connection('sqlsrv')->commit();
            return response()->json(['status' => 'success', 'message' => 'Data saved successfully'], 200);
        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function validateData($data)
    {
        $rules = [
            //validation rules here
        ];

        $messages = [
            //custom messages here
        ];

        $validation = Validator::make($data, $rules, $messages);

        if ($validation->fails()) {
            return response()->json(['status' => 'error', 'message' => $validation->errors()->first()], 400);
        }
    }

    private function computeProRate($data)
    {
        //computation logic here
        $EmpID = $data['EmpID'];
        $NewSalary = $data['NewSalary'];
        $EffectiveDate = $data['EffectiveDate'];
        $CutoffDate = $data['CutoffDate'];

        //fetch dtr from start date to cutoff date


    }
}
