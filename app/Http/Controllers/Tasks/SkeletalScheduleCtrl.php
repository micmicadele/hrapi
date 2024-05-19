<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Tasks\Skeletal\SkeletalSchedBody;
use App\Models\Tasks\Skeletal\SkeletalSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SkeletalScheduleCtrl extends Controller
{
    //
    protected $rules = [
        'empid' => ['required'],
        'violationtype' => ['required'],
        'description' => ['required'],
        'vid' => ['required'],
        'vdate' => ['required'],
        'penalty' => ['required'],
        'detail' => ['required'],
        'reason' => ['required'],
    ];

    protected $messages = [
        'empid.required' => 'Please indicate Employee.',
        'violationtype.required' => 'Please indicate Violation Type.',
        'description.required' => 'Please indicate description.',
        'vid.required' => 'Please indicate Violation.',
        'vdate.required' => 'Please indicate offense date.',
        'penalty.required' => 'Please indicate penalty.',
        'detail.required' => 'Please indicate details.',
        'reason.required' => 'Please indicate reason.',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index($year)
    {
        $violations = SkeletalSchedule::orderBy('headuid')
            ->get();

        return response()->json($violations);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            $this->rules(),
            $this->message()
        );

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_duplicate = $this->checkIfDuplicate($request, $request?->headuid);

        if ($is_duplicate) {
            return response()->json(['message' => 'This Skeletal Schedule is already profiled.'], 400);
        }

        try {
            DB::transaction(function () use ($request) {
                $sched = SkeletalSchedule::updateOrCreate(
                    ['headuid' => $request->headuid],
                    $request->all()
                );

                if ($sched) {

                    foreach ($request->body as $ee) {
                        SkeletalSchedBody::create($ee);
                    }
                }
            });

            $history_data = (object) [
                'program_name' => 'HRv2 Skeletal Schedule',
                'action_type' => 'Skeletal Schedule',
                'UserID' => $request?->UserID,
                'employee' => $request->empid,
                'transaction_date' => date('Y-m-d'),
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            return response()->json(['message' => "Skeletal Schedule details has been saved!"]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $manpower = SkeletalSchedule::find($id);

        $body = SkeletalSchedBody::where('Head', $id)
            ->get();

        return response()->json(['head' => $manpower, 'body' => $body]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {

            DB::transaction(function () use ($request, $id) {

                $manpower = SkeletalSchedule::find($id);

                $manpower->update(['cancel' => $request->cancel, 'cancelby' => $request->UserID]);
            });

            return response()->json(['message' => "Skeletal Schedule has been cancelled!"]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function checkIfDuplicate(object $violation, $id)
    {
        $is_existing = SkeletalSchedule::select('UniqueId')
            ->where([
                ['empid', '=', $violation->empid],
                ['violationtype', '=', $violation->violationtype],
                ['vdate', '=', $violation->vdate],
                ['penalty', '=', $violation->penalty],
            ])
            ->where('UniqueId', '!=', $id)
            ->get();

        if (count($is_existing) > 0) {
            return true;
        }

        return false;
    }
}
