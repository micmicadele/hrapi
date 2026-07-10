<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PayingCompany;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PayingCompanyCtrl extends Controller
{

    protected $rules = [
        'PayCo' => ['required', 'string'],
    ];

    protected $messages = [
        'PayCo.required' => 'Please indicate paying company!',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $payco = PayingCompany::orderBy('PayCo')
            ->get();

        return response()->json($payco);
    }

    public function getLatestID()
    {
        $last_num = DB::connection('sqlsrv')
            ->table('lbPayCo')
            ->max(DB::raw('CAST(ID as int)'));

        return $last_num + 1;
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

        $is_existing = $this->checkIfDuplicate($request->PayCo, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Paying company has already been profiled.'], 400);
        }

        try {
            $id = $this->getLatestID();

            PayingCompany::create(
                ['ID' => $id] +
                    $request->all(),
            );

            DB::commit();
            return response()->json(['message' => 'You have successfully added a new paying company!']);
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
            $data = PayingCompany::find($id);

            return response()->json($data);
        } catch (\Illuminate\Database\QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_existing = $this->checkIfDuplicate($request->PayCo, $id);

        if ($is_existing) {
            return response()->json(['message' => 'Paying company has already been profiled.'], 400);
        }

        try {
            $payco = PayingCompany::find($id);

            $payco->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the paying company!"]);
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
     */
    public function checkIfDuplicate(string $payco, $id = 0)
    {
        $is_duplicate = false;

        $payco = PayingCompany::select('PayCo')
            ->where('PayCo', $payco)
            ->where('ID', '!=', $id)
            ->first();

        if (!empty($payco)) {
            $is_duplicate = true;
        }

        return $is_duplicate;
    }
}
