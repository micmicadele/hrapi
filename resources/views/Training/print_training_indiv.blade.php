<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRAINING FEEDBACK RESULT (INDIVIDUAL)</title>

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
                <h5 class="header">EVALUATION AND FEEDBACK FORM</h5>
                <p class="sub-header text-subtitle2">of</p>
            </div>


            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" style='text-align:center; font-size:9px; position:relative; margin-left: 24px;'>
                    <tr>

                        <td style="padding-top: 0;">
                            <span style="font-size: small; font-weight:bold">
                                {{ $head->Wname }}
                            </span>
                            <p>{{ $head->position }}</p>
                        </td>
                    </tr>
                </table>
            </div>

            <div id="table-container" style="position: relative; top:1mm; bottom:0mm; width:200mm; font-size:9px; ">
                <table width="100%" style='text-align:left; font-size:9px; position:relative; margin-left: 13px;'>
                    <tr>
                        <td colspan="1"
                            style="font-size: 13px!important; font-weight:bold; text-align:left!important;">
                            &nbsp;
                        </td>
                        <td colspan="1" style="font-size: 13px!important;  text-align:left!important;">
                            <p style="font-weight: bold;">Training Details</p>
                            <ul>
                                <li>Event/Training/Seminar - {{ $head->event_name }}</li>
                                <li>Venue - {{ $head->type_of_event == 1 ? 'Zoom (Online)' : $head->location }}</li>
                                <li>Training Date/Time -
                                    {{ date('F d, Y H:i a', strtotime($head->event_date_time)) . ' to ' . date('F d, Y H:i a', strtotime($head->event_date_time_end)) }}
                                </li>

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
                            Answer:
                        </td>
                    </tr>

                    {{-- group 1 --}}
                    @php
                        $row_count = 1;
                    @endphp
                    @foreach ($body as $key => $questions)
                        @if ($questions['category'] == 2)
                            <tr style="font-size: 13px!important;   border: 1px solid black; ">

                                <td style="border: 1px solid black; text-align:left!important; padding-left:2px;"
                                    colspan="2">
                                    <b>{{ $row_count++ }}.</b> {{ $questions['question'] }}
                                </td>

                            </tr>
                            @php
                                $sub_row_count = 'A';
                            @endphp
                            @foreach ($questions['sub_questions'] as $sub_questions)
                                <tr style="font-size: 13px!important;   border: 1px solid black; ">
                                    <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                        <b>{{ $sub_row_count++ }}.</b> {{ $sub_questions['question'] }}
                                    </td>
                                    <td style="border: 1px solid black;">
                                        {{ $sub_questions['answer'] }}
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr style="font-size: 13px!important;   border: 1px solid black; ">

                                <td style="border: 1px solid black; text-align:left!important; padding-left:2px;">
                                    <b>{{ $row_count++ }}.</b> {{ $questions['question'] }}
                                </td>
                                <td style="border: 1px solid black;">
                                    {{ $questions['answer'] }}
                                </td>
                            </tr>
                        @endif
                    @endforeach

                    {{-- comments --}}
                    <tr>

                        <td style="text-align:left!important; border: 1px solid black; font-size: 15px!important; font-weight:bold; padding:2px "
                            colspan="2">
                            Additional Comments and Feedback:
                        </td>

                    </tr>
                    <tr style="font-size: 13px!important;   border: 1px solid black; ">

                        <td style="border: 1px solid black; text-align:left!important; padding-left:2px;"
                            colspan="2">

                            <p> &nbsp; - {{ $head->comments }} </p>
                        </td>

                    </tr>
                </table>
            </div>
        </div>
    </page>

</body>

</html>
