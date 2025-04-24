<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Libraries\JobDescription;
use App\Models\Libraries\Position;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PositionCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $rules = [
        'Positn' => ['required', 'string'],
    ];

    protected $messages = [
        'Positn.required' => 'Please indicate position!',
    ];

    public function index()
    {
        $data = Position::orderBy('PosID', 'desc')->get();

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

        $is_existing = $this->checkIfDuplicate($request->Positn, 0);

        if ($is_existing) {
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            DB::beginTransaction('sqlsrv');
            $position = Position::create($request->all());

            if ($position && ($request?->job_classification != '' || $request?->job_classification != null)) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            if (isset($request->job_description) && count($request->job_description) > 0) {
                JobDescription::where('position_id', '=', $position->PosID)->delete();

                $counter_main = 1;
                foreach ($request->job_description as $jd) {
                    $jd['position_id'] = $position->PosID;

                    if ($jd['desc'] == null || $jd['desc'] == '') {
                        continue;
                    }

                    $jd_main = JobDescription::create($jd + ['type' => 1, 'head' => 0, 'order' => $counter_main]);

                    if ($jd_main && count($jd['subDescription']) > 0) {
                        $counter_sub = 1;
                        foreach ($jd['subDescription'] as $sub) {
                            $sub['position_id'] = $position->PosID;
                            $sub['head'] = $jd_main->id;

                            if ($sub['desc'] == null || $sub['desc'] == '') {
                                continue;
                            }

                            JobDescription::create($sub + ['type' => 2, 'order' => $counter_sub]);
                            $counter_sub++;
                        }
                    }
                    $counter_main++;
                }
            }

            DB::commit('sqlsrv');
            return response()->json(['message' => 'You have successfully added a new position!']);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback('sqlsrv');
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

            if (empty($data)) {
                return response()->json(['message' => 'Position not found.'], 400);
            }

            $job_description = JobDescription::where('position_id', '=', $data->PosID)
                ->where('type', '=', 1)
                ->orderBy('position_id')
                ->orderBy('order')
                ->get();

            foreach ($job_description as &$jd) {
                $jd->subDescription = JobDescription::where('position_id', '=', $data->PosID)
                    ->where('head', '=', $jd->id)
                    ->where('type', '=', 2)
                    ->orderBy('position_id')
                    ->orderBy('order')
                    ->get();
            }

            $data->job_description = $job_description;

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
            return response()->json(['message' => 'Position has already been profiled.'], 400);
        }

        try {
            DB::beginTransaction('sqlsrv');
            $position = Position::find($id);

            $position->update($request->all());

            if ($request?->job_classification != '' || $request?->job_classification != null) {
                EmployeeInformation::where(DB::raw('RTRIM(Positn)'), '=', trim($position?->Positn))
                    ->update(['job_classification' => $request->job_classification]);
            }

            if (isset($request->job_description) && count($request->job_description) > 0) {
                JobDescription::where('position_id', '=', $position->PosID)->delete();

                $counter_main = 1;
                foreach ($request->job_description as $jd) {
                    $jd['position_id'] = $position->PosID;

                    if ($jd['desc'] == null || $jd['desc'] == '') {
                        continue;
                    }

                    $jd_main = JobDescription::create($jd + ['type' => 1, 'head' => 0, 'order' => $counter_main]);

                    if ($jd_main && count($jd['subDescription']) > 0) {
                        $counter_sub = 1;
                        foreach ($jd['subDescription'] as $sub) {
                            $sub['position_id'] = $position->PosID;
                            $sub['head'] = $jd_main->id;

                            if ($sub['desc'] == null || $sub['desc'] == '') {
                                continue;
                            }

                            JobDescription::create($sub + ['type' => 2, 'order' => $counter_sub]);
                            $counter_sub++;
                        }
                    }
                    $counter_main++;
                }
            }

            DB::commit('sqlsrv');
            return response()
                ->json(['message' => "You have successfully updated the position!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback('sqlsrv');
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkIfDuplicate(string $position, string $id)
    {
        $is_existing = Position::where('Positn', '=', $position)
            ->where('PosID', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }

    public function printJobDescription($position_id)
    {
        $position = Position::find($position_id);

        if (empty($position)) {
            return response()->json(['message' => 'Position not found.'], 400);
        }

        $job_description = JobDescription::where('position_id', '=', $position->PosID)
            ->where('type', '=', 1)
            ->orderBy('position_id')
            ->orderBy('order')
            ->get();

        foreach ($job_description as &$jd) {
            $jd->subDescription = JobDescription::where('position_id', '=', $position->PosID)
                ->where('head', '=', $jd->id)
                ->where('type', '=', 2)
                ->orderBy('position_id')
                ->orderBy('order')
                ->get();
        }

        $pdf = Pdf::loadView('EmployeeEvaluation.job_description_print', ['head' => $position, 'jd' => $job_description])->setPaper('letter', 'portrait');
        return $pdf->stream('jobDescription_' . $position_id . '.pdf');
    }
}
