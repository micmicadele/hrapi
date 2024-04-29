<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>STAFF TO SUPERVISOR OVERALL RESULT</title>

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



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                <img style="margin: 5px;" src="chapels.png" height=60 width="125" />
                <img style="margin: 5px;" src="ecc_logo.png" height=60 width="125" />
                <img style="margin: 5px;" src="eg_logo.png" height=60 width="125" />
                <img style="margin: 5px;" src="batven.png" height=60 width="125" />
                <img style="margin: 5px;" src="primelegacy.png" height=60 width="125" />

            </div>

        </header>

        <footer>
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
                <table width="100%" style='text-align:left; font-size:9px; position:relative; margin-left: 12px;'>
                    <tr>
                        <td colspan="2"
                            style="font-size: 15px!important; font-weight:bold; text-align:center!important;">
                            <span>4 - Excellent. &nbsp; 3 - Above Average. &nbsp; 2 - Average.
                                &nbsp; 1 - Needs Improvement.</span>
                        </td>
                    </tr>

                </table>
            </div>

            <div id="table-container" style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%"
                    style='text-align:center; font-size:9px; position:relative; margin-left: 12px;  border: 1px solid black;'>

                    <tr style="background-color: #0096FF">
                        <td style="border: 1px solid black; font-size: 13px!important; font-weight:bold; padding:2px ">
                            Score:
                        </td>
                        <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                            <span>Supervisory Functions</span>
                        </td>
                    </tr>
                    {{-- group 1 --}}
                    <tr style="font-size: 12px!important;   border: 1px solid black; ">
                        <td style="border: 1px solid black;">
                            {{ $head->G1Q1 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Promotes teamwork and good working relationships.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G1Q2 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Recognizes and addresses concerns in a timely manner.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G1Q3 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Delegates authority appropriately.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G1Q4 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Encourages and supports my involvement in training and development.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G1Q5 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Provides a clear sense of purpose and direction, roles and responsibilities, for me
                            individually and for our department.
                        </td>
                    </tr>

                    {{-- group 2 --}}
                    <tr style="background-color: #0096FF">
                        <td style="font-size: 13px!important; font-weight:bold; ">
                            &nbsp;
                        </td>
                        <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                            <span>Effective Communication</span>
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G2Q1 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Seeks input and new ideas from all team members.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G2Q2 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Keeps me informed on the status of my work and updates in the organization.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G2Q3 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Communicates openly and honestly with peers, staff, and administration.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G2Q4 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Provides open and constructive feedback.
                        </td>
                    </tr>
                    {{-- Group 3 --}}
                    <tr style="background-color: #0096FF">
                        <td style="font-size: 13px!important; font-weight:bold; ">
                            &nbsp;
                        </td>
                        <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                            <span>Maintains Positive Work Environment</span>
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q1 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Recognizes and rewards team-supportive actions and behaviors.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q2 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Positively motivates employees.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q3 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Provides a comfortable yet efficient work atmosphere.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q4 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Supports me and helps me achieve results.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q5 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Encourage initiative and innovation.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G3Q6 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Effectively deals with conflict.
                        </td>
                    </tr>
                    {{-- group 4 --}}
                    <tr style="background-color: #0096FF">
                        <td style="font-size: 13px!important; font-weight:bold; ">
                            &nbsp;
                        </td>
                        <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                            <span>Knows the Operations of the Department</span>
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G4Q1 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Understands employee workload.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G4Q2 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Is alert to potential problems within the department.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G4Q3 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Ensures that department activities are inclusive.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G4Q4 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Is a role model for continuous improvement.
                        </td>
                    </tr>
                    {{-- group 5 --}}

                    <tr style="background-color: #0096FF">
                        <td style="font-size: 13px!important; font-weight:bold; ">
                            &nbsp;
                        </td>
                        <td style="font-size: 16px!important; font-weight:bold; padding:2px">
                            <span>Work Habits</span>
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q1 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Acknowledges own limitations and mistakes.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q2 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Uses actions and behaviors that are consistent with his or her words.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q3 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Is tactful and considerate.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q4 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Maintains a positive work attitude.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q5 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Uses time efficiently and effectively.
                        </td>
                    </tr>
                    <tr style="font-size: 12px!important;   border: 1px solid black;">
                        <td style="border: 1px solid black;">
                            {{ $head->G5Q6 / $head->total_evaluators }}
                        </td>
                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            Demonstrates good work ethic.
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </page>

</body>

</html>
