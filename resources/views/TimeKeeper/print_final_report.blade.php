<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF MONTHLY ATTENDANCE SHEET</title>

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
            height: 100px;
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
                <b>FINALIZED DATA - PER EMPLOYEE</b>
            </div>
            <div style='position:absolute; width:24mm; height:10mm; left:0mm; top:0mm; background:#7e7e7e; '>
            </div>

            {{-- left side --}}
            <div style='position:absolute; left:2mm; top:17mm; font-size:14px;'>
                <strong>ID
                    <span style="position:absolute; left:15mm; width:200mm;"> :
                        {{ $head['EmpID'] }}
                    </span>
                </strong>
            </div>
            <div style='position:absolute; left:2mm; top:23mm; font-size:14px;'>
                <strong>NAME
                    <span style="position:absolute; left:15mm; width:200mm; "> :
                        {{ strtoupper($head['Wname']) }}
                    </span>
                </strong>
            </div>


            {{-- right side --}}
            <div style='position:absolute; right:2mm; top:11mm; font-size:14px;'>
                <strong>{{ strtoupper($head['Division']) }} </strong>
            </div>
            <div style='position:absolute; right:2mm; top:17mm; font-size:14px;'>
                <b>FROM : <span>{{ $head['start_period'] }}</span></b>
            </div>
            <div style='position:absolute; right:2mm; top:23mm; font-size:14px;'>
                <b>TO : <span>{{ $head['end_period'] }}</span></b>
            </div>

            <div style='position:absolute; width:284mm; height:7mm; left:0mm; top:30mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>DAY</b>
                        </td>
                        <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </td>
                        <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </td>
                        <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </td>
                        <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>LT</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>UT</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OT</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OTC</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>ND</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OB</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>AB</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>SUS</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>SL</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>VL</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>BL</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>PML</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>WFH</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>TID</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>RD</b>
                        </td>
                        <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>HOL</b>
                        </td>
                    </tr>
                </table>
            </div>
        </header>

        <div id="table-container" style="position: relative; top:21mm; bottom:0mm; width:284mm; ">
            <table cellspacing='0' cellpadding='0' width="100%" style='font-size:15px; position:relative; '>
                @php
                    $total_rows = 1;
                @endphp
                @foreach ($data as $row)
                    <tr style="border:1px solid #A7A7A7">
                        <td width="20mm" align="left" style="font-size:8px;">
                            {{ $row['days'] }}
                        </td>
                        <td width="20mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['in_1'] }}
                        </td>
                        <td width="20mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['out_1'] }}
                        </td>
                        <td width="20mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['in_2'] }}
                        </td>
                        <td width="20mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['out_2'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['lt'] }}
                        </td>
                        <td width="11mm" align="left" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['ut'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['ot'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['otc'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['nd'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['ob'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['ab'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['sus'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['sl'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['vl'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['bl'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['pml'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['wfh'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            {{ $row['tid'] }}
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            @if ($row['rd'] != '')
                                <img width="15px" height="15px" src="check_icon.png" alt="check_icon">
                            @endif
                        </td>
                        <td width="11mm" align="center" style="padding:1px 0 1px 0 ; font-size:8px;">
                            @if ($row['rd'] != '')
                                <img width="15px" height="15px" src="check_icon.png" alt="check_icon">
                            @endif
                        </td>
                    </tr>
                    @if ($total_rows > 40)
                        @php
                            $total_rows = 1;
                        @endphp
            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <div style="display:flex; ">
                    <table style='width: 50%; font-size:15px; '>
                        <tr style="border-top: solid 1px #A7A7A7;">
                            <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                                    date:<?php echo date('j-F Y h:i a'); ?></b>
                            </td>
                            <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                                    class="page-number"></strong>
                            </td>
                        </tr>
                    </table>
                    <table style='width: 100%; font-size:15px; '>
                        <tr style="border-top: solid 1px #A7A7A7;">
                            <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                                    date:<?php echo date('j-F Y h:i a'); ?></b>
                            </td>
                            <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                                    class="page-number"></strong>
                            </td>
                        </tr>
                    </table>
                </div>

                {{-- run date --}}
                <table style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always; "></div>

            <table cellspacing='0' cellpadding='0' width="100%"
                style='position:relative; border:1px solid #7e7e7e; font-size:11px; top:-25mm;'>
                <tr>
                    <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>DAY</b>
                    </td>
                    <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>IN</b>
                    </td>
                    <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>OUT</b>
                    </td>
                    <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>IN</b>
                    </td>
                    <td width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>OUT</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>LT</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>UT</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>OT</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>OTC</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>ND</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>OB</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>AB</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>SUS</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>SL</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>VL</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>BL</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>PML</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>WFH</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>TID</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>RD</b>
                    </td>
                    <td width="11mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>HOL</b>
                    </td>
                </tr>
            </table>

            <table cellspacing='0' cellpadding='0' width="100%"
                style='font-size:15px; position:relative; top:-24mm;'>
                @endif
                @endforeach
            </table>

        </div>

        <footer>
            <table cellspacing='0' cellpadding='0' width="100%"
                style='padding-bottom:2mm; position:relative; font-size:15px; '>
                <tr bgcolor='E3E3E3' style="border:1px solid #7e7e7e;">
                    <td colspan="10" style='border:1px solid #7e7e7e; text-align: center; font-size:9px;'>
                        SUMMARY
                    </td>
                    <td colspan="2" style='text-align: center; font-size:9px;'>
                        SCHEDULE
                    </td>
                </tr>
                <tr style="border:1px solid #A7A7A7">
                    <td style='text-align: left; font-size:9px;'>
                        No. of Days: {{ $head->month_days ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        AWOP
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Late
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Undertime
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Vacation Leave
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Sick Leave
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Official Business
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Regular OT
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Restday OT
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        Non-Working Holiday
                    </td>
                    {{-- SCHEDULE HERE --}}
                    <td width="5%" style='text-align: center; font-size:9px;'>
                        ID
                    </td>
                    <td width="25%" style='text-align: left; font-size:9px;'>
                        Description
                    </td>
                </tr>
                <tr style="border:1px solid #A7A7A7">
                    <td style='text-align: left; font-size:9px;'>
                        Mins / Days
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->awop ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->lt ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ut ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->vl ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->sl ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ob ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ot ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->rot ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->hol ?? 0 }}
                    </td>
                    {{-- SCHEDULE HERE --}}
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->id ?? '1' }}
                    </td>
                    <td style='text-align: left; font-size:9px;'>
                        @if ($head->description == '')
                            {!! '8AM-6pm mon-thu, 8-5pm fri, (compressed work week)' !!}
                        @endif
                    </td>
                </tr>
                <tr style="border:1px solid #A7A7A7">
                    <td style='text-align: left; font-size:9px;'>
                        Freq
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->awop ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->lt ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ut ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->vl ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->sl ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ob ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->ot ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->rot ?? 0 }}
                    </td>
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->hol ?? 0 }}
                    </td>
                    {{-- SCHEDULE HERE --}}
                    <td style='text-align: center; font-size:9px;'>
                        {{ $head->id ?? '' }}
                    </td>
                    <td style='text-align: left; font-size:9px;'>
                        {{ $head->description ?? '' }}
                    </td>
                </tr>
            </table>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">

                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
