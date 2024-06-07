<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Calamity Fund Dismemberment</title>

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
    @php
    $status = (array) [
    '0' => 'Pending',
    '1' => 'Approved',
    '2' => 'Disapproved',
    '3' => 'Cancelled',
    ];

    @endphp
    @foreach ($data as $key => $head)
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
        // initialize
        date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>

            <hr style=" border: none;
               height: 2px;
               background-color: black;" />
            <div style='text-align:left; position:absolute; width:198mm; height:10mm; left:0mm; top:5mm; border:solid 0px; font-size:22px;'>
                <b>Calamity Fund Dismemberment Report - {{ $status[$head->status] }} | Year - {{$head->year}}</b>
            </div>

            <div style='position:absolute; width:80mm; height:5mm; left:0mm; top:15mm;'>

                <table style='border:1px solid #7e7e7e; font-size:11px; margin-top:5mm;' width="100%">
                    <tr>
                        <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>NAME</b>
                        </td>
                        <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>EFFECTIVITY DATE</b>
                        </td>
                        <td width="90mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>REASON</b>
                        </td>
                        <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>STATUS</b>
                        </td>
                    </tr>
                </table>
            </div>

        </header>

        <div id="table-container" style="position: relative; top:15mm; bottom:0mm; width:198mm; ">
            <table width="100%" style='font-size:15px; position:relative; '>
                @php
                $total_rows = 1;
                $count = 0;

                @endphp
                @foreach ($head->body as $row)
                @php

                @endphp
                <tr>
                    <td width="50mm" align="left" style="font-size:11px;">
                        {{ $row['Wname'] }}
                    </td>
                    <td width="25mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['effectivityDate'] }}
                    </td>
                    <td width="90mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['reason'] }}
                    </td>
                    <td width="25mm" align="left" style="padding:1px 0 1px 0 ; font-size:11px;">
                        <b>{{ $status[$row['status']] }} </b>
                    </td>
                </tr>
                @php
                $total_rows = $count != 0 ? ($total_rows += $count) : $total_rows + 1;
                @endphp
                @if ($total_rows > 60)
                @php
                $total_rows = 1;
                @endphp
            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <table style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php date_default_timezone_set("Asia/Hong_Kong");
                                                                                                date_default_timezone_set("Asia/Hong_Kong");
                                                                                                echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always; "></div>

            <table width="100%" style='position:relative; border:1px solid #7e7e7e; font-size:11px; top:-25mm;'>
                <tr>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NAME</b>
                    </td>
                    <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>EFFECTIVITY DATE</b>
                    </td>
                    <td width="90mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>REASON</b>
                    </td>
                    <td width="25mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>STATUS</b>
                    </td>
                </tr>
                @endif
                @endforeach

            </table>

        </div>
        @if ($key == count($data) - 1)
        <footer>
            @else
            <footer style="page-break-after: always;">
                @endif

                <table class='page_footer' style='width: 100%; font-size:12px; '>
                    <tr style="border: 1px solid #7e7e7e">
                        <td colspan="4" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>PREPARED BY</b>
                        </td>

                    </tr>

                    <tr style="border: 1px solid #7e7e7e">
                        <td colspan="4" style="border: 1px solid #7e7e7e; height:16mm; text-align:center; font-size:10px; vertical-align: bottom;">
                            <b>{{ $head->prepared }}</b> <br />
                            <p style="font-size:8px!important;">{{ $head->preparedpos }}</p>
                        </td>

                    </tr>

                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                                date:<?php date_default_timezone_set("Asia/Hong_Kong");
                                        echo date('j-F Y h:i a'); ?></b></td>
                        <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>

    </page>
    @endforeach
</body>

</html>