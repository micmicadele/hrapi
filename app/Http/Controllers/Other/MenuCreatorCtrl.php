<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Other\Menu;
use Illuminate\Http\Request;

class MenuCreatorCtrl extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    public function show(string $empid)
    {
        // TODO: Remove sleep when in production
        sleep(env('SLEEP_DURATION', 0));

        $array = array();

        $menu = Menu::select('menu_id')->where('emp_id', '=', $empid)->first();

        if (!empty($menu)) {

            $codes = explode(",", $menu->menu_id);

            foreach ($codes as $key => $value) {

                array_push($array, ['code' => $value]);
            }



            return response()->json(['message' => 'Log in Success', 'uac' =>$array]);
        }

        return response()->json(['message' =>
            'We\'re sorry, User has no access.'], 400);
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
