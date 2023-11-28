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
         $data = TimeSchedLibrary::orderBy('timeid', 'desc')->get();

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

         $is_existing = $this->checkIfDuplicate($request->Data, 0);

         if ($is_existing) {
             return response()->json(['message' => 'Time schedule has already been profiled.'], 400);
         }

         try {
             TimeSchedLibrary::create($request->all());

             DB::commit();
             return response()->json(['message' => 'You have successfully added a new time schedule!']);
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

         $is_existing = $this->checkIfDuplicate($request->Positn, $id);

         if ($is_existing) {
             return response()->json(['message' => 'Time schedule has already been profiled.'], 400);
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

     public function checkIfDuplicate(object $data, string $id)
     {
         $is_existing = TimeSchedLibrary::where('timeid', '!=', $id)
         ->get();

         if (count($is_existing) > 0) {
             return true;
         }

         return false;
     }
}
