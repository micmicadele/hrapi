<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>BEST IN ATTENDANCE AWARDEES</title>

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

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src="eg_logo.png" height=70 />
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:18mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>HUMAN RESOURCES MANAGEMENT</b>
            </div>
            <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:18mm; background:#7e7e7e; '></div>
            <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:18mm; background:#7e7e7e; '></div>

            <div style='position:absolute; width:80mm; height:5mm; left:0mm; top:27mm; font-weight:bold;'>
                <table style='font-size:11px;' width="100%">
                    <tr>
                        <td width="25mm" style="text-align:left;">
                            TO
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            NUMERIANO B. RODRIN
                        </td>
                    </tr>
                    <tr>
                        <td width="25mm" style="text-align:left;">
                            SUBJECT
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            Q{{ $other_info->quarter }} BEST IN ATTENDANCE -
                            {{ date('Y', strtotime($other_info->date_period->start_period)) }}
                        </td>
                    </tr>

                    <tr>
                        <td width="25mm" style="text-align:left;">
                            DATE
                        </td>
                        <td width="5mm" style="text-align:left;">
                            <b>:</b>
                        </td>
                        <td width="50mm" style="text-align:left;">
                            {{ date('m/d/Y') }}
                        </td>
                    </tr>
                </table>

                <div
                    style='text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:17mm; border:solid 0px; font-size:13px;'>
                    Below are employees who per our record have best attendance for the month of
                    {{ date('F', strtotime($other_info->date_period->start_period)) }} -
                    {{ date('F', strtotime($other_info->date_period->end_period)) }}
                    {{ date('Y', strtotime($other_info->date_period->start_period)) }}. For your further checking
                    please.
                    <hr style=" border: none;
        height: 2px;
        background-color: black;" />
                </div>

                <div
                    style='text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px; font-size:13px;'>
                    <table style='border:1px solid #7e7e7e; font-size:11px; margin-top:5mm;' width="100%">
                        <tr>
                            <td width="50mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                                <b>BRANCH</b>
                            </td>
                            <td width="85mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                                <b>NAME OF EMPLOYEE</b>
                            </td>
                            <td width="25mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                                <b>CODE</b>
                            </td>
                            <td width="40mm" style="height:6mm; text-align:right; color:#222222;" bgcolor='E3E3E3'>
                                <b>AMOUNT</b>
                            </td>
                        </tr>
                    </table>
                </div>
        </header>

        <div id="table-container" style="position: relative; top:55mm; bottom:0mm; width:200mm; ">
            <table width="100%" style='font-size:16px; position:relative; font-weight:bold; '>
                @php
                    $total_rows = 1;
                    $count = 0;
                @endphp
                @foreach ($awardees as $row)
                    <tr>
                        <td width="50mm" align="left" style="font-size:11px;">
                            {{ $row['Division'] }}
                        </td>
                        <td width="85mm" align="left" style="padding:1px 0 1px 0 ; font-size:11px;">
                            {{ $row['Wname'] }}
                        </td>
                        <td width="25mm" align="left" style="padding:1px 0 1px 0 ; font-size:11px;">
                            {{ trim($row['acct_code']) }}
                        </td>
                        <td width="40mm" align="right" style="padding:1px 0 1px 0 ; font-size:11px;">
                            {{ number_format(1000) }}
                        </td>

                    </tr>
                    @php

                        $total_rows = $count != 0 ? ($total_rows += $count) : $total_rows + 1;
                    @endphp

                    @if ($total_rows > 38)
                        @php
                            $total_rows = 1;
                        @endphp

            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <table class='page_footer' style='width: 100%; font-size:12px;'>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        
                        echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always;"></div>

            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:-73mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src="eg_logo.png" height=70 />
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:-55mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>HUMAN RESOURCES MANAGEMENT</b>
            </div>
            <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:-55mm; background:#7e7e7e; '></div>
            <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:-55mm; background:#7e7e7e; '></div>


            <table width="100%"
                style='font-size:16px; position:relative; font-weight:bold;  font-size:11px; top:-45mm;'>
                <tr>
                    <td width="50mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                        <b>BRANCH</b>
                    </td>
                    <td width="85mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                        <b>NAME OF EMPLOYEE</b>
                    </td>
                    <td width="25mm" style="height:6mm; text-align:left; color:#222222;" bgcolor='E3E3E3'>
                        <b>CODE</b>
                    </td>
                    <td width="40mm" style="height:6mm; text-align:right; color:#222222;" bgcolor='E3E3E3'>
                        <b>AMOUNT</b>
                    </td>
                </tr>
                @endif
                @endforeach
            </table>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px;'>
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>CHECKED BY</b>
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
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom !important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->prepared['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom !important;">
                        <b>{{ $signatories->checked['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->checked['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom !important;">
                        <b>{{ $signatories->noted['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->noted['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom !important;">
                        <b>{{ $signatories->approved['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->approved['Positn'] }}</p>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
