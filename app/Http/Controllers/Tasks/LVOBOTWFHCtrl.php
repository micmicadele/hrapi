<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\Libraries\LeaveHistory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class LVOBOTWFHCtrl extends Controller
{

    public function delete(Request $request)
    {
        //check if with finalized dtr

        //check if payroll is posted
        //check all necessary.
        //add history
        //remove from lvmgt and lvhistory
    }


    public function show(Request $request)
    {
        try {

            $data = $this->getDetails($request);

            return response()->json($data);
        } catch (QueryException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function print(string $empid, $date_from, $date_to, $type)
    {
        //
        $params = (object) [
            'empid' => $empid,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'type' => $type,
        ];

        $data = $this->getDetails($params);

        //view
        return $data;
    }


    public function getDetails($data)
    {
        $data =  LeaveHistory::where('empid', $data->empid)
            ->where('LvType', $data->type)
            ->orderBy('dFrom')
            ->get();

        return $data;
    }
}
