<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\CalamityFund;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CalamityFundCtrl extends Controller
{
    //
    protected $rules = [
        'empId' => ['required'],
        'reason' => ['required'],
        'effectivityDate' => ['required'],
    ];

    protected $messages = [
        'empId.required' => 'Please select an Employee!',
        'reason.required' => 'Please indicate a reason!',
        'effectivityDate.required' => 'Please indicate effectivity date!',
    ];

    public function index()
    {


    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            CalamityFund::create($request->all());

            return response()->json(['message' => 'Calamity fund dismemberment request has been saved.']);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

    }
}
