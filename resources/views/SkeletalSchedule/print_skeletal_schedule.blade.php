<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Skeletal Schedule </title>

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

    $logo = 'eg_logo';

    if ($head->branch['Company'] == 'VENTURES') {
        $logo = 'primelegacy.png';
    } elseif ($head->branch['Company'] == 'CREMATORY') {
        $logo = 'batven.png';
    } elseif ($head->branch['Company'] == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif ($head->branch['Company'] == 'KIA') {
        $logo = 'ecc_logo.png';
    } else {
        $logo = 'eg_logo.png';
    }

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:18mm; border:solid 0px;font-size:18px;'>
                <b>SKELETAL SCHEDULE FORM</b>
            </div>
            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:24mm; border:solid 0px;font-size:18px; text-decoration:underline'>
                <b>{{ strtoupper($head->branch['BrLoc']) }}</b>
            </div>
            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px;font-size:18px;'>
                <hr
                    style="
                border: none;
                height: 2px;
                background-color: gray;
            " />
            </div>
            <div style='position:absolute; width:10mm; height:5mm; left:0mm; top:36mm; '>
                <table style='font-size:11px;' width="100%">
                    <tr>
                        <!-- Left Table -->
                        <td>
                            <table style='font-size:11px;'>
                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        DATE
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ date('m/d/Y', strtotime($head->Holdate)) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        NAME OF HOLIDAY
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Holiday }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        TYPE OF HOLIDAY
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Holtype }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        SPECIAL EVENT
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">

                                    </td>
                                </tr>
                            </table>
                        </td>

                        <!-- Right Table -->
                        <td>
                            <table style='font-size:11px;'>
                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        Date Prepared
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ date('m/d/Y', strtotime($head->Prepdate)) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        No. of Interment
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Nointerment }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        No. of Interment (Next Day)
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Nointermentnxt }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        No. of Cremation
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Nocremate }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="45mm" style="text-align:left;">
                                        No. of Chapel Rental
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $head->Norent }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                {{-- no of emp --}}
                <div
                    style='color:#222222; text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:29mm; border:solid 0px;font-size:11px; font-weight:bold; '>
                    <span> Total number of employee's: {{ $head->Noemp }} </span> &nbsp; <span> Total number of
                        employee's on duty:
                        {{ $head->Noduty }} </span> &nbsp; <span> Total percentage of employee's on duty:
                        {{ $head->Percentduty }}%
                    </span> &nbsp;
                </div>
                {{-- start of table --}}
                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px;font-size:18px;'>
                    <hr
                        style="
                        border: none;
                        height: 2px;
                        background-color: gray;
                    " />
                </div>

                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:34mm; border:solid 0px;font-size:13px; font-weight:bold; text-decoration:underline;'>
                    EMPLOYEE'S ON DUTY
                </div>

                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:36mm; border:solid 0px;font-size:18px;'>
                    <hr
                        style="
                    border: none;
                    height: 2px;
                    background-color: gray;
                " />
                </div>


                <div
                    style='text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:37mm; border:solid 0px; font-size:13px;'>
                    <table style=' font-size:11px; margin-top:5mm;' width="100%">
                        <tr>
                            <td width="45mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Name</b>
                            </td>
                            <td width="35mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Position</b>
                            </td>
                            <td width="30mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Department</b>
                            </td>
                            <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Time Schedule</b>
                            </td>
                            <td width="40mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Overtime</b>
                            </td>
                        </tr>
                    </table>
                </div>


        </header>

        <div id="table-container" style="position: relative; top:72mm; bottom:0mm; width:200mm; ">
            <table width="100%" style='font-size:10px; position:relative; '>
                @php
                    $total_rows = 1;
                    $count = 0;
                @endphp
                @foreach ($body as $row)
                    <tr>
                        <td width="45mm" style="height:6mm; text-align:left; color:#222222;">
                            {{ $row->Name }}
                        </td>
                        <td width="35mm" style="height:6mm; text-align:left; color:#222222;">
                            {{ $row->Position }}
                        </td>
                        <td width="30mm" style="height:6mm; text-align:left; color:#222222;">
                            {{ $row->Department }}
                        </td>
                        <td width="50mm" style="height:6mm; text-align:left; color:#222222;">
                            {{ $row->descript }}
                        </td>
                        <td width="40mm" style="height:6mm; text-align:center; color:#222222;">
                            {{ empty($row->ot_details) ? 'No Filed OT' : date('g:i A', strtotime($row->ot_details['starttime'])) . ' - ' . date('g:i A', strtotime($row->ot_details['endtime'])) }}
                        </td>
                    </tr>
                    @php

                        $total_rows += 1;
                    @endphp

                    @if ($total_rows >= 19 && count($body) > 21)
                        @php
                            $total_rows = 1;
                        @endphp

            </table>

            <div style="position: absolute; left: 0px; right: 0px; height: 30px;">
                <table class='page_footer' style='width: 100%; font-size:12px;'>
                    <tr>
                        <td colspan="1" style='text-align: left; width: 33%; font-size:9px;'><b>Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?></b></td>
                        <td colspan="1" style='text-align: left; width: 33%; font-size:9px;'>&nbsp;</td>
                        <td colspan="1" style='text-align: right; width: 33%; font-size:9px;'><strong
                                class="page-number"></strong></td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always;"></div>

            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:-83mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <table width="100%" style='font-size:16px; position:relative; font-size:11px; top:-65mm;'>
                <tr>
                    <td width="45mm" style="height:6mm; text-align:center;font-weight:bold;   color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Name</b>
                    </td>
                    <td width="35mm" style="height:6mm; text-align:center; font-weight:bold;   color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Position</b>
                    </td>
                    <td width="30mm" style="height:6mm; text-align:center; font-weight:bold;   color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Department</b>
                    </td>
                    <td width="50mm" style="height:6mm; text-align:center; font-weight:bold;   color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Time Schedule</b>
                    </td>
                    <td width="40mm" style="height:6mm; text-align:center; font-weight:bold;   color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Overtime</b>
                    </td>
                </tr>
                @endif
                @endforeach
            </table>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>

                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->prepared['Positn'] }}</p>
                    </td>

                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->noted['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->noted['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->approved['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->approved['Positn'] }}</p>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style='text-align: left; width: 66%; font-size:9px;'><b>HRv2 | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Skeletal Schedule Form</b></td>

                    <td colspan="1" style='text-align: right; width: 33%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
