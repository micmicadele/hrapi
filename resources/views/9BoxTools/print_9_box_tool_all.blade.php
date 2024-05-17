<!doctype html>
<?php
function gradingSystem($grade)
{
    switch (true) {
        case $grade >= 8 && $grade <= 10:
            return 'High';
            break;
        case $grade >= 4 && $grade <= 7:
            return 'Medium';
            break;
        case $grade >= 0 && $grade <= 3:
            return 'Low';
            break;
    }
}
?>
<html lang="en">
<meta charset="UTF-8">
<title>9 BOX TOOLS EVALUATION OVERALL RESULTS</title>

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

    @foreach ($data as $key => $head)
        @php

            $ratings = (array) [
                '1' => 'Underperformer',
                '2' => 'Well-Paced Professional',
                '3' => 'Inconsistent Performer',
                '4' => 'High Professional',
                '5' => 'Key Performer',
                '6' => 'Diamond in the rough',
                '7' => 'High Professional PLus',
                '8' => 'Future Star',
                '9' => 'Consistent Star',
                '10' => 'Consistent Star',
            ];

            $G1 =
                ($head->G1Q1 == 1 ? 1 : 0) +
                ($head->G1Q2 == 1 ? 1 : 0) +
                ($head->G1Q3 == 1 ? 1 : 0) +
                ($head->G1Q4 == 1 ? 1 : 0) +
                ($head->G1Q5 == 1 ? 1 : 0) +
                ($head->G1Q6 == 1 ? 1 : 0) +
                ($head->G1Q7 == 1 ? 1 : 0) +
                ($head->G1Q8 == 1 ? 1 : 0) +
                ($head->G1Q9 == 1 ? 1 : 0) +
                ($head->G1Q10 == 1 ? 1 : 0);
            $G2 =
                ($head->G2Q1 == 1 ? 1 : 0) +
                ($head->G2Q2 == 1 ? 1 : 0) +
                ($head->G2Q3 == 1 ? 1 : 0) +
                ($head->G2Q4 == 1 ? 1 : 0) +
                ($head->G2Q5 == 1 ? 1 : 0) +
                ($head->G2Q6 == 1 ? 1 : 0) +
                ($head->G2Q7 == 1 ? 1 : 0) +
                ($head->G2Q8 == 1 ? 1 : 0) +
                ($head->G2Q9 == 1 ? 1 : 0) +
                ($head->G2Q10 == 1 ? 1 : 0);

            $TOTAL_RATINGS = ($G1 + $G2) / 2;
            $READINESS_RATING = $TOTAL_RATINGS == 0 ? 'NO RATING' : $ratings[$TOTAL_RATINGS];

        @endphp

        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <header>
                <div
                    style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                    <img style="margin: 5px;" src="chapels.png" height=38 width="135" />
                    <img style="margin: 5px;" src="ecc_logo.png" height=38 width="135" />
                    <img style="margin: 5px;" src="eg_logo.png" height=38 width="135" />
                    <img style="margin: 5px;" src="batven.png" height=40 width="135" />
                    <img style="margin: 5px;" src="primelegacy.png" height=38 width="135" />

                </div>

            </header>

            <div>
                <div style="text-align: center">
                    <h5 class="header">9 BOX TOOL EVALUATION</h5>
                    <p class="sub-header text-subtitle2">{{ $head->period }} of {{ $head->year }}</p>
                </div>


                <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%"
                        style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                        <tr>
                            <td style="padding-top: 0;">
                                <span style="font-size: small; font-weight:bold">
                                    EVALUATEE: {{ $head->evaluated_name }}
                                </span>
                                <p>{{ $head->evaluated_position }}</p>
                            </td>
                            <td>
                                <span style="font-size: small; font-weight:bold">
                                    EVALUATOR: {{ $head->evaluee_name }}
                                </span>
                                <p>{{ $head->positn }}</p>
                            </td>

                        </tr>
                    </table>
                </div>

                <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%" style='text-align:left; font-size:9px; position:relative; margin-left: 12px;'>
                        <tr>
                            <td colspan="2"
                                style="font-size: 15px!important; font-weight:bold; text-align:center!important;">
                                <span>YES - 1. &nbsp; NO - 0. </span>
                            </td>
                        </tr>

                    </table>
                </div>

                <div id="table-container" style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                    <table width="100%"
                        style='text-align:center; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                        <tr style="background-color: #0096FF">

                            <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                                <span>Performance Over time</span>
                            </td>
                            <td
                                style="border: 1px solid black; font-size: 13px!important; font-weight:bold; padding:2px ">
                                Answer:
                            </td>
                        </tr>
                        {{-- group 1 --}}
                        <tr style="font-size: 13px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                1. In the last 3 years, did the employee consistenly get at the very minimum a PAR of
                                Exceeds or Expectations?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q1 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                2. Despite job changes or unforeseen circumstances, was his/her performance superior?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q2 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                3. Can you identify atleast 2 critical incidents indicating significant results under
                                his/her name?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q3 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                4.Compared to results delivered by his/her peers, were his/her results superior?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q4 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                5.Despite a challenging environment, were the results produced still superior?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q5 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                6.Can you site atleast one core value and one leadership competency that he/she applied
                                in achieving superior results?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q6 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                7.Does his/her current competencies match or exceed the desired competencies of his/her
                                job?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q7 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                8.Can you provide at least one critical wherein his/her results significantly impacted
                                the business (ex. product pipeline, earnings, cost, contributions to strategy)?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q8 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                9.Was he able to contribute significantly to the development of others in the
                                organization?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q9 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                10.Is he continuously doing his best in terms of his performance?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G1Q10 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                RESULTS:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $G1 }}
                            </td>
                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                ADJECTIVAL RATING:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ gradingSystem($G1) }}
                            </td>
                        </tr>
                        {{--  --}}

                        <tr style="background-color: #0096FF">

                            <td colspan="2" style="font-size: 16px!important; font-weight:bold; padding:2px">
                                <span>Potential</span>
                            </td>
                        </tr>
                        {{-- group 2 --}}
                        <tr style="font-size: 13px!important;   border: 1px solid black; ">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                1.In the last 3 years, To date, when placed in a different position or given more
                                responsibilities, could the employee perform at a higher level (consider the person's
                                ability only, not whether there is a position available to support this growth)?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q1 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                2.In the next 3 years, when placed in a different position or given more
                                responsibilities, could the employee perform at a higher level (consider the person's
                                ability only, not whether there is a position available to support his growth)?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q2 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                3.Can you envision this employee performing two levels above his/her current position in
                                the next five to six years?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q3 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                4.Is the organization likely to value growth of the skills and competencies of this
                                employee over the next several years?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q4 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                5.Can the employee acquire the required competencies needed to perform at a higher level
                                within 1-2 years?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q5 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                6.By showing initiative and vision, delivering on promised results, communicating
                                effectively, and taking appropriate risks, does the employee demonstrate leadership?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q6 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                7.Does the employee demonstrate an ability to comfortably interact with people who are
                                his superiors or in different areas?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q7 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                8.Does the employee demonstrate comfort with a broader company perspective than what is
                                currently required in his or her job?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q8 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                9.Does the employee demonstrate flexibility and motivation to move into a job that might
                                be different or currently does not exist (i.e new function, new position, new
                                department)?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q9 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>
                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                10.Does the employee welcome opportunities for learning and development?
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $head->G2Q10 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>

                        <tr style="font-size: 13px!important;   border: 1px solid black;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                Results:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $G1 == 1 ? 'YES' : 'NO' }}
                            </td>
                        </tr>

                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                RESULTS:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $G2 }}
                            </td>
                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                ADJECTIVAL RATING:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ gradingSystem($G2) }}
                            </td>
                        </tr>
                    </table>

                    <table width="100%"
                        style='text-align:center; font-size:9px; position:relative; margin-left: 12px; margin-top:5mm;  border: 1px solid black;'>

                        <tr style="background-color: #0096FF">

                            <td colspan="2" style="font-size: 13px!important; font-weight:bold; padding:2px">
                                <span>Readiness Rating</span>
                            </td>

                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                READINESS RATING:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $TOTAL_RATINGS }}
                            </td>
                        </tr>
                        <tr style="font-size: 12px!important;   border: 1px solid black; font-weight:bold;">

                            <td style="border: 1px solid black; text-align:left!important; padding:2px;">
                                ADJECTIVAL RATING:
                            </td>
                            <td style="border: 1px solid black; font-weight:bold;">
                                {{ $READINESS_RATING }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            @if ($key == count($data) - 1)
                <footer>
                @else
                    <footer style="page-break-after: always; ">
            @endif

            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
                </tr>
            </table>
            </footer>
        </page>
    @endforeach
</body>

</html>
