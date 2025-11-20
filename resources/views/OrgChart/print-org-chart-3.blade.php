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

                {{-- THIS IS INITIALIZATION --}}
                @php
                    $prev_rank = '';
                    $data_count = 0;
                @endphp

                <table width="100%" style="border-collapse: separate; border-spacing: 5px; margin-top:10px; ">
                    @foreach ($rows as $row)
                        @php
                            // THIS WILL DIVIDE THE DATA INTO TWO PER ARRAY FOR PAGING PURPOSES
                            $row_chunk = $row->row->toArray();

                            if (count($row_chunk) > 2) {
                                $data_chunk = array_chunk($row_chunk, 2);
                            } else {
                                $data_chunk = [$row_chunk];
                            }

                            // THIS WILL COUNT THE CHUNKED DATA THAT USE FOR DATA COUNTING PER PAGE
                            $total_visor = count($data_chunk);
                        @endphp

                        {{-- STARTS TO PRINT THE DIVIDED CHUNK --}}
                        @foreach ($data_chunk as $chunk)
                            {{-- CUT THE PAGE PER CHUNK --}}
                            @if ($data_count < $total_visor && !empty($prev_rank))
                                @include('OrgChart.component.page-cut')
                            @endif

                            {{-- CHECK IF PREVRANK IF EMPTY, THEN ASSIGN NEW RANK --}}
                            @if (empty($prev_rank))
                                @php $prev_rank = $ranks[$row->level]; @endphp
                            @endif

                            {{-- INC.  --}}
                            @php $data_count++; @endphp

                            @if ($data_count >= $total_visor)
                                @php $data_count = 0 @endphp
                            @endif

                            <!-- Rank Title -->
                            <tr>
                                <th colspan="2" style="text-align: center; padding: 10px;">
                                    <b style="font-size: 1.2em; font-family: 'Courier New', Courier, monospace;">
                                        {{ $ranks[$row->level] }}
                                    </b>
                                </th>
                            </tr>

                            <!-- Supervisors  -->
                            <tr>
                                @foreach ($chunk as $visor)
                                    <td style="padding: 5px; text-align: center;"
                                        colspan="{{ count($chunk) == 1 ? '2' : '1' }}">
                                        <div>
                                            <img src="{{ $visor['img_visor'] ?? 'placeholder.png' }}"
                                                alt="{{ $visor['Supervisor'] }}" height="50" width="50"
                                                style="border-radius: 50%; object-fit: cover; margin-bottom: 10px;" />
                                        </div>
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Team Members  -->
                            <tr>
                                @foreach ($chunk as $visor)
                                    {{-- @if (count($visor['under']) < 5)
                                        @foreach ($visor['under'] as $under)
                                            <td style="padding: 5px; text-align: center;"
                                                colspan="{{ count($chunk) == 1 ? '2' : '1' }}">
                                                <div style="margin-bottom: 5px;">
                                                    <img src="{{ $under['img_src'] ?? 'placeholder.png' }}"
                                                        alt="Team Member Image" height="75" width="75"
                                                        style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                                    <div style="font-size: 0.6em; color: #53dd57; font-weight: bold;">
                                                        {{ $under['name'] }}
                                                    </div>
                                                    <div class="chip" style="font-size: 0.5em; color: white;">
                                                        {{ $under['position'] }}
                                                    </div>
                                                </div>
                                            </td>
                                        @endforeach
                                    @else --}}
                                    @if (count($visor['under']) < 10)
                                        @php $under_counter = 0; @endphp
                                        <td style="padding: 5px; vertical-align: top;"
                                            colspan="{{ count($chunk) == 1 ? '2' : '1' }}">
                                            <table width="100%" style="top: 0; position:relative;">
                                                @php $under_counter = 0; @endphp
                                                @foreach ($visor['under'] as $under)
                                                    @if ($under_counter % 3 == 0)
                                                        <tr>
                                                    @endif

                                                    <td style="padding: 5px; text-align: center;">
                                                        <div style="margin-bottom: 5px;">
                                                            <img src="{{ $under['img_src'] ?? 'placeholder.png' }}"
                                                                alt="Team Member Image" height="60" width="60"
                                                                style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                                            <div
                                                                style="font-size: 0.6em; color: #53dd57; font-weight: bold;">
                                                                {{ $under['name'] }}
                                                            </div>

                                                            @php
                                                                $length = strlen($under['position']);
                                                            @endphp

                                                            <div class="chip"
                                                                style="font-size: 0.5em; color: white; padding:4px;">
                                                                @php
                                                                    $max_length =
                                                                        $length > 35 ? 25 : ($length > 25 ? 25 : 100);

                                                                    $position_lines = wordwrap(
                                                                        $under['position'],
                                                                        $max_length,
                                                                        "\n",
                                                                    );
                                                                @endphp
                                                                {!! nl2br(e($position_lines)) !!}
                                                                @if ($under['job_classification'])
                                                                    <br />
                                                                    <span style="color: red;">
                                                                        ({!! $under['job_classification'] !!})
                                                                    </span>
                                                                @endif
                                                            </div>

                                                        </div>
                                                    </td>

                                                    @php $under_counter++; @endphp

                                                    @if ($under_counter % 3 == 0)
                                                    @endif
                                                @endforeach

                                                @if ($under_counter % 3 != 0)
                                                @endif
                                            </table>
                                        </td>
                                    @else
                                        @php $under_counter = 0; @endphp
                                        <td style="vertical-align: top;" colspan="{{ count($chunk) == 1 ? '2' : '1' }}">
                                            <table width="100%" height="100%">
                                                @php $under_counter = 0; @endphp
                                                @foreach ($visor['under'] as $under)
                                                    @if ($under_counter % 4 == 0)
                                                        <tr>
                                                    @endif

                                                    <td style="padding: 5px; text-align: center;">
                                                        <div style="margin-bottom: 5px;">
                                                            <img src="{{ $under['img_src'] ?? 'placeholder.png' }}"
                                                                alt="Team Member Image" height="40" width="40"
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
                                                                    $max_length = $length > 22 ? 22 : 100;

                                                                    $position_lines = wordwrap(
                                                                        $under['position'],
                                                                        $max_length,
                                                                        "\n",
                                                                    );
                                                                @endphp
                                                                {!! nl2br(e($position_lines)) !!} <span style="color: red;">
                                                                    ({!! $under['job_classification'] !!})
                                                                </span>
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
                        @endforeach
                    @endforeach
                </table>
            </div>
        </div>
    </page>
</body>

</html>
