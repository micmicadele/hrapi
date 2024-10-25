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

    function getImage($EmpID)
    {
    $Server_Host = 'http://172.28.1.2/Photo/'; //172.28.1.2/Photo/img.ext

    return $Server_Host . trim($EmpID) . '.png';
    }

    $row_count = 0;

    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('OrgChart.component.header')
            <!-- body -->
            <div style='text-align:center; position:absolute; width:275mm; height:12mm; left:0mm; top:50mm; padding-bottom:5px;'>

                @foreach($rows as $row)
                @php
                $row_count++;
                $col_count = 0;
                @endphp
                <!-- row count break -->
                <b style="font-size: large; padding:5px;">{{$ranks[$row['row']]}}</b>
                <table width="100%">
                    <tr>
                        @foreach($cols as $col)
                        @if($col['row'] == $row['row'])

                        <td style="text-align:center;">

                            <img src={{ getImage($col['col'])}} height="25"
                                width="25" style="border-radius: 50%; padding:5px;" />
                            <br />
                            <img src={{ getImage($col['empid'])}} height="50"
                                width="50" style="border-radius: 50%; padding:5px;" />
                            <br />
                            <span class="chip" style="background-color: #03b6fc; color: white;">{{$col['Name']}}</span>

                        </td>

                        @php
                        $col_count++;
                        @endphp
                        @if($col_count == 4)
                        @php
                        $row_count++;
                        $col_count = 0;
                        @endphp

                    </tr>
                    <tr>

                        @endif

                        @endif
                        @endforeach
                    </tr>
                </table>
                @endforeach

            </div>
        </div>

    </page>

</body>

</html>
