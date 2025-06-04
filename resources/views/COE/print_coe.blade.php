<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Certificate of Empoyment</title>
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

    function getBusinessName($name)
    {
        if ($name == 'Eternal Chapels - Batangas') {
            return 'Eternal Chapels and Mortuary Corporation - Batangas';
        } elseif ($name == 'Eternal Chapels - Divisoria') {
            return 'Eternal Chapels and Mortuary Corporation - Divisoria';
        } elseif ($name == 'Eternal Chapels - Naga') {
            return 'Eternal Chapels and Mortuary Corporation - Naga';
        } elseif ($name == 'Eternal Chapels - Cagayan De Oro') {
            return 'Eternal Chapels and Mortuary Corporation - Cagayan De Oro';
        } elseif ($name == 'Eternal Chapels - Cabuyao') {
            return 'Eternal Chapels and Mortuary Corporation - Cabuyao';
        } elseif ($name == 'Eternal Chapels - Cabanatuan') {
            return 'Eternal Chapels and Mortuary Corporation - Cabanatuan';
        } elseif ($name == 'Eternal Chapels - Head Office') {
            return 'Eternal Chapels and Mortuary Corporation - Head Office';
        } elseif ($name == 'KIA - Batangas') {
            return 'Prime Legacy Motors Inc.';
        } elseif ($name == 'Batangas Ventures') {
            return 'Batangas Ventures Properties and Management Corporation';
        } elseif ($name == 'Eternal Crematory - Head Office') {
            return 'Eternal Crematory Corporation - Head Office';
        } elseif ($name == 'Eternal Crematory - Baesa') {
            return 'Eternal Crematory Corporation - Baesa';
        } elseif ($name == 'Eternal Crematory - Balagtas') {
            return 'Eternal Crematory Corporation - Balagtas';
        } elseif ($name == 'Eternal Crematory - Binan') {
            return 'Eternal Crematory Corporation - Binan';
        } elseif ($name == 'Eternal Crematory - Cabanatuan') {
            return 'Eternal Crematory Corporation - Cabanatuan';
        } elseif ($name == 'Eternal Crematory - Cagayan De Oro') {
            return 'Eternal Crematory Corporation - Cagayan De Oro';
        } elseif ($name == 'Eternal Crematory - Dagupan') {
            return 'Eternal Crematory Corporation - Dagupan';
        } elseif ($name == 'Eternal Crematory - Lipa') {
            return 'Eternal Crematory Corporation - Lipa';
        } elseif ($name == 'Eternal Crematory - Naga') {
            return 'Eternal Crematory Corporation - Naga';
        } elseif ($name == 'Eternal Crematory - Sta. Rosa') {
            return 'Eternal Crematory Corporation - Sta. Rosa';
        } elseif ($name == 'Eternal Construction - Baesa') {
            return 'Eternal Construction - Baesa';
        } elseif ($name == 'Eternal Construction - Batangas') {
            return 'Eternal Construction - Batangas';
        } elseif ($name == 'Eternal Construction - Binan') {
            return 'Eternal Construction - Binan';
        } elseif ($name == 'Eternal Construction - Cabanatuan') {
            return 'Eternal Construction - Cabanatuan';
        } elseif ($name == 'Eternal Construction - Cabuyao') {
            return 'Eternal Construction - Cabuyao';
        } elseif ($name == 'Eternal Construction - Cagayan De Oro') {
            return 'Eternal Construction - Cagayan De Oro';
        } elseif ($name == 'Eternal Construction - Concepcion') {
            return 'Eternal Construction - Concepcion';
        } elseif ($name == 'Eternal Construction - Dagupan') {
            return 'Eternal Construction - Dagupan';
        } elseif ($name == 'Eternal Construction - Lipa') {
            return 'Eternal Construction - Lipa';
        } elseif ($name == 'Eternal Construction - Naga') {
            return 'Eternal Construction - Naga';
        } elseif ($name == 'Eternal Construction - Sta. Rosa') {
            return 'Eternal Construction - Sta. Rosa';
        } elseif ($name == 'Eternal Gardens - Head Office') {
            return 'Eternal Gardens Memorial Park Corporation - Head Office';
        } elseif ($name == 'Eternal Gardens - Baesa') {
            return 'Eternal Gardens Memorial Park Corporation - Baesa';
        } elseif ($name == 'Eternal Gardens - Sta. Rosa') {
            return 'Eternal Gardens Memorial Park Corporation - Sta. Rosa';
        } elseif ($name == 'Eternal Gardens - Dagupan') {
            return 'Eternal Gardens Memorial Park Corporation - Dagupan';
        } elseif ($name == 'Eternal Gardens - Batangas') {
            return 'Eternal Gardens Memorial Park Corporation - Batangas';
        } elseif ($name == 'Eternal Gardens - Lipa') {
            return 'Eternal Gardens Memorial Park Corporation - Lipa';
        } elseif ($name == 'Eternal Gardens - Cabanatuan') {
            return 'Eternal Gardens Memorial Park Corporation - Cabanatuan';
        } elseif ($name == 'Eternal Gardens - Binan') {
            return 'Eternal Gardens Memorial Park Corporation - Binan';
        } elseif ($name == 'Eternal Gardens - Naga') {
            return 'Eternal Gardens Memorial Park Corporation - Naga';
        } elseif ($name == 'Eternal Gardens - Concepcion') {
            return 'Eternal Gardens Memorial Park Corporation - Concepcion';
        } elseif ($name == 'Eternal Gardens - Cabuyao') {
            return 'Eternal Gardens Memorial Park Corporation - Cabuyao';
        } elseif ($name == 'Eternal Gardens - Cagayan De Oro') {
            return 'Eternal Gardens Memorial Park Corporation - Cagayan De Oro';
        } elseif ($name == 'Eternal Gardens - Opol, Misamis Oriental') {
            return 'Eternal Gardens Memorial Park Corporation - Opol, Misamis Oriental';
        } elseif ($name == 'Eternal Gardens - Pacol') {
            return 'Eternal Gardens Memorial Park Corporation - Pacol';
        } elseif ($name == 'Eternal Park Group - Pacol') {
            return 'Eternal Gardens Memorial Park Corporation - Pacol';
        } elseif ($name == 'Eternal Park Group - Opol') {
            return 'Eternal Gardens Memorial Park Corporation - Opol, Misamis Oriental';
        } elseif ($name == 'Eternal Park Group - Lipa') {
            return 'Eternal Gardens Memorial Park Corporation - Lipa';
        } elseif ($name == 'Eternal Paw Crematory - Sta. Rosa') {
            return 'Gardens Paws Corporation - Sta. Rosa';
        } elseif ($name == 'Eternal Paw Crematory - Baesa') {
            return 'Gardens Paws Corporation - Baesa';
        } elseif ($name == 'Eternal Paw Crematory - Opol') {
            return 'Gardens Paws Corporation - Opol, Misamis Oriental';
        } elseif ($name == 'Gardens Springs') {
            return $name;
        }
    }

    function DateDisplayFormat($date)
    {
        return date('F j, Y', strtotime($date));
    }

    function ParseCurrency($amount)
    {
        return number_format($amount, 2);
    }

    $amount = 0;

    if ($employee->payFreq === 'Monthly' && (int) $coe->type === 2) {
        $amount = (float) $employee->salary;
    } elseif ($employee->payFreq === 'Monthly' && (int) $coe->type === 3) {
        $amount = (float) $employee->salary * 13;
    } elseif ($employee->payFreq === 'Semi-Monthly' && (int) $coe->type === 2) {
        $amount = (float) $employee->salary * 26;
    } elseif ($employee->payFreq === 'Semi-Monthly' && (int) $coe->type === 3) {
        $amount = (float) $employee->salary * 26 * 13;
    }

    // Calculate additional details
    $certificationContent = '';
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

    $fullName = trim(
        (isset($employee->prefixName) ? $employee->prefixName . ' ' : '') .
            trim($employee->fname) .
            ' ' .
            (!empty(trim($employee->mname)) ? substr(trim($employee->mname), 0, 1) . '.' : '') .
            ' ' .
            trim($employee->lname) .
            (!empty(trim($employee->suffix)) ? ' ' . trim($employee->suffix) : ''),
    );
