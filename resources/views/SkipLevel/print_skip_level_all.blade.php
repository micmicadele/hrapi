<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SKIP LEVEL RESULT FOR {{ $head->evaluee_name }}</title>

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

@php
    $ratings = (array) [
        'Excellent' => (array) [
            (object) ['avg' => '3', 'rating' => '100%'],
            (object) ['avg' => '2.90 - 2.99', 'rating' => '98.75%'],
            (object) ['avg' => '2.80 - 2.89', 'rating' => '97.50%'],
            (object) ['avg' => '2.70 - 2.79', 'rating' => '96.25%'],
            (object) ['avg' => '2.60 - 2.69', 'rating' => '95.00%'],
        ],
        'Very Satisfactory' => (array) [
            (object) ['avg' => '2.50 - 2.59', 'rating' => '93.75%'],
            (object) ['avg' => '2.40 - 2.49', 'rating' => '92.50%'],
            (object) ['avg' => '2.30 - 2.39', 'rating' => '91.25%'],
            (object) ['avg' => '2.20 - 2.29', 'rating' => '90.00%'],
            (object) ['avg' => '2.01 - 2.19', 'rating' => '88.75%'],
        ],
        'Satisfactory' => (array) [
            (object) ['avg' => '2', 'rating' => '87.50%'],
            (object) ['avg' => '1.90 - 1.99', 'rating' => '86.25%'],
            (object) ['avg' => '1.80 - 1.89', 'rating' => '85.00%'],
            (object) ['avg' => '1.70 - 1.79', 'rating' => '83.75%'],
            (object) ['avg' => '1.60 - 1.69', 'rating' => '82.50%'],
            (object) ['avg' => '1.50 - 1.59', 'rating' => '81.26%'],
        ],
        'Below Average' => (array) [
            (object) ['avg' => '1.40 - 1.49', 'rating' => '80.00%'],
            (object) ['avg' => '1.30 - 1.39', 'rating' => '78.75%'],
            (object) ['avg' => '1.20 - 1.29', 'rating' => '77.50%'],
            (object) ['avg' => '1.01 - 1.19', 'rating' => '76.25%'],
            (object) ['avg' => '1', 'rating' => '75.00%'],
        ],
    ];
@endphp

