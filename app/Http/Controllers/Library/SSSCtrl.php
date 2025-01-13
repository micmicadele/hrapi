<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\SSSLibrary;
use App\Models\Libraries\SSSMPFLibrary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SSSCtrl extends Controller
{
 /**
     * Display a listing of the resource.
     */

     protected $rules = [
        'Range1' => ['required', 'numeric'],
        'Range2' => ['required', 'numeric'],
        'MSC' => ['required', 'numeric'],
        'ERCon' => ['required', 'numeric'],
        'EECon' => ['required', 'numeric'],
        'PremTotal' => ['required', 'numeric'],
        'ERec' => ['required', 'numeric'],
        'ConTotal' => ['required', 'numeric'],
    ];

    protected $messages = [
        'numeric' => 'Values are required to be numeric, please try again!',
        'required' => 'Please complete form!',
    ];

    public function index($type)
    {   $data = [];

        if($type == 'SSS') {
            $data = SSSLibrary::orderBy('PremTotal', 'asc')->get();
        }

        if($type == 'MPF') {
            $data = SSSMPFLibrary::orderBy('total', 'asc')->get();
        }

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
            Position::create($request->all());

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
            $data = Position::find($id);

            return response()->json($data);
        } catch (\Illuminate\Database\QueryException $ex) {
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
            $position = Position::find($id);

            $position->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the position!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

}
