<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\ApplicantMonitoring;
use App\Models\Tasks\ManpowerRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApplicantCtrl extends Controller
{
    protected $rules = [
        'firstName' => ['required', 'string', 'max:55'],
        'lastName' => ['required', 'string', 'max:55'],
        'statusOfEmployment' => ['required', 'string', 'max:255'],
    ];

    protected $messages = [
        'firstName.required' => 'Please indicate First Name of applicant!',
        'lastName.required' => 'Please indicate Last Name of applicant!',
        'statusOfEmployment.required' => 'Please indicate Status of Employment!',
    ];

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($mrfID)
    {
        $data = ApplicantMonitoring::where('mrfID', $mrfID)->get();
        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $mrf = ManpowerRequest::find(str_pad($request->mrfID, 8, '0', STR_PAD_LEFT));

        try {
            if ($request->status != 4) {
                $mrf->update(['status' => $request->status]);
            } else {
                $hired = ApplicantMonitoring::selectRaw('COUNT(id) as count')
                    ->where('mrfID', '=', $request->mrfID)
                    ->where('applicationStatus', '=', 'Hired')
                    ->first();

                if ($hired->count + 1 == $mrf->noofpersonnel) {
                    $mrf->update(['status' => $request->status]);
                }
            }

            $applicant = ApplicantMonitoring::create($request->all() + ['modifiedDate' => date('Y-m-d')]);

            if ($request->preEmpDate && $request->preEmpDateTo) {
                ApplicantMonitoring::where('id', '!=', $applicant->id)
                    ->where('mrfID', $applicant->mrfID)
                    ->update(['applicationStatus' => 'For Pool']);
            }

            return response()->json(['message' => 'New Applicant has been added successfully']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $data = ApplicantMonitoring::where('id', $id)->first();

        if (!empty($data)) {
            $mrf_details = ManpowerRequest::select('rsdate', 'position', 'branch', 'lbBranch.BrAddress', 'lbBranch.Company')
                ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tmrf.branch')
                ->where('rsno', '=', str_pad($data->mrfID, 8, '0', STR_PAD_LEFT))
                ->first();

            $data->position = $mrf_details->position;
            $data->branch = $mrf_details->branch;
            $data->Company = $mrf_details->Company;
            $data->BrAddress = $mrf_details->BrAddress;

            if ($data->dateHired !== '' && $data->dateHired !== null) {
                $datetime1 = new DateTime($mrf_details?->rsdate);
                $datetime2 = new DateTime($data->dateHired);
                $interval = $datetime1->diff($datetime2);
                $elapsed = $interval->format('%a');

                $data->no_of_days = $elapsed;
            }

            return response()->json($data);
        }
        return response()->json(['message' => 'MRF was not found'], 400);
    }

    public function print($id)
    {
        $data = ApplicantMonitoring::where('id', $id)->first();

        if (!empty($data)) {
            $mrf_details = ManpowerRequest::select('rsdate', 'position', 'branch', 'lbBranch.BrAddress', 'lbBranch.Company')
                ->join('lbBranch', 'lbBranch.BrLoc', '=', 'tmrf.branch')
                ->where('rsno', '=', str_pad($data->mrfID, 8, '0', STR_PAD_LEFT))
                ->first();

            $data->position = $mrf_details->position;
            $data->branch = $mrf_details->branch;
            $data->Company = $mrf_details->Company;
            $data->BrAddress = $mrf_details->BrAddress;

            if ($data->dateHired !== '' && $data->dateHired !== null) {
                $datetime1 = new DateTime($mrf_details?->rsdate);
                $datetime2 = new DateTime($data->dateHired);
                $interval = $datetime1->diff($datetime2);
                $elapsed = $interval->format('%a');

                $data->no_of_days = $elapsed;
            }

            $pdf = Pdf::loadView('ApplicantMonitoring.print-applicant-monitoring', ['head' => $data])->setPaper('letter', 'portrait');
            return $pdf->stream('MRF#_.' . $data->mrfID . '_Applicant#_' . $id . ".pdf"); // ->download
        }
        return response()->json(['message' => 'MRF was not found'], 400);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $applicant = ApplicantMonitoring::find($id);

        try {
            ManpowerRequest::where('rsno', '=', str_pad($applicant->mrfID, 8, '0', STR_PAD_LEFT))
                ->update(['status' => $request->status]);

            $applicant->update($request->all() + ['modifiedDate' => date('Y-m-d')]);


            if ($request->preEmpDate && $request->preEmpDateTo) {
                ApplicantMonitoring::where('id', '!=', $id)
                    ->where('mrfID', $applicant->mrfID)
                    ->update(['applicationStatus' => 'For Pool']);
            }

            return response()->json(['message' => 'Applicant has been updated successfully'], 200);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function delete(string $id)
    {
        $data = ApplicantMonitoring::find($id);
        try {
            if ($data) {
                $data->delete();

                return response()->json(['message' => 'Applicant has been successfully removed.'], 200);
            }
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
