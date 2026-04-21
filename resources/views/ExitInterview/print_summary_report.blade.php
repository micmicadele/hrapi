<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Summary Report for Exit Interview | Period of {{ $data->start_date }} to {{ $data->end_date }}</title>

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
    </style>
</head>

<body>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>

            <hr style="border: none;
               height: 2px;
               background-color: black;" />
            <div width="100%"
                style='text-align:left; position:absolute; height:10mm; left:0mm; top:5mm; border:solid 0px; font-size:22px;'>
                <b>SUMMARY REPORT FOR EXIT INTERVIEW (REASONS)</b>
            </div>


            <table style='font-size:11px;position:absolute; height:7mm;  margin-top: 10mm;' width="100%">
                <tr>
                    <td width='50%'>
                        <table border=1 width="100%" cellspacing='0' cellpadding='0'
                            style='font-size: 11px; border-style:solid; border-color:#7e7e7e; border-collapse: collapse; text-align:center;'>
                            <tr>
                                <td>

                                    {{ $data->health_reason ? $data->health_reason : '0' }}

                                </td>
                                <td>
                                    Health Reason/s
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->another_job ? $data->another_job : '0' }}
                                </td>
                                <td>
                                    Another Job/s
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->retirement ? $data->retirement : '0' }}
                                </td>
                                <td>
                                    Retirement
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->lack_of_promotion ? $data->lack_of_promotion : '0' }}
                                </td>
                                <td>
                                    Lack of promotion
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" align="right">
                        <table border=1 width="100%" cellspacing='0' cellpadding='0'
                            style='font-size: 11px;  border-style:solid; border-color:#7e7e7e; border-collapse: collapse; text-align:center;'>
                            <tr>
                                <td>

                                    {{ $data->further_studies ? $data->further_studies : '0' }}
                                </td>
                                <td>
                                    Further Studies
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->transpo_diff ? $data->transpo_diff : '0' }}
                                </td>
                                <td>
                                    Transportation Difficulties
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->pay_issue ? $data->pay_issue : '0' }}
                                </td>
                                <td>
                                    Dissatisfied with pay
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    {{ $data->others ? $data->others : '0' }}
                                </td>
                                <td>
                                    Others: Specified
                                </td>
                            </tr>
                        </table>
                    </td>

                </tr>

            </table>


            <table border=1 width="100%" cellspacing='0' cellpadding='0'
                style='font-size: 11px; margin-top: 35mm; border-style:solid; border-color:#7e7e7e; border-collapse: collapse;'>
                <tr>
                    <th style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>Specific Reasons </b>
                    </th>

                </tr>


                @foreach (explode(',', $data->concatenated_answers) as $answers)
                    <tr>
                        <td style="height:3mm;padding-left:3mm;   text-align:left; color:#222222;">
                            {{ $answers == '' ? 'No Data' : $answers }}
                        </td>
                    </tr>
                @endforeach


            </table>


        </header>



        <footer>


            <table class='page_footer' style='width: 100%; font-size:12px; '>


                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Exit Interview Summary</b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;' class="page-number"></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
