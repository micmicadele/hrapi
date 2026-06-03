<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 10mm 10mm 14mm;
        }

        body {
            color: #0f172a;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.35;
        }

        footer {
            position: fixed;
            right: 0;
            bottom: -17mm;
            left: 0;
            height: 12mm;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .header {
            margin-bottom: 7px;
            text-align: center;
        }

        .logo {
            height: 64px;
            margin: 0 0 3px;
        }

        h1 {
            margin: 0 0 7px;
            color: #0f172a;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
        }

        thead {
            display: table-header-group;
        }

        .summary-meta {
            width: 100%;
            margin-bottom: 3px;
            border-collapse: collapse;
        }

        .summary-meta td {
            border: 0;
            padding: 0;
            color: #111827;
            font-size: 10.5px;
            font-weight: normal;
        }

        .summary-meta strong {
            color: #020617;
            font-weight: bold;
        }

        .summary-meta-left {
            text-align: left;
        }

        .summary-meta-right {
            text-align: right;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 4px 5px;
            vertical-align: top;
            word-wrap: break-word;
        }

        th {
            background: #eef2f7;
            color: #0f172a;
            font-size: 9.2px;
            font-weight: bold;
            text-align: center;
        }

        tbody tr:nth-child(even) td {
            background: #fbfdff;
        }

        tbody td {
            font-size: 9.6px;
        }

        .number {
            text-align: right;
        }

        .empty {
            padding: 16px;
            color: #64748b;
            text-align: center;
        }

        .grand-total td {
            background: #eaf2fb !important;
            color: #0f172a;
            font-weight: bold;
        }

        .page-footer {
            width: 100%;
            border-collapse: collapse;
            font-family: Arial, Helvetica, sans-serif;
        }

        .page-footer td {
            border: 0;
            border-top: solid 1px #A7A7A7;
            padding-top: 4px;
            color: #0f172a;
            font-size: 9px;
        }

        .footer-left {
            width: 92%;
            text-align: left;
        }

        .footer-right {
            width: 8%;
            text-align: right;
            white-space: nowrap;
        }

        .signatory-page {
            position: relative;
            height: 166mm;
            page-break-before: always;
            page-break-inside: avoid;
        }

        .signatory {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            page-break-inside: avoid;
        }

        .signatory table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .signatory th {
            border: 1px solid #1f2937;
            padding: 5px 4px;
            background: #7fb9dc;
            color: #020617;
            font-size: 9px;
            font-weight: bold;
            text-align: center;
        }

        .signatory td {
            height: 42px;
            border: 1px solid #1f2937;
            padding: 5px;
            background: #fff;
            font-size: 9.5px;
            text-align: center;
            vertical-align: bottom;
        }

        .signatory-name {
            font-weight: bold;
            text-transform: uppercase;
        }

        .signatory-position {
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <footer>
        <table class="page-footer">
            <tr>
                <td class="footer-left">
                    <b>Run date: {{ $runDate }} | PeopleHub | Performance Evaluation Results Summary | {{ $period }}</b>
                </td>
                <td class="footer-right"><strong class="page-number"></strong></td>
            </tr>
        </table>
    </footer>

    <div class="header">
        @if ($logoPath && file_exists($logoPath))
            <img src="{{ $logoPath }}" class="logo" />
        @endif
        <h1>Performance Evaluation Results Summary</h1>
    </div>

    <table>
        <thead>
            <tr>
                <th colspan="7" style="padding: 0 0 3px; border: 0; background: #fff;">
                    <table class="summary-meta">
                        <tr>
                            <td class="summary-meta-left"><strong>Branch:</strong> {{ $branch }}</td>
                            <td class="summary-meta-right"><strong>Period Covered:</strong> {{ $period }}</td>
                        </tr>
                    </table>
                </th>
            </tr>
            <tr>
                <th>Employee Name</th>
                <th>Position</th>
                <th>Years of Service in Current Position</th>
                <th>Total Rating</th>
                <th>Adjectival Rating</th>
                <th>Recommendations</th>
                <th>Comment of Rated Employee</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reportRows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['position'] }}</td>
                    <td>{{ $row['years_in_position'] }}</td>
                    <td class="number">{{ $row['total_rate'] }}</td>
                    <td style="{{ $row['rating']['style'] }}">{{ $row['rating']['adjectival'] }}</td>
                    <td>
                        <div><strong>First Evaluator:</strong> {{ $row['recommendation1'] }}</div>
                        <div><strong>Second Evaluator:</strong> {{ $row['recommendation'] }}</div>
                        <div><strong>Final Evaluator:</strong> {{ $row['mrecommendation'] }}</div>
                    </td>
                    <td>{{ $row['comments'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">No records found.</td>
                </tr>
            @endforelse

            <tr class="grand-total">
                <td colspan="3">Grand Total</td>
                <td class="number">{{ $grandTotal }}</td>
                <td style="{{ $grandRating['style'] }}">{{ $grandRating['adjectival'] }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <div class="signatory-page">
        <div class="signatory">
            <table>
                <tr>
                    <th>PREPARED BY:</th>
                    <th>NOTED BY</th>
                    <th>APPROVED BY</th>
                </tr>
                <tr>
                    <td>
                        <div class="signatory-name">{{ $preparedName }}</div>
                        <div class="signatory-position">{{ $preparedPosition }}</div>
                    </td>
                    <td>
                        <div class="signatory-name">EVAN ROJALES-MOJICA</div>
                        <div class="signatory-position">AVP - HRMD</div>
                    </td>
                    <td>
                        <div class="signatory-name">NUMERIANO B. RODRIN</div>
                        <div class="signatory-position">PRESIDENT & COO</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>

</html>
