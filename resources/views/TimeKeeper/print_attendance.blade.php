<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF {{ strtoupper($head['pay_freq']) }} ATTENDANCE</title>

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
                style='color:#222222; text-align:center; position:absolute; width:342mm; height:10mm; left:0mm; top:0mm; border:solid 0px; background:#A7A7A7; font-size:22px;'>
                <b>SUMMARY OF {{ strtoupper($head['pay_freq']) }} ATTENDANCE</b>
            </div>
            <div style='position:absolute; width:24mm; height:10mm; left:0mm; top:0mm; background:#7e7e7e; '>
            </div>

            {{-- left side --}}
            <div style='position:absolute; left:2mm; top:18mm; font-size:14px;'>
                <strong>BRANCH: {{ strtoupper($head['division']) }} </strong>
            </div>

            {{-- right side --}}
            <div style='position:absolute; right:3mm; top:18mm; font-size:14px;'>
                <b>PERIOD OF: {{ $head['period'] }}</b>
            </div>

            <div style='position:absolute; width:284mm; height:7mm; left:0mm; top:25mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <td rowspan="2" width="50mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>EMPLOYEE NAME</b>
                        </td>
                        <td rowspan="2" width="12mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>DAYS WORKED</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>AB</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>SUS</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>LT</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>UT</b>
                        </td>
                        <td rowspan="2" width="24mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>OT DESCR</b>
                        </td>
                        <td rowspan="2" width="15mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>OT MINS</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>ND</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>OB</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>RD</b>
                        </td>
                        {{-- <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>OT</b>
                        </td> --}}
                        <td rowspan="2" width="15mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>WORK SUS</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>WFH</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>VL</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>SL</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>PML</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>BL</b>
                        </td>
                        <td rowspan="2" width="10mm"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>MCL</b>
                        </td>
                        <td colspan="2" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>SPECIAL HOLIDAY</b>
                        </td>
                        <td colspan="2" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>LEGAL HOLIDAY</b>
                        </td>
                        <td width="14mm" rowspan="2"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>TOTAL DW</b>
                        </td>
                        <td width="14mm" rowspan="2"
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                            bgcolor='E3E3E3'>
                            <b>TOTAL</b>
                        </td>
                    </tr>
                    <tr>
                        <td align='center' width="16mm" bgcolor='E3E3E3'
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                            Unrendered</td>
                        <td align='center' width="16mm" bgcolor='E3E3E3'
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                            Rendered</td>
                        <td align='center' width="16mm" bgcolor='E3E3E3'
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                            Unrendered</td>
                        <td align='center' width="16mm" bgcolor='E3E3E3'
                            style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                            Rendered</td>
                    </tr>
                </table>
            </div>
        </header>



        <div id="table-container" style="position: relative; top:23mm; bottom:0mm; width:284mm; ">
            <table cellspacing='0' cellpadding='0' width="100%" style='font-size:15px; position:relative; '>
                @php
                    $total_rows = 1;
                    $data_count = count($data);
                @endphp
                @foreach ($data as $row)
                    @php
                        $ot_description = '';
                        $ot_total_min = '';
                        $count = 0;

                        $count = $row['ot'] ? count($row['ot']) : 0;
                    @endphp
                    @foreach ($row['ot'] as $item)
                        @php
                            $ot_description .= $item['ov_desc'] . '<br />';
                            $ot_total_min .= (int) $item['total_minutes'] . '<br />';
                        @endphp
                    @endforeach
                    <tr style="border:1px solid #A7A7A7">
                        <td width="50mm" align="left" style="font-size:10px;">
                            {{ $row['attendance']['wname'] }}
                        </td>
                        <td width="12mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['days_work'] == intval($row['attendance']['days_work']) ? intval($row['attendance']['days_work']) : $row['attendance']['days_work'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['absent'] == intval($row['attendance']['absent']) ? intval($row['attendance']['absent']) : $row['attendance']['absent'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['suspension'] == intval($row['attendance']['suspension']) ? intval($row['attendance']['suspension']) : $row['attendance']['suspension'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['late'] == intval($row['attendance']['late']) ? intval($row['attendance']['late']) : $row['attendance']['late'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['undertime'] == intval($row['attendance']['undertime']) ? intval($row['attendance']['undertime']) : $row['attendance']['undertime'] }}
                        </td>
                        <td width="24mm" align="left" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {!! $ot_description !!}
                        </td>
                        <td width="15mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {!! $ot_total_min !!}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['night_diff'] == intval($row['attendance']['night_diff']) ? intval($row['attendance']['night_diff']) : $row['attendance']['night_diff'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['official_business'] == intval($row['attendance']['official_business']) ? intval($row['attendance']['official_business']) : $row['attendance']['official_business'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['rest_days'] == intval($row['attendance']['rest_days']) ? intval($row['attendance']['rest_days']) + intval($row['attendance']['ot_count']) : intval($row['attendance']['rest_days']) + intval($row['attendance']['ot_count']) }}
                        </td>
                        {{-- <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['ot_count'] == intval($row['attendance']['ot_count']) ? intval($row['attendance']['ot_count']) : $row['attendance']['ot_count'] }}
                        </td> --}}
                        <td width="15mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['work_suspension'] == intval($row['attendance']['work_suspension']) ? intval($row['attendance']['work_suspension']) : $row['attendance']['work_suspension'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['work_from_home'] == intval($row['attendance']['work_from_home']) ? intval($row['attendance']['work_from_home']) : $row['attendance']['work_from_home'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'] ==
                            intval($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'])
                                ? intval($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'])
                                : number_format($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'], 1) }}

                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['sick_leave'] == intval($row['attendance']['sick_leave']) ? intval($row['attendance']['sick_leave']) : $row['attendance']['sick_leave'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['paternity_leave'] == intval($row['attendance']['paternity_leave']) ? intval($row['attendance']['paternity_leave']) : $row['attendance']['paternity_leave'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['bereavement_leave'] == intval($row['attendance']['bereavement_leave']) ? intval($row['attendance']['bereavement_leave']) : $row['attendance']['bereavement_leave'] }}
                        </td>

                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['magna_carta_leave'] == intval($row['attendance']['magna_carta_leave']) ? intval($row['attendance']['magna_carta_leave']) : $row['attendance']['magna_carta_leave'] }}
                        </td>
                        <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['unrendered_SH'] == intval($row['attendance']['unrendered_SH']) ? intval($row['attendance']['unrendered_SH']) : $row['attendance']['unrendered_SH'] }}
                        </td>
                        <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['rendered_SH'] == intval($row['attendance']['rendered_SH']) ? intval($row['attendance']['rendered_SH']) : $row['attendance']['rendered_SH'] }}
                        </td>
                        <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['unrendered_LH'] == intval($row['attendance']['unrendered_LH']) ? intval($row['attendance']['unrendered_LH']) : $row['attendance']['unrendered_LH'] }}
                        </td>
                        <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['rendered_LH'] == intval($row['attendance']['rendered_LH']) ? intval($row['attendance']['rendered_LH']) : $row['attendance']['rendered_LH'] }}
                        </td>
                        <td width="14mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['monthly_days_work_to_pay'] == intval($row['monthly_days_work_to_pay']) ? intval($row['monthly_days_work_to_pay']) : $row['monthly_days_work_to_pay'] }}
                        </td>
                        <td width="14mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['attendance']['total'] == intval($row['attendance']['total']) ? intval($row['attendance']['total']) : $row['attendance']['total'] }}
                        </td>
                    </tr>

                    @php
                        $total_rows = $count != 0 ? ($total_rows += $count) : $total_rows + 1;
                    @endphp

                    {{-- continue if exact 31 --}}
                    @if ($total_rows > 30 && $data_count != 31)
                        @php
                            $total_rows = 0;
                        @endphp
            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <table style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 25%; font-size:9px;'>
                            <b>Total Employees: {{ $head['total_ee'] }}</b>
                        </td>
                        <td style='text-align: left; width: 25%; font-size:9px;'>
                            <b>Total Employees on last month's attendance:
                                {{ $head['total_attendance_last_month'] }}</b>
                        </td>
                        <td style='text-align: center; width: 25%; font-size:9px;'><b>Run date:<?php date_default_timezone_set('Asia/Hong_Kong');
                        date_default_timezone_set('Asia/Hong_Kong');
                        echo date('j-F Y h:i a'); ?></b>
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
                    <td rowspan="2" width="50mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>EMPLOYEE NAME</b>
                    </td>
                    <td rowspan="2" width="12mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>DAYS WORKED</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>AB</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>SUS</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>LT</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>UT</b>
                    </td>
                    <td rowspan="2" width="24mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>OT DESCR</b>
                    </td>
                    <td rowspan="2" width="15mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>OT MINS</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>ND</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>OB</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>RD</b>
                    </td>
                    {{-- <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>OT</b>
                    </td> --}}
                    <td rowspan="2" width="15mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>WORK SUS</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>WFH</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>VL</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>SL</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>PML</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>BL</b>
                    </td>
                    <td rowspan="2" width="10mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>MCL</b>
                    </td>
                    <td colspan="2" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>SPECIAL HOLIDAY</b>
                    </td>
                    <td colspan="2" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                        align='center' bgcolor='E3E3E3'>
                        <b>LEGAL HOLIDAY</b>
                    </td>
                    <td width="14mm" rowspan="2"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>TOTAL DW</b>
                    </td>
                    <td width="14mm" rowspan="2"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>TOTAL</b>
                    </td>
                </tr>
                <tr>
                    <td align='center' width="16mm" bgcolor='E3E3E3'
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                        Unrendered</td>
                    <td align='center' width="16mm" bgcolor='E3E3E3'
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                        Rendered</td>
                    <td align='center' width="16mm" bgcolor='E3E3E3'
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                        Unrendered</td>
                    <td align='center' width="16mm" bgcolor='E3E3E3'
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;">
                        Rendered</td>
                </tr>
            </table>

            <table cellspacing='0' cellpadding='0' width="100%"
                style='font-size:15px; position:relative; top:-24mm;'>
                @endif
                @endforeach
            </table>

        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 25%; font-size:9px;'>
                        <b>Total Employees: {{ $head['total_ee'] }}</b>
                    </td>
                    <td style='text-align: left; width: 25%; font-size:9px;'>
                        <b>Total Employees on last month's attendance: {{ $head['total_attendance_last_month'] }}</b>
                    </td>

                    <td style='text-align: center; width: 25%; font-size:9px;'><b>Run date:<?php date_default_timezone_set('Asia/Hong_Kong');
                    echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
