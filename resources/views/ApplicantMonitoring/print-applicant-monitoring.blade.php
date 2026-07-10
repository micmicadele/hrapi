<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>APPLICANT MONITORING - MRF NUMBER: {{ $head->mrfID }}</title>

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
            height: 10px;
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

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div style='position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; background:#7e7e7e;'></div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:185mm; height:8mm; left:16mm; top:0mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>APPLICANT INFORMATION</b>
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

            <div style='position:absolute; width:80mm; height:5mm; right:5mm; top:30mm;'>
                <table style='font-size:13px;' width="100%">
                    <tr>
                        <td width="80mm" style="text-align:left;">
                            <table style="border: 1px solid black;">
                                <tr>
                                    <td width="40mm" style="text-align:center; background-color:black; color:white; ">
                                        MRF # :
                                    </td>
                                    <td width="40mm"
                                        style="text-align:center; font-weight:bold; border: 1px solid black;">
                                        {{ $head->mrfID }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width="40mm" style="text-align:center; background-color:black; color:white; ">
                                        APPLICANT #:
                                    </td>
                                    <td width="40mm"
                                        style="text-align:center; font-weight:bold; border: 1px solid black;">
                                        {{ $head->id }}
                                    </td>
                                </tr>
                            </table>
                        </td>

                    </tr>
                </table>
            </div>
        </header>



        <div id="table-container" style="position: relative; top:30mm; bottom:0mm; width:205mm; ">
            <div
                style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>GENERAL INFORMATION</label>
            </div>
            <table width="100%" style="border: 1px solid black; margin-bottom:10px">

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Applicant Name</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->lastName . ', ' . $head->firstName . ' ' . ($head->middleName ? $head->middleName : '') }}
                    </td>
                </tr>

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Position Applied for</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->position ? $head->position : 'Not Indicated' }}
                    </td>
                </tr>
                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Salary</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->salary ? number_format($head->salary, 2) : 'Not Indicated' }}
                    </td>
                </tr>

                <tr>
                    <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Additional Remarks</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='145mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->remarks ? $head->remarks : 'No Remarks' }}
                    </td>
                </tr>
            </table>


            <div
                style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>APPLICATION STATUS</label>
            </div>
            <table width="100%" style="border: 1px solid black; margin-bottom:10px">

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        HR Interview</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->hrInterview ? $head->hrInterview : '' }}
                    </td>
                </tr>
                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        HR Interview Date</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->interviewDate ? date('M d, Y', strtotime($head->interviewDate)) : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Department Head Interview</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->deptHeadInterview ? $head->deptHeadInterview : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Department Head Interview Date</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->deptHeadInterviewDate ? date('M d, Y', strtotime($head->deptHeadInterviewDate)) : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        President Approval Date</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->presidentApprovalDate ? date('M d, Y', strtotime($head->presidentApprovalDate)) : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Pre-Employment Date</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->preEmpDate ? date('M d, Y', strtotime($head->preEmpDate)) . ($head->preEmpDateTo ? ' to ' . date('M d, Y', strtotime($head->preEmpDateTo)) : '') : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Pre-Employment Status</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->preEmpStatus ? $head->preEmpStatus : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Background Investigation Status</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->BIreport ? $head->BIreport : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Target Hiring Date</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->targetHiringdate ? date('M d, Y', strtotime($head->targetHiringdate)) : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        Date Hired</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->dateHired ? date('M d, Y', strtotime($head->dateHired)) : '' }}
                    </td>
                </tr>

                <tr>
                    <td width='60mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                        No. of days it took for it to be filled</th>
                    <td width='5mm' height='15' style="padding:5px; text-align:center; font-size:11px;">:</td>
                    <td width='130mm' height='15'
                        style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                        {{ $head->no_of_days ? $head->no_of_days . ' ' . ($head->no_of_days >= 2 ? ' Days' : 'Day') : '' }}
                    </td>
                </tr>
            </table>
        </div>



        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
