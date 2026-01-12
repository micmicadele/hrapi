<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Utilities\HelpersCtrl;
use App\Models\Libraries\ExecutivePositions;
use App\Models\Tasks\TrainingAndEval;
use App\Models\Tasks\TrainingBond;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TrainingBondCtrl extends Controller
{
    protected $rules = [
        'EmpID' => ['required'],
        'SemDateFrom' => ['required'],
        'SemDateTo' => ['required'],
        'SemTitle'  => ['required'],
        'StartBond'  => ['required'],
        'EndBond' => ['required'],
    ];

    protected $messages = [
        'EmpID.required' => 'Please indicate employee!',
        'SemDateFrom' => 'Please indicate Seminar start date',
        'SemDateTo' => 'Please indicate Seminar end date',
        'SemTitle' => 'Please indicate seminar title!',
        'StartBond' => 'Please indicate start of bond duration!',
        'EndBond' => 'Please indicate end of bond duration!',
    ];

    public function getAll($year)
    {
        $data = TrainingBond::select(
            DB::raw('RTRIM(tEmployee.Wname) as wname'),
            'tSemAttend.*'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSemAttend.EmpID')
            ->whereYear('tSemAttend.SemDateFrom', $year)
            ->where('tSemAttend.EmpID', '<', 4000)
            ->where('tSemAttend.deleted', '=', 0)
            ->orderBy('tSemAttend.uid', 'desc')
            ->get();

        return response()->json($data);
    }

    public function index($year, $EmpID)
    {
        $data = TrainingBond::select(
            DB::raw('RTRIM(tEmployee.Wname) as wname'),
            'tSemAttend.*'
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSemAttend.EmpID')
            ->whereYear('tSemAttend.SemDateFrom', $year)
            ->where('tSemAttend.EmpID', '<', 4000)
            ->where('tSemAttend.EmpID', '=', $EmpID)
            ->where('tSemAttend.deleted', '=', 0)
            ->orderBy('tSemAttend.uid', 'desc')
            ->get();

        return response()->json($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function getMaxID()
    {
        $last_num = TrainingBond::max(DB::raw('COALESCE(CAST(uid as int),0)'));

        return $last_num + 1;
    }

    public function store(Request $request)
    {
        date_default_timezone_set('Asia/Hong_Kong');

        $validator = Validator::make($request->all(), $this->rules, $this->messages);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        $is_not_valid = $this->checkDataIfValid($request, $request?->uid);

        if ($is_not_valid) {
            return response()->json(['message' => 'Duplicate entries has been detected, Please double check and try again!'], 400);
        }

        if (is_null($request?->uid)) {
            $request['uid'] = $this->getMaxID();
        }
        //
        try {
            $bond = TrainingBond::updateOrCreate(
                [
                    'uid' => $request?->uid,
                ],
                $request->all() +
                    [
                        'lastupdated' => $request->UserID,
                        'lastupdatedon' => date('Y-m-d H:i'),
                    ]

            );

            $history_data = (object) [
                'program_name' => 'Training Bond',
                'action_type' => ($bond->wasRecentlyCreated ? 'Creation' : 'Editing') . ' of Bond for Employee # ' . $request->EmpID . 'with bond id ' . $bond->uid,
                'UserID' => $request->UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()
                ->json(['message' => "Training bond has been removed!"]);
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $bond = TrainingBond::find($id);

            if (empty($bond)) {
                return response()->json(['message' => 'Training Bond does not exist.']);
            }

            return response()
                ->json($bond);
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
        try {
            $bond = TrainingBond::find($id);

            if ($bond) {
                $bond->update(['deleted' => 1]);
            } else {
                return response()->json(['message' => 'Action was cancelled, Bond does not exist anymore.']);
            }

            $history_data = (object) [
                'program_name' => 'Training Bond',
                'action_type' => 'Delete Bond of Employee # ' . $bond->EmpID . 'with bond id ' . $id,
                'UserID' => $UserID,
            ];

            $helper = new HelpersCtrl();

            $helper->saveTransactionHistory($history_data);

            DB::commit();
            return response()
                ->json(['message' => "Training bond has been removed!"]);
        } catch (QueryException $e) {
            // Something went wrong with the query
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function checkDataIfValid($data, $id)
    {
        $data = TrainingBond::select('EmpID')
            ->whereDate('SemDateFrom', $data->SemDateFrom)
            ->whereDate('SemDateTo', $data->SemDateTo)
            ->where('StartBond', $data->StartBond)
            ->where('EndBond', $data->EndBond)
            ->where('SemTitle', '=', $data->SemTitle)
            ->where('Amount', '=', $data->Amount)
            ->where('deleted', '=', 0)
            ->where('EmpID', '=', $data->EmpID)
            ->where('uid', '!=', $id)
            ->first();

        if (!empty($data)) {
            return true;
        }

        return false;
    }

    public function printNotice($uid)
    {
        $details = TrainingBond::select(
            DB::raw("CONCAT(RTRIM(Fname), ' ',LEFT(Mname,1), '. ',RTRIM(Lname)) as WholeName"),
            DB::raw('RTRIM(CAST(tEmployee.HAddr as varchar(max))) as HomeAddress'),
            DB::raw('RTRIM(tEmployee.Positn) as Position'),
            DB::raw('RTRIM(tEmployee.Division) as Division'),
            'tSemAttend.*',
            DB::raw('convert(varchar, CAST(tSemAttend.StartBond as date), 23) as BondStart'),
            DB::raw('convert(varchar, CAST(tSemAttend.EndBond as date), 23) as BondEnd'),
            DB::raw('RTRIM(lbBranch.Company) as Company'),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSemAttend.EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tSemAttend.uid', $uid)
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'Training bond does not exist, please double check and try again!'], 400);
        }

        $details->signatory = $this->getCompanyApprover($details->Company);

        $pdf = Pdf::loadView('TrainingBond.print_training_bond_notice', ['details' => $details])->setPaper('legal', 'portrait');
        return $pdf->stream("TRAINING_BOND_NOTICE_" . $details->EmpID . ".pdf");
    }

    public function printContract($uid)
    {
        $details = TrainingBond::select(
            DB::raw("CONCAT(RTRIM(Fname), ' ',LEFT(Mname,1), '. ',RTRIM(Lname)) as WholeName"),
            DB::raw('RTRIM(CAST(tEmployee.HAddr as varchar(max))) as HomeAddress'),
            'tSemAttend.*',
            DB::raw('convert(varchar, CAST(tSemAttend.StartBond as date), 23) as BondStart'),
            DB::raw('convert(varchar, CAST(tSemAttend.EndBond as date), 23) as BondEnd'),
            DB::raw('RTRIM(lbBranch.Company) as Company'),
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tSemAttend.EmpID')
            ->leftJoin('lbBranch', 'lbBranch.BrLoc', '=', 'tEmployee.Division')
            ->where('tSemAttend.uid', $uid)
            ->first();

        if (empty($details)) {
            return response()->json(['message' => 'Training bond does not exist, please double check and try again!'], 400);
        }

        $details->signatory = $this->getCompanyApprover($details->Company);

        $pdf = Pdf::loadView('TrainingBond.print_training_bond_contract', ['details' => $details])->setPaper('legal', 'portrait');
        return $pdf->stream("TRAINING_BOND_CONTRACT_" . $details->EmpID . ".pdf");
    }

    public function getCompanyApprover($company)
    {
        $approver = ExecutivePositions::where('company', trim($company))
            ->orderBy('EmpID', 'asc')
            ->first();

        return (array) ['Positn' => $approver?->position ? $approver->position : 'PRESIDENT & COO', 'Wname' => $approver?->name ? $approver->name : 'NUMERIANO B. RODRIN'];
    }
}
