<?php

namespace App\Http\Controllers\Employee;

use App\Services\Common\ExcelImportService;
use App\Services\Common\TransactionHistoryService;
use App\Http\Controllers\Controller;
use App\Models\Employee\RecognitionsAndAwards;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EmployeeAwardsAndRecogCtrl extends Controller
{
    protected $rules = [
        'EmpID' => ['required',],
        'Date' => ['required'],
        'Awards'  => ['required'],
        'remarks' => ['required'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate employee!',
        'Date.required' => 'Please indicate date of recognition/award',
        'Awards.required' => 'Please indicate Award!',
        'remarks.required' => 'Please indicate remarks!',
    ];
    /**
     * Display a listing of the resource.
     */
    public function index($EmpID)
    {
        $data = RecognitionsAndAwards::where('EmpID', '=', $EmpID)
            ->orderBy('Date', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //save
        $history_data = (object) [
            'program_name' => 'PeopleHub',
            'action_type' => 'Employment Record Entry for ID # ' . $request->EmpID,
            'UserID' => $request->UserID,
        ];

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {

            RecognitionsAndAwards::updateOrCreate(
                ['uid' => $request?->uid],
                $request->all() + [
                    'lastupdatedon' => date('Y-m-d H:i:s'),
                ]
            );

            app(TransactionHistoryService::class)->record($history_data);

            DB::commit();

            return response()
                ->json(['message' => "You have successfully saved the employee record!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id, $UserID)
    {
        //
        $record = RecognitionsAndAwards::find($id);

        if (!empty($record)) {

            $record->delete();

            $history_data = (object) [
                'program_name' => 'PeopleHub',
                'action_type' => 'Employment Record Removal for ID # ' . $record?->EmpId . ' and UID # ' . $id,
                'UserID' => $UserID,
            ];

            app(TransactionHistoryService::class)->record($history_data);

            return response()->json(['message' => 'Deleted the record successfully!']);
        }

        return response()->json(['message' => 'Record was not found, failed to remove record!'], 400);
    }

    public function uploadRecords(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
            'UserID' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = app(ExcelImportService::class)->extractRowsFromRequest($request);

        $requiredHeaders = [
            'empid',
            'award',
            'date',
            'remarks',
        ];

        // Check if data is an array and has at least one row
        if (!empty($data_from_excel)) {
            // Assume the first row contains the headers
            if (is_array($data_from_excel[0])) {
                // If the first row is an array
                $headers = array_keys($data_from_excel[0]);
            } elseif (is_object($data_from_excel[0])) {
                // If the first row is an object
                $headers = array_keys(get_object_vars($data_from_excel[0]));
            } else {
                // Handle invalid or empty data
                return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
            }

            // Check if all required headers are present
            $missingHeaders = array_diff($requiredHeaders, $headers);

            if (!empty($missingHeaders)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missingHeaders),
                ], 400);
            }

            $final_arr = [];

            foreach ($data_from_excel as $data) {

                $data_array = (array) [
                    'EmpID' => (is_array($data) && isset($data['empid'])) ? $data['empid'] : (is_object($data) && isset($data->empid) ? $data->empid : null),
                    'Awards' => (is_array($data) && isset($data['award'])) ? $data['award'] : (is_object($data) && isset($data->award) ? $data->award : null),
                    'Date' => (is_array($data) && isset($data['date'])) ? $data['date'] : (is_object($data) && isset($data->date) ? $data->date : null),
                    'remarks' => (is_array($data) && isset($data['remarks'])) ? $data['remarks'] : (is_object($data) && isset($data->remarks) ? $data->remarks : null),
                ];

                $EmpID = $data_array['EmpID'];

                if ($EmpID != null) {
                    if ($request->action == 'save') {
                        RecognitionsAndAwards::create($data_array + [
                            'lastupdated' => $request->UserID,
                            'lastupdatedon' => date('Y-m-d H:i:s'),
                        ]);
                    }

                    $final_arr[] = $data_array;
                }
            }

            return response()->json($final_arr);
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }
}
