<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>CERTIFICATE OF COMPLETION</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 5px;
        }

        header {
            position: fixed;
            left: 0px;
            right: 0px;
            height: 10px;
        }

        body,
        html {
            height: 100%;
            margin: 0;
        }

        .bg {
            /* The image used */
            background-image: url("coc_bg.png");
            /* Full height */
            height: 100%;

            /* Center and scale the image nicely */
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }

        .name {
            font-size: 36px;
            color: #08ae43;
            font-family: Georgia, serif;
            font-style: italic;

        }
    </style>
</head>

<body>



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">

            <div style='text-align:center; position:absolute; width:270mm; height:12mm; left:0mm; top:8mm;'>
                <header>
                    <div style='text-align:center; position:absolute; width:200mm; height:12mm; right:70mm; top:0mm;'>
                        <img style="margin-bottom:3mm; margin-top:3mm;" src="coc_branding.png" width="500"
                            height="120" />
                        <p>present this</p>
                        <img style="margin-bottom:-18mm; margin-top: -18mm;" src="COC_Label.png" width="500" />
                        <p>to</p>
                    </div>
                </header>



            </div>

            <div
                style='text-align:center; position:absolute; width:170mm; height:12mm; left:30mm; right:70mm; top:85mm;'>
                <p class="name">
                    <span style="font-weight: bold; text-transform: uppercase">{{ $head->fullname }}</span>
                </p>
            </div>


            @php

                $currDate = $currentDate->day;
                $lastDigitDate = $currDate % 10;
                $daySup =
                    $currDate >= 11 && $currDate <= 13
                        ? 'th'
                        : ($lastDigitDate === 1
                            ? 'st'
                            : ($lastDigitDate === 2
                                ? 'nd'
                                : ($lastDigitDate === 3
                                    ? 'rd'
                                    : 'th')));

                $currMonth = $currentDate->format('F');
                $currYear = $currentDate->year;

                $heldFrom = $startDate->day;
                $heldLastDigitDate = $heldFrom % 10;

                $heldMonth = $startDate->format('F');
                $heldYear = $startDate->year;

            @endphp

            <div
                style='text-align:center; font-size:14px; position:absolute; width:170mm; height:12mm; left:30mm; right:70mm; top:110mm;'>
                <p>
                    in recognition of his/her successful culmination of
                    {{ fmod($head->required_hours, 1) != 0 ? number_format($head->required_hours, 2) : (int) $head->required_hours }}
                    hours of the
                    Eternal Group's Internship Program
                    held from {{ $heldMonth }} {{ $heldFrom }}, {{ $heldYear }} to {{ $currMonth }}
                    {{ $currDate }}, {{ $currYear }}.
                </p>
                <p> His/her exceptional dedication and hard work have made a significant professional
                    contribution to our organization. We commend his/her journey of development
                    and enthusiastically anticipate his/her future successes.
                </p>
                <p> Given this {{ $lastDigitDate }}{{ $daySup }} day of {{ $currMonth }}, {{ $currYear }}
                    at Makati City.
                </p>
            </div>


            <div
                style='text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; right: 70mm; top:165mm;'>

                <table width="100%"
                    style='margin-top:15mm ;text-align:center; font-size:14px; position:relative; margin-left: 12px;'>
                    <tr>
                        <td>
                            <p>
                                <span style="font-weight: bold; text-transform: uppercase">Evan Rojales-Mojica
                                </span>
                                <br />
                                AVP - HRMD
                            </p>
                        </td>
                        <td>
                            <p>
                                <span style="font-weight: bold; text-transform: uppercase">Numeriano B.
                                    Rodrin</span>
                                <br />
                                President and COO
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

    </page>

</body>

</html>
