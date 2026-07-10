<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Staff Schedule </title>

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

@php

    $days = (array) [
        '1' => 'Monday',
        '2' => 'Tuesday',
        '3' => 'Wednesday',
        '4' => 'Thursday',
        '5' => 'Friday',
        '6' => 'Saturday',
        '7' => 'Sunday',
    ];

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:5mm; border:solid 0px;font-size:18px;'>
                <b>STAFF SCHEDULE FORM</b>
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:15mm; border:solid 0px;font-size:18px;'>
                <hr
                    style="
                border: none;
                height: 2px;
                background-color: gray;
            " />
            </div>
            <div style='position:absolute; width:10mm; height:5mm; left:0mm; top:20mm; '>
                <table style='font-size:11px;' width="100%">
                    <tr>
                        <!-- Left Table -->
                        <td>
                            <table style='font-size:11px;'>
                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        SCHEDULE PERIOD
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $data->period_from . ' - ' . $data->period_to }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        BRANCH
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ $data->division }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        FILED ON
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        <b>:</b>
                                    </td>
                                    <td width="50mm" style="text-align:left;">
                                        {{ date('Y-m-d h:i A', strtotime($data->created_at)) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td colspan="3" width="85mm" style="text-align:left; font-size:15px;">
                                        {{ (($data->status == '3' ? 'DISAPPROVED - ' : $data->status == '2') ? 'APPROVED - ' : 'PENDING') . ($data->status != 0 ? date('Y-m-d h:i A', strtotime($data->updated_at)) : '') }}
                                    </td>
                                </tr>
                            </table>
                        </td>

                    </tr>
                </table>

                {{-- start of table --}}
                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:22mm; border:solid 0px;font-size:18px;'>
                    <hr
                        style="
                        border: none;
                        height: 2px;
                        background-color: gray;
                    " />
                </div>

                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:26mm; border:solid 0px;font-size:13px; font-weight:bold; text-decoration:underline;'>
                    EMPLOYEE SCHEDULE
                </div>

                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:27mm; border:solid 0px;font-size:18px;'>
                    <hr
                        style="
                    border: none;
                    height: 2px;
                    background-color: gray;
                " />
                </div>

                <div
                    style='text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px; font-size:13px;'>
                    <table style='font-size:11px; margin-top:5mm;' width="100%">
                        <tr>
                            <td width="45mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Name</b>
                            </td>
                            <td colspan="2" width="60mm" style="height:6mm; text-align:center; color:#222222;"
                                bgcolor='E3E3E3'>
                                <b>Schedule</b>
                            </td>

                            <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                                <b>Rest Day</b>
                            </td>
                        </tr>
                    </table>
                </div>
        </header>

        <div
            style='text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:40mm; border:solid 0px; font-size:13px;'>
            <table style='font-size:11px; margin-top:5mm;' width="100%">
                @foreach ($data->body as $ee)
                    <tr>
                        <td width="45mm" style="height:6mm; text-align:left; color:#222222;">
                            <b>{{ $ee->Wname }}</b>
                        </td>

                        <td width="30mm" style="height:6mm; text-align:left; color:#222222;">
                            <b>{{ date('g:i A', strtotime($ee->in1)) . ' - ' . date('g:i A', strtotime($ee->out1)) }}</b>

                        </td>
                        <td width="30mm" style="height:6mm; text-align:left; color:#222222;">
                            <b>{{ date('g:i A', strtotime($ee->in2)) . ' - ' . date('g:i A', strtotime($ee->out2)) }}</b>

                        </td>
                        <td width="15mm" style="height:6mm; text-align:left; color:#222222;">
                            <b>{{ $days[$ee->rd] }}</b>
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr style="border-bottom: 1px solid #7e7e7e">
                    <td colspan="2">&nbsp;</td>

                </tr>
                <tr>
                    <td colspan="1" style='text-align: left; width: 33%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Staff Schedule Form</b></td>
                    <td colspan="1" style='text-align: right; width: 33%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
