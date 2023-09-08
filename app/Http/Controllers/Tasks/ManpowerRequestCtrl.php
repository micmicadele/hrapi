<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Libraries\JobDescription;
use App\Models\Tasks\ApplicantMonitoring;
use App\Models\Tasks\ManpowerRequest;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ManpowerRequestCtrl extends Controller
{
    protected $rules = [
        'branch' => ['required', 'string', 'max:55'],
        'department' => ['required', 'string', 'max:55'],
        'position' => ['required', 'string', 'max:115'],
        'purpose' => ['required', 'string', 'max:255'],
        'noofpersonnel' => ['required', 'numeric'],
        'requestby' => ['required', 'string', 'max:115'],
    ];

    protected $messages = [
        'branch.required' => 'Please indicate Branch!',
        'department.required' => 'Please indicate Department!',
        'position.required' => 'Please indicate Position!',
        'purpose.required' => 'Please indicate purpose!',
        'noofpersonnel.required' => 'Please indicate required number of personnel!',
        'requestby.required' => 'Please indicate requestor!',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $ManpowerRequests = ManpowerRequest::select(DB::raw('COUNT(tApplicant.mrfID) as applicants'), 'tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
        ->leftJoin('tApplicant', 'tApplicant.mrfID', '=', 'tMrf.rsno')
        ->groupBy('tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
        ->orderBy('rsno', 'DESC')->where('active', 1)->get();

        return response()->json($ManpowerRequests, 200);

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

        try {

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


            DB::commit();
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
        $hasJd = ManpowerRequest::join('tbl_mrf_jd', 'tmrf.rsno', '=', 'tbl_mrf_jd.mrf_id')->where('tmrf.rsno', '=', $id)->get();
        if (count($hasJd) > 0) {
            return $hasJd;
        }

        $mrfID = str_pad($id, 8, '0', STR_PAD_LEFT);
        $manpower =  ManpowerRequest::where('rsno', $mrfID)->first();

        if(!empty($manpower)) {
            return response()->json(['message' => 'MRF has been found', 'data'=> $manpower]);
        }
        return [];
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

    }
    public function getManpowerRequestByRequestor($id)
    {
        return ManpowerRequest::select(DB::raw('COUNT(tApplicant.mrfID) as applicants'), 'tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
        ->leftJoin('tApplicant', 'tApplicant.mrfID', '=', 'tMrf.rsno')
        ->groupBy('tMrf.position', 'tMrf.branch', 'tMrf.department', 'tMrf.purpose', 'tMrf.noofpersonnel', 'tMrf.status', 'tMrf.rsno')
        ->orderBy('rsno', 'DESC')->where('requested_empid', $id)->where('active', 1)->get();
    }

    public function printManpowerRequest($id)
    {
        $mrfID = str_pad($id, 8, '0', STR_PAD_LEFT);
        return ManpowerRequest::where('rsno', $mrfID)->first();
    }


}
