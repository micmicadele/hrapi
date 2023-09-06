<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Libraries\Holiday;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HolidayCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    protected $rules = [
        'CalDesc' => ['required', 'string'],
        'CalDate' => ['required', 'date'],
        'HolType' => ['required', 'string', 'max:255'],
        'HolRate' => ['required', 'numeric'],
    ];

    protected $messages = [
        'CalDesc' => 'Please indicate holiday name!',
        'CalDate.required' => 'Please indicate holiday date!',
        'HolType.required' => 'Please indicate holiday type!',
        'HolRate.required' => 'Please indicate holiday rate!',
    ];

    public function index()
    {
        $Holidays = Holiday::whereYear('CalDate', '=', date('Y'))
            ->orderBy('CalDate', 'asc')->get();

        return response()->json($Holidays, 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */


    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Singapore");
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $check_if_existing = Holiday::where('CalDesc', '=', trim($request->CalDesc))
            ->where('Branch', '=', $request->Branch)
            ->where('CalDate', '=', date('Y-m-d', strtotime($request->CalDate)))
            ->get();


        if (count($check_if_existing) > 0) {
            return response()->json(['message' => "Holiday has already been profiled!"], 400);
        } else {
            $save = Holiday::create($request->all());

            if ($save) {

                return response()->json(['message' => 'You have successfully profiled a new holiday'], 200);
            } else {
                return response()->json(['message' => "Something went wrong!"], 400);
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        try {
            $data = Holiday::find($id);

            return $data;
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            Holiday::where('HCalID', '=', $request->id)
                ->update($request->all());

            // All insertions were successful
            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the Holiday details!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {

            Holiday::where('HCalID', '=', $id)->delete();
            DB::commit();
            return response()
                ->json(['message' => "You have successfully deleted the Holiday!"]);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
