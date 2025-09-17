<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRAINING NOTICE</title>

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


        <div
            style="text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:-20mm; padding-bottom:5px;">
            <img style="margin: 5px;" src="hrmd_logo.png" height=180 width="450" />
        </div>

        <div
            style="text-align:left; position:absolute; width:100mm; height:12mm; left:50mm; top:30mm; padding-bottom:5px; font-size:medium;">
            <table width="100%" style='font-size:small; text-align:left;  position:relative;'>
                <tr style="background-color: #FFF;">
                    <td width="30%">
                        TO:
                    </td>

                    <td width="70%">
                        <b>{{ $details->WholeName }}</b>
                        <br />
                        <span>{{ $details->Position }} - {{ $details->Division }}</span>
                    </td>
                </tr>

                <tr style="background-color: #FFF;">
                    <td width="30%">
                        SUBJECT:
                    </td>

                    <td width="70%">
                        <span>{{ $details->Subject }}</span>
                    </td>
                </tr>

                <tr style="background-color: #FFF;">
                    <td width="30%">
                        DATE:
                    </td>

                    <td width="70%">
                        <span>{{ date('F d, Y') }}</span>
                    </td>
                </tr>
            </table>

        </div>
        <div
            style="text-align:center; position:absolute; width:200mm; height:1mm; left:0mm; top:80mm; padding-bottom:5px; background-color:#e0dede;">
            &nbsp;
        </div>

        <div
            style="text-align:justify; position:absolute; width:200mm; height:12mm; left:0mm; top:90mm; padding-bottom:5px; ">
            <p style="font-size: medium;">
                <span style="margin-left:30mm;">Please</span> be be informed that you are required to participate at the
                <b>"{{ $details->SemTitle }}"</b> on {{ date('F d, Y', strtotime($details->SemDateFrom)) }} -
                {{ date('F d, Y', strtotime($details->SemDateTo)) }} at from
                {{ date('H:i A', strtotime($details->SemDateFrom)) }} to
                {{ date('H:i A', strtotime($details->SemDateTo)) }}.
            </p>

            <p style="font-size: medium;">
                <span style="margin-left:30mm;">Please</span> submit a copy of your certificate and learning report on
                or before <b>{{ date('F d, Y', strtotime('+1 week' . $details->SemDateTo)) }}.</b> Seminar fee shall be
                charged to you on the nearest payroll in case you failed to attend.
            </p>

            <p style="font-size: medium;">
                <span style="margin-left:30mm;">For</span> your information and guidance.
            </p>
        </div>
        <div
            style="text-align:justify; position:absolute; width:200mm; height:12mm; left:0mm; top:140mm; padding-bottom:5px; ">

            <p style="text-align: right; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>EVAN ROJALES-MOJICA</b>
                <br />
                AVP-HRMD
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <span>Noted:</span> <br /><br />
                <b> {{ $details->signatory['Wname'] }}</b>
                <br />
                {{ $details->signatory['Positn'] }}
            </p><br /><br /><br />
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <span>Conforme:</span> <br /><br />
                <span>
                    <b>{{ $details->WholeName }}</b><br />
                    cc:
                </span>
            </p>
        </div>
    </page>

</body>

</html>
