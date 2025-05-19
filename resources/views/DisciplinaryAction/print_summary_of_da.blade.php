<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF VIOLATIONS</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 25px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 25px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        th {
            border: 1px solid black;

            text-align: center;
        }
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <div style="position:absolute; width:265mm; height:7mm; left:0mm; top:5mm;">
            <table width="100%" style="font-size:14px; text-align:center;">
                <tr>
                    <td colspan="2">
                        <div style="font-weight: bold; text-transform: uppercase; text-align:left; font-size:19px;">
                            DISCIPLINARY ACTION
                            REPORT</div>
                    </td>
                </tr>

                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td>
                                    NAME
                                </td>
                                <td>
                                    :
                                </td>
                                <td>
                                    {{ $head->Wname }}
                                </td>
                            </tr>
                        </table>
                    </td>


                    <td width="50%">
                        <table>
                            <tr>
                                <td>
                                    PERIOD COVERED
                                </td>
                                <td>
                                    :
                                </td>
                                <td>
                                    {{ $head->Wname }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td width="50%">
                        <table>
                            <tr>
                                <td>
                                    POSITION
                                </td>
                                <td>
                                    :
                                </td>
                                <td>
                                    {{ $head->Positn }}
                                </td>
                            </tr>
                        </table>
                    </td>


                    <td width="50%">
                        <table>
                            <tr>
                                <td>
                                    Div/Dept
                                </td>
                                <td>
                                    :
                                </td>
                                <td>
                                    {{ $head->Division }} \ {{ $head->Department }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                {{-- end data --}}

            </table>

            <table width="100%" style="font-size: 14px!important;">
                <tr>
                    <th width="10%">
                        Offense Date
                    </th>
                    <th width="20%">
                        Violation
                    </th>
                    <th width="40%">
                        Description
                    </th>
                    <th width="10%">
                        Penalty
                    </th>
                    <th width="20%">
                        Suspension Dates
                    </th>
                </tr>

                @php
                    $row_count = 1;
                @endphp
                @foreach ($data as $item)
                    @php
                        $row_count += 1;
                        $fixedDateString = str_replace([':AM', ':PM'], ['AM', 'PM'], $item->offense_date);

                    @endphp

                    @if ($row_count % 2)
                        <tr style="background-color:lightgray!important;">
                        @else
                        <tr>
                    @endif

                    <td width="10%" style="text-align: center;">
                        {{ date('F d, Y', strtotime($fixedDateString)) }}
                    </td>
                    <td width="20%" style="text-align: center;">
                        {{ $item->violationtype }}
                    </td>

                    @if (strlen($item->description) > 500)
                        @php
                            $desc = intval(round(strlen($item->description) / 160, 1));
                            $penalty = intval(round(strlen($item->penalty) / 10, 1));
                            $violation = intval(round(strlen($item->violationtype) / 15, 1));
                            $susdate = intval(round(strlen($item->susdates) / 25, 1));

                            $to_add = max($desc, $penalty, $violation, $susdate);
                            $row_count += $to_add;
                        @endphp
                        <td width="40%" style="text-align:center;">
                            ** SEE DESCRIPTION BELOW ** {{ $row_count }}
                        </td>
                        <td width="10%" style="text-align: center;">
                            {{ $item->penalty }}
                        </td>
                        <td width="20%" style="text-align: center;">
                            {{ $item->susdates == '' ? '-' : $item->susdates }}
                        </td>
                        </tr>
                        <tr>
                            <td width="100%" colspan="5"> {{ $item->description }}</td>
                        </tr>
                    @else
                        @php
                            $desc = intval(round(strlen($item->description) / 55, 1));
                            $penalty = intval(round(strlen($item->penalty) / 10, 1));
                            $violation = intval(round(strlen($item->violationtype) / 15, 1));
                            $susdate = intval(round(strlen($item->susdates) / 25, 1));

                            $to_add = max($desc, $penalty, $violation, $susdate);
                            $row_count += $to_add;
                        @endphp
                        <td width="40%">
                            {{ $item->description }} {{ $row_count }}
                        </td>
                        <td width="10%" style="text-align: center;">
                            {{ $item->penalty }}
                        </td>
                        <td width="20%" style="text-align: center;">
                            {{ $item->susdates == '' ? '-' : $item->susdates }}
                        </td>
                        </tr>
                    @endif

                    @if ($row_count >= 130)
                        <tr>
                            <td colspan="5">
                                <div style="page-break-after: always;"> </div>
                            </td>
                        </tr>
                        <tr>
                            <th width="10%">
                                Offense Date {{ $row_count }}
                            </th>
                            <th width="20%">
                                Violation
                            </th>
                            <th width="40%">
                                Description
                            </th>
                            <th width="10%">
                                Penalty
                            </th>
                            <th width="20%">
                                Suspension Dates
                            </th>
                        </tr>
                        @php
                            $row_count = 1;
                        @endphp
                    @endif
                @endforeach
            </table>

        </div>

    </page>
</body>

</html>
