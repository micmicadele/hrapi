<!doctype html>
<?php
function toHoursAndMinutes($totalMinutes, $is_summary)
{
    $hours = floor($totalMinutes / 60);
    $minutes = $totalMinutes % 60;

    if ($is_summary) {
        // show only hour - hr's request, minutes if only minutes-kerbs
        if ($hours > 0) {
            return "$hours" . 'h';
        } elseif ($hours == 0 && $minutes > 0) {
            return "$minutes" . 'm';
        }
    } else {
        if ($hours > 0 && $minutes > 0) {
            return "$hours" . 'h ' . "$minutes" . 'm';
        } elseif ($hours > 0 && $minutes == 0) {
            return "$hours" . 'h';
        } elseif ($hours == 0 && $minutes > 0) {
            return "$minutes" . 'm';
        }
    }
}
?>
<html lang="en">
<meta charset="UTF-8">
<title>FINALIZED DTR - PER EMPLOYEE</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page) " / " attr(data-total-pages);
        }
    </style>
</head>


<body>
    @foreach ($data as $dataset)
        @php
            $head = $dataset['head'];
            $body = $dataset['body'];
            $time_schedules = $dataset['time_schedules'];
            $remarks = $dataset['remarks'];
            $manager = $dataset['manager'];
        @endphp

        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            @php

                $company_logos = (array) [
                    'EGMPC' => 'eg_logo.png',
                    'CREMATORY' => 'ecc_logo.png',
                    'MORTUARY' => 'chapels.png',
                    'VENTURES' => 'batven.png',
                    'KIA' => 'primelegacy.png',
                    'GARDEN PAWS' => 'pawcrem.png',
                ];

                $summ_of_data = (array) [
                    'TOTAL' => (object) ['minday' => 0, 'freq' => 0],
                    'AWOP' => (object) ['minday' => 0, 'freq' => 0],
                    'LT' => (object) ['minday' => 0, 'freq' => 0],
                    'UT' => (object) ['minday' => 0, 'freq' => 0],
                    'VL' => (object) ['minday' => 0, 'freq' => 0],
                    'EL' => (object) ['minday' => 0, 'freq' => 0],
                    'SL' => (object) ['minday' => 0, 'freq' => 0],
                    'PML' => (object) ['minday' => 0, 'freq' => 0],
                    'MCL' => (object) ['minday' => 0, 'freq' => 0],
                    'OB' => (object) ['minday' => 0, 'freq' => 0],
                    'OT1' => (object) ['minday' => 0, 'freq' => 0],
                    'OT2' => (object) ['minday' => 0, 'freq' => 0],
                    'OT3' => (object) ['minday' => 0, 'freq' => 0],
                    'OT4' => (object) ['minday' => 0, 'freq' => 0],
                    'OT5' => (object) ['minday' => 0, 'freq' => 0],
                    'OT6' => (object) ['minday' => 0, 'freq' => 0],
                    'OT7' => (object) ['minday' => 0, 'freq' => 0],
                    'OT8' => (object) ['minday' => 0, 'freq' => 0],
                    'ND' => (object) ['minday' => 0, 'freq' => 0],
                    'SUS' => (object) ['minday' => 0, 'freq' => 0],
                ];

            @endphp
            @php
                // initialize
                date_default_timezone_set('Asia/Hong_Kong');
            @endphp
            <!-- Define header and footer blocks before your content -->
            <header>
                <div
                    style='color:#222222; text-align:left; position:absolute; width:191mm; height:7mm; left:14mm; top:0mm; border:solid 0px; background:lightgray; font-size:17px;'>
                    <b>&nbsp; FINALIZED DATA - PER EMPLOYEE</b>
                </div>
                <div style='position:absolute; width:14mm; height:7mm; left:0mm; top:0mm; background:#A7A7A7; '>
                </div>

                {{-- left side --}}
                <div style='position:absolute; left:2mm; top:7mm; font-size:18px;'>
                    <img style="margin: 2px;"
                        src={{ isset($company_logos[$head->Company]) ? $company_logos[$head->Company] : 'eg_logo.png' }}
                        height="50" />
                </div>


                {{-- right side --}}
                <div style='position:absolute; right:2mm; top:12mm; font-size:12px;'>
                    <strong>{{ strtoupper($head->Division) }}</strong>
                </div>

                <div style='position:absolute; width:205mm; height:7mm; left:0mm; top:20mm;'>
                    <table cellspacing='0' cellpadding='0' style='font-size:11px;' width="100%">
                        <tr>
                            <td width="13mm">ID</td>
                            <td width="2mm">:</td>
                            <td width="85mm" style="font-weight:bold">{{ $head->EmpID }}</td>
                            <td width="70mm">&nbsp;</td>
                            <td width="13mm">From</td>
                            <td width="2mm">:</td>
                            <td width="15mm" style="font-weight:bold">{{ $head->start_period }}</td>
                        </tr>
                        <tr>
                            <td width="13mm">Name</td>
                            <td width="2mm">:</td>
                            <td width="85mm" style="font-weight:bold">{{ $head->Wname }}</td>
                            <td width="70mm">&nbsp;</td>
                            <td width="13mm">To</td>
                            <td width="2mm">:</td>
                            <td width="15mm" style="font-weight:bold">{{ $head->end_period }}</td>

                        </tr>
                    </table>
                </div>

                <div style='position:absolute; width:205mm; height:7mm; left:0mm; top:32mm;'>
                    <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;'
                        width="100%">
                        <tr>
                            <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>DAY</b>
                            </th>
                            <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>IN</b>
                            </th>
                            <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OUT</b>
                            </th>
                            <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>IN</b>
                            </th>
                            <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OUT</b>
                            </th>
                            <th width="10mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>LT</b>
                            </th>
                            <th width="10mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>UT</b>
                            </th>
                            <th width="10mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OT</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OTC</b>
                            </th>
                            <th width="10mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>ND</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OB</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>AB</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>SUS</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>SL</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>VL</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>EL</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>BL</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>PML</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>MCL</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>WFH</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>TID</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>RD</b>
                            </th>
                            <th width="5mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>HOL</b>
                            </th>
                        </tr>

                        @foreach ($body as $row)
                            @php
                                //awop
                                $summ_of_data['AWOP']->minday += (float) $row['absent'];
                                $summ_of_data['AWOP']->freq += (float) $row['absent'] >= 0.5 ? 1 : 0;
                                //LT
                                $summ_of_data['LT']->minday += (float) $row['late'];
                                $summ_of_data['LT']->freq += (float) $row['late'] >= 0.5 ? 1 : 0;
                                //UT
                                $summ_of_data['UT']->minday += (float) $row['ut'];
                                $summ_of_data['UT']->freq += (float) $row['ut'] >= 0.5 ? 1 : 0;
                                //VL
                                $summ_of_data['VL']->minday += (float) $row['vl'];
                                $summ_of_data['VL']->freq += (float) $row['vl'] >= 0.5 ? 1 : 0;
                                //EL
                                $summ_of_data['EL']->minday += (float) $row['el'];
                                $summ_of_data['EL']->freq += (float) $row['el'] >= 0.5 ? 1 : 0;
                                //SL
                                $summ_of_data['SL']->minday += (float) $row['sl'];
                                $summ_of_data['SL']->freq += (float) $row['sl'] >= 0.5 ? 1 : 0;
                                //MCL
                                $summ_of_data['MCL']->minday += (float) $row['mcl'];
                                $summ_of_data['MCL']->freq += (float) $row['mcl'] >= 0.5 ? 1 : 0;
                                //pml
                                $summ_of_data['PML']->minday += (float) (float) $row['pl'] + (float) $row['ml'];
                                $summ_of_data['PML']->freq +=
                                    (float) (float) $row['pl'] + (float) $row['ml'] >= 0.5 ? 1 : 0;
                                //OB
                                $summ_of_data['OB']->minday += (float) $row['ob'];
                                $summ_of_data['OB']->freq += (float) $row['ob'] >= 0.5 ? 1 : 0;
                                //OT1
                                $summ_of_data['OT1']->minday += (int) $row['otcode'] == 1 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT1']->freq += (int) $row['otcode'] == 1 ? 1 : 0;
                                //OT2
                                $summ_of_data['OT2']->minday += (int) $row['otcode'] == 2 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT2']->freq += (int) $row['otcode'] == 2 ? 1 : 0;
                                //OT3
                                $summ_of_data['OT3']->minday += (int) $row['otcode'] == 3 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT3']->freq += (int) $row['otcode'] == 3 ? 1 : 0;
                                //OT4
                                $summ_of_data['OT4']->minday += (int) $row['otcode'] == 4 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT4']->freq += (int) $row['otcode'] == 4 ? 1 : 0;
                                //OT5
                                $summ_of_data['OT5']->minday += (int) $row['otcode'] == 5 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT5']->freq += (int) $row['otcode'] == 5 ? 1 : 0;
                                //OT6
                                $summ_of_data['OT6']->minday += (int) $row['otcode'] == 6 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT6']->freq += (int) $row['otcode'] == 6 ? 1 : 0;
                                //OT7
                                $summ_of_data['OT7']->minday += (int) $row['otcode'] == 7 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT7']->freq += (int) $row['otcode'] == 7 ? 1 : 0;
                                //OT8
                                $summ_of_data['OT8']->minday += (int) $row['otcode'] == 8 ? (int) $row['ot'] : 0;
                                $summ_of_data['OT8']->freq += (int) $row['otcode'] == 8 ? 1 : 0;
                                //SUS
                                $summ_of_data['SUS']->minday += (int) $row['sus'];
                                $summ_of_data['SUS']->freq += (float) $row['sus'] >= 0.5 ? 1 : 0;

                                $to_add =
                                    ($row['in1'] && (float) $row['ob'] == 0 ? 1 : 0) +
                                    ((float) $row['wfh']) -
                                    (float) $row['ob'];
                                $summ_of_data['TOTAL']->minday += $to_add;
                            @endphp

                            <tr style="border:1px solid #A7A7A7; font-weight:bolder">
                                <td width="13mm" align="left"
                                    style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7">
                                    {{ date('m/d-D', strtotime($row['trdate'])) }}
                                </td>
                                <td width="13mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7">
                                    {{ $row['in1'] ? date('h:i A', strtotime($row['in1'])) : '-- : --' }}
                                </td>
                                <td width="13mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ $row['out1'] ? date('h:i A', strtotime($row['out1'])) : '-- : --' }}
                                </td>
                                <td width="13mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ $row['in2'] ? date('h:i A', strtotime($row['in2'])) : '-- : --' }}
                                </td>
                                <td width="13mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ $row['out2'] ? date('h:i A', strtotime($row['out2'])) : '-- : --' }}
                                </td>
                                <td width="10mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7">
                                    {{ (int) $row['late'] >= 0.5 ? (int) $row['late'] : '-' }}
                                </td>
                                <td width="10mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (int) $row['ut'] >= 0.5 ? (int) $row['ut'] : '-' }}
                                </td>
                                <td width="10mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (int) $row['ot'] >= 0.5 ? (int) $row['ot'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (int) $row['otcode'] >= 0.5 ? (int) $row['otcode'] : '-' }}
                                </td>
                                <td width="10mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (int) $row['nd'] >= 0.5 ? (int) $row['nd'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['ob'] >= 0.5 ? (float) $row['ob'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7;">
                                    {{ (float) $row['absent'] >= 0.5 ? (float) $row['absent'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['sus'] >= 0.5 ? (float) $row['sus'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['sl'] >= 0.5 ? (float) $row['sl'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['vl'] >= 0.5 ? (float) $row['vl'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['el'] >= 0.5 ? (float) $row['el'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['bl'] >= 0.5 ? (float) $row['bl'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['pl'] + (float) $row['ml'] >= 0.5 ? (float) $row['pl'] + (float) $row['ml'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['mcl'] >= 0.5 ? (float) $row['mcl'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (float) $row['wfh'] >= 0.5 ? (float) $row['wfh'] : '-' }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    {{ (int) $row['timeid'] }}
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    @if ((int) $row['is_rd'] >= 0.5)
                                        <img src='check.png' width=10 />
                                    @else
                                        -
                                    @endif
                                </td>
                                <td width="5mm" align="center"
                                    style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                    @if ((int) $row['hol'] >= 0.5)
                                        <img src='check.png' width=10 />
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>

            </header>

            <div id="table-container" style="position: relative; top:175mm; bottom:0mm; width:205mm; ">
                <table>
                    <tr>
                        <!-- Summary on the left side, spanning two rows -->
                        <td rowspan="2" style="width: 50%; vertical-align: top;">
                            <div style="border: 1px solid #000; padding: 1mm; width: 100mm;">
                                <div style="background-color: #FFF; padding: 1mm; border-bottom: 1px solid #000;">
                                    <b>SUMMARY</b>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size:9px">
                                    <thead style="font-weight:bold">
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">No. of Days :
                                                {{ $summ_of_data['TOTAL']->minday }}
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">Mins/Days</th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">Freq</th>
                                        </tr>
                                    </thead>
                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">AWOP</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['AWOP']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['AWOP']->freq }}
                                        </th>
                                    </tr>
                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Late</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['LT']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['LT']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Undertime</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['UT']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['UT']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Vacation Leave</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['VL']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['VL']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Emergency Leave</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['EL']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['EL']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Sick Leave</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['SL']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['SL']->freq }}
                                        </th>
                                    </tr>
                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Magna Carta Leave</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['MCL']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['MCL']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Paternity/Maternity
                                            Leave</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['PML']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['PML']->freq }}
                                        </th>
                                    </tr>

                                    <tr>
                                        <th style="width: 55mm; text-align: left; padding: 1mm;">Official Business</th>
                                        <th style="width: 25MM; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['OB']->minday }}
                                        </th>
                                        <th style="width: 20mm; text-align: left; padding: 1mm;">
                                            {{ $summ_of_data['OB']->freq }}
                                        </th>
                                    </tr>
                                    @if ($summ_of_data['OT1']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Regular OT</th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT1']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT1']->freq }}
                                            </th>
                                        </tr>
                                    @endif
                                    @if ($summ_of_data['OT2']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Restday OT</th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT2']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT2']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT3']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Holiday OT</th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT3']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT3']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT4']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">RD/Legal Holiday
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT4']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT4']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT5']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">RD/SNWH</th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT5']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT5']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT6']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Non-Working
                                                Holiday
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT6']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT6']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT7']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Legal Holiday/SNWH
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT7']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT7']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['OT8']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">RD/LH/SNWH</th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT8']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['OT8']->freq }}
                                            </th>
                                        </tr>
                                    @endif

                                    @if ($summ_of_data['ND']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Night Differential
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['ND']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['ND']->freq }}
                                            </th>
                                        </tr>
                                    @endif
                                    @if ($summ_of_data['SUS']->minday > 0)
                                        <tr>
                                            <th style="width: 55mm; text-align: left; padding: 1mm;">Suspension
                                            </th>
                                            <th style="width: 25MM; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['SUS']->minday }}
                                            </th>
                                            <th style="width: 20mm; text-align: left; padding: 1mm;">
                                                {{ $summ_of_data['SUS']->freq }}
                                            </th>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </td>

                        <!-- Schedule on the right side -->
                        <td style="width: 50%; vertical-align: top;">
                            <div style="border: 1px solid #000; padding: 1mm; width: 100mm;">
                                <div style="background-color: #FFF; padding: 1mm; border-bottom: 1px solid #000;">
                                    <b>SCHEDULE</b>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size:9px">
                                    <thead style="font-weight:bold">
                                        <tr>
                                            <th style="width: 10mm; text-align: center; padding: 1mm;">ID</th>
                                            <th style="width: 90mm; text-align: left; padding: 1mm;">Description</th>
                                        </tr>
                                    </thead>
                                    @foreach ($time_schedules as $row)
                                        <tr>
                                            <th style="width: 10mm; text-align: center; padding: 1mm;">
                                                {{ $row->timeid }}
                                            </th>
                                            <th style="width: 90mm; text-align: left; padding: 1mm;">
                                                {{ trim($row->descript) }}
                                            </th>
                                        </tr>
                                    @endforeach

                                    @if (count($time_schedules) == 0)
                                        <tr>
                                            <th colspan="2"
                                                style="width: 100mm; text-align: center; padding: 1mm;">
                                                No Schedule
                                            </th>

                                        </tr>
                                    @endif

                                </table>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <!-- Remarks on the right side below Schedule -->
                        <td style="width: 50%; vertical-align: top;">
                            <div style="border: 1px solid #000; padding: 1mm; width: 100mm;">
                                <div style="background-color: #FFF; padding: 1mm; border-bottom: 1px solid #000;">
                                    <b>REMARKS</b>
                                </div>
                                <table style="width: 100%; border-collapse: collapse; font-size:9px">
                                    <thead style="font-weight:bold">
                                        <tr>
                                            <th style="width: 15mm; text-align: left; padding: 1mm;">Date</th>
                                            <th style="width: 85mm; text-align: left; padding: 1mm;">Description</th>
                                        </tr>
                                    </thead>
                                    @foreach ($remarks as $row)
                                        @if (trim($row->remarks) != '' || !is_null($row->remarks))
                                            <tr>
                                                <th style="width: 10mm; text-align: left; padding: 1mm;">
                                                    {{ date('Y-m-d', strtotime($row->trdate)) }}
                                                </th>
                                                <th style="width: 90mm; text-align: left; padding: 1mm;">
                                                    {{ trim($row->remarks) }}
                                                </th>
                                            </tr>
                                        @endif
                                    @endforeach

                                    @if (count($remarks) == 0)
                                        <tr>
                                            <th colspan="2"
                                                style="width: 100mm; text-align: center; padding: 1mm;">
                                                No Remarks
                                            </th>

                                        </tr>
                                    @endif

                                </table>
                            </div>
                        </td>
                    </tr>
                    @if ($head->LevelID <= 2)
                        <tr>
                            <td style="width: 50%; vertical-align: top;">
                                &nbsp;
                            </td>
                            <!-- Remarks on the right side below Schedule -->
                            <td style="width: 50%; vertical-align: top;">
                                <div style="border: 1px solid #000; padding: 1mm; width: 100mm;">
                                    <div style="background-color: #FFF; padding: 1mm; border-bottom: 1px solid #000;">
                                        <b>Summary of Hours Rendered</b>
                                    </div>
                                    <table style="width: 100%; border-collapse: collapse; font-size:9px">
                                        <thead style="font-weight:bold">
                                            <tr>
                                                <th style="width: 65mm; text-align: left; padding: 1mm;">Type</th>
                                                <th style="width: 25mm; text-align: center; padding: 1mm;">Hours</th>
                                            </tr>
                                        </thead>
                                        <tr>
                                            <th style="width: 65mm; text-align: left; padding: 1mm;">
                                                Rendered Hours
                                            </th>
                                            <th style="width: 25mm; text-align: right; padding: 1mm;">
                                                {{ empty($manager) || $manager['total_rendered_hours'] == 0 ? '-' : toHoursAndMinutes($manager['total_rendered_hours'], 0) }}
                                            </th>
                                        </tr>

                                        <tr>
                                            <th style="width: 65mm; text-align: left; padding: 1mm;">
                                                Required Hours
                                            </th>
                                            <th style="width: 25mm; text-align: right; padding: 1mm;">
                                                {{ empty($manager) || $manager['required_rendered_hours'] == 0 ? '-' : toHoursAndMinutes($manager['required_rendered_hours'], 0) }}
                                            </th>
                                        </tr>

                                        <tr>
                                            <th style="width: 65mm; text-align: left; padding: 1mm;">
                                                Lost Hours
                                            </th>
                                            <th style="width: 25mm; text-align: right; padding: 1mm;">
                                                {{ empty($manager) || $manager['lost_hours'] == 0 ? '-' : toHoursAndMinutes($manager['lost_hours'], 0) }}
                                            </th>
                                        </tr>

                                        <tr>
                                            <th style="width: 65mm; text-align: left; padding: 1mm;">
                                                Excess Hours
                                            </th>
                                            <th style="width: 25mm; text-align: right; padding: 1mm;">
                                                {{ empty($manager) || $manager['excess_hours'] == 0 ? '-' : toHoursAndMinutes($manager['excess_hours'], 0) }}
                                            </th>
                                        </tr>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @endif
                </table>


            </div>


            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        echo date('j-F Y h:i a'); ?> |
                                PeopleHub
                                |
                                Finalized DTR</b></td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                                data-total-pages={{ 1 }}></strong>
                        </td>
                    </tr>
                </table>
            </footer>


        </page>

        {{-- if not last row then page break --}}
        @if (!$loop->last)
            <div style="page-break-after: always;"></div>
        @endif
    @endforeach
</body>

</html>
