<!doctype html>


<html lang="en">
<meta charset="UTF-8">
<title>{{ strtoupper($header->division) }}`s Payslip for {{ $header->month }} | {{ $header->year }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        body {
            font-family: Arial, sans-serif;
        }

        header {
            position: fixed;
            top: -100px;
            left: 0px;
            right: 0px;
            height: 50px;
            background: #FFFFFF;
            padding-top: 40px;
        }

        .payslip-header {
            position: relative;
            color: #4682B4;
        }

        .payslip-header .title {
            position: absolute;
            width: 100mm;
            height: 7mm;
            left: 143mm;
            top: 0mm;
            font-size: 40px;
            text-align: left;
        }

        .payslip-header .company,
        .payslip-header .address,
        .payslip-header .city {
            position: absolute;
            width: 120mm;
            height: 7mm;
            left: 0mm;
            background: #FFFFFF;
            text-align: left;
        }

        .payslip-header .company {
            top: 0mm;
            font-size: 20px;
        }

        .payslip-header .address {
            top: 8mm;
            font-size: 10px;
        }

        .payslip-header .city {
            top: 12mm;
            font-size: 10px;
        }

        .payslip {
            position: relative;
            width: 150mm;
            padding-top: 2mm;
            background: #FFFFFF;
            color: #4682B4;

            /* to offset the header */
        }

        .employee-info .pay-period {
            width: 80mm;
            height: 5mm;
            font-weight: bold;
            font-size: 13px;
            color: black;
            text-align: left;
            padding-left: 2mm;
            margin-bottom: 5px;
        }

        .employee-info .info-title {
            width: 80mm;
            height: 5mm;
            font-weight: bold;
            background: #4682B4;
            font-size: 13px;
            color: #FFFFFF;
            text-align: left;
            padding-left: 2mm;

        }

        .employee-info .employee-name,
        .employee-info .job-title,
        .employee-info .department,
        .employee-info .location {
            width: 150mm;
            color: black;
            font-size: 12px;
            text-align: left;
        }

        .employee-info .employee-name {
            font-size: 15px;
        }

        #table-header {
            position: fixed;
            left: 130mm;
            top: 0mm;
            width: 60mm;
        }

        .pay-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        .pay-table th,
        .pay-table td {
            border: 2px;
            border-style: solid;
            border-color: #FFFFFF;
            padding: 1px;
            text-align: center;
        }

        .pay-table th {
            background-color: #4682B4;
            color: white;
        }

        .pay-table td {
            background-color: #F5F5DC;
        }

        #table-values {
            position: fixed;
            left: 0mm;
            top: 40mm;
            width: 200mm;
        }

        .values-table {
            width: 100%;
            border-collapse: collapse;

        }

        .values-table th {
            padding: 2mm;
            font-size: 14px;
            background-color: #D3D3D3;
            color: black;
            text-align: left;
            border-bottom: black 1px solid;
        }

        .values-table td {
            font-size: 9px;
            background-color: #FFFFFF;
            color: black;
            border-bottom: black 1px solid;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " attr(curr_page) " of " attr(total-page-count);
        }
    </style>
</head>

<body>
    @php
        $total_employees = count($payroll_data);
        $curr_row = 0;
    @endphp
    @foreach ($payroll_data as $values)
        @php
            $total_pages = 1;
            $curr_row++;
            $data = $values['data'];
            $pay_data = $values['pay_data'];

        @endphp
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <!-- Define header and footer blocks before your content -->
            <header class="header">
                <div class="payslip-header">
                    <div class="title">PAYSLIP</div>
                    <div class="company">ETERNAL GARDENS MEMORIAL PARK CORP.</div>
                    <div class="address">4th Flr. 2113 Dominga Building III, Chino Roces Avenue cor. Dela Rosa St.</div>
                    <div class="city">Pio Del Pilar, Makati City</div>
                </div>
            </header>

            <div class="payslip">
                <div class="employee-info">
                    <div class="pay-period">PAY PERIOD: {{ $data->pay_month }} - {{ $data->pay_year }}</div>
                    <div class="info-title">EMPLOYEE INFORMATION</div>
                    <div class="employee-name"><b>{{ strtoupper($data->name) }}</b></div>
                    <div class="job-title">{{ strtoupper($data->Position) }}</div>
                    <div class="department">DEPARTMENT: {{ strtoupper($data->Department) }}</div>
                    <div class="location">LOCATION: {{ $data->Division }}</div>
                </div>
            </div>

            <div id="table-header">
                <table width="100%" class="pay-table">

                    <tr>
                        <th>EARNINGS TO DATE</th>
                        <th>W/TAX TO DATE</th>
                    </tr>
                    <tr>
                        <td>{{ number_format($pay_data->gptd, 2) }}</td>
                        <td>{{ number_format($pay_data->wttd, 2) }}</td>
                    </tr>
                    <tr>
                        <th>VL Balance</th>
                        <th>SL Balance</th>
                    </tr>
                    <tr>
                        <td>{{ number_format($pay_data->vl_balance, 2) }}</td>
                        <td>{{ number_format($pay_data->sl_balance, 2) }}</td>
                    </tr>
                </table>
            </div>


            <div id="table-values">
                <table width="100%" style="margin-top: -5mm !important;">
                    <tr>
                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">EARNINGS</th>
                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Basic Pay:</b>
                                        @if ($data->PayFrequency == 'Semi-Monthly')
                                            &nbsp;
                                            <u><b>DW:</b>{{ $pay_data->dwtp }} * <b>Rate:</b>
                                                {{ number_format($pay_data->drate, 2) }}</u>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->bpay, 2) }}</b>

                                    </td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;" colspan="2"><b>Less:
                                        </b></td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left;  font-size: 12px !important; ">&nbsp;&nbsp; Late</td>
                                    <td style="text-align: right; font-size: 12px !important; ">
                                        {{ number_format($pay_data->late, 2) }} <b>/</b>
                                        {{ $pay_data->late_min }} min/s</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important; ">&nbsp;&nbsp; Undertime
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important; ">
                                        {{ number_format($pay_data->ut, 2) }} <b>/</b>
                                        {{ $pay_data->ut_min }} min/s</td>
                                </tr>

                                <tr>
                                    <td style="text-align: left; font-size: 12px !important; ">&nbsp;&nbsp; Absences
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important; ">
                                        {{ number_format($pay_data->absent, 2) }}</td>

                                </tr>

                                <tr>
                                    <td style="text-align: left; font-size: 12px !important; ">&nbsp;&nbsp; Suspension
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important; ">
                                        {{ number_format($pay_data->sus_amt, 2) }}
                                    </td>

                                </tr>

                                @php
                                    $total_basic_pay =
                                        $pay_data->bpay -
                                        ($pay_data->absent + $pay_data->ut + $pay_data->late + $pay_data->sus_amt);
                                @endphp
                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important; "><b>Total Basic Pay</b>
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important; ">
                                        <b>{{ number_format($total_basic_pay, 2) }}</b>
                                    </td>

                                </tr>


                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;" colspan="2"><b>Add:
                                        </b></td>

                                </tr>
                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; VL</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->vl + $pay_data->el, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; SL</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->sl, 2) }}</td>

                                </tr>
                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; PL/ML</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->pml, 2) }}</td>

                                </tr>
                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; BL</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->bl, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Allowance
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->allowance, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; ECOLA</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->ecola, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; ND</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->nd, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; OT</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->ot, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Adjustment
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->adjustment, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- credited earnings -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Gross Earnings</b></td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($pay_data->gross, 2) }}</b>
                                    </td>

                                </tr>
                            </table>
                        </td>

                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table">
                                <tr>
                                    <th colspan="2">DEDUCTIONS</th>
                                </tr>
                                <tr>

                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;" colspan="2">
                                        <b>Contributions</b>
                                    </td>


                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Withholding
                                        Tax</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->wtax, 2) }}</td>

                                </tr>


                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; SSS</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->sssprem, 2) }}</td>

                                </tr>
                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; SSS WISP</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->ssscontri, 2) }}</td>

                                </tr>
                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Philhealth
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->phealth, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Pag-ibig</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->pagcon, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Contribution
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->ktfequity + $pay_data->ktf_investor, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Calamity</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->cfund, 2) }}</td>

                                </tr>
                                @php
                                    $total_contri =
                                        $pay_data->cfund +
                                        $pay_data->ktfequity +
                                        $pay_data->pagcon +
                                        $pay_data->phealth +
                                        $pay_data->ssscontri +
                                        $pay_data->sssprem +
                                        $pay_data->wtax;
                                @endphp

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Sub total:</b></td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($total_contri, 2) }}</b>
                                    </td>

                                </tr>

                                <tr>

                                    <td colspan="2" style="text-align: left; font-size: 12px !important;">-</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;" colspan="2 ">
                                        <b>Loans:</b>
                                    </td>
                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; SSS</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->sss_loan, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Pag-ibig</td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->pag_ibig_loan, 2) }}
                                    </td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Other Loans
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->ktf_loan, 2) }}</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;">&nbsp;&nbsp; Advances
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        {{ number_format($pay_data->advances, 2) }}</td>

                                </tr>

                                @php
                                    $total_loans =
                                        $pay_data->advances +
                                        $pay_data->ktf_loan +
                                        $pay_data->pag_ibig_loan +
                                        $pay_data->sss_loan;
                                @endphp

                                <tr>

                                    <td colspan="2" style="text-align: left; font-size: 12px !important;">-</td>

                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Sub total:</b></td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($total_loans, 2) }}</b>
                                    </td>
                                </tr>

                                <tr>
                                    <!-- deductibles -->
                                    <td style="text-align: left; font-size: 12px !important;"><b>Total Deductions:</b>
                                    </td>
                                    <td style="text-align: right; font-size: 12px !important;">
                                        <b>{{ number_format($total_contri + $total_loans, 2) }}</b>
                                    </td>
                                </tr>
                                <tr>

                                    <td colspan="2" rowspan="2">&nbsp;</td>

                                </tr>

                            </table>
                        </td>
                    </tr>
                    <!-- summary -->
                    <tr>
                        <td>&nbsp;</td>
                    </tr>
                    <!-- prems and insurance -->
                    <tr>
                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table" style="margin-top: -10mm !important;">
                                <tr>
                                    <th colspan="4">LOANS AND ADVANCES LEDGER</th>
                                </tr>
                                <tr>
                                    <td style="text-align: center;"><b>PARTICULARS</b></td>
                                    <td style="text-align: center;"><b>TERM</b></td>
                                    <td style="text-align: right;"><b>DUE</b></td>
                                    <td style="text-align: right;"><b>BALANCE</b></td>
                                </tr>
                                @php
                                    $row_count = 0;
                                @endphp
                                @if (count($pay_data->loans) == 0 && count($pay_data->advances_list) == 0)
                                    <tr>
                                        <!-- Loans and advances -->
                                        <td style="text-align: center;" colspan="4">No Loans/Advances</td>
                                    </tr>
                                @endif
                                @foreach ($pay_data->loans as $loan)
                                    @php
                                        $row_count++;
                                    @endphp
                                    @php

                                        $loan_description = trim($loan->descript);

                                        if (substr($loan_description, 0, 3) == 'KTF') {
                                            $loan_description = 'Loan ID: ' . $loan->id;
                                        }

                                        $loans_total_balance = (float) $loan->bal - (float) $loan->due;
                                    @endphp
                                    @if ($loan->due > 0)
                                        <tr>
                                            <td style="text-align: left;">{{ $loan_description }}</td>
                                            <td style="text-align: center;" width=10mm>
                                                {{ $loan->no_of_deducted + 1 }}/{{ $loan->Terms }}</td>
                                            <td style="text-align: right;">{{ number_format($loan->due, 2) }}</td>
                                            <td style="text-align: right;">
                                                {{ number_format($loans_total_balance, 2) }}
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach

                                @foreach ($pay_data->advances_list as $adv)
                                    @php
                                        $row_count++;
                                    @endphp
                                    @php

                                        $advance_total_balance = (float) $adv->bal - (float) $adv->due;
                                    @endphp
                                    @if ($adv->due > 0)
                                        <tr>
                                            <td style="text-align: left;">{{ $adv->descript }} [{{ $adv->advId }}]
                                            </td>
                                            <td style="text-align: center;" width=10mm>{{ $adv->no_of_deducted }}</td>
                                            <td style="text-align: right;">{{ number_format($adv->due, 2) }}</td>
                                            <td style="text-align: right;">
                                                {{ number_format($advance_total_balance, 2) }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </table>
                        </td>

                        <td width='50%' style="vertical-align: top;">
                            <table class="values-table" style="margin-top: -10mm !important;">
                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">GROSS EARNINGS:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->gross, 2) }}</b></td>
                                </tr>

                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">LESS - TOTAL
                                            DEDUCTIONS:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->deduction, 2) }}</b>
                                    </td>
                                </tr>

                                <tr>

                                    <td style="text-align: left;"><b style="font-size: 13px;">NET PAY:</b></td>
                                    <td style="text-align: right;"><b
                                            style="font-size: 13px;">{{ number_format($pay_data->net, 2) }}</b></td>
                                </tr>
                            </table>
                        </td>
                    </tr>


                    <tr>
                        <td>&nbsp;</td>

                    </tr>
                    <!-- ot and adjustments -->

                </table>
                <table width="100%">

                    <tr>
                        <td width='100%' style="vertical-align: top;">
                            <table class="values-table" style="margin-top: -5mm !important;">
                                <tr>
                                    <th colspan="4">OT/ND/ADJUSTMENT DETAILS</th>
                                </tr>

                                <tr>
                                    <!-- ot and nd -->
                                    <td style="text-align: center; font-size:11px !important;"><b>DATE</b></td>
                                    <td style="text-align: left; font-size:11px !important;"><b>PARTICULARS</b></td>
                                    <td style="text-align: left; font-size:11px !important;"><b>OTHER DETAILS</b></td>
                                    <td style="text-align: right; font-size:11px !important;"><b>AMOUNT</b></td>
                                </tr>

                                @if (count($pay_data->ot_nd_details) == 0 && count($pay_data->adjustments) == 0)
                                    <tr>
                                        <!-- ot and nd -->
                                        <td style="text-align: center; font-size:11px !important; " colspan="4">No
                                            OT/ND/ADJUSTMENT</td>
                                    </tr>
                                @endif
                                @php
                                    $total_ot_nd_adj = 0;
                                @endphp
                                @foreach ($pay_data->ot_nd_details as $ot_nd)
                                    @php
                                        $row_count++;
                                    @endphp
                                    <tr>
                                        <!-- ot and nd -->
                                        <td style="text-align: center; font-size:11px !important;">
                                            {{ date('m-d', strtotime($ot_nd['date'])) }}</td>
                                        <td style="text-align: left; font-size:11px !important;">
                                            {{ $ot_nd['descript'] }}
                                        </td>
                                        <td style="text-align: left; font-size:11px !important;">
                                            {{ $ot_nd['remarks'] }} /
                                            mins</td>
                                        <td style="text-align: right; font-size:11px !important;">
                                            {{ number_format($ot_nd['amt'], 2) }}</td>
                                    </tr>

                                    @php
                                        $total_ot_nd_adj += round($ot_nd['amt'], 2);
                                    @endphp
                                    @if ($row_count > 25)
                                        @php
                                            $row_count = 0;
                                            $total_pages += 1;
                                        @endphp
                            </table>
                        </td>
                    </tr>
                </table>
                @include('Payslip.components.payslip-footer', ['cur_page_count' => 1])
                <div style="page-break-after: always;"> </div>

                <table width="100%" style="margin-top:-40mm !important;">

                    <tr>
                        <td width='100%' style="vertical-align: top;">
                            <table class="values-table" style="margin-top: -5mm !important;">
    @endif
    @endforeach

    @foreach ($pay_data->adjustments as $adj)
        @php
            $row_count++;
        @endphp
        <tr>
            <!-- ot and nd -->
            <td style="text-align: center; font-size:11px !important;">
                {{ !is_null($adj->date) ? date('m-d', strtotime($adj->date)) : '-' }}
            </td>
            <td style="text-align: left; font-size:11px !important;">{{ $adj->descript }}</td>
            <td style="text-align: left; font-size:11px !important;">{{ $adj->remarks }}</td>
            <td style="text-align: right; font-size:11px !important;">
                {{ number_format($adj->amt, 2) }}</td>
        </tr>
        @if ($row_count > 25)
            @php
                $row_count = 0;
                $total_pages += 1;
            @endphp
            </table>
            </td>
            </tr>
            </table>
            @include('Payslip.components.payslip-footer', ['cur_page_count' => 1])
            <div style="page-break-after: always;"> </div>

            <table width="100%" style="margin-top:-40mm !important;">

                <tr>
                    <td width='100%' style="vertical-align: top;">
                        <table class="values-table" style="margin-top: -5mm !important;">
        @endif
        @php
            $total_ot_nd_adj += $adj->amt;
        @endphp
    @endforeach

    <tr>
        <!-- ot and nd -->

        <td style="text-align: right; font-size:11px !important;" colspan="3"><b>TOTAL:</b>
        </td>
        <td style="text-align: right; font-size:11px !important;">
            <b>{{ number_format($total_ot_nd_adj, 2) }}</b>
        </td>
    </tr>
    </table>
    </td>
    </tr>
    </table>
    </div>

    @if ($total_pages > 1)
        @include('Payslip.components.payslip-footer', ['cur_page_count' => 2])
    @endif

    @if ($curr_row < $total_employees)
        <div style="page-break-after: always; "></div>
    @endif
    </page>
    @endforeach
</body>

</html>
