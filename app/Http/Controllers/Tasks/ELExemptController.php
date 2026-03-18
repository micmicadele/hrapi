<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Tasks\ELExempt;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ELExemptController extends Controller
{
    //
    private $helper;

    public function __construct()
    {
        $this->helper = new HelpersCtrl();
    }

    public function index()
    {
        $data = ELExempt::where('status', 0)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json($data);
    }

    private $rules = [
        'fromDate' => 'required',
        'toDate' => 'required',
    ];

    private $messages = [
        'fromDate.required' => 'Please indicate the start date for exemption.',
        'toDate.required' => 'Please indicate the end date for exemption.',
    ];

    public function store(Request $request)
    {
        $validation = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validation->fails()) {
            return response()->json(['message' => $validation->errors()->first()], 422);
        }

        if (new DateTime($request->fromDate) > new DateTime($request->toDate)) {
            return response()->json(['message' => 'The start date must be earlier than the end date.'], 422);
        }

        $is_duplicate = $this->checkifDuplicate($request->all(), $request->id);

        if ($is_duplicate) {
            return response()->json(['message' => 'This exemption period already exists.'], 422);
        }

        DB::beginTransaction();

        try {

            ELExempt::updateOrCreate(['id' => $request->id], $request->all());

            $history_data = (object) [
                'program_name' => 'PeopleHub EL Exemption',
                'action_type' => 'Profiling of EL Exempt',
                'UserID' => $request->UserID,
                'employee' => null,
            ];

            $this->helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()->json(['message' => 'Exemption created successfully.'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create exemption: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $data = ELExempt::find($id);

        if (!$data) {
            return response()->json(['message' => 'Exemption not found.'], 404);
        }

        if ($data->status == 1) {
            return response()->json(['message' => 'Exemption is cancelled.'], 400);
        }

        $data->from = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], ['', ''], $data->fromDate)));
        $data->to = date('Y-m-d', strtotime(str_replace([':AM', ':PM'], ['', ''], $data->toDate)));

        return response()->json($data);
    }

    public function cancel($id, $UserID)
    {
        $data = ELExempt::find($id);

        if (!$data) {
            return response()->json(['message' => 'Exemption not found.'], 404);
        }

        if ($data->status == 1) {
            return response()->json(['message' => 'Exemption is already cancelled.'], 400);
        }


        $history_data = (object) [
            'program_name' => 'PeopleHub EL Exemption',
            'action_type' => 'Cancellation of EL Exempt',
            'UserID' => $UserID,
            'employee' => null,
        ];

        $this->helper->saveTransactionHistory($history_data);

        $data->update(['status' => 1]);

        return response()->json(['message' => 'Exemption cancelled successfully.'], 200);
    }

    public function checkifDuplicate($data, $id = null)
    {
        $status = false;
        $query = ELExempt::where('fromDate', $data['fromDate'])
            ->where('toDate', $data['toDate'])
            ->where('divisions', $data['divisions'])
            ->where('status', 0);

        if ($id) {
            $query->where('id', '!=', $id);
        }

        $is_duplicate = $query->first();

        if (!empty($is_duplicate)) {
            $status = true;
        }

        return $status;
    }
}
