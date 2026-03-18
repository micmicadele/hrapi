<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TIME ADJUSTMENT REQUEST FORM</title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        header {
            position: fixed;
            top: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

@php

    $company_logos = (array) [
        'EGMPC' => 'eg_logo.png',
        'CREMATORY' => 'ecc_logo.png',
        'MORTUARY' => 'chapels.png',
        'VENTURES' => 'batven.png',
        'KIA' => 'primelegacy.png',
        'GARDEN PAWS' => 'pawcrem.png',
    ];

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#222222; text-align:left; position:absolute; width:191mm; height:7mm; left:14mm; top:0mm; border:solid 0px; background:lightgray; font-size:17px;'>
                <b>&nbsp; TIME ADJUSTMENT FORM</b>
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
            <div style='position:absolute; right:2mm; top:10mm; '>
                <strong style="font-size:12px;">{{ strtoupper($head->BrLoc) }}</strong><br />
                <p style="font-size:8px;">{{ $head->BrAddress }}</p>
            </div>

            <div style='position:absolute; width:205mm; height:7mm; left:0mm; top:25mm;'>
                <table cellspacing='0' cellpadding='0' style='font-size:10px;' width="100%">
                    <tr>
                        <td width="20mm">NAME</td>
                        <td width="2mm">:</td>
                        <td width="50mm" style="font-weight:bold">{{ trim($head->Wname) }}</td>
                        <td width="45mm">&nbsp;</td>
                        <td width="30mm">Adjustment No</td>
                        <td width="2mm">:</td>
                        <td width="51mm" style="font-weight:bold">
                            {{ str_pad(intval($data->adjno), 7, '0', STR_PAD_LEFT) }}</td>
                    </tr>
                    <tr>
                        <td width="20mm">DEPARTMENT</td>
                        <td width="2mm">:</td>
                        <td width="50mm" style="font-weight:bold">{{ trim($head->Department) }}</td>
                        <td width="45mm">&nbsp;</td>
                        <td width="30mm">Frequency No</td>
                        <td width="2mm">:</td>
                        <td width="51mm" style="font-weight:bold">{{ str_pad(intval($freq), 4, '0', STR_PAD_LEFT) }}
                        </td>
                    </tr>
                    <tr>
                        <td width="20mm">POSITION</td>
                        <td width="2mm">:</td>
                        <td width="50mm" style="font-weight:bold">{{ trim($head->Positn) }}</td>
                        <td width="45mm">&nbsp;</td>
                        <td width="30mm">Request Date</td>
                        <td width="2mm">:</td>
                        <td width="51mm" style="font-weight:bold">
                            {{ date('M d, Y H:i A', strtotime(str_replace([':AM', ':PM'], '', $data->requestdate))) }}
                        </td>

                    </tr>
                </table>
            </div>

        </header>

        <div id="table-container" style="position: relative; top:45mm; bottom:0mm; width:200mm;">
            <div
                style="width: 70mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>LOG DETAILS</label>
            </div>
            <table width="100%" style="border: 1px solid black;">
                <tr>
                    <td width='40mm' height='15' style="text-align:left;  font-size:13px; font-weight:bold;">
                        Date</td>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='140mm' colspan="4" height='15'
                        style="text-align:justify; font-size:13px; padding-right: 3mm;">
                        {{ date('M d, Y', strtotime(str_replace([':AM', ':PM'], '', $data->trdate))) }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left;  font-size:13px; font-weight:bold;">
                        &nbsp; </td>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='36mm' height='15' style="text-align:justify; font-size:13px; font-weight: bold; ">
                        AM IN
                    </td>
                    <td width='36mm' height='15' style="text-align:justify; font-size:13px; font-weight: bold; ">
                        AM OUT
                    </td>
                    <td width='36mm' height='15' style="text-align:justify; font-size:13px; font-weight: bold; ">
                        PM IN
                    </td>
                    <td width='36mm' height='15' style="text-align:justify; font-size:13px; font-weight: bold; ">
                        PM OUT
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left;  font-size:13px; font-weight:bold;">
                        Current Log </td>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold; text-decoration: underline; ">
                        {{ $data->in1 ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->in1))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold;text-decoration: underline;">
                        {{ $data->out1 ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->out1))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold; text-decoration: underline;">
                        {{ $data->in2 ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->in2))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold;text-decoration: underline; ">
                        {{ $data->out2 ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->out2))) : '' }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left;  font-size:13px; font-weight:bold;">
                        Correct Log </td>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold;text-decoration: underline; ">
                        {{ $data->edit1in ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->edit1in))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold; text-decoration: underline;">
                        {{ $data->edit1out ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->edit1out))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold; text-decoration: underline;">
                        {{ $data->edit2in ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->edit2in))) : '' }}
                    </td>
                    <td width='36mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight: bold; text-decoration: underline;">
                        {{ $data->edit2out ? date('h:iA', strtotime(str_replace([':AM', ':PM'], '', $data->edit2out))) : '' }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left;  font-size:13px; font-weight:bold;">
                        Reason </td>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='140mm' colspan="4" height='15'
                        style="text-align:justify; font-size:13px; padding-right: 3mm;">
                        {{ trim($data->reason) }}
                    </td>
                </tr>

            </table>

            <table width="200mm" style="margin-top:5mm; font-size: 10px;">
                <tr style="border: 1px solid #7e7e7e">
                    <td width="70mm" colspan="1" style="height:3mm; text-align:center; color:#000000;"
                        bgcolor='E3E3E3'>
                        <b>REQUESTED BY</b>
                    </td>

                    <td width="70mm" colspan="1" style="height:3mm; text-align:center; color:#000000;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td width="60mm" colspan="1" style="height:3mm; text-align:center; color:#000000;"
                        bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="70mm" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ trim($head->Wname) }}</b> <br />

                    </td>
                    <td width="70mm" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $data->notedby }}</b> <br />

                    </td>
                    <td width="60mm" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>MOJICA, EVAN ROJALES</b> <br />
                    </td>

                </tr>
            </table>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 75%; font-size:9px;'><b>Run date:<?php
                    echo date('j-F Y h:i a'); ?> | PeopleHub |
                            Time Adjustment Form</b></td>
                    <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
