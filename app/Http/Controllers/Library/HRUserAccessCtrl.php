<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Other\Menu;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HRUserAccessCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'emp_id' => ['required', 'string'],
        'divisions' => ['required', 'string'],
    ];

    protected $messages = [
        'emp_id.required' => 'Please indicate Employee!',
        'divisions.required' => 'Please indicate division!',
    ];

    public function index()
    {
        $data = Menu::orderBy('emp_id', 'asc')->get();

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

        $is_existing = $this->checkIfDuplicate($request, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Encoder has already been profiled.'], 400);
        }

        try {
            Menu::create($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully added a new position!']);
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
            $data = Menu::find($id);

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

        $is_existing = $this->checkIfDuplicate($request->Positn, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Encoder has already been profiled.'], 400);
        }

        try {
            $encoder = Menu::find($id);

            $encoder->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the encoder details!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate($data, string $id)
    {
        $is_existing = Menu::where('divisions', '=', $data?->encoder)
            ->where('manager_id', '=', $data->manager_id)
            ->where('id', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
