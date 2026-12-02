<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>INTERNSHIP CERTIFICATION</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            font-size: 14px;
            padding: 0;
            margin-left: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            letter-spacing: 0.5px;
            line-height: 1.5;
        }

        .content {
            margin-top: 30%;
            width: 100%;
        }

        .header {
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
            letter-spacing: 10px;
        }

        .text-bold {
            font-weight: bold;
        }

        .text-uppercase {
            text-transform: uppercase;
        }

        .q-my-md {
            margin-top: 25%;
        }

        .text-justify {
            text-align: justify;
            text-justify: inter-word;
        }

        .signatory {
            margin-top: 2rem;
            text-align: right;
        }
    </style>
</head>
@php
    $date = $currentDate->day;
    $lastDigitDate = $date % 10;
    $daySup =
        $date >= 11 && $date <= 13
            ? 'th'
            : ($lastDigitDate === 1
                ? 'st'
                : ($lastDigitDate === 2
                    ? 'nd'
                    : ($lastDigitDate === 3
                        ? 'rd'
                        : 'th')));

    $month = $currentDate->format('F');
    $year = $currentDate->year;

    if (!function_exists('numberToWords')) {
        function numberToWords($number)
        {
            $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);

            return $formatter->format($number);
        }
    }
@endphp

<body>
    <div class="content">

        <p class="header">CERTIFICATION</p>
        <div>
            <p>To Whom It May Concern:</p>
        </div>
        <div style="margin-top: 1rem; text-align: justify; text-justify: inter-word;">
            <p style="text-indent: 12mm;">
                This is to certify that
                <span class="text-bold text-uppercase">{{ $head->fullname }}</span>
                has rendered a total of
                {{ numberToWords($head->rendered_hours) }}
                ({{ fmod($head->rendered_hours, 1) != 0 ? number_format($head->rendered_hours, 2) : (int) $head->rendered_hours }})
                hours as an On-the-Job Trainee at <span
                    class="text-bold text-uppercase">{{ trim($head->division) }}</span> from
                {{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->added_on))) }} up to
                {{ date('F d, Y') }}

            </p>
            <p style="text-indent: 12mm;">
                This certification is being issued upon the request of the aforementioned name for school requirements
                and is not valid for any other purposes.
            </p>

        </div>
        <div>
            <p style="margin-top: 1rem; text-indent: 12mm;">
                Given this {{ $date }}{{ $daySup }} day of {{ $month }} {{ $year }} at
                Makati City.
            </p>
        </div>
        <div class="signatory">
            <p class="text-bold text-uppercase">{{ trim($employee['hrmd']) }}</p>
            <p style="margin-top:-15px; margin-right:55px;">{{ trim($employee['hrmd_pos']) }}</p>
        </div>
    </div>
</body>

</html>
