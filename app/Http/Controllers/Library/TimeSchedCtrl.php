<?php

namespace App\Http\Controllers\Library;

use App\Http\Controllers\Controller;
use App\Models\Libraries\TimeSchedLibrary;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TimeSchedCtrl extends Controller
{

    public function index()
    {
        $data = TimeSchedLibrary::where('time_status', '=', 0)
            ->orderBy('timeid', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //Validate Form Data before trying to save

        try {
            $timeid = TimeSchedLibrary::max('timeid');
            $request['timeid'] = (int) $timeid + 1;

            $request['NextDayLogOut'] =  $request['NextDayLogOut'] == true ? 1 : 0;
            $request['isFlexi'] =  $request['isFlexi'] == true ? 1 : 0;

            $dayMapping = [
                1 => ['', 'Monday'],
                2 => ['tue', 'Tuesday'],
                3 => ['wed', 'Wednesday'],
                4 => ['thu', 'Thursday'],
                5 => ['fri', 'Friday'],
                6 => ['sat', 'Saturday'],
                7 => ['sun', 'Sunday'],
            ];

            $uniqueTimes = [];
            $restDays = [];
            $isNextDay = $request['NextDayLogOut'] > 0;
            $isFlexi = $request['isFlexi'] > 0;

            foreach ($dayMapping as [$suffix, $dayName]) {

                $in1  = $request->{'timein' . $suffix . '1'} ?? null;
                $out1 = $request->{'timeout' . $suffix . '1'} ?? null;
                $in2  = $request->{'timein' . $suffix . '2'} ?? null;
                $out2 = $request->{'timeout' . $suffix . '2'} ?? null;

                // Rest day detection
                if (empty($in1) && empty($out1) && empty($in2) && empty($out2)) {
                    $restDays[] = $dayName;
                    continue;
                }

                $segment = '';

                // Format first shift
                if ($in1 && $out1) {
                    $segment .= date('g:i A', strtotime($in1)) .
                        ' - ' .
                        date('g:i A', strtotime($out1));
                }

                // Format second shift (lunch break style)
                if ($in2 && $out2) {
                    $segment .= ' / ' .
                        date('g:i A', strtotime($in2)) .
                        ' - ' .
                        date('g:i A', strtotime($out2));
                }

                if (!in_array($segment, $uniqueTimes)) {
                    $uniqueTimes[] = $segment;
                }
            }

            $description = implode(', ', $uniqueTimes);

            if (!empty($restDays)) {
                $description .= ' RD: ' . implode(', ', $restDays);
            }

            if ($isNextDay) {
                $description .= ' (Next Day Out)';
            }

            if ($isFlexi) {
                $description .= ' (Flexi Schedule)';
            }

            $request['descript'] = $description;

            TimeSchedLibrary::create($request->all());

            DB::commit();
            return response()->json(['message' => 'You have successfully created a new time schedule!']);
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
        try {
            $data = TimeSchedLibrary::find($id);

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

        try {
            $time_schedule = TimeSchedLibrary::find($id);

            $time_schedule->update($request->all());

            DB::commit();
            return response()
                ->json(['message' => "You have successfully updated the time schedule!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function changeStatus($id)
    {
        try {
            $data = TimeSchedLibrary::find($id);

            if (!empty($data)) {
                $status = ($data->time_status == 0) ? 1 : 0;

                $data->update(['time_status' => $status]);

                return response()->json(['message' => 'Status has been changed!']);
            }

            return response()->json(['message' => 'Time ID does not exist, please try again!'], 400);
        } catch (QueryException $ex) {
            return response()->json(['message' => $ex->getMessage()], 400);
            // Note any method of class PDOException can be called on $ex.
        }
    }

    public function timeScheduleDescriptionFormatter()
    {
        $schedules = TimeSchedLibrary::get();

        foreach ($schedules as $sched) {

            $dayMapping = [
                1 => ['', 'Monday'],
                2 => ['tue', 'Tuesday'],
                3 => ['wed', 'Wednesday'],
                4 => ['thu', 'Thursday'],
                5 => ['fri', 'Friday'],
                6 => ['sat', 'Saturday'],
                7 => ['sun', 'Sunday'],
            ];

            $uniqueTimes = [];
            $restDays = [];
            $isNextDay = $sched->NextDayLogOut > 0;
            $isFlexi = $sched->isFlexi > 0;

            $in_main = null;
            $out_main = null;

            foreach ($dayMapping as [$suffix, $dayName]) {

                $in1  = $sched->{'timein' . $suffix . '1'} ?? null;
                $out1 = $sched->{'timeout' . $suffix . '1'} ?? null;
                $in2  = $sched->{'timein' . $suffix . '2'} ?? null;
                $out2 = $sched->{'timeout' . $suffix . '2'} ?? null;

                // Rest day detection
                if (empty($in1) && empty($out1) && empty($in2) && empty($out2)) {
                    $restDays[] = $dayName;
                    continue;
                }

                if (!$in_main && !$out_main) {
                    $in_main = date('H:i', strtotime($in1));
                    $out_main = date('H:i', strtotime($out2 ?? $out1));
                }

                $segment = '';

                // Format first shift
                if ($in1 && $out1) {
                    $segment .= date('g:i A', strtotime($in1)) .
                        ' - ' .
                        date('g:i A', strtotime($out1));
                }

                // Format second shift (lunch break style)
                if ($in2 && $out2) {
                    $segment .= ' / ' .
                        date('g:i A', strtotime($in2)) .
                        ' - ' .
                        date('g:i A', strtotime($out2));
                }

                if (!in_array($segment, $uniqueTimes)) {
                    $uniqueTimes[] = $segment;
                }
            }

            if ($in_main && $out_main) {
                $isNextDay = strtotime($out_main) < strtotime($in_main) ? 1 : 0;
            }

            $description = implode(', ', $uniqueTimes);

            if (!empty($restDays)) {
                $description .= ' RD: ' . implode(', ', $restDays);
            }

            if ($isNextDay) {
                $description .= ' (Next Day Out)';
            }

            if ($isFlexi) {
                $description .= ' (Flexi Schedule)';
            }

            TimeSchedLibrary::where('timeid', $sched->timeid)
                ->update(['NextDayLogOut' => $isNextDay]);
        }

        return response()->json(['message' => 'Ok na']);
    }
}
