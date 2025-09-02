<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>MANPOWER REQUISITION FORM NO: {{ $head->rsno }}</title>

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
            bottom: 40px;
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

    $level = (array) [
        '1' => 'Executive',
        '2' => 'Manager',
        '3' => 'Supervisor',
        '4' => 'Rank & File',
    ];

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div style='position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; background:#7e7e7e;'></div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:185mm; height:8mm; left:16mm; top:0mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>MANPOWER REQUISITION FORM</b>
            </div>

            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:10mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <div
                style='text-align:left; position:absolute; width:110mm; height:10mm; right:0mm; top:15mm; border:solid 0px;'>
                <table style='font-size:13px;' width="100%">
                    <tr>
                        <td width="110mm" style="text-align:left;">
                            <table>
                                <tr>
                                    <td width="110mm" style="text-align:left; font-weight:bold;">
                                        {{ strtoupper($head->branch) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="110mm" style="text-align:left; font-size:10px!important;">
                                        {{ strtoupper($head->BrAddress) }}
                                    </td>
                                </tr>
                            </table>
                        </td>

                    </tr>
                </table>
            </div>

            <div style='position:absolute; width:130mm; height:5mm; left:5mm; top:35mm;'>
                <table style='font-size:13px;' width="100%">
                    <tr>
                        <td width="130mm" style="text-align:left;">
                            <table>
                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Position
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->position }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Department
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->department }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Request for
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->branch }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Purpose
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->purpose }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Nature
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->nature }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="35mm" style="text-align:left;">
                                        Level of Position
                                    </td>
                                    <td width="5mm" style="text-align:left;">
                                        :
                                    </td>
                                    <td width="90mm" style="text-align:left; font-weight:bold;">
                                        {{ $level[$head->levelID] }}
                                    </td>
                                </tr>
                            </table>
                        </td>

                    </tr>
                </table>
            </div>

            <div style='position:absolute; width:50mm; height:5mm; right:5mm; top:30mm;'>
                <table style='font-size:13px;' width="100%">
                    <tr>
                        <td width="50mm" style="text-align:left;">
                            <table style="border: 1px solid black;">
                                <tr>
                                    <td width="20mm" style="text-align:center; background-color:black; color:white; ">
                                        No :
                                    </td>
                                    <td width="30mm"
                                        style="text-align:center; font-weight:bold; border: 1px solid black;">
                                        {{ (int) $head->rsno }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="20mm" style="text-align:center; background-color:black; color:white; ">
                                        Date :
                                    </td>
                                    <td width="30mm"
                                        style="text-align:center; font-weight:bold; border: 1px solid black;">
                                        {{ date('M d, Y', strtotime($head->rsdate)) }}
                                    </td>
                                </tr>
                            </table>
                        </td>

                    </tr>
                </table>
            </div>
        </header>



        <div id="table-container" style="position: relative; top:60mm; bottom:0mm; width:205mm; ">
            <div
                style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>GENERAL INFORMATION</label>
            </div>
            <table width="100%" style="border: 1px solid black; margin-bottom:10px">

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Contractual</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->Contractual ? $head->Contractual : 'Not Indicated' }}
                    </td>
                </tr>

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Replacement</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->replace ? $head->replace : 'Not Indicated' }}
                    </td>
                </tr>

            </table>

            <div
                style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>REQUIREMENTS</label>
            </div>
            <table width="100%" style="border: 1px solid black; margin-bottom:10px ">

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Gender</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->gender ? $head->gender : 'Not Indicated' }}
                    </td>
                </tr>

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Academic Background</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->academic ? $head->academic : 'Not Indicated' }}
                    </td>
                </tr>

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Age Range</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head?->age1 > 0 ? $head?->age1 . ' - ' . $head?->age2 : 'No Age Indicated' }}
                    </td>
                </tr>
                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Salary Range</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head?->salary1 > 0 ? number_format($head?->salary1, 2) . ' - ' . number_format($head?->salary2, 2) : 'No Salary Indicated' }}
                    </td>
                </tr>
                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        No of Personnel Required</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->noofpersonnel ? $head->noofpersonnel : 'Not Indicated' }}
                    </td>
                </tr>

            </table>

            <table width="205mm" style="border: 1px solid black;  margin-bottom:10px">
                <tr>
                    <td width='205mm' colspan="3"
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        <label style='color:#000000; padding:5px;'>WORK EXPERIENCE REQUIRED</label>
                    </td>
                </tr>
                <tr>

                    <td width='205mm' colspan="3" height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->workexp ? $head->workexp : 'Not Indicated' }}
                    </td>
                </tr>



            </table>

        </div>



        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="width: 33%; height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td colspan="1" style="width: 33%;height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td colspan="1" style="width: 33%; height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1"
                        style="width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->requested_by['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->requested_by['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style=" width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->check_by['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->check_by['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->noted_by['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->noted_by['Positn'] }}</p>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="width: 33%; height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        &nbsp;
                    </td>
                    <td colspan="1" style="width: 33%; height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>RECOMMENDING APPROVAL</b>
                    </td>
                    <td colspan="1" style="width: 33%; height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1"
                        style="width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->check_by_1['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->check_by_1['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->recommending['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->recommending['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="width: 33%; border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $head->approveby }}</b> <br />
                        <p style="font-size:8px!important;">
                            {{ $head->approveby == 'CABANGON, D. EDGARD A.'
                                ? 'Chairman and CEO, Eternal Group and Ventures'
                                : 'Chairman and CEO, KIA' }}
                        </p>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="1" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
