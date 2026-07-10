<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>OFFICIAL BUSINESS TRIP FORM</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        header {
            position: fixed;
            top: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: 60px;
            left: 0px;
            right: 0px;
            height: 70px;
        }

        .page-number:before {
            content: "Page: " counter(page) "/1";
        }

        hr.linebr {
            border-top: 2px dotted black;
        }
    </style>
</head>

@php

    $logo = 'eg_logo';

    if ($employee_details->Company == 'VENTURES') {
        $logo = 'primelegacy.png';
    } elseif ($employee_details->Company == 'CREMATORY') {
        $logo = 'batven.png';
    } elseif ($employee_details->Company == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif ($employee_details->Company == 'KIA') {
        $logo = 'ecc_logo.png';
    } else {
        $logo = 'eg_logo.png';
    }

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:absolute; width:14mm; height:8mm; left:0mm; top:0mm; background:#7e7e7e;'></div>

            <div
                style='color:#222222; padding-left:15px; vertical-align:center; text-align:left; position:absolute; width:190mm; height:8mm; left:15mm; top:0mm; border:solid 0px; background:#e0dede; font-size:17px;'>
                <b>OFFICIAL BUSINESS TRIP</b>
            </div>
            <div
                style='text-align:left; position:absolute; width:215mm; height:10mm; left:0mm; top:5mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:70mm; height:10mm; left:135mm; top:10mm; border:solid 0px; font-size:12px;'>
                <b>{{ strtoupper(strtolower($employee_details->BrLoc)) }}</b>
                <p style="word-break:break-all; font-size:8px;">
                    {{ strtoupper(strtolower($employee_details->BrAddress)) }}</p>
            </div>
            <!-- ee details -->

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:215mm; left:15mm; top:25mm; border:solid 0px; font-size:14px;'>
                <table width="100%">
                    <tr>
                        <td width='20mm' style="text-align:left;padding:5px; font-size:12px; font-weight:bold; ">
                            Name
                        </td>

                        <td width='5mm' style="text-align:left; padding:5px;font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left;padding:5px; font-size:12px; ">
                            {{ $employee_details->Wname }}
                        </td>
                    </tr>
                    <tr>
                        <td width='20mm' style="text-align:left;padding:5px; font-size:12px;  font-weight:bold;">
                            Department
                        </td>
                        <td width='5mm' style="text-align:left;padding:5px; font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left;padding:5px;font-size:12px; ">
                            {{ $employee_details->Department }}
                        </td>
                    </tr>
                    <tr>
                        <td width='20mm' style="text-align:left;padding:5px;font-size:12px;  font-weight:bold;">
                            Division
                        </td>
                        <td width='5mm' style="text-align:left; padding:5px;font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left;padding:5px; font-size:12px; ">
                            {{ $employee_details->BrLoc }}
                        </td>
                    </tr>
                </table>
            </div>

        </header>

        <div id="table-container"
            style="position: relative; top:55mm; bottom:0mm; left:15mm; right:15mm; width:175mm; ">
            <div
                style="width: 40mm; border-top:1px solid black; border-right:1px solid black; border-left:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>TRAVEL DETAILS</label>
            </div>
            <table width="175mm" style="border: 1px solid black; font-size:13px;">
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold; ">
                        Place / Origin
                    </td>

                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ $details->Origin }} <br />

                        <table>

                            <tr>
                                <td>(Departure) - Guard:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                                <td> &nbsp;Time:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                            </tr>
                            <tr>

                                <td>(Arrival) - &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Guard:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                                <td> &nbsp;Time:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Destination
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ $details->Destination }} <br />
                        <table>
                            <tr>

                                <td>(Arrival) - &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Guard:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                                <td> &nbsp;Time:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                            </tr>
                            <tr>

                                <td>(Departure) - Guard:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                                <td> &nbsp;Time:
                                    [
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;]
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Departure Date and Time
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;   ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ date('m/d/Y H:i A', strtotime($details->DepDate)) }}
                    </td>
                </tr>

                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Estimated No. of Day(s)
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ is_int(intval($details->EstNoDays)) ? intval($details->EstNoDays) : number_format($details->EstNoDays, 1) }}
                    </td>
                </tr>
            </table>

            {{-- travel expenses --}}
            <div
                style="width: 40mm; margin-top:5mm; border-top:1px solid black; border-right:1px solid black; border-left:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>TRAVEL EXPENSES</label>
            </div>
            <table width="175mm" style="border: 1px solid black; font-size:13px;">
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px; font-weight:bold; ">
                        Per Diem
                    </td>

                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ number_format($details->PerDiem, 2) }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Transportation
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ number_format($details->Transpo, 2) }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Hotel
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;   ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ number_format($details->Hotel, 2) }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Others
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;   ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ number_format($details->Others, 2) }}
                    </td>
                </tr>

                <tr>
                    <td width='40mm' style="text-align:left; padding:10px;   font-weight:bold;">
                        Total
                    </td>
                    <td width='5mm' style="text-align:left; padding:10px;  ">
                        :</td>
                    <td width='100mm' style="text-align:left; padding:10px;  ">
                        {{ number_format($details->Others + $details->PerDiem + $details->Hotel + $details->Transpo, 2) }}
                    </td>
                </tr>
            </table>

            {{-- purpose --}}
            <div
                style="width: 175mm; margin-top:5mm; border-top:1px solid black; border-right:1px solid black; border-left:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>PURPOSE</label>
            </div>
            <table width="175mm" style="border: 1px solid black; font-size:13px;">
                <tr>

                    <td width="145mm" style="text-align:left; height:10mm; padding:10px">
                        {{ trim($details->Purpose) }}
                    </td>
                </tr>
            </table>
        </div>


        <footer>
            <table class='page_footer' style='width: 100%; font-size:11px; '>
                <tr>
                    <td colspan="1" width='25%'
                        style="height:4mm;border: 1px solid #7e7e7e; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>

                    <td colspan="1" width='25%'
                        style="height:4mm; border: 1px solid #7e7e7e;text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td colspan="1" width='25%'
                        style="height:4mm; border: 1px solid #7e7e7e;text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                    <td colspan="1" width='25%'
                        style="height:4mm; border: 1px solid #7e7e7e;text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>ACKNOWLEDGED BY</b>
                    </td>
                </tr>

                <tr>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories['prepared_by'] ? $signatories['prepared_by']->Wname : '' }}</b>

                    </td>

                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories['noted_by'] ? $signatories['noted_by']->Wname : '' }}</b>

                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories['approved_by'] ? $signatories['approved_by']->Wname : '' }}</b>

                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $details->ContactName }}</b>

                    </td>
                </tr>
                <tr>
                    <td colspan="1"
                        style="height:4mm;border: 1px solid #7e7e7e; text-align:center; color:#222222; font-size:8px!important;"
                        bgcolor='E3E3E3'>

                        {{ $signatories['prepared_by'] ? $signatories['prepared_by']->Positn : '' }}
                    </td>


                    <td colspan="1"
                        style="height:4mm;border: 1px solid #7e7e7e; text-align:center; color:#222222; font-size:8px!important;"
                        bgcolor='E3E3E3'>

                        {{ $signatories['noted_by'] ? $signatories['noted_by']->Positn : '' }}
                    </td>

                    <td colspan="1"
                        style="height:4mm;border: 1px solid #7e7e7e; text-align:center; color:#222222; font-size:8px!important;"
                        bgcolor='E3E3E3'>

                        {{ $signatories['approved_by'] ? $signatories['approved_by']->Positn : '' }}
                    </td>
                    <td colspan="1"
                        style="height:4mm;border: 1px solid #7e7e7e; text-align:center; color:#222222; font-size:8px!important;"
                        bgcolor='E3E3E3'>

                        CONTACT PERSON
                    </td>
                </tr>

                <tr style="border-top: solid 1px #A7A7A7;">
                    <td colspan="3" style='text-align: left; font-size:9px;'><b>PeopleHub | Run
                            date:<?php echo date('j-F Y h:i a'); ?>
                            |
                            OFFICIAL BUSINESS TRIP FORM RECORD # {{ $details->RecordNo }}</b></td>
                    <td style='text-align: right;  font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
