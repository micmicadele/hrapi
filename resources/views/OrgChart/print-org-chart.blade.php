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

    $row_count = 1;

    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('OrgChart.component.header')
            <!-- body -->
            <div style='position:absolute; width:275mm; height:12mm; left:0mm; top:50mm; padding:5px;'>

                @foreach($rows as $row)
                @php
                $row_count++;
                $col_count = 0;
                @endphp
                <!-- row count break -->
                <b style="font-size: large; padding:5px; font-family:'Courier New', Courier, monospace;">{{$ranks[$row['row']]}}</b>
                <table width="100%">

                    <tr>
                        @foreach($cols as $col)
                        @if($col['row'] == $row['row'])

                        <td style="padding: 10px; text-align: center;">
                            <!-- Centered container for image, name, and position -->
                            <div style="display: flex; align-items: center; justify-content: center; gap: 15px;">
                                <!-- Profile Image on the left -->
                                <img src="{{ $col['img_src'] }}" alt="Profile Image" height="80" width="80" style="border-radius: 50%;" />

                                <!-- Text container on the right of the image -->
                                <div style="text-align: left; line-height: 1.2;">
                                    <span style="color: #4CAF50; font-weight: bold; font-size: 1.1em;">{{$col['Name']}}</span>
                                    <div class="chip" style="background-color: #2196F3; color: white; font-weight: bold; display: inline-block; margin-top: 5px; padding: 5px 15px; border-radius: 12px;">
                                        {{$col['Position']}}
                                    </div>
                                </div>
                            </div>
                        </td>


                        @php
                        $col_count++;

                        @endphp
                        @if($col_count == 4)
                        @php
                        $row_count++;
                        $col_count = 0;
                        @endphp

                        @if($row_count >= 3)
                        @php
                        $row_count = 0;
                        @endphp
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always;"></div>

            @include('OrgChart.component.header')
            <div style='position:absolute; width:275mm; height:12mm; left:0mm; top:50mm; padding:5px;'>
                <b style="font-size: large; padding:5px; font-family:'Courier New', Courier, monospace;">{{$ranks[$row['row']]}}</b>
                <table width="100%">
                    <tr>
                        @endif
                    </tr>
                    <tr>

                        @endif

                        @endif
                        @endforeach
                    </tr>
                </table>
                @if($row_count >= 3)
                @php
                $row_count = 0;
                @endphp
            </div>

            <div style="page-break-after: always;"></div>

            @include('OrgChart.component.header')
            <div style='position:absolute; width:275mm; height:12mm; left:0mm; top:50mm; padding:5px;'>

                @endif
                @endforeach

            </div>
        </div>

    </page>

</body>

</html>