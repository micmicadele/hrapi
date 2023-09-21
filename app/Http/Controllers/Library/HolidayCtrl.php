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
        'CalDesc.required' => 'Please indicate holiday name!',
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

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Singapore");
        //Validate Form Data before trying to save

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data = (object) [
            'CalDesc' => $request->CalDesc,
            'CalDate' => $request->CalDate,
        ];

        try {
            if ($request->Branches != null) {

                foreach ($request->Branches as $value) {

                    $data->Branch = $value;

                    $check_if_existing = $this->checkIfExisting($data);

                    if (!empty($check_if_existing)) {
                        return $check_if_existing;
                    }
                    Holiday::create($request->all() + ['UserDate' => date('Y-m-d H:i:s')] + ['Branch' => $value]);
                }
            } else {

                $data->Branch = null;

                $check_if_existing = $this->checkIfExisting($data);

                if (!empty($check_if_existing)) {
                    return $check_if_existing;
                }

                Holiday::create($request->all() + ['UserDate' => date('Y-m-d H:i:s')] + ['Branch' => null]);
            }


            DB::commit();
            return response()->json(['message' => 'You have successfully added a new holiday!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    public function checkIfExisting(object $data)
    {
        $data =  Holiday::where('CalDesc', '=', trim($data->CalDesc))
            ->where('Branch', '=', $data->Branch)
            ->where('CalDate', '=', date('Y-m-d', strtotime($data->CalDate)))
            ->get();

        if (count($data) > 0) {
            return response()->json(['message' => 'Holiday already profiled!'], 400);
        }
    }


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


    public function update(Request $request, $id)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            Holiday::where('HCalID', '=', $id)
                ->update($request->all());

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
