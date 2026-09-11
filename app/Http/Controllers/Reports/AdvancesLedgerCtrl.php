<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Employee\EmployeeInformation;
use App\Models\Finance\DMCMBody;
use App\Models\Finance\DMCMHead;
use App\Models\Finance\DMCMLedger;
use App\Models\Libraries\AdjustmentLibrary;
use App\Models\PayrollExtraction\Advances;
use App\Services\Common\LibraryReferenceService;
use App\Services\Reports\FinancialLedgerPrintService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancesLedgerCtrl extends Controller
{
    protected $data_store = [
        'PayCoBrCode',
        'FirstDueDate',
        'memoType',
        'name',
        'empid',
        'sd',
    ];
    //
    public function getAdvances(string $EmpID, $userID)
    {
        $user = EmployeeInformation::select('LevelID')
            ->where('EmpID', '=', $userID)
            ->first();

        $level = ($user?->LevelID ?? 4) <= 2 ? [1, 2, 3, 4, 4.1] : [3, 4, 4.1];

        $adv = Advances::select(
            "tAdvances.*",
            DB::raw("
        COALESCE((SELECT SUM(advdue) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber),0) +
        COALESCE((SELECT SUM(advdue) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber),0) AS Deducted
    "),
            DB::raw("
        (SELECT COUNT(*) FROM tAdvancesHist WHERE tAdvancesHist.AdvId = tAdvances.AdvNumber) +
        (SELECT COUNT(*) FROM tSMAdvanceHist WHERE tSMAdvanceHist.AdvId = tAdvances.AdvNumber) AS no_of_times_deducted
    ")
        )
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tAdvances.empid')
            ->where('tAdvances.empid', '=', $EmpID)
            ->whereIn('tEmployee.LevelID', $level)
            ->orderBy('tAdvances.advdate', 'desc')
            ->get();

        return response()->json($adv, 200);
    }

    public function getAdvancesLibrary()
    {
        return DB::connection("sqlsrv")->table("lbadvances")->selectRaw("advid, UPPER(RTRIM(CONCAT('ADVANCES - ', details))) AS label, CONCAT(CAST(advid AS VARCHAR), ' | ', UPPER(RTRIM(CONCAT('ADVANCES - ', details)))) AS custom_value")
            ->whereNotIn('details', ['EX-DEAL', 'FIDELITY BOND', 'TELEPHONE EXPENSES'])
            ->orderBy('details')
            ->get();
    }

    public function printAdvances($advances_id, $employee_id, $user_id)
    {
        return $this->streamAdvancesPdf($advances_id, $employee_id);
    }

    public function printAdvancesPost(Request $request)
    {
        return $this->streamAdvancesPdf(
            $request->advances_id ?? $request->advance_id ?? $request->AdvNumber,
            $request->employee_id ?? $request->EmpID ?? $request->empid,
        );
    }

    public function save(Request $request)
    {
        $memoType = trim($request->memoType);
        $remarks = trim($request->remarks);
        $encodedby = trim($request->encoder) . '-' . date("m/d/Y");
        $department = trim($request->department);
        $division = trim($request->division);
        $brcode = app(LibraryReferenceService::class)->getBranchByDivisionName($division)?->BrCode;

        $sign1 = $request->sign1 ?? '';
        $sign2 = $request->sign2 ?? '';
        $sign3 = $request->sign3 ?? '';

        $signatories = $sign1 . "^" . $sign2 . "^" . $sign3;

        try {
            DB::connection('tfinance')->beginTransaction();

            $dmcmnum = DMCMHead::max('dmcm_no');
            $dmcmnum = $dmcmnum ? $dmcmnum + 1 : 1;

            DMCMHead::create(
                $request->only($this->data_store) + [
                    'remarks'      => $remarks,
                    'TransDate'    => date("Y-m-d"),
                    'reference'    => "",
                    'department'   => $department,
                    'division'     => $division,
                    'BrCode'       => $brcode,
                    'dmcm_no'      => $dmcmnum,
                    'signatories'  => $signatories,
                    'encodedby'    => $encodedby,
                ]
            );

            $details = (object) [
                'dmcm_no'     => $dmcmnum,
                'empid'       => $request->empid,
                'dvnumber'    => "",
                'jvnum'       => "",
                'signatories' => strtoupper(trim($sign1)) . "^" . strtoupper(trim($sign2)) . "^" . strtoupper(trim($sign3)),
                'encodedby'   => $encodedby,
                'memotype'    => $memoType,
                'brcode'      => $brcode,
                'PayCoBrCode' => $request->PayCoBrCode,
                'name'        => $request->name,
                'firstduedate' => $request->FirstDueDate,
            ];

            $this->createBody('new', $request->body, $details);

            DB::connection('tfinance')->commit();

            return response()->json(['message' => 'Record saved successfully!', 'status' => 200], 200);
        } catch (\Exception $e) {
            DB::connection('tfinance')->rollBack();
            return response()->json(['message' => 'Transaction Error: ' . $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function createBody($type = "new", $dmcmbody, $details)
    {
        if (empty($dmcmbody) || empty($details)) {
            return;
        }

        $dmcm_no      = $details->dmcm_no ?? null;
        $empid        = $details->empid ?? null;
        $brcode       = $details->brcode ?? null;
        $advnum       = $details->AdvNumber ?? 0;
        $memotype     = $details->memotype ?? null;
        $jvnum        = $details->jvnum ?? null;
        $dvnumber     = $details->dvnumber ?? null;
        $PayCoBrcode  = $details->PayCoBrCode;
        $name         = $details->name ?? null;
        $firstduedate = $details->firstduedate ?? null;

        foreach ($dmcmbody as $data) {
            $advid       = trim($data['advid'] ?? '');
            $particulars = trim($data['particulars'] ?? '');
            $monthly_due = floatval($data['monthly_due'] ?? 0);
            $advamount   = floatval($data['advamount'] ?? 0);

            $advdue = $monthly_due ?: $advamount;
            $debit = $memotype == 'Debit' ? $advamount : 0;
            $credit = $memotype == 'Credit' ? $advamount : 0;

            if ($particulars)
                $particular_details = explode(' | ', $particulars);

            if ($type === 'new') {
                Advances::create([
                    'empid'     => $empid,
                    'advid'     => $advid,
                    'advdesc'   => $particular_details[1] ?? '',
                    'refno'     => $dmcm_no,
                    'advdue'    => $advdue,
                    'advamount' => $advamount,
                    'advdate'   => $firstduedate,
                    'advBal'    => $advamount,
                    'done'      => 0,
                ]);

                $max = Advances::max('AdvNumber');
                $advnum = intval($max);
            }

            DMCMHead::where('BrCode', $brcode)
                ->where('dmcm_no', $dmcm_no)
                ->update(['AdvNumber' => $advnum]);

            DMCMBody::create([
                'dmcm_no'     => $dmcm_no,
                'BrCode'      => $brcode,
                'particulars' => $particulars,
                'debit'       => $debit,
                'credit'      => $credit,
                'monthly_due' => $advdue,
            ]);

            DMCMLedger::create([
                'BrCode'         => $brcode,
                'PayCoBrCode'    => $PayCoBrcode,
                'name'           => $name,
                'advance_type'   => $particular_details[1] ?? '',
                'memo_type'      => $memotype,
                'dmcm_no'        => $dmcm_no,
                'AdvNumber'      => $advnum,
                'jvnum'          => $jvnum,
                'dvnumber'       => $dvnumber,
                'TransDate'      => date("Y-m-d"),
                'memo_amount'    => $advamount,
                'memo_bal'       => $advamount,
                'monthly_due'    => 0,
                'ledger_remarks' => 'Beginning Balance',
                'done'           => 0,
            ]);
        }
    }

    private function streamAdvancesPdf($advancesId, $employeeId)
    {
        if (blank($advancesId) || blank($employeeId)) {
            return response()->json(['message' => 'Advances ID and employee ID are required.'], 400);
        }

        $printData = app(FinancialLedgerPrintService::class)->getAdvancesLedgerPrintData($advancesId, $employeeId);

        if (empty($printData)) {
            return response()->json(['message' => 'Invalid Advances ID, no advances data found.'], 400);
        }

        $pdf = Pdf::loadView('Reports.AdvancesLedger.print-advances-ledger', [
            'head' => $printData['head'],
            'body' => $printData['body'],
        ])->setPaper('legal', 'portrait');

        return $pdf->stream($printData['filename']);
    }
}
