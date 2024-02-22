<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TIME KEEPER</title>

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

        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#fff; text-align:center; position:absolute; width:203mm; height:10mm; left:0mm; top:0mm; border:solid 0px #000; background:#000; font-size:22px;'>
                &nbsp;&nbsp;&nbsp;<b>TIME KEEPER</b>
            </div>

            <div style='position:absolute; left:2mm; top:10mm; font-size:18px;'>
                <b>{{ $head->division }}</b>
            </div>
            <div style='position:absolute; left:2mm; top:17mm; font-size:14px;'>
                <b>{{ $head->empid }} | {{ $head->empname }}</b>
            </div>
            <div style='position:absolute; left:2mm; top:23mm; font-size:12px'>
                <b>{{ $head->payfreq }}</b>
            </div>
            <div style='position:absolute; left:2mm; top:28mm; font-size:12px;'>
                <b>As of {{ $head->date }}</b>
            </div>

            <div style='position:absolute; width:203mm; height:7mm; left:0mm; top:35mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>{{ $head->month }}</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>IN</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>OUT</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>IN</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>OUT</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>LATE</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>UT</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>AWOP</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>SUS</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>OB</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>OT</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>CODE</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>ND</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>SL</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>VL</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>BL</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>PML</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>EL</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>WFH</b>
                        </th>
                        <th style="font-size:15px; height:6mm; text-align:center; color:#f2f2f2;" align='center'
                            bgcolor='#222222'>
                            <b>TID</b>
                        </th>
                    </tr>
                </table>
            </div>
        </header>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #000;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

        <div style="position: relative; top:65mm;">
            <table cellspacing='0' cellpadding='0' width="100%" style='font-size:15px; position:relative; '>
                @php

                @endphp
                @foreach ($body as $row)
                    <tr>
                        <td align="center" style="padding-top:10mm;">
                        </td>
                        <td align="right" style="padding-top:10mm; ">
                        </td>
                    </tr>
                @endforeach

        </div>

    </page>
</body>

</html>
