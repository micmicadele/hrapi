<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Skeletal Schedule </title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        /** Define the margins of your page **/
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px 80px 10px;
            /* top right bottom left */
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 70px;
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

        <table width="100%">
            <thead>
                <tr>
                    <th colspan="5">
                        <div style='text-align:left; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                            <img style="margin: 5px;" src={{ $logo }} height=70 />
                        </div>

                        <div
                            style='color:#222222; text-align:center; height:8mm; left:0mm; border:solid 0px;font-size:18px;'>
                            <b>SKELETAL SCHEDULE FORM</b>
                        </div>
                        <div
                            style='color:#222222; text-align:center; height:8mm; left:0mm; border:solid 0px;font-size:18px; text-decoration:underline'>
                            <b>{{ strtoupper($head->branch['BrLoc']) }}</b>
                        </div>
                        <div style='color:#222222; text-align:center;  left:0mm; border:solid 0px;font-size:18px;'>
                            <hr
                                style="
                border: none;
                height: 2px;
                background-color: gray;
            " />
                        </div>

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
                                                {{ date('m/d/Y', strtotime(str_replace([':AM', ':PM'], ['AM', 'PM'], $head->Holdate))) }}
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
                            style='color:#222222; text-align:center; height:8mm; left:0mm; border:solid 0px;font-size:11px; font-weight:bold;'>
                            <span> Total number of employee' s: {{ $head->Noemp }} </span> &nbsp; <span> Total
                                number of
                                employee's on duty:
                                {{ $head->Noduty }} </span> &nbsp; <span> Total percentage of employee's on duty:
                                {{ $head->Percentduty }}%
                            </span> &nbsp;
                        </div>
                        {{-- start of table --}}
                        <div style='color:#222222; text-align:center; left:0mm; border:solid 0px;font-size:18px;'>
                            <hr
                                style="
                        border: none;
                        height: 2px;
                        background-color: gray;
                    " />


                            <div
                                style='color:#222222; text-align:center; left:0mm; border:solid 0px;font-size:13px; font-weight:bold; text-decoration:underline;'>
                                EMPLOYEE'S ON DUTY
                            </div>

                            <div style='color:#222222; text-align:center; left:0mm; border:solid 0px;font-size:18px;'>
                                <hr
                                    style="
                    border: none;
                    height: 2px;
                    background-color: gray;
                " />
                            </div>

                    </th>
                </tr>
                <tr style="background-color:gray">
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Name</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Position</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Department</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Time Schedule
                    </th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Overtime</th>

                </tr>
            </thead>


            <tbody>
                @foreach ($body as $row)
                    <tr style="font-size: 12px">
                        <td text-align:left; color:#222222;">
                            {{ $row->Name }}
                        </td>
                        <td text-align:left; color:#222222;">
                            {{ $row->Position }}
                        </td>
                        <td text-align:left; color:#222222;">
                            {{ $row->Department }}
                        </td>
                        <td text-align:left; color:#222222;">
                            {{ $row->descript }}
                        </td>
                        <td text-align:center; color:#222222;">
                            {{ empty($row->ot_details) ? 'No Filed OT' : date('g:i A', strtotime($row->ot_details['starttime'])) . ' - ' . date('g:i A', strtotime($row->ot_details['endtime'])) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>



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
                    <td colspan="3" style='text-align: left; width: 66%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Skeletal Schedule Form</b></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
