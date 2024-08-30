<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\TrainingDirectory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TrainingDirectoryCtrl extends Controller
{
    protected $rules = [
        'trainor_name' => ['required', 'string'],
        'contact_number' => ['required', 'string'],
        'specialization' => ['required', 'string'],
        'id_presented' => ['required'],
        'id_number' => ['required'],
    ];

    protected $messages = [
        'specialization.required' => 'Please indicate specialization!',
        'trainor_name.required' => 'Please indicate trainor name!',
        'contact_number.required' => 'Please indicate contact number!',
        'id_presented.required' => 'Please indicate identification of trainor/speaker.',
        'id_number.required' => 'Please indicate identification number.',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = TrainingDirectory::orderBy('trainor_name', 'asc')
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

        $is_existing = $this->checkIfDuplicate($request->trainor_name, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Trainor has already been profiled.'], 400);
        }

        try {
            TrainingDirectory::create($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully added a new trainor!']);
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
            $data = TrainingDirectory::find($id);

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

        $is_existing = $this->checkIfDuplicate($request->trainor_name, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Trainor has already been profiled.'], 400);
        }

        try {
            $trainor = TrainingDirectory::find($id);

            $trainor->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the trainor!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate(string $trainor, string $id)
    {
        $is_existing = TrainingDirectory::where('trainor_name', '=', $trainor)
            ->where('id', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
