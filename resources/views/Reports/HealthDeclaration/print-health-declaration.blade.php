<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>HEALTH DECLARATION FORM</title>

<head>
    {{-- <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"> --}}

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        table {
            width: 100%;
            border-spacing: 5px;
        }

        .title {
            background-color: #ddd;
            text-align: center;
            font-size: 13px;
        }

        .print-font {
            font-family: Courier;
            font-size: 13px;
        }

        .tab {
            text-indent: 40px;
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
            <div style="position:absolute; left:63mm; top:0mm; width:20mm; height:6mm;"><img src="hrmd_logo.png" width=300
                    height=100 /></div>
            <div class="title" style="position:absolute; left:5mm; top:25mm; width:195mm; height:7mm;"><strong>EMPLOYEE
                    CHECKLIST FOR COVID-19 INFECTION</strong></div>
        </header>

        <div style="position:absolute; left:0mm; top:35mm;">
            <table>
                <tr>
                    <td>Form Number</td>
                    <td>:&nbsp;</td>
                    <td style="border-bottom:0.5px solid #000" width="" class="print-font"><b>
                            {{ $data->uid }}</b>
                    </td>
                </tr>

                <tr>
                    <td>Date</td>
                    <td>:&nbsp;</td>
                    <td style="border-bottom:0.5px solid #000" width="" class="print-font"><b>
                            {{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $data->TrDate))) }}</b>
                    </td>
                </tr>

            </table>
        </div>

        <div style="position:absolute; left:10mm; top:55mm;">
            <table>
                <tr>
                    <td>1.</td>
                    <td>&nbsp;</td>
                    <td>Do you have any of the following?</td>
                </tr>
            </table>
        </div>

        <div style="position:absolute; left:25mm; top:65mm;">
            <table>
                <tr>
                    <td>a.</td>
                    <td>Cough</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->Cough > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 />
                    </td>
                </tr>
                <tr>
                    <td>b.</td>
                    <td>Colds</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->Colds > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
                <tr>
                    <td>c.</td>
                    <td>Sore Throat</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->SoreThroat > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
                <tr>
                    <td>d.</td>
                    <td>Shortness of breath</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->ShortnessofBreath > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 />
                    </td>
                </tr>
                <tr>
                    <td>e.</td>
                    <td>Diarrhea</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->Diarrhea > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
                <tr>
                    <td>f.</td>
                    <td>Loss of smell</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->LossofSmell > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
                <tr>
                    <td>g.</td>
                    <td>Loss of taste</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->LossofTaste > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
                <tr>
                    <td>h.</td>
                    <td>Chills</td>
                    <td>:</td>
                    <td>&nbsp;<img src={{ $data->Chills > 0 ? 'withcheck.JPG' : 'check.JPG' }} width=15 /></td>
                </tr>
            </table>
        </div>

        <div style="position:absolute; left:0mm; top:135mm;">
            <p class="tab">
                I authorize Eternal Gardens group to collect this data as measure to control COVID-19 infection.
                I Understand that my personal information is protected under RA 10173 Data Privacy Act of 2012
                and that this is a requirement under RA 11469 Bayanihan to Heal as One Act.
            </p>

            <p class="tab">
                I, <b> {{ trim($data->wname) }} </b> hereby declare that all information stated in this checklist is
                factual and
                true.
            </p>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px black;">
                    <td style='text-align: left; width: 75%; font-size:9px;'><b>Run date:<?php
                    echo date('j-F Y h:i a'); ?> | PeopleHub |
                            Health Declaration Form</b></td>
                    <td style='text-align: right; width: 25%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>


    </page>
</body>

</html>
