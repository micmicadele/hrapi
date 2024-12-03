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
            display: inline-block;
            padding: 0 12px;
            height: 30px;
            font-size: 12px;
            line-height: 22px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;
        }

        .chip1 {
            display: inline-block;
            padding: 0 12px;
            height: 25px;
            width: 90%;
            font-size: 10px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #fcc203;
            color: black;
            text-align: center;
            white-space: nowrap;
        }

        .chip2 {
            display: inline-block;
            padding: 0 12px;
            height: 35px;
            width: 90%;
            font-size: 7px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #f403fc;
            color: black;
            text-align: center;
            white-space: nowrap;
        }
    </style>
</head>

<body>

    @php

        $ranks = (array) [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank & File',
        ];

    @endphp


    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('OrgChart.component.header')

            <div style="text-align: center; width: 275mm; padding: 5px; margin-top: 200px;">

                @php
                    $prev_rank = '';
                    $counter = 0;
                @endphp

                <table border=1 width="100%"
                    style="border-collapse: separate; border-spacing: 5px; margin-top:10px; ">

                    @foreach ($rows as $row)
                        @php

                            $row_chunk = $row->row->toArray();

                            if (count($row_chunk) > 2) {
                                $visor_chunk = array_chunk($row_chunk, 2);
                            } else {
                                $visor_chunk = [$row_chunk];
                            }
                        @endphp

                        @foreach ($visor_chunk as $chunk)
                            @php $counter++; @endphp
                            <!-- Rank Title -->
                            <tr>
                                <th colspan="{{ count($visor_chunk) > 2 ? 2 : count($visor_chunk) }}"
                                    style="text-align: center; padding: 10px;">
                                    <b style="font-size: 1em; font-family: 'Courier New', Courier, monospace;">
                                        {{ $ranks[$row->level] }}
                                    </b>
                                </th>
                            </tr>

                            <!-- Supervisors  -->
                            <tr>
                                @foreach ($chunk as $visor)
                                    <td style="padding: 5px; text-align: center;">
                                        <div>
                                            <img src="{{ 'placeholder.png' }}" alt="{{ $visor['Supervisor'] }}"
                                                width="25" height="25">
                                        </div>
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Team Members  -->
                            <tr>
                                @foreach ($chunk as $visor)
                                    @if (count($visor['under']) < 5)
                                        <td style="padding: 5px; text-align: center;">
                                            @foreach ($visor['under'] as $under)
                                                <div style="margin-bottom: 5px;">
                                                    <img src="{{ 'placeholder.png' }}" alt="Team Member Image"
                                                        height="60" width="60"
                                                        style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                                    <div style="font-size: 0.6em; color: #53dd57; font-weight: bold;">
                                                        {{ $under['name'] }}
                                                    </div>
                                                    <div class="chip" style="font-size: 0.5em; color: white;">
                                                        {{ $under['position'] }}
                                                    </div>
                                                </div>
                                            @endforeach
                                        </td>
                                    @elseif (count($visor['under']) < 10)
                                        @php $under_counter = 0; @endphp
                                        <td style="padding: 5px; text-align: center;">
                                            <table width="100%" style="top: 0; position:relative;">
                                                @php $under_counter = 0; @endphp
                                                @foreach ($visor['under'] as $under)
                                                    @if ($under_counter % 2 == 0)
                                                        <tr>
                                                    @endif

                                                    <td style="padding: 5px; text-align: center;">
                                                        <div style="margin-bottom: 5px;">
                                                            <img src="{{ 'placeholder.png' }}" alt="Team Member Image"
                                                                height="50" width="50"
                                                                style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                                            <div
                                                                style="font-size: 0.6em; color: #53dd57; font-weight: bold;">
                                                                {{ $under['name'] }}
                                                            </div>

                                                            @php
                                                                $length = strlen($under['position']);
                                                            @endphp

                                                            <div class="{{ $length > 35 ? 'chip2' : ($length > 25 ? 'chip1' : 'chip') }}"
                                                                style="font-size: 0.5em; color: white; padding:4px;">
                                                                @php
                                                                    $max_length =
                                                                        $length > 35
                                                                            ? 25
                                                                            : ($length > 25
                                                                                ? 25
                                                                                : strlen($under['position']));

                                                                    $position_lines = wordwrap(
                                                                        $under['position'],
                                                                        $max_length,
                                                                        "\n",
                                                                    );
                                                                @endphp
                                                                {!! nl2br(e($position_lines)) !!}
                                                            </div>

                                                        </div>
                                                    </td>

                                                    @php $under_counter++; @endphp

                                                    @if ($under_counter % 2 == 0)
                                                    @endif
                                                @endforeach

                                                @if ($under_counter % 2 != 0)
                                                @endif
                                            </table>
                                        </td>
                                    @else
                                        @php $under_counter = 0; @endphp
                                        <td style="padding: 5px; text-align: center;">
                                            <table width="100%" style="top: 0; position:relative;">
                                                @php $under_counter = 0; @endphp
                                                @foreach ($visor['under'] as $under)
                                                    @if ($under_counter % 4 == 0)
                                                        <tr>
                                                    @endif

                                                    <td style="padding: 5px; text-align: center;">
                                                        <div style="margin-bottom: 5px;">
                                                            <img src="{{ 'placeholder.png' }}" alt="Team Member Image"
                                                                height="40" width="40"
                                                                style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                                            <div
                                                                style="font-size: 0.5em; color: #53dd57; font-weight: bold;">
                                                                {{ $under['name'] }}
                                                            </div>

                                                            @php
                                                                $length = strlen($under['position']);
                                                            @endphp

                                                            <div class="{{ $length > 22 ? 'chip2' : 'chip1' }}"
                                                                style="font-size: 0.5em; color: white; padding:4px;">
                                                                @php
                                                                    $max_length =
                                                                        $length > 22 ? 22 : strlen($under['position']);

                                                                    $position_lines = wordwrap(
                                                                        $under['position'],
                                                                        $max_length,
                                                                        "\n",
                                                                    );
                                                                @endphp
                                                                {!! nl2br(e($position_lines)) !!}
                                                            </div>

                                                        </div>
                                                    </td>

                                                    @php $under_counter++; @endphp

                                                    @if ($under_counter % 4 == 0)
                                                    @endif
                                                @endforeach

                                                @if ($under_counter % 4 != 0)
                                                @endif
                                            </table>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>

                            @if ($counter <= count($visor_chunk))
                                @include('OrgChart.component.page-cut')
                            @endif
                        @endforeach
                    @endforeach
                </table>

            </div>

        </div>

    </page>

</body>

</html>
