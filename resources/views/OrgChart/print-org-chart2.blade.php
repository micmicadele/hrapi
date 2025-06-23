<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>ORGANIZATIONAL CHART</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        body,
        html {
            height: 100%;
            margin: 0;
        }

        .bg {
            /* The image used */
            background-image: url("cert-bg.png");
            /* Full height */
            height: 100%;

            /* Center and scale the image nicely */
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }

        .name {
            font-size: 48px;
            color: #333;
        }

        .chip {
            padding: 0 12px;
            font-size: 12px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        /* ADDED TWO CHIPS DEPENDS ON HOW MANY MEMBERS UNDER THE THE PERSON */
        /* FOR MEDIUM ARRAY DATA */
        .chip1 {
            padding: 0 12px;
            font-size: 10px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;
            align-items: center;
            justify-content: center;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        /* FOR LARGE ARRAY DATA */
        .chip2 {
            padding: 0 12px;
            width: 90%;
            font-size: 7px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        .jobclass {
            padding: 0 12px;
            width: 90%;
            font-size: 12px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #0160BE;
            color: white;
            text-align: center;
            white-space: nowrap;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">

            @foreach ($rows as $h => $level)
                <!-- header -->
                @if ($h == 0)
                    @include('OrgChart.component.header')
                @endif

                @foreach ($level['row'] as $i => $row)
                    <div style="margin-top: 135px; text-align: center;">
                        <!-- Supervisor Image -->
                        <img src="{{ $row['img_visor'] }}" alt="Supervisor" width="40" height="40"
                            style="border-radius: 50%;">
                        <div style="margin-top: 5px; font-weight: bold;">{{ $level['title'] }}</div>

                        @php
                            // Group subordinates by job classification
                            $grouped = collect($row['under'])->groupBy('job_classification');
                        @endphp

                        <div style="display: flex; justify-content: center; gap: 20px; margin-top: 10px;">
                            <table style="width: 100%;">
                                <tr>
                                    @foreach ($grouped as $jobClass => $group)
                                        <td style="vertical-align: top;" align="center">
                                            <div style="display: flex; flex-direction: column; align-items: center;">

                                                @if ($jobClass && $jobClass != 'N/A')
                                                    <div style="font-weight: bold; " class="jobclass">
                                                        {{ $jobClass }}
                                                    </div>
                                                @endif

                                                @foreach ($group as $person)
                                                    <div style="text-align: center;">
                                                        <img src="{{ $person['img_src'] }}" alt="{{ $person['name'] }}"
                                                            width="{{ count($group) > 6 ? 35 : 50 }}"
                                                            height="{{ count($group) > 6 ? 35 : 50 }}"
                                                            style="border-radius: 50%;">
                                                        <div
                                                            style="font-size: 0.5em; color: #53dd57; font-weight: bold;">
                                                            {{ $person['name'] }}
                                                        </div>

                                                        @php
                                                            $length = strlen($person['position']);
                                                        @endphp

                                                        <div class="{{ $length > 22 ? 'chip2' : 'chip1' }}"
                                                            style="font-size: 0.5em; color: white; padding:4px;">
                                                            @php
                                                                $max_length = $length > 22 ? 22 : 100;

                                                                $position_lines = wordwrap(
                                                                    $person['position'],
                                                                    $max_length,
                                                                    "\n",
                                                                );
                                                            @endphp
                                                            {!! nl2br(e($position_lines)) !!}
                                                        </div>
                                                    </div>
                                                @endforeach

                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if ($i != count($level['row']) - 1)
                        <div style="page-break-after: always;"></div>
                        @include('OrgChart.component.header')
                    @endif
                @endforeach

                @if ($h != count($rows) - 1)
                    <div style="page-break-after: always;"></div>
                    @include('OrgChart.component.header')
                @endif
            @endforeach

        </div>
    </page>
</body>

</html>
