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
            font-size: 11px;
            color: #333;
        }

        .name1 {
            font-size: 10px;
            color: #333;
        }

        .name2 {
            font-size: 9px;
            color: #333;
        }

        .chip {
            padding: 0 12px;
            font-size: 11px;
            line-height: 11px;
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
            font-size: 9px;
            line-height: 10px;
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
            line-height: 10px;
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
<<<<<<< HEAD
=======
            4.1 => 'Consultant',
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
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

        function imgStyle($cols, $row, $col)
        {
            return 'width: ' .
                (count(filteredColumns($cols, $row, $col)) > 4 ? '35px' : '60px') .
                '; height: ' .
                (count(filteredColumns($cols, $row, $col)) > 4 ? '35px' : '60px') .
                '; border-radius: 50%; ';
        }

        function visorImg($cols, $row, $col)
        {
            return 'width: ' .
                (count(filteredColumns($cols, $row, $col)) > 4 ? '36px' : '61px') .
                '; border-radius: 50%; height: ' .
                (count(filteredColumns($cols, $row, $col)) > 4 ? '36px' : '61px') .
                ';';
        }

        function formatPosition($position, $maxLength = 15)
        {
            if (!$position) {
                return '';
            }

            $position = strtoupper($position);

            return nl2br(e(wordwrap($position, $maxLength, "\n")));
        }

        $counter = 1;
    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">

            <!-- header -->
            @include('OrgChart.component.header')

            @foreach ($head->rows as $row_index => $row)
                <div style="text-align: center; width: 100%; padding: 5px; margin-top: 200px;">

                    @if ($row_index > 0)
                        <div style="page-break-before: always;"></div>
                    @endif

                    <h6>{{ $ranks[$row['row']] }}</h6>

                    <div class="row justify-center">

                        @foreach ($uniqueCols as $col)
                            <table style="width:100%; text-align: center;">
                                @php
                                    $jc_counter = 0;
                                    $jc_count = count(filteredColumns($head->cols, $row['row'], $col['col']));
                                @endphp
                                <tr>
                                    @if ($jc_count > 0)
                                        <td style="vertical-align: top; text-align: center;">
                                            <table style="width:100%; text-align: center;">
                                                <tr>
                                                    <td style="text-align: center;" colspan="{{ $jc_count }}">
                                                        <hr
                                                            style="width: 100px; border-top: 2px solid #000; margin: 8px auto;" />
                                                        <img style="border: 1px solid black; {{ visorImg($head->cols, $row['row'], $col['col']) }}"
                                                            src="{{ $col['img_visor'] ?? 'placeholder.png' }}"
                                                            alt="supervisor" />
                                                        <hr
                                                            style="width: 100px; border-top: 0.5px solid #000; margin: 8px auto;" />
                                                    </td>
                                                </tr>
                                                <tr style="vertical-align: middle; text-align: center;" align="center">
                                                    @if ($jc_count == 1)
                                                        <td style="text-align: center;">
                                                            @include(
                                                                'OrgChart.component.vertical-emp-one-jc',
                                                                [
                                                                    'head' => $head,
                                                                    'row' => $row,
                                                                    'col' => $col,
                                                                ]
                                                            )

                                                        </td>
                                                    @elseif($jc_count < 6)
                                                        @foreach (filteredColumns($head->cols, $row['row'], $col['col']) as $jobClass => $employees)
                                                            <td style="text-align: center; vertical-align: top;">
                                                                @if ($jc_counter < $jc_count && $jc_counter != 0)
                                                                    @for ($i = 0; $i < $jc_counter; $i++)
                                                                        <br /><br />
                                                                    @endfor
                                                                @endif

                                                                {{-- dapat mag next page if greater than 5 employees --}}
                                                                @if (count($employees) < 7)
                                                                    <span style="text-align: center; margin-top: 8px;"
                                                                        class="chip">
                                                                        {{ $jobClass }}
                                                                    </span>

                                                                    @include('OrgChart.component.max-ten', [
                                                                        'employees' => $employees,
                                                                        'head' => $head,
                                                                        'row' => $row,
                                                                        'col' => $col,
                                                                    ])
                                                                @else
                                                                    @include(
                                                                        'OrgChart.component.max-more',
                                                                        [
                                                                            'employees' => $employees,
                                                                            'head' => $head,
                                                                            'row' => $row,
                                                                            'col' => $col,
                                                                            'jc_count' => $jc_count,
                                                                        ]
                                                                    )
                                                                @endif

                                                                @php $jc_counter++; @endphp

                                                            </td>
                                                        @endforeach
                                                    @else
                                                        @foreach (filteredColumns($head->cols, $row['row'], $col['col']) as $jobClass => $employees)
                                                            <td style="text-align: center; vertical-align: top;">
                                                                @if ($jc_counter < $jc_count && $jc_counter != 0)
                                                                    @for ($i = 0; $i < $jc_counter; $i++)
                                                                        <br /><br />
                                                                    @endfor
                                                                @endif

                                                                {{-- dapat mag next page if greater than 5 employees --}}
                                                                @if (count($employees) < 5)
                                                                    <span style="text-align: center; margin-top: 8px;"
                                                                        class="chip">
                                                                        {{ $jobClass }}
                                                                    </span>

                                                                    @include('OrgChart.component.max-ten', [
                                                                        'employees' => $employees,
                                                                        'head' => $head,
                                                                        'row' => $row,
                                                                        'col' => $col,
                                                                    ])
                                                                @else
                                                                    @include(
                                                                        'OrgChart.component.max-more',
                                                                        [
                                                                            'employees' => $employees,
                                                                            'head' => $head,
                                                                            'row' => $row,
                                                                            'col' => $col,
                                                                            'jc_count' => $jc_count,
                                                                        ]
                                                                    )
                                                                @endif

                                                                @php $jc_counter++; @endphp

                                                            </td>
                                                        @endforeach
                                                    @endif
                                                </tr>
                                            </table>
                                        </td>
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
