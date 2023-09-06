<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Tasks\ApplicantMonitoring;
use App\Models\Tasks\ManpowerRequest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManpowerRequestCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $ManpowerRequests = ManpowerRequest::orderBy('rsno', 'DESC')->where('active', 1)->get();

        if (!empty($ManpowerRequests)) {
            $applicants = ApplicantMonitoring::get();


            if (!empty($applicants)) {
                foreach ($ManpowerRequests as $ManpowerRequest) {
                    $ManpowerRequest['applicants'] = 0;
                    foreach ($applicants as $applicant) {
                        if ($ManpowerRequest->rsno === (int) $applicant->mrfID) {
                            $ManpowerRequest['applicants'] += 1;
                        }
                    }
                }
            }

            return $ManpowerRequests;
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {

            $request->validate([
                'branch' => 'required',
                'department' => 'required',
                'position' => 'required',
                'purpose' => 'required',
                'noofpersonnel' => 'required',
                'requestby' => 'required'
            ]);


            $rsnumber = 0;
            if (ManpowerRequest::exists()) {
                $rsnumber = str_pad(ManpowerRequest::find(DB::table('tManpowerRequest')->max('rsno'))->rsno + 1, 8, '0', STR_PAD_LEFT);
            } else {
                $rsnumber = str_pad(1, 8, '0', STR_PAD_LEFT);
            }

            $request->request->add(['rsno' => $rsnumber]);
            $created = ManpowerRequest::create($request->all());

            $response = [
                'data' => [
                    'rsno' => $rsnumber,
                    'message' => 'Manpower Request has been created successfully'
                ],
                'status' => 201,
            ];


            if ($created) {
                $addedJd = DB::table('tbl_ManpowerRequest_jd')->insert([
                    'ManpowerRequest_id' => $rsnumber,
                    'jd_id' => $request->jobDescriptionId
                ]);

                if ($addedJd && $created) {
                    return response($response, 201);
                } else {
                    return response()->json([$addedJd], 400);
                }
            } else {
                return response($created->error(), 400);
            }
        } catch (Exception   $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $hasJd = ManpowerRequest::join('tbl_mrf_jd', 'tmrf.rsno', '=', 'tbl_mrf_jd.mrf_id')->where('tmrf.rsno', '=', $id)->get();
        if (count($hasJd) > 0) {
            return $hasJd;
        }
        return ManpowerRequest::where('rsno', $id)->get();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $ManpowerRequest = ManpowerRequest::find($id);

        $updated = $ManpowerRequest->update($request->all());
        $response = [
            'data' => [
                'rsno' => $id,
                'message' => 'Manpower Request has been updated successfully'
            ],
            'status' => 200,
        ];

        if ($updated) {
            return response($response, 200);
        } else {
            return response($updated->error(), 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $rsNo = str_pad($id, 8, '0', STR_PAD_LEFT);

        $ManpowerRequest = ManpowerRequest::where('rsno', $rsNo)->first();

        $ManpowerRequest->update(['active' => 0]);

        $response = [
            'message' => 'Manpower Request no: ' . $id . ' has been successfully removed',
            'status' => 201,
        ];

        return response($response, 201);
        //
    }
    public function getManpowerRequestByRequestor($id)
    {

        return ManpowerRequest::where('requested_empid', $id)->orderBy('rsno', 'DESC')->get();
    }

    public function printManpowerRequest($id)
    {
        $testId = str_pad($id, 8, '0', STR_PAD_LEFT);
        return ManpowerRequest::where('rsno', $testId)->first();
    }
}
