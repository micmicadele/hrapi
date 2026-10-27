<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CLEARANCE FORMS</title>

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
        $lastElement = end($forms);
    @endphp
    @foreach ($forms as $value)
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
                    </tr>
                </table>
            </footer>

            @if ($lastElement == $value)
                <div id="table-container"
                    style="position: relative; top:10mm; bottom:0mm; width:200mm; font-size:9px; border:2px solid black; page-break-after: auto;">
                @else
                    <div id="table-container"
                        style="position: relative; top:10mm; bottom:0mm; width:200mm; font-size:9px; border:2px solid black; page-break-after: always;">
            @endif

            <div style='text-align:center;  font-size:19px;'>
                <b>ETERNAL GROUP CLEARANCE FORM</b>
            </div>

            <div style='text-align:center; font-size:16px;'>
                <b>{{ strtoupper($ee_info->Division) }}</b>
            </div>

            <div style='text-align:left; font-size:15px; padding:5mm'>
                <b>Company: {{ $value }}</b>
            </div>

            <div style='text-align:left; font-size:14px; padding-left:5mm; padding-right:5mm;'>
                <p>&nbsp;&nbsp; Mr/ Mrs. <b style="text-decoration: underline;">{{ strtoupper($ee_info->Wname) }}</b>,
                    <b style="text-decoration: underline;">{{ strtoupper($ee_info->Positn) }}</b> will cease to be
                    connected with the company at the close of office hours on
                    <b style="text-decoration: underline;">{{ date('F d, Y', strtotime($ee_info->separatedate)) }}</b>
                    Before final payment of any amount due to employee is made, it is desired that a clearance from
                    concerned
                    company be secured
                </p>
            </div>

            <div style='text-align:left; font-size:14px; padding-left:5mm; padding-right:5mm;'>
                <p>Please indicate whether this employee has any account with you. Thank you.</p>
            </div>
            <div
                style='text-align:center; position: relative; font-size:14px; padding-top:1mm; left:65mm; padding-right:5mm;'>
                <p><b
                        style="text-decoration: overline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ strtoupper($hr_manager->Wname) }}&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b><br />
                    <b>{{ strtoupper($hr_manager->Positn) }}</b><br />
                    <b>Eternal Group</b>
                </p>
            </div>

            <div
                style='text-align:left; position: relative; font-size:15px; padding-top:1mm; padding-left:5mm; padding-right:5mm;'>
                <b>Please Check Appropriate box:</b><br /><br />
                <div style="padding-left: 10mm">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="1" name="1"
                            value="No Accountability">
                        <label class="form-check-label" for="1"> No Accountability</label>
                    </div>

                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="2" name="2"
                            value="With Accountability">
                        <label class="form-check-label" for="2"> With Accountability</label>
                    </div>
                </div>
            </div>

            <div
                style='text-align:left; position: relative; font-size:15px; padding-top:1mm; padding-left:5mm; padding-right:5mm; padding-bottom:5mm'>
                <b>Remarks :</b><br />
                <b
                    style="text-decoration: underline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b><br />
                <b
                    style="text-decoration: underline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b><br />
                <b
                    style="text-decoration: underline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b><br />
            </div>

            <div
                style='text-align:left; position: relative; font-size:15px; padding-top:1mm; padding-left:5mm; padding-right:5mm;'>
                <p style="font-style:italic;"><b>Note:</b> Kindly email the clearance form with your signature </b>
                    <br />
                    to Mr. <b>ALFRED of HR at ag.macasaet@eternalgardens.ph</b><br />
                    Thank you.
                </p>
            </div>

            <div
                style='text-align:center; position: relative; font-size:14px; padding-top:1mm; left:65mm; padding-right:5mm;'>
                <p><b style="text-decoration: overline;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Printed Name Over
                        Signature&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</b>
            </div>
            </div>

        </page>
    @endforeach
</body>

</html>
