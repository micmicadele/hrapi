<?php

namespace App\Http\Controllers\Other;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\PayrollExtraction\TDTRBranch;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CPMC extends Controller
{
    public function extractLogs(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $this->extractExcel($request)->getData();

        $required_headers = [];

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
            $missing_headers = array_diff($required_headers, $headers);

            if (!empty($missing_headers)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missing_headers),
                ], 400);
            }

            // return $data_from_excel;

            $merged = collect($data_from_excel)->groupBy(fn($item) => $item->EMP_NAME . '_' . $item->DATE)
                ->map(function ($group) {
                    $record = [
                        'wname'     => $group[0]->EMP_NAME,
                        'EmpId'     => $group[0]->EmpID,
                        'trdate'    => date('Y-m-d', strtotime(str_replace(['(', ')'], '', explode(' ', $group[0]->DATE)[0]))),
                        'in1'       => null,
                        'out1'      => null
                    ];

                    foreach ($group as $item) {
                        $dateOnly = date('Y-m-d', strtotime($record['trdate']));
                        $timeOnly = date('H:i', strtotime($item->TIME_LOG));
                        $fullDateTime = $dateOnly . ' ' . $timeOnly;

                        if (empty($record['in1'])) {
                            $record['in1'] = $fullDateTime;
                        } elseif (empty($record['out1'])) {
                            // Compare times to determine which should be in1 (earlier) and out1 (later)
                            if (strtotime($fullDateTime) < strtotime($record['in1'])) {
                                $record['out1'] = !empty($record['in1']) ? $record['in1'] : null;
                                $record['in1'] = !empty($fullDateTime) ? $fullDateTime : null;
                            } else {
                                $record['out1'] = !empty($fullDateTime) ? $fullDateTime : null;
                            }
                        }
                    }

                    return $record;
                })->values();

            try {
                DB::beginTransaction();

                $final_array = [];

                // START OF CREATION
                foreach ($merged as $index => $data) {
                    $EmpID =  $data['EmpId'];
                    $trdate = $data['trdate'];
                    $time_log1 = $data['in1'];
                    $time_log2 = $data['out1'];
                    $pay_month_and_year = new \DateTime($trdate);

                    // added some data to throw to ui
                    $data = (array) [
                        "empid" => $EmpID,
                        "in1" => $time_log1,
                        "out1" => $time_log2,
                        "in2" => null,
                        "out2" => null,
                        "in1Loc" => null,
                        "out1Loc" => null,
                        "in2Loc" => null,
                        "out2Loc" => null,
                        "trdate" => $trdate,
                        "late" => 0,
                        "ut" => 0,
                        "otcode" => 0,
                        "ot" => 0,
                        "otInfo" => 0,
                        "nd" => 0,
                        "absent" => 0,
                        "sl" => 0,
                        "slInfo" => 0,
                        "noSL" => 0,
                        "el" => 0,
                        "elInfo" => 0,
                        "noEL" => 0,
                        "vl" => 0,
                        "vlInfo" => 0,
                        "noVL" => 0,
                        "bl" => 0,
                        "blInfo" => 0,
                        "pl" => 0,
                        "ml" =>  0,
                        "sus" => 0,
                        "ob" => 0,
                        "obInfo" => 0,
                        "wfh" => 0,
                        "wfhInfo" => 0,
                        "timeid" => 0,
                        "hol" => 0,
                        "pmonth" => $pay_month_and_year->modify('first day of next month')->format('F'),
                        "pyear" => $pay_month_and_year->modify('first day of next month')->format('Y'),
                        "Remarks" => null,
                        'worksus' => 0,
                        'wsus' => 0,
                        'is_rest_day' => 0,
                        'is_work_sus' => 0,
                        'is_early_dismissal' => 0,
                        'is_business_lunch' => 0,
                        "next_day_out" => 0,
                        'modified' => 0,
                    ];

                    TDTRBranch::updateOrCreate(
                        [
                            'uniqueid' => $EmpID . date('mdy', strtotime($trdate)),
                        ],
                        $data,
                    );

                    array_push($final_array, $data);
                }


                DB::commit();

                return $final_array;
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
            }
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    public function extractEmployees(Request $request)
    {
        set_time_limit(0);

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $data_from_excel = $this->extractExcel($request)->getData();

        $required_headers = [];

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
            $missing_headers = array_diff($required_headers, $headers);

            if (!empty($missing_headers)) {
                // Handle missing headers
                return response()->json([
                    'message' => 'Missing required headers: ' . implode(', ', $missing_headers),
                ], 400);
            }

            // return $data_from_excel;

            try {
                DB::beginTransaction();

                $final_array = [];

                // START OF CREATION
                foreach ($data_from_excel as $index => $data) {
                    $exploded_name = explode(',', $data->name);
                    $lname = trim($exploded_name[0]);
                    $fname_mname = trim($exploded_name[1] ?? '');
                    $name_parts = explode(' ', $fname_mname);
                    $fname = $name_parts[0] ?? '';
                    $mname = $name_parts[1] ?? '';

                    $EmpID =  $data->empid;
                    $wname =  $data->name;
                    $positn =  $data->positn;
                    $dob = date('Y-m-d', strtotime($data->dob));
                    $erem =  $data->erem;
                    $levelid =  $data->levelid;

                    // Check for suffix (Jr., Sr., etc.)
                    $suffix = '';
                    // Check for suffix in the full name first
                    if (preg_match('/\b(jr\.?|sr\.?|iii?|iv|v)\b/i', $fname_mname, $matches)) {
                        $suffix = trim($matches[0]);
                        $fname_mname = trim(preg_replace('/\b(jr\.?|sr\.?|iii?|iv|v)\b/i', '', $fname_mname));
                    }

                    // Split the name parts after removing suffix
                    $name_parts = array_filter(explode(' ', $fname_mname), 'strlen');
                    $fname = '';
                    $mname = '';

                    if (count($name_parts) >= 1) {
                        $fname = $name_parts[0];
                    }

                    // Handle middle name/initial - take the last part as middle name
                    if (count($name_parts) > 1) {
                        $potential_mname = end($name_parts);
                        if (preg_match('/^[A-Z]\.?$/i', $potential_mname)) {
                            // Add period if not present for middle initial
                            $mname = preg_match('/\.$/', $potential_mname) ? $potential_mname : $potential_mname . '.';
                        } else {
                            // If it's not a single letter, treat it as full middle name
                            $mname = $potential_mname;
                        }
                    }

                    // added some data to throw to ui
                    $data = (array) [
                        "EmpID" => $EmpID,
                        "Wname" => $wname,
                        "Lname" => $lname,
                        "Fname" => $fname,
                        "Mname" => $mname,
                        "Suffix" => $suffix,
                        "Positn" => $positn,
                        "DOB" => $dob,
                        "eRem" => $erem,
                        "LevelID" => $levelid,
                    ];

                    $exist_ee = EmployeeInformation::where('EmpID', $EmpID)->exists();

                    if (empty($exist_ee)) {
                        EmployeeInformation::create($data);
                    } else {
                        EmployeeInformation::where('EmpID', $EmpID)->update($data);
                    }

                    array_push($final_array, $data);
                }

                DB::commit();

                return $final_array;
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['message' => 'Error: ' . $e->getMessage()], 400);
            }
        } else {
            // Handle empty or invalid data
            return response()->json(['message' => 'Invalid or empty data from Excel'], 400);
        }
    }

    public function extractExcel(Request $request)
    {
        // Get the uploaded file
        $file = $request->file('file');

        // Load the Excel file
        $spreadsheet = IOFactory::load($file);

        $sheet = $spreadsheet->getActiveSheet();

        $data = $sheet->toArray(null, true, true, true);  // null to include all rows, true for headers as keys

        $headers = array_shift($data);

        // Combine each row with headers
        $associativeData = array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $data);

        return response()->json($associativeData);
    }
}
