<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>ANNUAL PHYSICAL EXAMINATION</title>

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
    </style>
</head>

<body>



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <div style="text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:-20mm; padding-bottom:5px;">
            <img style="margin: 5px;" src="hrmd_logo.png" height=180 width="450" />
        </div>

        <div style="text-align:left; position:absolute; width:100mm; height:12mm; left:50mm; top:30mm; padding-bottom:5px; font-size:medium;">
            <table width="100%" style='font-size:small; text-align:left;  position:relative;'>
                <tr style="background-color: #FFF;">
                    <td width="30%">
                        TO:
                    </td>

                    <td width="70%">
                        <b>{{trim($details->wname)}}</b>
                        <br />
                        <span>{{trim($details->positn)}} - {{trim(strtoupper(strtolower($details->division)))}}</span>
                    </td>
                </tr>

                <tr style="background-color: #FFF;">
                    <td width="30%">
                        SUBJECT:
                    </td>

                    <td width="70%">
                        <span style="font-style:italic;">APE FOLLOW UP</span>
                    </td>
                </tr>

                <tr style="background-color: #FFF;">
                    <td width="30%">
                        DATE:
                    </td>

                    <td width="70%">
                        <span>{{date('F d, Y')}}</span>
                    </td>
                </tr>
            </table>

        </div>
        <div style="text-align:center; position:absolute; width:200mm; height:1mm; left:0mm; top:80mm; padding-bottom:5px; background-color:#e0dede;">
            &nbsp;
        </div>

        <div style="text-align:justify; position:absolute; width:200mm; height:12mm; left:0mm; top:90mm; padding-bottom:5px; margin-left:5px;">
            <p style="font-size: medium;">
                <span style="margin-left:30mm;">The</span> result of your APE shows that you are recommended to have the following:
            </p>
            <p style="font-size: medium;">

            <ul style="margin-left:40mm; margin-right:20mm;">
                <li>{{trim($details->clinical)}}</li>
            </ul>
            </span>
            </p>
            <p style="font-size: medium;">
                <span style="margin-left:30mm;">Kindly</span> schedule your appointment at any accredited hospital of Medicard thru walk-in or using Medicard GO App on or before {{empty($details->deadlineMedical) ? date('F d, Y') : date('F d, Y', strtotime(substr($details->deadlineMedical,0,11)))}} and give us the result and feedback. See attached findings for your reference.
            </p>

            <p style="font-size: medium; font-weight:bold;">
                <span style="margin-left:30mm;">Your</span> strict compliance is not just expected; it is mandatory.
            </p>


            <p style="font-size: medium; ">
                <span style="margin-left:30mm;">Thank You.</span>
            </p>

            <br /><br />
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>MARY MAE M. PAJADO</b>
                <br />
                Compensation & Benefits Staff
            </p><br />
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <span>Noted:</span> <br /><br />
                <b>EVAN ROJALES-MOJICA</b>
                <br />
                AVP - HRMD
            </p><br />
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <span>Conforme:</span> <br /><br />
                <span>
                    <b>{{trim($details->wname)}}</b><br />
                    cc: /201 file
                </span>
            </p>
        </div>

    </page>

</body>

</html>
