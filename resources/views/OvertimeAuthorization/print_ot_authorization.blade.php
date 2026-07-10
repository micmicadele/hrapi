<!doctype html>
<div?php /*Just for your server-side code*/ header('Content-Type: text/html; charset=ISO-8859-1'); ?>
    <html lang="en">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVERTIME AUTHORIZATION</title>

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
                height: 110px;
            }

            .page-number:before {
                content: "Page: " counter(page);
            }
        </style>
    </head>
    @php
        $logo = 'eg_logo.png';

        if (trim($head->Company) == 'VENTURES') {
            $logo = 'batven.png';
        } elseif (trim($head->Company) == 'CREMATORY') {
            $logo = 'ecc_logo.png';
        } elseif (trim($head->Company) == 'MORTUARY') {
            $logo = 'chapels.png';
        } elseif (trim($head->Company) == 'KIA') {
            $logo = 'primelegacy.png';
        } elseif (trim($head->Company) == 'GARDEN PAWS') {
            $logo = 'pawcrem.png';
        } else {
            $logo = 'eg_logo.png';
        }

        $status = (array) [
            '0' => 'Pending',
            '1' => 'Approved',
            '2' => 'Disapproved',
        ];
    @endphp

    <body>
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <header>
                <div
                    style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                    <img style="margin: 5px;" src={{ $logo }} height=70 />
                </div>

                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:22mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                    <b>OVERTIME AUTHORIZATION</b>
                </div>
                <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:22mm; background:#7e7e7e; '></div>
                <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:22mm; background:#7e7e7e; '></div>

                {{-- vdate --}}
                <div
                    style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px; font-size:12px;'>
                    <b>{{ $head->BrLoc }}</b>
                </div>
                {{-- header --}}
                <div style='position:absolute; width:200mm; height:5mm; left:5mm; top:37mm;'>
                    <table style='font-size:11px;' width="100%">
                        <tr>
                            <td width="100mm" style="text-align:left;">
                                <table>
                                    <tr>
                                        <td width="25mm" style="text-align:left;">
                                            FROM
                                        </td>
                                        <td width="1mm" style="text-align:center;">
                                            :
                                        </td>
                                        <td width="75mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->start }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td width="25mm" style="text-align:left;">
                                            TO
                                        </td>
                                        <td width="1mm" style="text-align:center;">
                                            :
                                        </td>
                                        <td width="75mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->end }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                            <td width="100mm" style="text-align:left;">
                                <table>
                                    <tr>
                                        <td width="25mm" style="text-align:left;">
                                            Date Generated
                                        </td>
                                        <td width="1mm" style="text-align:center;">
                                            :
                                        </td>
                                        <td width="75mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->date_generated }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td width="25mm" style="text-align:left;">
                                            Date of Overtime
                                        </td>
                                        <td width="1mm" style="text-align:center;">
                                            :
                                        </td>
                                        <td width="75mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->date_ot }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
            </header>

            <div id="table-container" style="position: relative; top:34mm; bottom:0mm; width:200mm; ">

                <div
                    style="width: 40mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                    <label style='color:#000000'>DETAILS</label>
                </div>
                <table width="100%" cellspacing=3 cellpadding=0
                    style="border:1px solid #A7A7A7; background-color:#00f; font-size:12px;">
                    <tr style="border:1px solid #A7A7A7; text-align:center;">
                        <th width="5%" style="color:white;">No.</th>
                        <th width="25%" style="color:white;">Name of Employee</th>
                        <th width="20%" style="color:white;">Department</th>
                        <th width="20%" style="color:white;">Purpose</th>
                        <th width="10%" style="color:white;">From</th>
                        <th width="10%" style="color:white;">To</th>
                        <th width="10%" style="color:white;">Status</th>
                    </tr>
                </table>

                <table width="100%" cellspacing=0 cellpadding=0 style="font-size:10px;">
                    @php
                        $row_count = 0;
                        $page_breaker = 0;
                        $purpose_count = 0;
                    @endphp
                    @foreach ($data as $ot_details)
                        @php
                            $row_count++;
                            $remainder = $row_count % 2;
                            $purpose_count = intval(strlen($ot_details->purpose) / 35) + 1;
                            $department_count = intval(strlen($ot_details->Department) / 20) + 1;

                            $purpose_count += intval(strlen($ot_details->purpose) % 35) > 0 ? 1 : 0;
                            $department_count += intval(strlen($ot_details->Department) % 20) > 0 ? 1 : 0;

                            if ($department_count > $purpose_count) {
                                $page_breaker += $department_count;
                            } else {
                                $page_breaker += $purpose_count;
                            }
                        @endphp
                        @if ($remainder > 0)
                            <tr style="background-color: #ddd;">
                            @else
                            <tr style="background-color: #fff; ">
                        @endif

                        <td width=" 5%" style="text-align: center;  padding-top:5px; padding-bottom:5px;">
                            {{ $row_count }} </td>
                        <td width="25%" style="text-align: left;  padding-top:5px; padding-bottom:5px;">
                            {{ $ot_details->Wname }}</td>
                        <td width="20%" style="text-align: left;  padding-top:5px; padding-bottom:5px;">
                            {{ $ot_details->Department }}</td>
                        <td width="20%" style="text-align: left;  padding-top:5px; padding-bottom:5px;">
                            {{ $ot_details->purpose }} </td>
                        <td width="10%" style="text-align: center;  padding-top:5px; padding-bottom:5px;">
                            {{ date('n-j h:i A', strtotime($ot_details->starttime)) }}</td>
                        <td width="10%" style="text-align: center;  padding-top:5px; padding-bottom:5px;">
                            {{ date('n-j h:i A', strtotime($ot_details->endtime)) }}</td>
                        <td width="10%" style="text-align: center;  padding-top:5px; padding-bottom:5px;">
                            {{ $status[$ot_details->FinalStatus] }} </td>
                        </tr>

                        <!-- PAGE BREAK -->
                        @if ($page_breaker >= 30 && $page_breaker > 40)
                            </tr>
                </table>
            </div>
            <footer
                style="position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 10px;">
                <table class='page_footer' style='width: 100%; font-size:12px; '>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | Overtime Authorization</b></td>
                        <td class="page-number" style='text-align: right; width: 50%; font-size:9px;'></td>
                    </tr>

                </table>
            </footer>
            <!-- break -->
            <div style="page-break-after: always;"></div>

            <div id="table-container" style="position: relative; top:0mm; bottom:0mm; width:200mm; ">

                <div
                    style="width: 40mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                    <label style='color:#000000'>DETAILS</label>
                </div>
                <table width="100%" cellspacing=3 cellpadding=0
                    style="border:1px solid #A7A7A7; background-color:#00f; font-size:12px;">
                    <tr style="border:1px solid #A7A7A7; text-align:center;">
                        <th width="5%" style="color:white;">No.</th>
                        <th width="25%" style="color:white;">Name of Employee</th>
                        <th width="20%" style="color:white;">Department</th>
                        <th width="20%" style="color:white;">Purpose</th>
                        <th width="10%" style="color:white;">From</th>
                        <th width="10%" style="color:white;">To</th>
                        <th width="10%" style="color:white;">Status</th>
                    </tr>
                </table>

                <table width="100%" cellspacing=0 cellpadding=0 style="font-size:10px;">

                    <!-- END PAGE BREAK -->
                    @php
                        $page_breaker = 0;
                    @endphp
                    @endif
                    @endforeach
                </table>
            </div>

            <footer>
                <table class='page_footer' style='width: 100%; font-size:12px; '>

                    <tr style="border: 1px solid #7e7e7e">
                        <td width="50%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>PREPARED BY</b>
                        </td>
                        <td width="50%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>APPROVED BY</b>
                        </td>

                    </tr>

                    <tr style="border: 1px solid #7e7e7e">
                        <td width="50%" colspan="1"
                            style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                            <b>{{ $signatories['Prepared']->Wname }}</b> <br />
                            <p style="font-size:8px!important;">{{ $signatories['Prepared']->Positn }}</p>
                        </td>
                        <td width="50%" colspan="1"
                            style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                            <b>{{ $signatories['Approved']->Wname }}</b> <br />
                            <p style="font-size:8px!important;">{{ $signatories['Approved']->Positn }}</p>
                        </td>

                    </tr>
                    <tr style="border: 1px solid #7e7e7e">
                        <td width="100%" colspan="2"
                            style="border: 1px solid #7e7e7e; height:10mm; text-align:left; font-size:10px; vertical-align: center!important;">
                            RECEIVED BY:
                        </td>

                    </tr>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | Overtime Authorization</b></td>
                        <td class="page-number" style='text-align: right; width: 50%; font-size:9px;'></td>

                    </tr>
                </table>
            </footer>

        </page>

    </body>

    </html>
