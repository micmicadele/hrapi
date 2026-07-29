<?php
function toHoursAndMinutes($totalMinutes)
{
    // Normalize to avoid float precision issues
    $totalMinutes = (int) round($totalMinutes);

    $hours = intdiv($totalMinutes, 60);
    $minutes = $totalMinutes % 60;

    if ($hours > 0 && $minutes > 0) {
        return "{$hours}h {$minutes}m";
    } elseif ($hours > 0 && $minutes == 0) {
        return "{$hours}h";
    } elseif ($hours == 0 && $minutes > 0) {
        return "{$minutes}m";
    }

    return '0m'; // handle 0 case
}
?>
<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>MANAGERS ATTENDANCE SHEET</title>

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
    @php
        $total_count = count($all);
        $curr = 1;
        $page_break = 'always';
    @endphp
    @foreach ($all as $month_range)
        @php
            $raw = $month_range['raw'];

            $summary = $month_range['summary'];

            $curr++;

            if ($curr == $total_count + 1) {
                $page_break = 'never';
            }
        @endphp

        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            @php
                // initialize
                date_default_timezone_set('Asia/Hong_Kong');

            @endphp

            <!-- Define header and footer blocks before your content -->
            <header>
                <div
                    style='color:#222222; text-align:center; position:absolute; width:284mm; height:7mm; left:0mm; top:0mm; border:solid 0px; background:#A7A7A7; font-size:18px;'>
                    <b>MANAGERS ATTENDANCE SHEET</b>
                </div>
                <div style='position:absolute; width:24mm; height:7mm; left:0mm; top:0mm; background:#7e7e7e; '>
                </div>

                {{-- left side --}}
                <div style='position:absolute; left:2mm; top:8mm; font-size:15px;'>
                    <strong>{{ $summary['empid'] }} - {{ $summary['wname'] }}</strong>
                </div>
                <div style='position:absolute; left:2mm; top:13mm; font-size:13px;'>
                    <strong>{{ strtoupper($summary['Division']) }}</strong>
                </div>
                <div style='position:absolute; left:2mm; top:20mm; font-size:10px'>
                    <strong>MONTH - YEAR:
                        {{ strtoupper(date('F', strtotime($summary['period']))) . ' - ' . $summary['pay_year'] }}</strong>
                </div>

                {{-- right side --}}
                <div style='position:absolute; right:2mm; top:8mm; font-size:12px;'>
                    <div class="row">
                        <table class="col" style="border: 1px solid black;">
                            <tr align="center">
                                <th style="padding: 7px;">Required Hours</th>
                                <th style="padding: 7px;">Actual Hours</th>
                                <th style="padding: 7px;">Excess Hours</th>
                                <th style="padding: 7px;">Hours Lost</th>
                                <th style="padding: 7px;">DW</th>
                                <th style="padding: 7px;">ABS</th>
                                <th style="padding: 7px;">OB</th>
                                <th style="padding: 7px;">WFH</th>
                                <th style="padding: 7px;">EL</th>
                                <th style="padding: 7px;">SL</th>
                                <th style="padding: 7px;">VL</th>
                                <th style="padding: 7px;">PML</th>
                                <th style="padding: 7px;">BL</th>
                                <th style="padding: 7px;">HOL</th>
                                <th style="padding: 7px;">RD</th>
                            </tr>
                            <tr align="center" style="border: 1px solid black;">
                                <td>{{ toHoursAndMinutes($summary['required_rendered_hours'], 1) }}</td>
                                <td>{{ toHoursAndMinutes($summary['total_rendered_hours'], 1) }}</td>
                                <td>{{ toHoursAndMinutes($summary['excess_hours'], 1) ?? '-' }}</td>
                                <td>{{ toHoursAndMinutes($summary['lost_hours'], 1) ?? '-' }}</td>
                                <td>{{ $summary['total_days_of_month'] }}</td>
                                <td>{{ $summary['awop'] }}</td>
                                <td>{{ $summary['ob'] }}</td>
                                <td>{{ $summary['wfh'] }}</td>
                                <td>{{ $summary['el'] }}</td>
                                <td>{{ $summary['sl'] }}</td>
                                <td>{{ $summary['vl'] }}</td>
                                <td>{{ $summary['ml'] + $summary['pl'] }}</td>
                                <td>{{ $summary['bl'] }}</td>
                                <td>{{ $summary['hol'] }}</td>
                                <td>{{ $summary['rd'] }}</td>
                            </tr>
                        </table>

                    </div>
                </div>


                <div style='position:absolute; width:284mm; height:7mm; left:0mm; top:26mm;'>
                    <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;'
                        width="100%">
                        <tr>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>{{ strtoupper(date('M', strtotime($summary['period']))) }}</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>IN</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OUT</b>
                            </th>

                            <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>RENDERED HOURS</b>
                            </th>
                            <th width="45mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>REQUIRED HOURS (EXCLUDING LB)</b>
                            </th>
                            <th width="25.8mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>LOST</b>
                            </th>
                            <th width="25.8mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>EXCESS</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>AWOP</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>EL</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>VL</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>SL</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>PML</b>
                            </th>
                            <th width="8.4mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>BL</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>OB</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>WFH</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>RD</b>
                            </th>
                            <th width="14mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                                align='center' bgcolor='E3E3E3'>
                                <b>HOL</b>
                            </th>
                            <th style="font-size:11px; height:6mm; text-align:center; color:#222222;" align='center'
                                bgcolor='E3E3E3'>
                                <b>TID</b>
                            </th>
                        </tr>
                    </table>
                </div>
            </header>

            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php

                        echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>

            <div style="position: relative; top:20mm;">
                <table cellspacing='0' cellpadding='0' width="100%" style='font-size:15px; position:relative; '>
                    @foreach ($raw as $row)
                        <tr style="border:1px solid #A7A7A7">
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px;">
                                {{ date('j D', strtotime($row['trdate'])) }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px;">
                                {{ $row['in1'] ? date('h:i A', strtotime($row['in1'])) : '-- : --' }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['out1'] ? date('h:i A', strtotime($row['out1'])) : '-- : --' }}
                            </td>

                            <td width="30mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['rendered_hours'] == 0 ? '-' : toHoursAndMinutes($row['rendered_hours'], 0) }}
                            </td>
                            <td width="45mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['required_hours'] == 0 ? '-' : toHoursAndMinutes($row['required_hours'], 0) }}
                            </td>
                            <td width="25.8mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['lost_hours'] == 0 ? '-' : toHoursAndMinutes($row['lost_hours'], 0) }}
                            </td>
                            <td width="25.8mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['excess_hours'] == 0 ? '-' : toHoursAndMinutes($row['excess_hours'], 0) }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['awop'] == 0 ? '-' : $row['awop'] }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['el'] == 0 ? '-' : $row['el'] }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['vl'] == 0 ? '-' : $row['vl'] }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['sl'] == 0 ? '-' : $row['sl'] }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ (float) $row['ml'] + (float) $row['pl'] == 0 ? '-' : (float) $row['ml'] + (float) $row['pl'] }}
                            </td>
                            <td width="8.4mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['bl'] == 0 ? '-' : $row['bl'] }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['ob'] == 0 ? '-' : $row['ob'] }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['wfh'] == 0 ? '-' : $row['wfh'] }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['is_rest_day'] == 0 ? '-' : $row['is_rest_day'] }}
                            </td>
                            <td width="14mm" align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['hol'] == 0 ? '-' : $row['hol'] }}
                            </td>
                            <td align="center" style="padding-top:1mm; font-size:9px; ">
                                {{ $row['timeid'] }}
                            </td>
                        </tr>
                    @endforeach

            </div>
            <div style="page-break-after: {{ $page_break }};"> </div>
        </page>
    @endforeach
</body>

</html>
