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
        $ranks = [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank & File',
        ];

        function filteredColumns($cols, $row, $col)
        {
            $colData = collect($cols)->filter(function ($colItem) use ($row, $col) {
                return $colItem['row'] == $row && $colItem['col'] == $col;
            });

            $groupedByJobClass = $colData->groupBy(function ($emp) {
                return $emp['job_classification'] ?? 'Others';
            });

            return $groupedByJobClass;
        }

        $uniqueCols = collect($head->cols)
            ->unique('col')
            ->map(function ($col) {
                return [
                    'col' => $col['col'],
                    'img_visor' => $col['img_visor'],
                ];
            })
            ->values()
            ->toArray();

        $counter = 1;
    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">

            <!-- header -->
            @include('OrgChart.component.header')

            @foreach ($head->rows as $row_index => $row)
                <div style="text-align: center; width: 275mm; padding: 5px; margin-top: 200px;">

                    @if ($row_index > 0)
                        <div style="page-break-before: always;"></div>
                    @endif

                    <p>{{ $ranks[$row['row']] }}</p>

                    <div class="row justify-center">

                        @foreach ($uniqueCols as $col)
                            <table style="border: 1px solid red">
                                <tr style="text-center">

                                    @if (count(filteredColumns($head->cols, $row['row'], $col['col'])) > 0)
                                        <h1 style="margin-left:24px">
                                            {{ count(filteredColumns($head->cols, $row['row'], $col['col'])) }}
                                        </h1>

                                        <img style="width: {{ count(filteredColumns($head->cols, $row['row'], $col['col'])) > 4 ? '50px' : '84px' }};"
                                            src="{{ $col['img_visor'] }}" alt="supervisor" />

                                        @foreach (filteredColumns($head->cols, $row['row'], $col['col']) as $jobClass => $employees)
                                            <td>
                                                <p>{{ $jobClass }}</p>

                                                @foreach ($employees as $employee)
                                                    @if (count($employees) > 4)
                                                        <div class="chip2">
                                                            {{ $employee['Name'] }}
                                                        </div>
                                                    @elseif (count($employees) > 2)
                                                        <div class="chip1">
                                                            {{ $employee['Name'] }}
                                                        </div>
                                                    @else
                                                        <div class="chip">
                                                            {{ $employee['Name'] }}
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </td>
                                        @endforeach
                                    @endif
                                </tr>
                            </table>
                        @endforeach

                    </div>
                </div>
            @endforeach
        </div>
    </page>
</body>

</html>
