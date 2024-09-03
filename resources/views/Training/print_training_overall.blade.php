<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRAINING FEEDBACK RESULT (OVERALL)</title>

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
                <img style="margin: 5px;" src="eg_group_new.png" height="50" />
            </div>

        </header>

        <footer>
            <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                <tr>
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
               
            </table>
        </footer>
        <div>
            <div style="text-align: center">
                <h5 class="header">EVALUATION AND FEEDBACK FORM SUMMARY</h5>
                <p class="sub-header text-subtitle2">for</p>
            </div>


            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                    <tr>

                        <td style="padding-top: 0;">
                            <span style="font-size: small; font-weight:bold">
                                {{ $head->event_name }}
                            </span>
          
                        </td>
                    </tr>
                </table>
            </div>

            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" style='text-align:left; font-size:9px; position:relative; margin-left: 13px;'>
                    <tr>
                        <td colspan="1"
                            style="font-size: 13px!important; font-weight:bold; text-align:left!important;">
                            <p>Scoring</p>
                            <ul>
                                <li>Excellent - (5).</li>
                                <li>Very Good - (4). </li>
                                <li>Good - (3).</li>
                                <li>Fair - (2). </li>
                                <li>Poor - (1).</li>
                            </ul>
                        </td>
                        <td colspan="1" style="font-size: 13px!important;  text-align:left!important;">
                            <p style="font-weight: bold;">Training Details</p>
                            <ul>
                                <li>Venue - {{ $head->type_of_event == 1 ? 'Zoom (Online)' : $head->location }}</li>
                                <li>Training Date/Time -
                                    {{ date('F d, Y H:i a', strtotime($head->event_date_time)) . ' to ' . date('F d, Y H:i a', strtotime($head->event_date_time_end)) }}
                                </li>
                                <li>Speaker/Host - {{ $head->speaker }}.</li>
                            </ul>
                        </td>
                    </tr>
                </table>
            </div>

            <div id="table-container" style="position: relative; top:3mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%"
                    style='text-align:center; font-size:9px; position:relative; margin-left: 13px;  border: 1px solid black;'>

                    <tr style="background-color: #0096FF">

                        <td style="font-size: 15px!important; font-weight:bold; padding:2px">
                            <span>Questions</span>
                        </td>
                        <td style="border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px ">
                            Score:
                        </td>
                    </tr>
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            I. Objective:
                        </td>
                      
                    </tr>
                    {{-- group 1 --}}
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. To what extent did the event achieve its stated objectives?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g1q1 }}
                        </td>
                    </tr>
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. Did the event provide valuable experiences?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g1q2 }}
                        </td>
                    </tr>
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. How relevant was the event to your expectations?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g1q3 }}
                        </td>
                    </tr>
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            II. Program:
                        </td>
                      
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. How would you rate the overall flow and organization of the event program?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g2q1 }}
                        </td>
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. Were the timing of activities appropriate and well-managed?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g2q2 }}
                        </td>
                    </tr>   

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. Did the variety of presentations meet your expectations?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g2q3 }}
                        </td>
                    </tr>

                    {{-- 3rd --}}
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            III. Hosts:
                        </td>
                      
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. How engaging was the host in guiding the event?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g3q1 }}
                        </td>
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. Did the host maintain a lively and interactive atmosphere?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g3q2 }}
                        </td>
                    </tr>   

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. How effective was the host in communicating information or facilitating program?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g3q3 }}
                        </td>
                    </tr>
                    {{-- 4th --}}
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            IV. Venue & Accomodation:
                        </td>
                      
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. How would you rate the venue's suitability for the event?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g4q1 }}
                        </td>
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. How comfortable were the venue's amenities?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g4q2 }}
                        </td>
                    </tr>   

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            3. How would you rate the quality of accommodation provided?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g4q3 }}
                        </td>
                    </tr>
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            4. Did the accommodation meet your expectations?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g4q4 }}
                        </td>
                    </tr>
                    {{-- 5th --}}
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            V. Food:
                        </td>
                      
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            1. How would you rate the quality of the food provided?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g5q1 }}
                        </td>
                    </tr>

                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                            2. How would you rate the service of the caterer?
                        </td>
                        <td style="border: 1px solid black;">
                            {{ $head->g5q2 }}
                        </td>
                    </tr>   

                    {{-- comments --}}
                    <tr >

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px " colspan="2">
                            Additional Comments and Feedback:
                        </td>
                      
                    </tr>
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;"
                            colspan="2">
                        
                            <ul>
                                @foreach ($head->all_comments as $val)
                                    <li>{{$val['comments']}}</li>
                                @endforeach
                            </ul>
                        </td>

                    </tr>
                </table>
            </div>
        </div>
    </page>

</body>

</html>
