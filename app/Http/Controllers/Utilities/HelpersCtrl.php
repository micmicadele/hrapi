<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use DateTime;
use Illuminate\Http\Request;

class HelpersCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getInfoBetweenDate($date1, $date2)
    {
        $d1 = new DateTime($date1);
        $d2 = new DateTime($date2);

        $diff = $d2->diff($d1);

        return $diff;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
