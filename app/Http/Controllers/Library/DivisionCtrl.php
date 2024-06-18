<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\BranchLibrary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DivisionCtrl extends Controller
{
    protected $rules = [
        'BrCode' => ['required'],
        'BrLoc' => ['required', 'string'],
    ];

    protected $messages = [
        'BrCode.required' => 'Please indicate branch code!',
        'BrLoc.required' => 'Please indicate branch name!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $branches = BranchLibrary::select('BrCode', 'BrLoc', 'Email', 'BrAddress')
            ->orderBy('BrLoc')
            ->get();

        return response()->json($branches);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->BrLoc, $request?->BrCode);

        if ($is_existing) {
            return response()->json(['message' => 'Division has already been profiled.'], 400);
        }

        try {
            BranchLibrary::updateOrCreate(
                ['BrCode' => $request->BrCode],
                $request->all(),
            );

            DB::commit();
            return response()->json(['message' => 'Saving successful!']);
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
            $data = BranchLibrary::select('BrCode', 'BrLoc', 'Add1', 'BusName', 'Company', 'Email', 'TIN', 'CellNum', 'Landline', 'BrAddress', 'BranchID')
                ->where('BrCode', $id)
                ->first();

            return response()->json($data);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function checkIfDuplicate(string $BrLoc, $BrCode = 0)
    {
        $is_duplicate = false;

        $Branch = BranchLibrary::select('BrCode')
            ->where('BrLoc', $BrLoc)
            ->where('BrCode', '!=', $BrCode)
            ->first();

        if (!empty($Branch)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }
}
