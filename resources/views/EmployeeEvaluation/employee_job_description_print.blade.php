<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>{{ $head->Positn }}</title>

    <style>
        @page {
            margin: 8mm 11mm 14mm;
        }

        body {
            margin: 0;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.35;
        }

        * {
            font-family: Arial, Helvetica, sans-serif;
        }

        footer {
            position: fixed;
            right: 0;
            bottom: -15mm;
            left: 0;
            height: 10mm;
            color: #000;
            font-size: 8px;
        }

        .page-number:before {
            content: "Page " counter(page);
        }

        .document-header {
            margin-bottom: 10px;
        }

        .brand-row {
            min-height: 66px;
            margin-bottom: 4px;
            text-align: center;
        }

        .company-logo {
            display: block;
            max-height: 64px;
            width: auto;
            margin: 0 auto;
        }

        .document-title {
            margin: 0 0 10px;
            border-bottom: 1px solid #d9d9d9;
            padding-bottom: 8px;
            color: #000;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: .1px;
            text-align: left;
        }

        .info-card,
        .info-table,
        .duties-table,
        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table {
            table-layout: fixed;
        }

        .info-card {
            border: 1px solid #d9d9d9;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 6px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .08);
        }

        .info-card-cell {
            padding: 8px 10px;
        }

        .info-table td {
            width: 50%;
            display: table-cell;
            padding: 5px 12px 7px 0;
            vertical-align: top;
        }

        .info-table .right-cell {
            padding-right: 0;
            padding-left: 14px;
        }

        .info-table .empty-cell {
            padding-right: 0;
            padding-left: 14px;
        }

        .meta-label {
            margin-bottom: 2px;
            color: #000;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .meta-value {
            color: #000;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.3;
        }

        .position-value {
            white-space: normal;
            word-break: normal;
        }

        .section-title {
            margin: 14px 0 8px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 6px 0;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .9px;
            text-align: center;
            text-transform: uppercase;
        }

        .duties-table td {
            padding: 4px 0;
            vertical-align: top;
        }

        .duty-number {
            width: 7%;
            color: #000;
            font-weight: 700;
        }

        .duty-description {
            width: 93%;
            color: #000;
            font-weight: 700;
        }

        .sub-number {
            width: 7%;
            color: #000;
            font-size: 11px;
            text-align: right;
        }

        .sub-description {
            width: 93%;
            color: #000;
            font-size: 11px;
            padding-left: 6px;
        }

        .empty-row {
            padding: 18px 0;
            color: #000;
            font-style: italic;
            text-align: center;
        }

        .footer-table {
            border-top: 1px solid #d1d5db;
        }

        .footer-table td {
            padding-top: 4px;
            vertical-align: top;
        }

        .footer-left {
            width: 88%;
            text-align: left;
        }

        .footer-right {
            width: 12%;
            text-align: right;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>
    @php
        $row_count = 0;
        $generatedAt = now()->format('j-F Y h:i a');
        $company = trim($employee['company'] ?? '');
        $logo = 'eg_logo.png';

        if ($company == 'VENTURES') {
            $logo = 'batven.png';
        } elseif ($company == 'CREMATORY') {
            $logo = 'ecc_logo.png';
        } elseif ($company == 'MORTUARY') {
            $logo = 'chapels.png';
        } elseif ($company == 'KIA') {
            $logo = 'primelegacy.png';
        } elseif ($company == 'GARDEN PAWS') {
            $logo = 'pawcrem.png';
        }

        $logoPath = public_path($logo);
    @endphp

    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <header class="document-header">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo" style="height: 64px;">
            </div>

            <table class="q-card info-card">
                <tr>
                    <td class="info-card-cell">
                        <div class="document-title">{{ ($employee['name'] ?? null) ?: 'Not Defined' }}</div>

                        <table class="info-table">
                            <tr>
                                <td>
                                    <div class="meta-label">Department</div>
                                    <div class="meta-value">{{ ($employee['department'] ?? null) ?: 'Not Defined' }}</div>
                                </td>
                                <td class="right-cell">
                                    <div class="meta-label">Branch</div>
                                    <div class="meta-value">{{ ($employee['branch'] ?? null) ?: 'Not Defined' }}</div>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="meta-label">Position</div>
                                    <div class="meta-value position-value">{{ $head->Positn }}</div>
                                </td>
                                <td class="right-cell">
                                    <div class="meta-label">Job Class</div>
                                    <div class="meta-value">{{ $head->job_classification ?: 'Not Defined' }}</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </header>

        <div class="job-description-section">
            <div class="section-title">Duties and Responsibility</div>

            <table class="duties-table">
                @php
                    $curr_row = 1;
                @endphp

                @if (count($jd) == 0)
                    <tr>
                        <td class="empty-row" colspan="2">No Job Description Found</td>
                    </tr>
                @endif

                @foreach ($jd as $detail)
                    <tr>
                        <td class="duty-number">{{ $curr_row }}.</td>
                        <td class="duty-description">{{ $detail->desc }}</td>
                    </tr>

                    @php
                        $sub_row = 'A';
                    @endphp

                    @foreach ($detail->subDescription as $sub)
                        <tr>
                            <td class="sub-number">{{ $sub_row }}.</td>
                            <td class="sub-description">{{ $sub->desc }}</td>
                        </tr>

                        @php
                            $sub_row++;
                            strlen($sub->desc) > 142 ? ($row_count += 2) : $row_count++;
                        @endphp

                        @if ($row_count >= 33)
                            @include('EmployeeEvaluation.components.jd-break')
                            @php
                                $row_count = 0;
                            @endphp
                        @endif
                    @endforeach

                    @php
                        $curr_row++;
                        strlen($detail->desc) > 142 ? ($row_count += 2) : $row_count++;
                    @endphp

                    @if ($row_count >= 33)
                        @include('EmployeeEvaluation.components.jd-break')
                        @php
                            $row_count = 0;
                        @endphp
                    @endif
                @endforeach
            </table>
        </div>

        <footer>
            <table class="footer-table">
                <tr>
                    <td class="footer-left">
                        Run date: {{ $generatedAt }} | PeopleHub | Job Description for {{ $head->Positn }}
                    </td>
                    <td class="footer-right">
                        <strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