<body>



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                <img style="margin: 5px;" src="eg_group_new.png" height="50" />

            </div>

        </header>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Skip Level Assessment Result</b>
                    </td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
        </footer>
        <div>
            <div style="text-align: center">
                <h5 class="header">SKIP LEVEL ASSESSMENT</h5>
                <p class="sub-header text-subtitle2">{{ $head->period }} of {{ $head->year }}</p>
            </div>


            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                    <tr>
                        <td>
                            <span style="font-size: x-small; font-weight:bold">
                                EVALUATEE: {{ $head->evaluee_name }}
                            </span>
                            <p>{{ $head->positn }}</p>
                        </td>

                    </tr>
                </table>
            </div>

            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%"
                    style='text-align:left; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>
                    <tr style="background-color: yellow" align="center">

                        <td colspan="3"
                            style="font-size: 11px!important;  border: 1px solid black; font-weight:bold; padding:2px">
                            <b>Average</b>
                        </td>
                    </tr>

                    @foreach ($ratings as $key => $value)
                        <tr>

                            <td align="left" rowspan="{{ count($value) }}"
                                style=" font-size: 11px!important;  border: 1px solid black; font-weight:bold; padding:2px"
                                width="60%">
                                <span>{{ $key }}</span>
                            </td>

                            @foreach ($value as $next_key => $ratings)
                                @if ($next_key > 0)
                        <tr>
                    @endif
                    <td align="left"
                        style=" font-size: 8px!important;  border: 1px solid black; font-weight:bold; padding:2px"
                        width="20%">
                        <b>{{ $ratings->avg }}</b>
                    </td>
                    <td align="right"
                        style=" font-size: 8px!important;  border: 1px solid black; font-weight:bold; padding:2px"
                        width="20%">
                        <b>{{ $ratings->rating }}</b>
                    </td>

                    </tr>
                    @endforeach
                    @endforeach
                </table>
            </div>

            <div id="table-container" style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" cellspacing=0
                    style='text-align:left; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                    <tr style="background-color: #0096FF">

                        <td colspan="2"
                            style="color:white; font-size: 14px!important; font-weight:bold; padding-left:5px">
                            <span>As a Manager</span>
                            <p style="font-size: x-small;">A - Does this very well. B - Being done. C - Needs more of
                                this.</p>
                        </td>

                    </tr>
                    {{-- group 1 --}}
                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. Communicates clearly what i should do and what is expected.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q1_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q1_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q1_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q1_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. Does not over delegate or under delegate.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q2_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q2_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q2_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q2_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. Meets us regularly and runs meetings productively.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q3_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q3_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q3_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q3_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            4. Asks of our opinion and concerns on our job.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q4_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q4_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q4_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q4_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            5. Rewards good performance and points out bad performance as it is.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q5_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q5_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q5_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q5_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            6. Decisive in making decisions.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q6_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q6_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G1Q6_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G1Q6_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- g2 -->
                    <tr style="background-color: #0096FF">

                        <td colspan="2"
                            style="color:white; font-size: 14px!important; font-weight:bold; padding-left:5px">
                            <span>As a Leader</span>
                            <p style="font-size: x-small;">A - Does this very well. B - Being done. C - Needs more of
                                this.</p>
                        </td>

                    </tr>
                    {{-- group 2 --}}
                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. His/her style or method motivates me to perform well.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q1_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q1_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q1_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G2Q1_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. Check every now and then on how i am doing as a person.
                        </td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q2_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q2_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q2_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G2Q2_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>


                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. Ensures good relationship among team members.</td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q3_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q3_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q3_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G2Q3_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>

                        </td>
                    </tr>


                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            4. Shares personal growth experience or strategies for our growth.</td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q4_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q4_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q4_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G2Q4_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>


                    <tr style="font-size: 12px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            5. An example of a hard working employee.</td>
                        <td style="border: 1px solid black; font-weight:bold;" align="center">
                            <table width="100%" style="text-align: center !important;">
                                <tr>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C</th>
                                    <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG</th>
                                </tr>
                                <tr>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q5_count_A }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q5_count_B }}</td>
                                    <td style="border-right: 1px solid black;"> {{ $head->G2Q5_count_C }}</td>
                                    <td style="border-right: 1px solid black;">
                                        {{ number_format($head->G2Q5_sum / $head->TOTAL_COUNT, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
            <div style="page-break-after: always;"></div>
            <header>
                <div
                    style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                    <img style="margin: 5px;" src="eg_group_new.png" height="50" />

                </div>

            </header>

            <footer>
                <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | Skip Level Assessment Result</b>
                        </td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                    </tr>
                </table>
            </footer>

            <div>
                <div style="text-align: center">
                    <h5 class="header">SKIP LEVEL ASSESSMENT</h5>
                    <p class="sub-header text-subtitle2">{{ $head->period }} of {{ $head->year }}</p>
                </div>


                <div id="table-container"
                    style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%"
                        style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                        <tr>
                            <td>
                                <span style="font-size: x-small; font-weight:bold">
                                    EVALUATEE: {{ $head->evaluee_name }}
                                </span>
                                <p>{{ $head->positn }}</p>
                            </td>

                        </tr>
                    </table>
                </div>
                <div id="table-container"
                    style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%" cellspacing=0
                        style='text-align:left; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                        <!-- g3 -->
                        <tr style="background-color: #0096FF">

                            <td colspan="2"
                                style="color:white; font-size: 14px!important; font-weight:bold; padding-left:5px">
                                <span>As a Person</span>
                                <p style="font-size: x-small;">A - Does this very well. B - Being done. C - Needs more
                                    of
                                    this.</p>
                            </td>

                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                1. Considerate of employees personal concerns/situations.
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;" align="center">
                                <table width="100%" style="text-align: center !important;">
                                    <tr>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q1_count_A }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q1_count_B }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q1_count_C }}</td>
                                        <td style="border-right: 1px solid black;">
                                            {{ number_format($head->G3Q1_sum / $head->TOTAL_COUNT, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <tr style="font-size: 12px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                2. Fair in dealing with each employee.
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;" align="center">
                                <table width="100%" style="text-align: center !important;">
                                    <tr>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q2_count_A }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q2_count_B }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q2_count_C }}</td>
                                        <td style="border-right: 1px solid black;">
                                            {{ number_format($head->G3Q2_sum / $head->TOTAL_COUNT, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <tr style="font-size: 12px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                3. Can be approached for personal concerns.
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;" align="center">
                                <table width="100%" style="text-align: center !important;">
                                    <tr>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q3_count_A }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q3_count_B }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q3_count_C }}</td>
                                        <td style="border-right: 1px solid black;">
                                            {{ number_format($head->G3Q3_sum / $head->TOTAL_COUNT, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <tr style="font-size: 12px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                4. Likeable, mingles with us employees.
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;" align="center">
                                <table width="100%" style="text-align: center !important;">
                                    <tr>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q4_count_A }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q4_count_B }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q4_count_C }}</td>
                                        <td style="border-right: 1px solid black;">
                                            {{ number_format($head->G3Q4_sum / $head->TOTAL_COUNT, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <tr style="font-size: 12px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                5. Treats us with respect.
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;" align="center">
                                <table width="100%" style="text-align: center !important;">
                                    <tr>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">A
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">B
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">C
                                        </th>
                                        <th style="border-right: 1px solid black;border-bottom: 1px solid black;">AVG
                                        </th>
                                    </tr>
                                    <tr>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q5_count_A }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q5_count_B }}</td>
                                        <td style="border-right: 1px solid black;"> {{ $head->G3Q5_count_C }}</td>
                                        <td style="border-right: 1px solid black;">
                                            {{ number_format($head->G3Q5_sum / $head->TOTAL_COUNT, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <table width="100%"
                        style='text-align:center; font-size:11px; position:relative; margin-left: 12px; margin-top:5mm;'>

                        <tr style="background-color: yellow" align="center">
                            <td colspan="2"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px ">
                                <b>Overall Assessment of Performance</b>
                            </td>
                        </tr>
                        @php

                            $manager_score =
                                ($head->G1Q1_sum / $head->TOTAL_COUNT +
                                    $head->G1Q2_sum / $head->TOTAL_COUNT +
                                    $head->G1Q3_sum / $head->TOTAL_COUNT +
                                    $head->G1Q4_sum / $head->TOTAL_COUNT +
                                    $head->G1Q5_sum / $head->TOTAL_COUNT +
                                    $head->G1Q6_sum / $head->TOTAL_COUNT) /
                                6;
                            $leader_score =
                                ($head->G2Q1_sum / $head->TOTAL_COUNT +
                                    $head->G2Q2_sum / $head->TOTAL_COUNT +
                                    $head->G2Q3_sum / $head->TOTAL_COUNT +
                                    $head->G2Q4_sum / $head->TOTAL_COUNT +
                                    $head->G2Q5_sum / $head->TOTAL_COUNT) /
                                5;
                            $person_score =
                                ($head->G3Q1_sum / $head->TOTAL_COUNT +
                                    $head->G3Q2_sum / $head->TOTAL_COUNT +
                                    $head->G3Q3_sum / $head->TOTAL_COUNT +
                                    $head->G3Q4_sum / $head->TOTAL_COUNT +
                                    $head->G3Q5_sum / $head->TOTAL_COUNT) /
                                5;
                            $total = number_format(($person_score + $leader_score + $manager_score) / 3, 2);
                        @endphp
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="85%">
                                <b>As a Manager</b>
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="15%">
                                {{ number_format($manager_score, 2) }}
                            </td>

                        </tr>
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="85%">
                                <b>As a Leader</b>
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="15%">
                                {{ number_format($leader_score, 2) }}
                            </td>

                        </tr>
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="75%">
                                <b>As a Person</b>
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="25%">
                                {{ number_format($person_score, 2) }}
                            </td>

                        </tr>
                        <tr>
                            <td colspan="2">&nbsp;</td>
                        </tr>
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="85%">
                                Total Average:
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="15%">
                                {{ $total }}
                            </td>

                        </tr>

                        @php

                            $rating = 0;
                            $adjective_rating = 'No Rating';

                            switch (1 == 1) {
                                case $total >= 3:
                                    $adjective_rating = 'Excellent';
                                    $rating = 100;
                                    break;
                                case $total >= 2.9 && $total <= 2.99:
                                    $adjective_rating = 'Excellent';
                                    $rating = 98.75;
                                    break;
                                case $total >= 2.8 && $total <= 2.89:
                                    $adjective_rating = 'Excellent';
                                    $rating = 97.5;
                                    break;
                                case $total >= 2.7 && $total <= 2.79:
                                    $adjective_rating = 'Excellent';
                                    $rating = 96.25;
                                    break;
                                case $total >= 2.6 && $total <= 2.69:
                                    $adjective_rating = 'Excellent';
                                    $rating = 95;
                                    break;
                                case $total >= 2.5 && $total <= 2.59:
                                    $adjective_rating = 'Very Satisfactory';
                                    $rating = 93.75;
                                    break;
                                case $total >= 2.4 && $total <= 2.49:
                                    $adjective_rating = 'Very Satisfactory';
                                    $rating = 92.5;
                                    break;
                                case $total >= 2.3 && $total <= 2.39:
                                    $adjective_rating = 'Very Satisfactory';
                                    $rating = 91.25;
                                    break;
                                case $total >= 2.2 && $total <= 2.29:
                                    $adjective_rating = 'Very Satisfactory';
                                    $rating = 90.0;
                                    break;
                                case $total >= 2.01 && $total <= 2.19:
                                    $adjective_rating = 'Very Satisfactory';
                                    $rating = 88.75;
                                    break;
                                case $total == 2.0:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 87.5;
                                    break;
                                case $total >= 1.9 && $total <= 1.99:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 86.25;
                                    break;
                                case $total >= 1.8 && $total <= 1.89:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 85;
                                    break;
                                case $total >= 1.7 && $total <= 1.79:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 83.75;
                                    break;
                                case $total >= 1.6 && $total <= 1.69:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 82.5;
                                    break;
                                case $total >= 1.5 && $total <= 1.59:
                                    $adjective_rating = 'Satisfactory';
                                    $rating = 81.26;
                                    break;
                                case $total >= 1.4 && $total <= 1.49:
                                    $adjective_rating = 'Below Average';
                                    $rating = 80;
                                    break;
                                case $total >= 1.3 && $total <= 1.39:
                                    $adjective_rating = 'Below Average';
                                    $rating = 78.75;
                                    break;
                                case $total >= 1.2 && $total <= 1.29:
                                    $adjective_rating = 'Below Average';
                                    $rating = 77.5;
                                    break;
                                case $total >= 1.01 && $total <= 1.19:
                                    $adjective_rating = 'Below Average';
                                    $rating = 76.25;
                                    break;
                                case $total <= 1:
                                    $adjective_rating = 'Below Average';
                                    $rating = 75;
                                    break;
                            }

                        @endphp
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="85%">
                                Total Ratings:
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="15%">

                                @if ($total == 0)
                                    No Result
                                @else
                                    {{ $rating }}%
                                @endif
                            </td>

                        </tr>
                        <tr>
                            <td align="left"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="75%">
                                Adjectival Ratings:
                            </td>
                            <td align="center"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px"
                                width="25%">
                                @if ($total == 0)
                                    No Result
                                @else
                                    {{ $adjective_rating }}
                                @endif

                            </td>

                        </tr>
                    </table>

                </div>

            </div>


            <div style="page-break-after: always;"></div>
            <header>
                <div
                    style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                    <img style="margin: 5px;" src="eg_group_new.png" height="50" />

                </div>

            </header>

            <footer>
                <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                    <tr>
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | Skip Level Assessment Result</b>
                        </td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                    </tr>
                </table>
            </footer>

            <div>
                <div style="text-align: center">
                    <h5 class="header">SKIP LEVEL ASSESSMENT</h5>
                    <p class="sub-header text-subtitle2">{{ $head->period }} of {{ $head->year }}</p>
                </div>


                <div id="table-container"
                    style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%"
                        style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                        <tr>
                            <td>
                                <span style="font-size: x-small; font-weight:bold">
                                    EVALUATEE: {{ $head->evaluee_name }}
                                </span>
                                <p>{{ $head->positn }}</p>
                            </td>

                        </tr>
                    </table>
                </div>
                <div id="table-container"
                    style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">

                    {{-- comments --}}
                    <table width="100%" cellspacing=0
                        style='text-align:left; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>
                        <tr align="center">
                            <td colspan="2"
                                style="border: 1px solid black; font-size: 11px!important; font-weight:bold; padding:2px ">
                                <b>COMMENTS</b>
                            </td>
                        </tr>

                        {{-- group 1 --}}
                        @php
                            $sections = [
                                [
                                    'title' => 'As a Manager', // No header for the first section
                                    'subtitle' => 'A - Does this very well. B - Being done. C - Needs more of this.',
                                    'questions' => [
                                        [
                                            'text' => 'Communicates clearly what I should do and what is expected.',
                                            'commentField' => 'G1Q1Comment',
                                        ],
                                        [
                                            'text' => 'Does not over delegate or under delegate.',
                                            'commentField' => 'G1Q2Comment', // No comments for this question
                                        ],
                                        [
                                            'text' => 'Meets us regularly and runs meetings productively.',
                                            'commentField' => 'G1Q3Comment',
                                        ],
                                        [
                                            'text' => 'Asks of our opinion and concerns on our job.',
                                            'commentField' => 'G1Q4Comment',
                                        ],
                                        [
                                            'text' =>
                                                'Rewards good performance and points out bad performance as it is.',
                                            'commentField' => 'G1Q5Comment',
                                        ],
                                        [
                                            'text' => 'Decisive in making decisions.',
                                            'commentField' => 'G1Q6Comment',
                                        ],
                                    ],
                                    'comments' => $comments,
                                ],
                                [
                                    'title' => 'As a Leader',
                                    'subtitle' => 'A - Does this very well. B - Being done. C - Needs more of this.',
                                    'questions' => [
                                        [
                                            'text' => 'His/her style or method motivates me to perform well.',
                                            'commentField' => 'G2Q1Comment',
                                        ],
                                        [
                                            'text' => 'Checks every now and then on how I am doing as a person.',
                                            'commentField' => 'G2Q2Comment',
                                        ],
                                        [
                                            'text' => 'Ensures good relationships among team members.',
                                            'commentField' => 'G2Q3Comment',
                                        ],
                                        [
                                            'text' => 'Shares personal growth experience or strategies for our growth.',
                                            'commentField' => 'G2Q4Comment',
                                        ],
                                        [
                                            'text' => 'An example of a hard-working employee.',
                                            'commentField' => 'G2Q5Comment',
                                        ],
                                    ],
                                    'comments' => $comments,
                                ],
                                [
                                    'title' => 'As a Person',
                                    'subtitle' => 'A - Does this very well. B - Being done. C - Needs more of this.',
                                    'questions' => [
                                        [
                                            'text' => 'Considerate of employees’ personal concerns/situations.',
                                            'commentField' => 'G3Q1Comment',
                                        ],
                                        [
                                            'text' => 'Fair in dealing with each employee.',
                                            'commentField' => 'G3Q2Comment',
                                        ],
                                        [
                                            'text' => 'Can be approached for personal concerns.',
                                            'commentField' => 'G3Q3Comment',
                                        ],
                                        [
                                            'text' => 'Likeable, mingles with us employees.',
                                            'commentField' => 'G3Q4Comment',
                                        ],
                                        ['text' => 'Treats us with respect.', 'commentField' => 'G3Q5Comment'],
                                    ],
                                    'comments' => $comments,
                                ],
                            ];
                        @endphp

                        @foreach ($sections as $section)
                            {{-- Section Title --}}
                            @if ($section['title'])
                                <tr style="background-color: #0096FF; color: white; font-weight: bold;">
                                    <td colspan="2" style="padding-left: 5px;">
                                        <span>{{ $section['title'] }}</span>
                                        @if (isset($section['subtitle']))
                                            <p style="font-size: x-small; margin: 0;">{{ $section['subtitle'] }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            @endif

                            {{-- Section Questions --}}
                            @foreach ($section['questions'] as $index => $question)
                                <tr style="font-size: 12px!important; border: 1px solid black;">
                                    <td
                                        style="border: 1px solid black; text-align: left!important; padding-left: 2px;">
                                        {{ $index + 1 }}. {{ $question['text'] }}
                                    </td>
                                    <td style="border: 1px solid black; font-weight: bold; text-align: center;">
                                        @if (isset($question['commentField']) && $question['commentField'] && isset($section['comments']))
                                            @php
                                                // Filter comments that are NOT empty or null for this question
                                                $filteredComments = collect($section['comments'])
                                                    ->pluck($question['commentField'])
                                                    ->filter(function ($value) {
                                                        return !is_null($value) && trim($value) !== '';
                                                    });
                                            @endphp

                                            @if ($filteredComments->isEmpty())
                                                <span style="font-style:italic; font-size:11px;">No Comments</span>
                                            @else
                                                <ul>
                                                    @foreach ($filteredComments as $comment)
                                                        <li>{{ $comment }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        @else
                                            <span style="font-style:italic; font-size:11px;">No Comments</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </table>
                </div>
    </page>

</body>

</html>
