<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Internship (OJT DTR Form)</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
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


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead>

                <tr>
                    <th colspan="8" style="text-align: center;">
                        <div style=' left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS MEMORIAL PARK CORPORATION</strong>
                        </div>

                        <div style=' left:2mm; font-size:14px;'>
                            Attendance Sheet
                        </div>
                        <br />

                    </th>
                </tr>

                <tr>
                    <th colspan="8">
                        <table width="100%">
                            <tr style=" font-size:11px;">
                                <th width="14%" style="padding:1mm; text-align: left;">Name</th>
                                <th colspan="4" style="padding:1mm; padding-left: 2px;">{{ $head->fullname }}</th>
                            </tr>

                            <tr style=" font-size:11px;">
                                <th width="14%" style="padding:1mm; text-align: left;">Position</th>
                                <th colspan="4" style="padding:1mm; padding-left: 2px;">ON-THE-JOB-TRAINEE/S (OJT)
                                    {{ $head->role ? '[' . $head->role . ']' : '' }}</th>
                            </tr>

                            <tr style=" font-size:11px;">
                                <th width="14%" style="padding:1mm; text-align: left;">Company</th>
                                <th colspan="4" style="padding:1mm; padding-left: 2px;">{{ trim($head->division) }}
                                </th>
                            </tr>

                            <tr style=" font-size:11px;">
                                <th width="14%" style="padding:1mm; text-align: left;">Department</th>
                                <th colspan="4" style="padding:1mm; padding-left: 2px;">{{ $head->department }}</th>
                            </tr>

                            {{-- section 2 --}}
                            <tr style=" font-size:11px;">
                                <th width="14%" style="padding:1mm; text-align: left;">Schedule</th>
                                <th width="46%" colspan="2" style="padding:1mm; padding-left: 2px;">
                                    {{ $head?->schedule ?? '' }}
                                </th>
                                <th width="20%" style="padding:1mm; text-align: left;">Target Hours:
                                    {{ $head->required_hours }}
                                </th>
                                <th width="20%" style="padding:1mm; text-align: left;">Remaining Hours:
                                    {{ $head?->rendered_hours ? round($head->required_hours - $head->rendered_hours, 2) : 0 }}
                                </th>
                            </tr>

                        </table>
                    </th>

                </tr>

                {{-- header --}}
                <tr style=" font-size:12px;">
                    <th width="15%" style="text-align:center; padding:1mm;">DATE</th>
                    <th width="10%" style="text-align:center; padding:1mm;">ALLOWANCE</th>
                    <th width="22.5%" colspan="2" style="text-align:center; padding:1mm;">TIME IN</th>
                    <th width="22.5%" colspan="2" style="text-align:center; padding:1mm;">TIME OUT</th>
                    <th width="10%" style="text-align:center; padding:1mm;">HOURS</th>
                    <th width="20%" style="text-align:center; padding:1mm;">OVERTIME</th>
                </tr>
            </thead>

            <tbody>

                @php
                    $total_hours_on_period = 0;
                    $total_ot_on_period = 0;
                    $total_allowance = 0;
                @endphp

                @if (count($data) == 0)
                    <tr style="border:1px solid #A7A7A7; font-weight:bolder; ">
                        <td align="center" colspan="6"
                            style="padding-top:1mm; padding-left:1mm; font-size:13px; border:1px solid #A7A7A7;">
                            No Records Found
                        </td>
                    </tr>
                @endif

                @foreach ($data as $dt)
                    @php
                        $total_hours_on_period += $dt?->rendered_hours ? $dt->rendered_hours : 0;
                        $total_ot_on_period += $dt?->overtime ? $dt->overtime : 0;
                        $total_allowance += $dt?->allowance ? $dt->allowance : 0;
                    @endphp

                    <tr style="border:1px solid #A7A7A7; font-weight:bolder; ">

                        <td align="left"
                            style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                            {{ date('M j - D, Y', strtotime($dt->trdate)) }}
                        </td>

                        <td align="right"
                            style="padding-top:1mm; padding-right:1mm; font-size:9px; border:1px solid #A7A7A7;">
                            {{ number_format($dt?->allowance ? $dt->allowance : 0.0, 2) }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px;">
                            {{ $dt->late_minutes > 0 ? '(LT: ' . (int) $dt->late_minutes . ')' : '' }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7">
                            {{ $dt->LogIn ? $dt->LogIn : '-- : --' }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                            {{ $dt->LogOut ? $dt->LogOut : '-- : --' }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px; ">
                            {{ $dt->undertime_minutes > 0 ? '(UT: ' . (int) $dt->undertime_minutes . ')' : '' }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                            {{ $dt?->hr_to_display ? $dt->hr_to_display : '' }}
                        </td>
                        <td align="center" style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                            {{ $dt?->ot_to_display ? $dt->ot_to_display : '' }}
                        </td>

                    </tr>
                @endforeach
            </tbody>

            @if (count($data) > 0)
                <tfoot>
                    <tr>
                        <th style=" font-size:11px; text-align:center;">TOTAL ALLOWANCE</th>
                        <th style=" font-size:11px; padding-right:1mm; text-align: right;">
                            {{ number_format($total_allowance, 2) }}
                        </th>
                        <th style="font-size:11px; text-align:right;  padding-right:1mm;" colspan="4">Total Rendered
                            Hours:
                        </th>

                        <th style=" font-size:11px; text-align:center;">
                            {{ round($total_hours_on_period, 2) }}
                        </th>
                        <th style=" font-size:11px; text-align:center;">Total OT: {{ round($total_ot_on_period, 2) }}
                        </th>
                    </tr>
                </tfoot>
            @endif

        </table>


        <footer>
            <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size: 12px;'
                width="100%">
                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Checked & Prepared By</b>
                    </td>
                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Certified By</b>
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
                        <b>{{ $signatories->approvedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->approvedBy->Position }}
                        </p>
                    </td>

                </tr>

            </table>
        </footer>
    </page>
</body>

</html>
