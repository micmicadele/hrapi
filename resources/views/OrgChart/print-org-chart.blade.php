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
    </style>
</head>

<body>

    @php

    $ranks = (array) [
    1 => 'Executive',
    2 => 'Manager',
    3 => 'Supervisor',
    4 => 'Rank & File'
    ];

    $row_count = 0;

    @endphp


    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('OrgChart.component.header')
            <!-- body -->
            <div style="position: absolute; text-align: center; width: 275mm; left: 0mm; top: 50mm; padding: 5px;">
                @foreach($rows as $row)

                <!-- break page if count is 4 -->
                @if($row_count >= 4)
            </div>

            <div style="page-break-after: always;"></div>
            @include('OrgChart.component.header')
            <div style="position: absolute; text-align: center; width: 275mm; left: 0mm; top: 50mm; padding: 5px;">
                @php
                $row_count = 0;
                @endphp
                @endif
                <!-- end break page -->
                <!-- Rank Title -->
                <b style="display: block; font-size: 1.2em; padding: 5px; font-family: 'Courier New', Courier, monospace;">
                    {{$ranks[$row->level]}}
                </b>

                <!-- Table for Supervisors and their team members -->
                <table width="100%" style="border-collapse: separate; border-spacing: 15px; margin-bottom: 10px;">
                    <tr>
                        @foreach ($row->row as $visor)

                        <td style="padding: 10px; vertical-align: top; text-align: center;">

                            <!-- Supervisor's Profile Image -->
                            <div style="margin-bottom: 10px;">
                                <img src="{{ $visor['img_visor'] ? $visor['img_visor'] : 'placeholder.png' }}" alt="Supervisor Image" height="25" width="25" style="border-radius: 50%; object-fit: cover; margin-bottom: 5px;" />
                            </div>
                            <div style="font-size: 0.9em; color: #4CAF50; font-weight: bold;">{{$visor['name']}}</div>
                            <div style="font-size: 0.8em; color: #555;">{{$visor['position']}}</div>

                            <!-- Team Members (Grid layout) -->
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 20px; margin-top: 20px;">
                                @foreach ($visor['under'] as $under)

                                <div style="display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom:2px;">
                                    <!-- Team Member Image -->
                                    <img src="{{ $under['img_src'] ? $under['img_src'] : 'placeholder.png' }}" alt="Team Member Image" height="75" width="75" style="border-radius: 50%; object-fit: cover; margin-bottom: 10px;" />

                                    <!-- Team Member Name and Position -->
                                    <div style="font-size: 0.9em; color: #4CAF50; font-weight: bold;">
                                        {{$under['name']}}
                                    </div>
                                    <div class="chip" style="font-size: 0.8em; color: white;">
                                        {{$under['position']}}
                                    </div>
                                </div>
                                @php
                                $row_count++;
                                @endphp


                                @endforeach
                            </div>
                        </td>
                        @php
                        $row_count++;
                        @endphp
                        @endforeach
                    </tr>
                </table>
                @php
                $row_count++;
                @endphp

                @endforeach
            </div>


        </div>

    </page>

</body>

</html>