<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>EMPLOYEE ATTENDANCE SHEET</title>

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
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#222222; text-align:center; position:absolute; width:284mm; height:10mm; left:0mm; top:0mm; border:solid 0px; background:#A7A7A7; font-size:22px;'>
                <b>EMPLOYEE ATTENDANCE SHEET</b>
            </div>
            <div style='position:absolute; width:24mm; height:10mm; left:0mm; top:0mm; background:#7e7e7e; '>
            </div>

            {{-- left side --}}
            <div style='position:absolute; left:2mm; top:10mm; font-size:18px;'>
                <strong>{{ $head->EmpID }} - {{ $head->Wname }}</strong>
            </div>
            <div style='position:absolute; left:2mm; top:18mm; font-size:14px;'>
                <strong>{{ strtoupper($head->Division) }}</strong>
            </div>
            <div style='position:absolute; left:2mm; top:24mm; font-size:12px'>
                <strong>PERIOD: {{ $head->period }}</strong>
            </div>
            <div style='position:absolute; left:2mm; top:29mm; font-size:12px'>
                <strong>{{ strtoupper($head->PayFreq) }}</strong>
            </div>

            {{-- right side --}}
            <div style='position:absolute; right:2mm; top:12mm; font-size:12px;'>
                <b>DATE HIRED: {{ date('M d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) }}</b>
            </div>
            <div style='position:absolute; right:2mm; top:18mm; font-size:12px;'>
                <strong>{{ $head->YearsInService }}</strong>
            </div>
            <div style='position:absolute; right:2mm; top:24mm; font-size:12px;'>
                <b>TIME ID: {{ $head->TimeID }}</b>
            </div>

            <div style='position:absolute; width:284mm; height:7mm; left:0mm; top:35mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>{{ strtoupper(date('M', strtotime($head->month))) }}</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>LATE</b>
                        </th>
                        <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>UT</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>AWOP</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>SUS</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OB</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OT</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>CODE</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>ND</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>SL</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>VL</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>BL</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>PML</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>MCL</b>
                        </th>
                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>EL</b>
                        </th>

                        <th width="13mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>WFH</b>
                        </th>

                        <th style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>TID</b>
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php

                    echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

        <div style="position: relative; top:26mm;">
            <table cellspacing='0' cellpadding='0' width="100%" style='font-size:15px; position:relative; '>
                @foreach ($body as $row)
                    <tr style="border:1px solid #A7A7A7">
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px;">
                            {{ date('j D', strtotime($row['trdate'])) }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px;">
                            {{ $row['in1'] ? date('h:i A', strtotime($row['in1'])) : '-- : --' }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ $row['out1'] ? date('h:i A', strtotime($row['out1'])) : '-- : --' }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ $row['in2'] ? date('h:i A', strtotime($row['in2'])) : '-- : --' }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ $row['out2'] ? date('h:i A', strtotime($row['out2'])) : '-- : --' }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['late'] }}
                        </td>
                        <td width="14mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['ut'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['absent'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['sus'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['ob'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['ot'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['otcode'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['nd'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['sl'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['vl'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['bl'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['pl'] + (int) $row['ml'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['mcl'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['el'] }}
                        </td>
                        <td width="13mm" align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['wfh'] }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:8px; ">
                            {{ (int) $row['timeid'] }}
                        </td>
                    </tr>
                @endforeach

        </div>

    </page>
</body>

</html>
