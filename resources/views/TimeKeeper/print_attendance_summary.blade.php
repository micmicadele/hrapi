<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF {{ strtoupper($head['pay_freq']) }} ATTENDANCE</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 10px 10px 60px 10px;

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

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp


        <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
            <thead>
                <tr>
                    <th colspan="24" style="text-align: center; font-size: 24px; background-color: gray;">

                        <b>SUMMARY OF FINALIZED ATTENDANCE</b>

                    </th>
                </tr>
                <tr>
                    <th colspan="24">
                        <table width="100%" style="font-size: 16px;">
                            <tr align="left">
                                <td width="10%">
                                    Name
                                </td>
                                <td width="1%">:</td>
                                <td width="39%">
                                    <strong>{{ strtoupper(trim($head->Wname)) }}</strong>
                                </td>
                                {{-- right side --}}
                                <td width="10%">
                                    Date Hired
                                </td>
                                <td width="1%">:</td>
                                <td width="39%">
                                    <strong>{{ $head->dHired ? date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) : 'Not Defined' }}</strong>

                                </td>
                            </tr>
                            <tr align="left">

                                <td width="10%">
                                    Division
                                </td>
                                <td width="1%">:</td>
                                <td width="39%">
                                    <strong>{{ strtoupper(trim($head->Division)) }}</strong>
                                </td>
                                {{-- right side --}}
                                <td width="10%">
                                    Separation Date
                                </td>
                                <td width="1%">:</td>
                                <td width="39%">
                                    <strong>{{ $head->separatedate ? date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->separatedate))) : 'Not Defined' }}</strong>
                                </td>
                            </tr>
                        </table>
                    </th>
                </tr>
                <tr>
                    <td rowspan="2" width="50mm"
                        style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                        bgcolor='E3E3E3'>
                        <b>PAY PERIOD</b>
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
            </thead>

            <tbody>
                @php
                    $rowcounter = 0;
                @endphp
                @foreach ($data as $row)
                    @php
                        $rowcounter += 1;
                        $ot_description = '';
                        $ot_total_min = '';
                        $count = 0;

                        $count = $row['ot'] ? count($row['ot']) : 0;
                        $modulo = $rowcounter % 2;
                    @endphp

                    @if ($modulo == 0)
                        <tr style='background-color:#EAEDED;'>
                        @else
                        <tr style='background-color:#F8F9F9;'>
                    @endif
                    @foreach ($row['ot'] as $item)
                        @php
                            $ot_description .= $item['ov_desc'] . '<br />';
                            $ot_total_min .= (int) $item['total_minutes'] . '<br />';
                        @endphp
                    @endforeach

                    <td width="30mm" align="left" style="font-size:11px;">
                        {{ $row['attendance']['pmonth'] }} - {{ $row['attendance']['pyear'] }}
                    </td>
                    <td width="12mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['days_work'] == intval($row['attendance']['days_work']) ? intval($row['attendance']['days_work']) : $row['attendance']['days_work'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['absent'] == intval($row['attendance']['absent']) ? intval($row['attendance']['absent']) : $row['attendance']['absent'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['suspension'] == intval($row['attendance']['suspension']) ? intval($row['attendance']['suspension']) : $row['attendance']['suspension'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['late'] == intval($row['attendance']['late']) ? intval($row['attendance']['late']) : $row['attendance']['late'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['undertime'] == intval($row['attendance']['undertime']) ? intval($row['attendance']['undertime']) : $row['attendance']['undertime'] }}
                    </td>
                    <td width="24mm" align="left" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {!! $ot_description !!}
                    </td>
                    <td width="15mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {!! $ot_total_min !!}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['night_diff'] == intval($row['attendance']['night_diff']) ? intval($row['attendance']['night_diff']) : $row['attendance']['night_diff'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['official_business'] == intval($row['attendance']['official_business']) ? intval($row['attendance']['official_business']) : $row['attendance']['official_business'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['rest_days'] == intval($row['attendance']['rest_days']) ? intval($row['attendance']['rest_days']) + intval($row['attendance']['ot_count']) : intval($row['attendance']['rest_days']) + intval($row['attendance']['ot_count']) }}
                    </td>
                    {{-- <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['ot_count'] == intval($row['attendance']['ot_count']) ? intval($row['attendance']['ot_count']) : $row['attendance']['ot_count'] }}
                    </td> --}}
                    <td width="15mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['work_suspension'] == intval($row['attendance']['work_suspension']) ? intval($row['attendance']['work_suspension']) : $row['attendance']['work_suspension'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['work_from_home'] == intval($row['attendance']['work_from_home']) ? intval($row['attendance']['work_from_home']) : $row['attendance']['work_from_home'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'] ==
                        intval($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'])
                            ? intval($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'])
                            : number_format($row['attendance']['vacation_leave'] + $row['attendance']['emergency_leave'], 1) }}

                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['sick_leave'] == intval($row['attendance']['sick_leave']) ? intval($row['attendance']['sick_leave']) : $row['attendance']['sick_leave'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['paternity_leave'] == intval($row['attendance']['paternity_leave']) ? intval($row['attendance']['paternity_leave']) : $row['attendance']['paternity_leave'] }}
                    </td>
                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['bereavement_leave'] == intval($row['attendance']['bereavement_leave']) ? intval($row['attendance']['bereavement_leave']) : $row['attendance']['bereavement_leave'] }}
                    </td>

                    <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['magna_carta_leave'] == intval($row['attendance']['magna_carta_leave']) ? intval($row['attendance']['magna_carta_leave']) : $row['attendance']['magna_carta_leave'] }}
                    </td>
                    <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['unrendered_SH'] == intval($row['attendance']['unrendered_SH']) ? intval($row['attendance']['unrendered_SH']) : $row['attendance']['unrendered_SH'] }}
                    </td>
                    <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['rendered_SH'] == intval($row['attendance']['rendered_SH']) ? intval($row['attendance']['rendered_SH']) : $row['attendance']['rendered_SH'] }}
                    </td>
                    <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['unrendered_LH'] == intval($row['attendance']['unrendered_LH']) ? intval($row['attendance']['unrendered_LH']) : $row['attendance']['unrendered_LH'] }}
                    </td>
                    <td width="16mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['rendered_LH'] == intval($row['attendance']['rendered_LH']) ? intval($row['attendance']['rendered_LH']) : $row['attendance']['rendered_LH'] }}
                    </td>
                    <td width="14mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['monthly_days_work_to_pay'] == intval($row['monthly_days_work_to_pay']) ? intval($row['monthly_days_work_to_pay']) : $row['monthly_days_work_to_pay'] }}
                    </td>
                    <td width="14mm" align="center" style="padding:1px 0 1px 0 ; font-size:11px;">
                        {{ $row['attendance']['total'] == intval($row['attendance']['total']) ? intval($row['attendance']['total']) : $row['attendance']['total'] }}
                    </td>
                    </tr>
                @endforeach
            </tbody>
        </table>



        <footer>
            <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size: 12px;'
                width="100%">
                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>

                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->preparedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->preparedBy->Position }}
                        </p>
                    </td>

                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->notedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->notedBy->Position }}
                        </p>
                    </td>

                </tr>

            </table>
    </page>

</body>

</html>
