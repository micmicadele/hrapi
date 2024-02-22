<?php

namespace App\Http\Controllers\Other\PHGeoCode;

use App\Http\Controllers\Controller;
use App\Models\Libraries\PhilGeoCode;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PhilGeoCodeCtrl extends Controller
{

    protected $rules = [
        'code' => ['required']
    ];

    protected $messages = [
        'code.required' => 'Code is Required'
    ];
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Singapore");
        //Validate Form Data before trying to save



        try {

            foreach ($request->Body as $body) {

                $validator = Validator::make($body, $this->rules, $this->messages);

                if ($validator->fails()) {
                    return response()->json(['message' => $validator->errors()->first()], 400);
                }

                $data = (array) [
                    'code' => $body['code'],
                    'name' => $body['name'],
                    'cityCode' => $body['municipalityCode'],
                    'islandGroupCode' => $body['islandGroupCode'],
                    'type' => 3
                ];

                PhilGeoCode::create($data);
            }

            DB::commit();
            return response()->json(['message' => 'Success!']);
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
        //
    }


    public function getRegions()
    {
        $Regions = PhilGeoCode::where('type', 0)
            ->get();

        return response()->json($Regions, 200);
    }

    public function getProvinces($regionCode)
    {
        $Provinces = PhilGeoCode::where('regionCode', $regionCode)
            ->where('type', 1)
            ->get();

        return response()->json($Provinces, 200);
    }

    public function getCities($provinceCode)
    {
        $Provinces = PhilGeoCode::where('provinceCode', $provinceCode)
            ->where('type', 2)
            ->get();

        return response()->json($Provinces, 200);
    }

    public function getBarangays($cityCode)
    {
        $City = PhilGeoCode::where('cityCode', $cityCode)
            ->where('type', 3)
            ->get();

        return response()->json($City, 200);
    }
}
