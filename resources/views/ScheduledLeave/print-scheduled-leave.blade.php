<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Scheduled Leave</title>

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
            content: "Page: " counter(page) " of 1";
        }
    </style>
</head>

@php

    $status = (array) [
        '0' => (object) ['status' => 'Not Posted', 'color' => 'yellow'],
        '1' => (object) ['status' => 'Re-Scheduled', 'color' => 'orange'],
        '2' => (object) ['status' => 'Posted', 'color' => 'lightgreen'],
    ];

@endphp

<body>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>

            <hr style="border: none;
               height: 2px;
               background-color: black;" />
            <div width="100%"
                style='text-align:left; position:absolute; height:10mm; left:0mm; top:5mm; border:solid 0px; font-size:22px;'>
                <b>SCHEDULED LEAVE</b>
            </div>


            <table style='font-size:11px;position:absolute; height:7mm;  margin-top: 10mm;' width="100%">
                <tr>
                    <td width='50%'>
                        <table width="100%">
                            <tr>
                                <td width="10%">ID</td>
                                <td width="5%">:</td>
                                <td width="85%" style="font-weight:bold">{{ $head->EmpID }}</td>
                            </tr>
                            <tr>
                                <td width="10%">Name</td>
                                <td width="5%">:</td>
                                <td width="85%" style="font-weight:bold">{{ trim($head->Wname) }}</td>
                            </tr>
                        </table>
                    </td>
                    <td width='50%'>
                        <table width="100%">
                            <tr>
                                <td width="10%">Division</td>
                                <td width="5%">:</td>
                                <td width="85%" style="font-weight:bold">{{ trim($head->Division) }}</td>
                            </tr>
                            <tr>
                                <td width="10%">Position</td>
                                <td width="5%">:</td>
                                <td width="85%" style="font-weight:bold">{{ trim($head->Positn) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

            </table>


            <table border=1 width="100%" cellspacing='0' cellpadding='0'
                style='font-size: 11px; margin-top: 25mm; border-style:solid; border-color:#7e7e7e; border-collapse: collapse;'>
                <tr>
                    <th rowspan="2" width="10%" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>REF #</b>
                    </th>
                    <th colspan="2" width="40%" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>LEAVE SCHEDULE</b>
                    </th>
                    <th rowspan="2" width="15%" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>TOTAL CREDITS USED</b>
                    </th>
                    <th rowspan="2" width="35%" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>STATUS</b>
                    </th>
                </tr>
                <tr>

                    <th width="20%" style="height:3mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        FROM
                    </th>
                    <th width="20%" style="height:3mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        TO
                    </th>

                </tr>
              
                @foreach ($body as $sched)
                    <tr>
                        <td style="height:3mm; text-align:center; color:#222222;">{{ $sched->id }}</td>
                        <td style="height:3mm; text-align:left; color:#222222; padding-left:2mm;">
                            {{ date('j F, Y', strtotime($sched->leaveFrom)) }}</td>
                        <td style="height:3mm; text-align:left; color:#222222; padding-left:2mm;">
                            {{ date('j F, Y', strtotime($sched->leaveTo)) }}</td>
                        <td style="height:3mm; text-align:center; color:#222222;">{{ $sched->totalLeave }}</td>
                        <td style="height:3mm; text-align:center; color:#222222; font-weight:bold;"
                            bgcolor={{ $status[$sched->isRescheduled]->color }}>
                            {{ $status[$sched->isRescheduled]->status }}
                            {{ $sched->isRescheduled == 2 && $sched->reschedReference != '0' ? (' | RE SCHEDULED - ID# ' . $sched->reschedReference) : '' }}</td>
                    </tr>
                @endforeach

            </table>


        </header>



        <footer>


            <table class='page_footer' style='width: 100%; font-size:12px; '>


                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>HRv2 | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Scheduled Leave</b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;' class="page-number"></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
