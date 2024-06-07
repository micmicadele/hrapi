<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>STAFF TO SUPERVISOR OVERALL RESULT FOR {{ $head->evaluee_name }}</title>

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

        /* Enlarge the checkbox */
        input[type="checkbox"] {
            transform: scale(1.5);
            margin-right: 10px;
            /* Add some spacing between the checkbox and the text */
        }

        /* Enlarge the label text */
        label {
            font-size: 1.5em;
        }
    </style>
</head>

<body>

    @php

    $ratings = (array) [
    'Very Satisfactory' => '3.26 - 4.00',
    'Satisfactory' => '2.51 - 3.25',
    'Fair' => '1.76 - 2.50',
    'Below Average' => '1.00 - 1.75',
    ];

    $G1 = ($head->G1Q1 + $head->G1Q2 + $head->G1Q3 + $head->G1Q4 + $head->G1Q5) / 5;
    $G2 = ($head->G2Q1 + $head->G2Q2 + $head->G2Q3 + $head->G2Q4) / 4;
    $G3 = ($head->G3Q1 + $head->G3Q2 + $head->G3Q3 + $head->G3Q4 + $head->G3Q5 + $head->G3Q6) / 6;
    $G4 = ($head->G4Q1 + $head->G4Q2 + $head->G4Q3 + $head->G4Q4) / 4;
    $G5 = ($head->G5Q1 + $head->G5Q2 + $head->G5Q3 + $head->G5Q4 + $head->G5Q5 + $head->G5Q6) / 6;

    $TOTAL_RATINGS = ($G1 + $G2 + $G3 + $G4 + $G5) / 5;
    $ADJECTIVED_RATINGS = 'NO RATING';

    switch (true) {
    case $TOTAL_RATINGS >= 3.26 && $TOTAL_RATINGS <= 4: $ADJECTIVED_RATINGS='Very Satisfactory' ; break; case $TOTAL_RATINGS>= 2.51 && $TOTAL_RATINGS <= 3.25: $ADJECTIVED_RATINGS='Satisfactory' ; break; case $TOTAL_RATINGS>= 1.76 && $TOTAL_RATINGS <= 2.5: $ADJECTIVED_RATINGS='Fair' ; break; case $TOTAL_RATINGS>= 1.0 && $TOTAL_RATINGS <= 1.75: $ADJECTIVED_RATINGS='Below Average' ; break; } @endphp <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

                    <header>
                        <div style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                            <img style="margin: 5px;" src="chapels.png" height=38 width="135" />
                            <img style="margin: 5px;" src="ecc_logo.png" height=38 width="155" />
                            <img style="margin: 5px;" src="eg_logo.png" height=38 width="135" />
                            <img style="margin: 5px;" src="batven.png" height=40 width="90" />
                            <img style="margin: 5px;" src="primelegacy.png" height=38 width="125" />

                        </div>

                    </header>

                    <footer>
                        <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                            <tr>
                                <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                                        date:<?php date_default_timezone_set("Asia/Hong_Kong");
                                                echo date('j-F Y h:i a'); ?></b>
                                </td>
                                <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                                </td>
                            </tr>
                            </tr>
                        </table>
                    </footer>
                    <div>
                        <div style="text-align: center">
                            <h5 class="header">STAFF TO SUPERVISOR ASSESSMENT</h5>
                            <p class="sub-header text-subtitle2">{{ $head->period }} of {{ $head->year }}</p>
                        </div>


                        <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                            <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                                <tr>
                                    <td>
                                        <span style="font-size: small; font-weight:bold">
                                            {{ $head->evaluee_name }}
                                        </span>
                                        <p>{{ $head->positn }}</p>
                                    </td>

                                </tr>
                            </table>
                        </div>

                        <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                            <table width="100%" style='text-align:left; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>
                                <tr style="background-color: yellow" align="center">

                                    <td colspan="2" style="font-size: 11px!important;  border: 1px solid black; font-weight:bold; padding:2px">
                                        <b>Average</b>
                                    </td>
                                </tr>

                                @foreach ($ratings as $key => $value)
                                <tr style="background-color: lightgray" align="center">

                                    <td style="font-size: 11px!important;  border: 1px solid black; font-weight:bold; padding:2px" width="75%">
                                        <span>{{ $key }}</span>
                                    </td>
                                    <td style="font-size: 11px!important;  border: 1px solid black; font-weight:bold; padding:2px" width="25%">
                                        <b>{{ $value }}</b>
                                    </td>
                                </tr>
                                @endforeach
                            </table>
                        </div>

                        <div id="table-container" style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                            <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                                <tr style="background-color: #0096FF">

                                    <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                        <span>Supervisory Functions</span>
                                    </td>
                                    <td style="border: 1px solid black; font-size: 13px!important; font-weight:bold; padding:2px ">
                                        Score:
                                    </td>
                                </tr>
                                {{-- group 1 --}}
                                <tr style="font-size: 12px!important;   border: 1px solid black; ">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Promotes teamwork and good working relationships.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G1Q1, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Recognizes and addresses concerns in a timely manner.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G1Q2, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Delegates authority appropriately.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G1Q3, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Encourages and supports my involvement in training and development.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G1Q4, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Provides a clear sense of purpose and direction, roles and responsibilities, for me
                                        individually and for our department.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G1Q5, 2) }}
                                    </td>
                                </tr>

                                {{-- group 2 --}}
                                <tr style="background-color: #0096FF">

                                    <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                        <span>Effective Communication</span>
                                    </td>
                                    <td style="font-size: 13px!important; font-weight:bold; ">
                                        &nbsp;
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Seeks input and new ideas from all team members.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G2Q1, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Keeps me informed on the status of my work and updates in the organization.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G2Q2, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Communicates openly and honestly with peers, staff, and administration.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G2Q3, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Provides open and constructive feedback.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G2Q4, 2) }}
                                    </td>
                                </tr>
                                {{-- Group 3 --}}
                                <tr style="background-color: #0096FF">

                                    <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                        <span>Maintains Positive Work Environment</span>
                                    </td>
                                    <td style="font-size: 13px!important; font-weight:bold; ">
                                        &nbsp;
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Recognizes and rewards team-supportive actions and behaviors.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q1, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Positively motivates employees.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q2, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Provides a comfortable yet efficient work atmosphere.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q3, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Supports me and helps me achieve results.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q4, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Encourage initiative and innovation.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q5, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Effectively deals with conflict.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G3Q6, 2) }}
                                    </td>
                                </tr>
                                {{-- group 4 --}}
                                <tr style="background-color: #0096FF">

                                    <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                        <span>Knows the Operations of the Department</span>
                                    </td>
                                    <td style="font-size: 13px!important; font-weight:bold; ">
                                        &nbsp;
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Understands employee workload.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G4Q1, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Is alert to potential problems within the department.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G4Q2, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Ensures that department activities are inclusive.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G4Q3, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Is a role model for continuous improvement.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G4Q4, 2) }}
                                    </td>
                                </tr>
                                {{-- group 5 --}}

                                <tr style="background-color: #0096FF">

                                    <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                        <span>Work Habits</span>
                                    </td>
                                    <td style="font-size: 13px!important; font-weight:bold; ">
                                        &nbsp;
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Acknowledges own limitations and mistakes.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q1, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Uses actions and behaviors that are consistent with his or her words.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q2, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Is tactful and considerate.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q3, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Maintains a positive work attitude.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q4, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Uses time efficiently and effectively.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q5, 2) }}
                                    </td>
                                </tr>
                                <tr style="font-size: 12px!important;   border: 1px solid black;">

                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        Demonstrates good work ethic.
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ round($head->G5Q6, 2) }}
                                    </td>
                                </tr>
                            </table>

                            {{-- overall --}}
                            <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 12px; margin-top:5mm;'>

                                <tr align="center">
                                    <td colspan="2" style="font-size: 11px!important; font-weight:bold; padding:2px ">
                                        Overall Assessment of Performance
                                    </td>
                                </tr>
                            </table>

                            <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Supervisory Functions:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($G1, 2) }}
                                    </td>

                                </tr>
                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Effective Communication:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($G2, 2) }}
                                    </td>

                                </tr>
                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Maintains Positive Work Environment:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($G3, 2) }}
                                    </td>

                                </tr>
                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Knows the Operations of the Department:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($G4, 2) }}
                                    </td>

                                </tr>
                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Work Habits:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($G5, 2) }}
                                    </td>

                                </tr>
                            </table>

                            <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black; margin-top:5mm;'>

                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="85%">
                                        Total Ratings:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="15%">
                                        {{ ROUND($TOTAL_RATINGS, 2) }}
                                    </td>

                                </tr>
                                <tr>
                                    <td align="left" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="75%">
                                        Adjectived Ratings:
                                    </td>
                                    <td align="center" style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px" width="25%">
                                        {{ $ADJECTIVED_RATINGS }}
                                    </td>

                                </tr>
                            </table>
                        </div>
                    </div>
                    </page>

</body>

</html>