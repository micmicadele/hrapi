<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF ACCOUNTABILITY HO</title>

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

        /* Enlarge the label text */
        label {
            font-size: 1.5em;
        }
    </style>
</head>

@php
    $departments = (array) ['admin', 'hr', 'finance', 'legal', 'chrd', 'ktf', 'treasury', 'audit', 'marketing'];

    $total_pages = count($departments);
@endphp

<body>
    @foreach ($departments as $key => $dept)
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <header>
                <div
                    style='text-align:center; position:absolute; width:250mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                    <img style=" margin: 5px;" src="eg_group_new.png" height="50" />

                </div>


            </header>

            <footer>
                <table class='page_footer' style='width: 100%; border-top: solid 1px #000;'>
                    <tr>
                        <td style='text-align: left; width: 100%; font-size:9px;'><b>PeopleHub | Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | {{ strtoupper(strtolower($dept)) }}</b>
                        </td>
                    </tr>
                    </tr>
                </table>
            </footer>



            <div style="position: relative; bottom:0mm; width:250mm; font-size:9px; margin-left:5mm; margin-right:5mm;">


                <div style='text-align:center;  font-size:17px;'>
                    <b>HEAD OFFICE INTER-OFFICE SUMMARY OF ACCOUNTABILITY</b>
                </div>


                <div style='text-align:left; font-size:12px; padding-left:5mm'>
                    <p style="text-align: justify;  margin-top:10px; width:250mm;">
                        <span style="margin-left: 24px;">Mr/Ms.</span> <u
                            style="font-weight:bold;">{{ $head->Wname }}</u> , <u style="font-weight:bold;">
                            {{ $head->Positn . ' - ' . $head->Division }}</u> will cease to be connected and <u
                            style="font-weight:bold;">{{ $status->reason }}</u> with the company at the close of office
                        hours on <u
                            style="font-weight:bold;">{{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $status->separation))) }}</u>
                        before final payment on any amount due to employee is made, it is desired that a clearance form
                        from concerned company be secured.
                    </p>
                </div>

                <div style='text-align:left; font-size:12px; padding-left:5mm; padding-right:5mm;'>
                    <p>Please indicate the status of the resigned employee on your respective department. </p>
                    <p>Thank you.</p>
                </div>

                <div
                    style='text-align:center; position: relative; font-size:12px; padding-top:1mm; left:95mm; padding-right:5mm;'>
                    <b
                        style="text-decoration: overline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;HRMD&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b>
                </div>

                @include('ExitInterview.AccountabilityForm.components.' . $dept)
            </div>

            @if ($key + 1 == $total_pages)
                <div style="page-break-after:never;">
                </div>
            @else
                <div style="page-break-after:always;">
                </div>
            @endif
        </page>
    @endforeach
</body>

</html>
