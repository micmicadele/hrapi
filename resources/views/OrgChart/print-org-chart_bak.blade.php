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
            4 => 'Rank & File',
        ];

    @endphp


    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('OrgChart.component.header')

            <div style="text-align: center; width: 275mm; padding: 5px; ">
                @foreach ($rows as $row)
                    <table width="100%"
                        style="border-collapse: separate; border-spacing: 15px; margin-top:20px; margin-bottom: 20px;">
                        <!-- Rank Title -->
                        <tr>
                            <th colspan="{{ count($row->row) }}" style="text-align: center; padding: 10px;">
                                <b style="font-size: 1.5em; font-family: 'Courier New', Courier, monospace;">
                                    {{ $ranks[$row->level] }}
                                </b>
                            </th>
                        </tr>

                        <!-- Supervisors  -->
                        <tr>
                            @foreach ($row->row as $visor)
                                <td style="padding: 5px; text-align: center;">

                                    <div>
                                        <img src="{{ $visor['img_visor'] ?? 'placeholder.png' }}" alt="Supervisor Image"
                                            height="25" width="25"
                                            style="border-radius: 50%; object-fit: cover; margin-bottom: 10px;" />
                                    </div>

                                </td>
                            @endforeach
                        </tr>

                        <!-- Team Members  -->
                        <tr>
                            @foreach ($row->row as $visor)
                                <td style="padding: 5px; text-align: center;">
                                    @foreach ($visor['under'] as $under)
                                        <div style="margin-bottom: 5px;">

                                            <img src="{{ $under['img_src'] ?? 'placeholder.png' }}"
                                                alt="Team Member Image" height="75" width="75"
                                                style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto;" />
                                            <div style="font-size: 0.9em; color: #4CAF50; font-weight: bold;">
                                                {{ $under['name'] }}
                                            </div>
                                            <div class="chip" style="font-size: 0.8em; color: white;">
                                                {{ $under['position'] }}
                                            </div>
                                        </div>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    </table>
                @endforeach
            </div>

        </div>

    </page>

</body>

</html>
