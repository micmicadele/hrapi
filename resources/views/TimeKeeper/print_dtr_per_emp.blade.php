<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DTR - PER EMPLOYEE</title>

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
            content: "Page: " counter(page) " / " attr(data-total-pages);
        }
    </style>
</head>

@php

    $company_logos = (array) [
        'EGMPC' => 'eg_logo.png',
        'CREMATORY' => 'ecc_logo.png',
        'MORTUARY' => 'chapels.png',
        'VENTURES' => 'batven.png',
        'KIA' => 'primelegacy.png',
        'GARDEN PAWS' => 'pawcrem.png',
    ];

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#222222; text-align:left; position:absolute; width:191mm; height:7mm; left:14mm; top:0mm; border:solid 0px; background:lightgray; font-size:17px;'>
                <b>&nbsp; DAILY TIME RECORD - PER EMPLOYEE</b>
            </div>
            <div style='position:absolute; width:14mm; height:7mm; left:0mm; top:0mm; background:#A7A7A7; '>
            </div>

            {{-- left side --}}
            <div style='position:absolute; left:2mm; top:7mm; font-size:18px;'>
                <img style="margin: 2px;"
                    src={{ isset($company_logos[$head->Company]) ? $company_logos[$head->Company] : 'eg_logo.png' }}
                    height="50" />
            </div>


            {{-- right side --}}
            <div style='position:absolute; right:2mm; top:12mm; font-size:12px;'>
                <strong>{{ strtoupper($head->Division) }}</strong>
            </div>

<<<<<<< HEAD
            <div style='position:absolute; width:205mm; height:7mm; left:0mm; top:20mm;'>
=======
            <div style='position:absolute; height:7mm; left:0mm; top:20mm;'>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                <table cellspacing='0' cellpadding='0' style='font-size:11px;' width="100%">
                    <tr>
                        <td width="13mm">ID</td>
                        <td width="2mm">:</td>
                        <td width="55mm" style="font-weight:bold">{{ $head->EmpID }}</td>
                        <td width="100mm">&nbsp;</td>
                        <td width="13mm">From</td>
                        <td width="2mm">:</td>
                        <td width="15mm" style="font-weight:bold">{{ $head->start_period }}</td>
                    </tr>
                    <tr>
                        <td width="13mm">Name</td>
                        <td width="2mm">:</td>
                        <td width="55mm" style="font-weight:bold">{{ $head->Wname }}</td>
                        <td width="100mm">&nbsp;</td>
                        <td width="13mm">To</td>
                        <td width="2mm">:</td>
                        <td width="15mm" style="font-weight:bold">{{ $head->end_period }}</td>

                    </tr>
                </table>
            </div>

<<<<<<< HEAD
            <div style='position:absolute; width:200mm; height:7mm; left:0mm; top:30mm;'>
=======
            <div style='position:absolute; height:7mm; left:0mm; top:30mm;'>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>DAY</b>
                        </th>
                        <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                        <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="30mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                        <th width="50mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>PARTICULARS</b>
                        </th>
                    </tr>


                    @foreach ($data->rows as $dt)
                        @php
                            $row = (object) $dt;

                            $particulars = '';

                            $wfh = trim($row?->wfh);

                            if ((float) $wfh > 0) {
                                $particulars = $particulars . ' WFH';
                            }

                            $late = trim($row?->late);
                            if ((float) $late > 0) {
                                $particulars = $particulars . ' Late:' . $late;
                            }

                            $ut = trim($row?->ut);
                            if ((float) $ut > 0) {
                                $particulars = $particulars . ' UT:' . $ut;
                            }

                            $ot = trim($row?->ot);
                            if ((float) $ot > 0) {
                                $particulars = $particulars . ' OT:' . $ot;
                            }
                            $vl = trim($row?->vl);
                            if ((float) $vl > 0) {
                                $particulars = $particulars . ' VL:' . $vl;
                            }
                            $sl = trim($row?->sl);
                            if ((float) $sl > 0) {
                                $particulars = $particulars . ' SL:' . $sl;
                            }
                            $el = trim($row?->el);
                            if ((float) $el > 0) {
                                $particulars = $particulars . ' EL:' . $el;
                            }

                            $mcl = trim($row?->mcl);
                            if ((float) $mcl > 0) {
<<<<<<< HEAD
                                $particulars = $particulars . ' MCL:' . $el;
=======
                                $particulars = $particulars . ' MCL:' . $mcl;
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                            }

                            $abs = trim($row?->absent);
                            if ((float) $abs > 0) {
                                $particulars = $particulars . ' AWOP:' . $abs;
                            }

                            $sus = trim($row?->sus);
                            if ((float) $sus > 0) {
                                $particulars = $particulars . ' Suspended';
                            }

                            $ob = trim($row?->ob);
                            if ((float) $ob > 0) {
                                $particulars = $particulars . ' OB';
                            }

                            $rd = trim($row?->is_rest_day);
                            if ((float) $rd > 0) {
                                $particulars = $particulars . ' REST DAY';
                            }

                            $wsus = trim($row?->is_work_sus);
                            if ((float) $wsus > 0) {
                                $particulars = $particulars . ' WORK SUSPENSION';
                            }

                            $early_dismiss = trim($row?->is_early_dismissal);
                            if ((float) $early_dismiss > 0) {
                                $particulars = $particulars . ' EARLY DISMISSAL';
                            }

                        @endphp
                        @php
                            // blue if rd coral if work sus and brown if early dismissal
                            $style =
                                $rd > 0
                                    ? 'background-color:lightblue;'
                                    : ($wsus > 0
                                        ? 'background-color:lightcoral;'
                                        : ($early_dismiss > 0
                                            ? 'background-color:burlywood;'
                                            : ''));
                        @endphp
                        <tr style="border:1px solid #A7A7A7; font-weight:bolder; {{ $style }}">

<<<<<<< HEAD
                            <td width="25mm" align="left"
                                style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                                {{ date('m/d-D', strtotime($row->trdate)) }}
                            </td>
                            <td width="25mm" align="center"
=======
                            <td width="30mm" align="left"
                                style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                                {{ date('m/d-D', strtotime($row->trdate)) }}
                            </td>
                            <td width="30mm" align="center"
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7">
                                {{ $row->in1 ? date('m/d - h:i A', strtotime($row->in1)) : '-- : --' }} <br />
                                {{ $row->in1Loc }}
                            </td>
<<<<<<< HEAD
                            <td width="25mm" align="center"
=======
                            <td width="30mm" align="center"
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->out1 ? date('m/d - h:i A', strtotime($row->out1)) : '-- : --' }}<br />
                                {{ $row->out1Loc }}
                            </td>
<<<<<<< HEAD
                            <td width="25mm" align="center"
=======
                            <td width="30mm" align="center"
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->in2 ? date('m/d - h:i A', strtotime($row->in2)) : '-- : --' }}<br />
                                {{ $row->in2Loc }}
                            </td>
<<<<<<< HEAD
                            <td width="25mm" align="center"
=======
                            <td width="30mm" align="center"
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->out2 ? date('m/d - h:i A', strtotime($row->out2)) : '-- : --' }}<br />
                                {{ $row->out2Loc }}
                            </td>
<<<<<<< HEAD
                            <td width="75mm" align="left"
=======
                            <td width="50mm" align="left"
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                style="padding-top:1mm; padding-left:2mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $particulars }}
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>

        </header>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                    echo date('j-F Y h:i a'); ?> | PeopleHub
                            |
                            DTR - Per Employee</b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                            data-total-pages={{ 1 }}></strong>
                    </td>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
