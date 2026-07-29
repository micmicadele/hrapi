<html lang="en">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PRO RATE REPORT {{ $head->EmpID }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 10px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 110px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-top: 5mm;
        }

        .details-table th {
            border-bottom: 2px solid #000;
            text-align: left;
            padding: 4px 6px;
            background-color: #f8f8f8;
        }

        .details-section {
            vertical-align: top;
            padding: 6px;
        }

        .sub-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .sub-table td {
            padding: 2px 4px;
            border-bottom: 1px solid #e0e0e0;
        }

        .sub-table tr:last-child td {
            border-bottom: none;
        }

        .label {
            font-weight: bold;
            white-space: nowrap;
        }
    </style>
</head>


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='color:#222222; text-align:left; position:absolute; width:210mm; height:8mm; left:0mm; top:15mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b style="margin-left: 10mm;">PRO RATE DETAILED REPORT {{ $head->posted == 1 ? '(POSTED)' : '' }}</b>
            </div>
        </header>

        {{-- employee Details --}}

        <div style='position:absolute; width:200mm; height:5mm; left:5mm; top:10mm;'>
            <table style='font-size:11px;' width="100%">
                <tr>
                    <td><b>Employee Name :</b> {{ $head->Wname }}</td>
                    <td><b>Employee ID :</b> {{ $head->EmpID }}</td>
                </tr>
                <tr>
                    <td><b>Division :</b> {{ $head->Division }}</td>
                    <td><b>Paying Company :</b> {{ $head->PayCo }}</td>
                </tr>

                {{-- prorate details --}}
                <tr>
                    <td><b>Old Salary :</b> {{ number_format($head->OldSalary, 2) }}</td>
                    <td><b>New Salary :</b> {{ number_format($head->NewSalary, 2) }}</td>
                </tr>

                <tr>
                    <td><b>Effective Date :</b>
                        {{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->EffectiveDate))) }}</td>
                    <td><b>Cutoff Date :</b>
                        {{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->CutoffDate))) }}</td>
                </tr>
            </table>


            {{-- loop all and show details --}}

            <table class="details-table">
                <tr>
                    <th>BASIC DETAILS</th>
                    <th>OVERTIME DETAILS</th>
                    <th>OTHER ADJUSTMENTS</th>
                </tr>
                <tr>
                    <!-- BASIC DETAILS -->
                    <td class="details-section">
                        @if ($head->PayFreq == 'Monthly')
                            <div><span class="label">Total Months Covered:</span> {{ count($head->salaryDetails) }}
                            </div>
                        @else
                            <table class="sub-table">
                                @php $prevPeriod = null; @endphp
                                @foreach ($head->salaryDetails as $salaryDetail)
                                    @php $period = $salaryDetail->paymonth . ' - ' . $salaryDetail->payyear; @endphp
                                    <tr>
                                        <td class="period-cell">
                                            @if ($period !== $prevPeriod)
                                                {{ $period }}
                                                @php $prevPeriod = $period; @endphp
                                            @endif
                                        </td>
                                        <td><span class="label">Days Worked:</span> {{ $salaryDetail->particulars }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    </td>

                    <!-- OVERTIME DETAILS -->
                    <td class="details-section">
                        @if (count($head->overtimeDetails))
                            <table class="sub-table">
                                @php $prevPeriod = null; @endphp
                                @foreach ($head->overtimeDetails as $ot)
                                    @php $period = $ot->paymonth . ' - ' . $ot->payyear; @endphp
                                    <tr>
                                        <td class="period-cell">
                                            @if ($period !== $prevPeriod)
                                                {{ $period }}
                                                @php $prevPeriod = $period; @endphp
                                            @endif
                                        </td>
                                        <td><span class="label">Minutes:</span>
                                            {{ number_format($ot->less8 + $ot->greater8) }}</td>
                                        <td><span class="label">Type:</span> {{ $ot->OvDesc }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @else
                            <div>No overtime records.</div>
                        @endif
                    </td>

                    <!-- OTHER ADJUSTMENTS -->
                    <td class="details-section">
                        @if (count($head->otherDetails))
                            <table class="sub-table">
                                @php $prevPeriod = null; @endphp
                                @foreach ($head->otherDetails as $other)
                                    @php $period = $other->paymonth . ' - ' . $other->payyear; @endphp
                                    <tr>
                                        <td class="period-cell">
                                            @if ($period !== $prevPeriod)
                                                {{ $period }}
                                                @php $prevPeriod = $period; @endphp
                                            @endif
                                        </td>
                                        <td><span class="label">LT:</span> {{ number_format($other->lates) }}</td>
                                        <td><span class="label">ND:</span> {{ number_format($other->nightdiff) }}
                                        </td>
                                        <td><span class="label">UT:</span> {{ number_format($other->undertime) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @else
                            <div>No adjustments recorded.</div>
                        @endif
                    </td>
                </tr>
            </table>

            {{-- Computed old vs new salary
            @php
                $newAmt = 0;
                $oldAmt = 0;

            @endphp
            @foreach ($computed as $key => $comp)
                @php
                    if ($key == 'ut') {
                        $newAmt -= $comp['newAmount'];
                        $oldAmt -= $comp['oldAmount'];
                    } else {
                        $newAmt += $comp['newAmount'];
                        $oldAmt += $comp['oldAmount'];
                    }
                @endphp
                <div style="margin-top: 5mm;">
                    <b>Computed {{ $key }}
                        :</b>
                    <br>
                    Old Computation: {{ number_format($comp['oldAmount'], 2) }} |
                    New Computation: {{ number_format($comp['newAmount'], 2) }} |
                    Difference:
                    {{ number_format($comp['newAmount'] - $comp['oldAmount'], 2) }}
                </div>
            @endforeach

            <div style="margin-top: 5mm;">
                <b>Total Pro Rate Adjustment :</b>

                @php
                    //add all adjustments but minus ut key
                    $totalAdjustment = $newAmt - $oldAmt;
                @endphp

                {{ number_format($totalAdjustment, 2) }}
            </div> --}}
        </div>


        <footer
            style="position: fixed;
            border-top: solid 1px;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 10px;">
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr>
                    <td style='text-align: left; width: 80%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> | Pro Rate Report</b></td>
                    <td class="page-number" style='text-align: right; width: 20%; font-size:9px;'></td>
                </tr>

            </table>
        </footer>
    </page>

</body>

</html>
