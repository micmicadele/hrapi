<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\AcknowledgementLetter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AcknowledgementLetterCtrl extends Controller
{
    protected $rules = [
        'empId' => ['required'],
        'type'  => ['required'],
        'interviewDateTime'  => ['required'],
     ];

     protected $messages = [
        'empId.required' => 'Please select and Employee',
        'type.required' => 'Please choose an interview type',
        'interviewDateTime.required' => 'Please indicate Interview Date and Time',
     ];


     public function index()
     {
         $data = AcknowledgementLetter::select('tEmployee.wname', 'tAl.*')
         ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAl.empId')
         ->orderBy('id', 'desc')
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

         $is_existing = $this->checkIfDuplicate($request->empId);

         if ($is_existing) {
             return response()->json(['message' => 'This transaction is already existing.'], 400);
         }

         try {
             AcknowledgementLetter::create($request->all() + ['interviewer' => 350] + ['date_added' => date('Y-m-d')]);

             DB::commit();
             return response()->json(['message' => 'You have successfully saved the transaction!']);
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
             $data = AcknowledgementLetter::find($id);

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

         $is_existing = $this->checkIfDuplicate($id);

         if ($is_existing) {
             return response()->json(['message' => 'This transaction is already existing.'], 400);
         }

         try {
             $time_schedule = AcknowledgementLetter::find($id);

             $time_schedule->update($request->all());

             DB::commit();
             return response()
                ->json(['message' => "You have successfully updated the transaction!"]);
         } catch (QueryException $e) {
             // Something went wrong with the query
             DB::rollback();
             return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
             ]);
         }
     }

     public function checkIfDuplicate(string $id)
     {
         $is_existing = AcknowledgementLetter::where('empId', '!=', $id)
         ->get();

         if (count($is_existing) > 0) {
             return true;
         }

         return false;
     }
}