@endphp

<body>
    <div class="content">
        <!-- Letter content -->
        <p class="header">CERTIFICATION</p>
        <div>
            <p>To Whom May It Concern:</p>
        </div>
        <div style="margin-top: 1rem; text-align: justify; text-justify: inter-word;">
            <p style="text-indent: 12mm;">
                This is to certify that
                <span class="text-bold text-uppercase">{{ $fullName }}</span>
                is a bonafide employee of
                <span class="text-bold text-uppercase">
                    {{ strtoupper(getBusinessName(trim($employee->busname))) }},
                </span>
                from {{ DateDisplayFormat(trim($employee->dhired)) }}
                @if ($coe->type == 4 || $coe->type == 5 || $coe->type == 1)
                    up to
                    @if ($coe->type == 1 || empty($employee->separatedate))
                        present
                    @else
                        {{ DateDisplayFormat(trim($employee->separatedate) ? trim($employee->separatedate) : "$year-$month-$date") }}
                    @endif
                @endif
                as a
                <span class="text-bold">{{ trim($employee->positn) }}.</span>
                @if ($coe->type == 2 || $coe->type == 3)
                    with
                    {{ $coe->type == 2 ? 'a monthly' : 'an annual' }} gross income of
                    <b>P</b>{{ ParseCurrency($amount) }}, inclusive of other benefits.
                @endif
            </p>
            <p style="text-indent: 12mm;">
                This certification is being issued upon the request of
                <span class="text-bold text-uppercase">
                    {{ $employee->prefixName }} {{ $employee->lname }}
                </span>
                as a requirement for
                {{ $employee->sex === 'Male' ? 'his' : 'her' }}
                {{ strtolower($coe->reason) }}.
            </p>
            @if ($coe->type == 4)
                <p style="text-indent: 12mm;">
                    Ongoing checking of final pay, hence clearance is still in process.
                </p>
            @endif
        </div>
        <div>
            <p style="margin-top: 1rem; text-indent: 12mm;">
                Done in Makati City this {{ $date }}{{ $daySup }} day of {{ $month }},
                {{ $year }}.
            </p>
        </div>
        <div class="signatory">
            <p class="text-bold text-uppercase">MS. {{ trim($employee['hrmd']) }}</p>
            <p style="margin-top:-15px; margin-right:55px;">{{ trim($employee['hrmd_pos']) }}</p>
        </div>
    </div>
</body>

</html>
