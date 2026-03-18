<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\SSSLibrary;
use App\Models\Libraries\SSSMPFLibrary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SSSCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */

    protected $rules = [
        'SSS' => [
            'Range1' => ['required', 'numeric'],
            'Range2' => ['required', 'numeric'],
            'MSC' => ['required', 'numeric'],
            'ERCon' => ['required', 'numeric'],
            'EECon' => ['required', 'numeric'],
            'ERec' => ['required', 'numeric'],
        ],
        'MPF' => [
            'range1' => ['required', 'numeric'],
            'range2' => ['required', 'numeric'],
            'er' => ['required', 'numeric'],
            'ee' => ['required', 'numeric'],
        ]
    ];

    protected $messages = [
        'numeric' => 'Values are required to be numeric, please try again!',
        'required' => 'Please complete form!',
    ];

    public function index($type)
    {
        $data = [];

        if ($type == 'SSS') {
            $data = SSSLibrary::orderBy('PremTotal', 'asc')->get();
        }

        if ($type == 'MPF') {
            $data = SSSMPFLibrary::orderBy('total', 'asc')->get();
        }

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $helper = new HelpersCtrl();
        //Validate Form Data before trying to save
        $history_data = (object) [
            'program_name' => 'PeopleHub ' . $request->type . ' Library',
            'action_type' => 'Edit ' . $request->type . ' Library',
            'UserID' => $request->UserID,
        ];

        $helper->saveTransactionHistory($history_data);

        foreach ($request->data as $value) {
            $validator = Validator::make($value, $this->rules[$request->type], $this->messages);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 400);
            }
        }

        try {
            $id_to_exclude = [];

            foreach ($request->data as $key => $value) {
                if ($request->type == 'SSS') {

                    $value['SalBr'] = $key + 1;
                    $value['PremTotal'] = (float) $value['ERCon'] + (float) $value['EECon'];
                    $value['ConTotal'] = (float) $value['ERec'] + (float) $value['PremTotal'];
                    $value['UserID'] = $request->UserID;
                    $value['UserDate'] = date('Y-m-d H:i:s');

                    $data = SSSLibrary::updateOrCreate(
                        ["SConID" => $value['SConID']],
                        $value
                    );

                    $id_to_exclude[] = $data->SConID;
                }

                if ($request->type == 'MPF') {
                    $value['total'] = (float) $value['er'] + (float) $value['ee'];

                    $data = SSSMPFLibrary::updateOrCreate(
                        ["uid" => $value['uid']],
                        $value
                    );

                    $id_to_exclude[] = $data->uid;
                }
            }

            if ($request->type == 'SSS') {
                SSSLibrary::whereNotIn('SConID', $id_to_exclude)->delete();
            }

            if ($request->type == 'MPF') {
                SSSMPFLibrary::whereNotIn('uid', $id_to_exclude)->delete();
            }

            DB::commit();
            return response()->json(['message' => 'You have successfully update library for ' . $request->type]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }
}
