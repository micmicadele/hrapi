<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF VIOLATIONS</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        @page {
            margin: 15px 15px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #222;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            border: 1px solid #7e7e7e;
        }

        th,
        td {
            border: 1px solid #7e7e7e;
            padding: 6px 10px;
            vertical-align: middle;
        }

        thead th {
            text-align: center;
            font-weight: 700;
        }

        .title-cell {
            text-align: left !important;
            padding: 10px !important;
            line-height: 1.4;
        }

        .title-main {
            font-size: 14px;
            font-weight: 700;
        }

        .title-sub {
            font-size: 14px;
            font-weight: 700;
        }

        .title-meta {
            font-size: 10px;
            margin-top: 10px;
        }

        .info-label {
            font-weight: 700;
            white-space: nowrap;
        }

        .info-value {
            font-weight: 700;
        }

        td {
            word-wrap: break-word;
            word-break: break-word;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 80px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>


</head>
@php
    $logo = 'eg_logo.png';

    if (trim($head->branch_details?->Company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($head->branch_details?->Company) == 'CREMATORY') {
        $logo = 'ecc_logo.png';
    } elseif (trim($head->branch_details?->Company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($head->branch_details?->Company) == 'KIA') {
        $logo = 'primelegacy.png';
    } elseif (trim($head->branch_details?->Company) == 'GARDEN PAWS') {
        $logo = 'pawcrem.png';
    } else {
        $logo = 'eg_logo.png';
    }
@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <table>

            <thead>
                <tr>
                    <th colspan="5" class="title-cell">
                        <img src={{ $logo }} height=70 />
                        <div class="title-sub">DISCIPLINARY ACTION REPORT</div>
                        <div class="title-meta">
                            <b> Run date: <?php echo date('j-F Y h:i a'); ?> | PeopleHub</b>
                        </div>
                    </th>
                </tr>

                <tr>
                    <td colspan="2">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td width="20%" class="info-label" style="border:none; padding:4px 6px;">NAME</td>
                                <td width="2%" style="border:none; width:10px; padding:4px 6px;">:</td>
                                <td width="78%" class="info-value" style="border:none; padding:4px 6px;">
                                    {{ $head->Wname }}
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td colspan="3">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td width="20%" class="info-label" style="border:none; padding:4px 6px;">DIVISION
                                </td>
                                <td width="2%" style="border:none; width:10px; padding:4px 6px;">:</td>
                                <td width="78%" class="info-value" style="border:none; padding:4px 6px;">
                                    {{ $head->Division }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td colspan="2">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td width="20%" class="info-label" style="border:none; padding:4px 6px;">POSITION
                                </td>
                                <td width="2%" style="border:none; width:10px; padding:4px 6px;">:</td>
                                <td width="78%" class="info-value" style="border:none; padding:4px 6px;">
                                    {{ $head->Positn }}
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td colspan="3">
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td width="20%" class="info-label" style="border:none; padding:4px 6px;">DEPARTMENT
                                </td>
                                <td width="2%" style="border:none; width:10px; padding:4px 6px;">:</td>
                                <td width="78%" class="info-value" style="border:none; padding:4px 6px;">
                                    {{ $head->Department }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <th style="width:15%;">Offense Date</th>
                    <th style="width:25%;">Violation</th>
                    <th style="width:30%;">Description</th>
                    <th style="width:20%;">Penalty</th>
                    <th style="width:20%;">Suspension Dates</th>
                </tr>
            </thead>

            <tbody>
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

                    <td style="text-align: center;">
                        {{ date('F d, Y', strtotime($fixedDateString)) }}
                    </td>

                    <td style="text-align: center;">
                        {{ $item->violationtype }}
                    </td>

                    @if (strlen($item->description) > 500)
                        <td style="text-align:center;">
                            ** SEE DESCRIPTION BELOW **
                        </td>
                        <td style="text-align: center;">
                            {{ $item->penalty }}
                        </td>
                        <td style="text-align: center;">
                            @if (empty($item->susdates))
                                -
                            @else
                                @php
                                    $suspension = array_filter(array_map('trim', explode(',', $item->susdates)));
                                @endphp

                                <div style="text-align: justify;">
                                    @foreach ($suspension as $index => $sus)
                                        {{ $sus }}

                                        @if (($index + 1) % 2 == 1 && isset($suspension[$index + 1]))
                                            |
                                        @elseif (($index + 1) % 2 == 0)
                                            <br>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        </tr>

                        <tr>
                            <td colspan="5">
                                {!! $item->description !!}
                            </td>
                        </tr>
                    @else
                        <td>
                            {!! $item->description !!}
                        </td>
                        <td style="text-align: center;">
                            {{ $item->penalty }}
                        </td>
                        <td style="text-align: center;">
                            @if (empty($item->susdates))
                                -
                            @else
                                @php
                                    $suspension = array_filter(array_map('trim', explode(',', $item->susdates)));
                                @endphp

                                <div style="text-align: justify;">
                                    @foreach ($suspension as $index => $sus)
                                        {{ $sus }}

                                        @if (($index + 1) % 2 == 1 && isset($suspension[$index + 1]))
                                            |
                                        @elseif (($index + 1) % 2 == 0)
                                            <br>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        </tr>
                    @endif
                @endforeach
            </tbody>

        </table>

    </page>
    ```

</body>

</html>
