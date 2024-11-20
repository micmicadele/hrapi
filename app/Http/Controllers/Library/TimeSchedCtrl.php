<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\TimeSchedLibrary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimeSchedCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'descript' => ['required', 'string'],
    ];

    protected $messages = [
        'descript.required' => 'Please indicate description!',
    ];


    public function index()
    {
        $data = TimeSchedLibrary::where('time_status', '=', 0)
            ->orderBy('timeid', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $timeid = TimeSchedLibrary::max('timeid');
            $request['timeid'] = (int) $timeid + 1;

            $request['NextDayLogOut'] =  $request['NextDayLogOut'] == true ? 1 : 0;
            $request['isFlexi'] =  $request['isFlexi'] == true ? 1 : 0;


            TimeSchedLibrary::create($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully created a new time schedule!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $data = TimeSchedLibrary::find($id);

            return response()->json($data);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $time_schedule = TimeSchedLibrary::find($id);

            $time_schedule->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the time schedule!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function changeStatus($id)
    {
        try {
            $data = TimeSchedLibrary::find($id);

            if (!empty($data)) {
                $status = ($data->time_status == 0) ? 1 : 0;

                $data->update(['time_status' => $status]);

                return response()->json(['message' => 'Status has been changed!']);
            }

            return response()->json(['message' => 'Time ID does not exist, please try again!'], 400);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }
}
