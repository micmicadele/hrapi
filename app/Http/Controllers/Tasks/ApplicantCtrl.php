<?php

namespace App\Http\Controllers;

use App\Models\Tasks\ApplicantMonitoring;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApplicantCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        try {
            $request->validate([
                'firstName' => 'required',
                'lastName' => 'required',
                'statusOfEmployment' => 'required',
            ]);

            $created = ApplicantMonitoring::create($request->all());

            $response = [
                'data' => [

                    'message' => 'New Applicant has been added successfully'
                ],
                'status' => 200,
            ];

            if ($created) {
                return response($response, 200);
            } else {
                return response($created->error(), 400);
            }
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
    public function show($mrfID)
    {

        return ApplicantMonitoring::where('mrfID', $mrfID)->get();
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
        $applicant = ApplicantMonitoring::find($id);
        $validate = Validator::make(
            $request->all(),
            [
                'mrfID' => 'required',
                'firstName' => 'required',
                'lastName' => 'required',
                'statusOfEmployment' => 'required',
            ]
        );

        if ($validate->fails()) {
            $response = [
                'data' => [
                    'message' => 'Please fill up all required fields'
                ],
                'status' => 400,
            ];
            return response($response, 200);
        } else {
            $updated = $applicant->update($request->all());
            $response = [
                'data' => [
                    'applicantID' => $id,
                    'message' => 'Applicant has been updated successfully'
                ],
                'status' => 200,
            ];


            if ($updated) {
                return response($response, 200);
            } else {
                return response($updated->error(), 400);
            }
        }
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
