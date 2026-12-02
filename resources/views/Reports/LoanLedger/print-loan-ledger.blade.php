<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>EMPLOYEE'S LOAN LEDGER</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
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
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        hr.linebr {
            border-top: 2px dotted black;
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:absolute; width:3mm; height:6mm; left:0mm; top:15mm; background:#7e7e7e    ;'></div>

            <div
                style='text-align:left; position:absolute; width:27mm; height:6mm; left:3mm; top:8mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src='Elogo.jpg' height=50 width=50 />
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:185mm; height:6mm; left:19mm; top:5mm; border:solid 0px; font-size:15px;'>
                <b>{{ strtoupper(trim($head->BusName)) }}</b>
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:185mm; height:6mm; left:19mm; top:10mm; border:solid 0px; font-size:12px;'>
                {{ trim($head->BrAddress) }}
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:185mm; height:6mm; left:19mm; top:15mm; border:solid 0px; background:#e0dede; font-size:14px;'>
                <b>EMPLOYEE'S LOAN LEDGER</b>
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:right; position:absolute; width:185mm; height:6mm; left:19mm; top:22mm; border:solid 0px; font-size:23px;'>
                <b>Record No. {{ $head->LoanID }}</b>
            </div>
            <div
                style='color:#222222; padding-left:5px; text-align:right; position:absolute; width:185mm; height:6mm; left:19mm; top:30mm; border:solid 0px; font-size:12px;'>
                As of {{ date('F d, Y') }}
            </div>

            <!-- ee details -->
            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:215mm; left:0mm; top:35mm; border:solid 0px; font-size:12px;'>
                <b>EMPLOYEE INFORMATION</b>
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:200mm; left:0mm; top:38mm; border:solid 0px; font-size:12px;'>
                <hr class="linebr">
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:215mm; left:0mm; top:45mm; border:solid 0px; font-size:14px;'>
                <table width="100%">
                    <tr>
                        <td width='20mm' style="text-align:left; font-size:12px; ">
                            Name
                        </td>

                        <td width='5mm' style="text-align:left; font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left; font-size:12px; ">
                            {{ $head->wname }}
                        </td>
                    </tr>
                    <tr>
                        <td width='20mm' style="text-align:left; font-size:12px; ">
                            ID #
                        </td>
                        <td width='5mm' style="text-align:left; font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left; font-size:12px; ">
                            {{ $head->EmpID }}
                        </td>
                    </tr>
                    <tr>
                        <td width='20mm' style="text-align:left; font-size:12px; ">
                            Pay Freq
                        </td>
                        <td width='5mm' style="text-align:left; font-size:12px; ">
                            :</td>
                        <td width='190mm' style="text-align:left; font-size:12px; ">
                            {{ $head->PayFreq }}
                        </td>
                    </tr>
                </table>
            </div>
            <!-- loan details -->

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:215mm; left:0mm; top:65mm; border:solid 0px; font-size:12px;'>
                <b>LOAN DETAILS</b>
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:200mm; left:0mm; top:68mm; border:solid 0px; font-size:12px;'>
                <hr class="linebr">
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:200mm; left:0mm; top:75mm; border:solid 0px; font-size:14px;'>
                <table width="100%">
                    <tr>
                        <td width='50%'>
                            <table>
                                <tr>
                                    <td width='35mm' style="text-align:left; font-size:12px; ">
                                        Description
                                    </td>

                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='55mm' style="text-align:left; font-size:12px; ">
                                        {{ $head->Descript }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width='35mm' style="text-align:left; font-size:12px; ">
                                        Date
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='55mm' style="text-align:left; font-size:12px; ">
                                        {{ date('F d, Y', strtotime($head->LDate)) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width='35mm' style="text-align:left; font-size:12px; ">
                                        Loan Amount
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='55mm' style="text-align:left; font-size:12px; ">
                                        {{ number_format($head->LoanAmt, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width='35mm' style="text-align:left; font-size:12px; ">
                                        Interest / Other Charges
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='55mm' style="text-align:left; font-size:12px; ">
                                        {{ number_format($head->Interest, 2) }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td width='50%'>
                            <table>
                                <tr>
                                    <td width='45mm' style="text-align:left; font-size:12px; ">
                                        Term
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='50mm' style="text-align:left; font-size:12px; ">
                                        {{ $head->Terms . ' Month' . ($head->Terms > 1 ? 's' : '') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width='45mm' style="text-align:left; font-size:12px; ">
                                        Monthly Installment Amount
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='50mm' style="text-align:left; font-size:12px; ">
                                        {{ number_format($head->LoanDue, 2) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td width='45mm' style="text-align:left; font-size:12px; ">
                                        Reference
                                    </td>
                                    <td width='5mm' style="text-align:left; font-size:12px; ">
                                        :</td>
                                    <td width='50mm' style="text-align:left; font-size:12px; ">
                                        {{ $head->RefNo }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan='3' style="text-align:left; font-size:12px; ">
                                        &nbsp;
                                    </td>

                                </tr>

                            </table>
                        </td>
                    </tr>

                </table>

            </div>
        </header>

        <div id="table-container" style="position: relative; top:85mm; bottom:0mm; width:205mm; ">
            <div
                style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; height: 8mm; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>PAYMENT DETAILS</label>
            </div>

            <table width="100%" style="margin-bottom:10px">
                <tr>
                    <th width='15%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Date
                    </th>
                    <th width='35%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Reference
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Amount
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Principal
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Interest
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Balance
                    </th>
                </tr>

                <!--  -->
                <tr>
                    <td width='15%' style="text-align:left; font-size:10px;">
                        {{ date('F d, Y', strtotime($head->LDate)) }}
                    </td>
                    <td width='35%' style="text-align:left; font-size:10px;">
                        Beginning Balance
                    </td>
                    <td width='10%' style="text-align:right; font-size:10px;">
                        &nbsp;</td>
                    <td width='10%' style="text-align:right; font-size:10px;">
                        &nbsp;</td>
                    <td width='10%' style="text-align:right; font-size:10px;">
                        {{ number_format($head->Interest, 2) }}
                    </td>
                    <td width='10%' style="text-align:right; font-size:10px;">
                        {{ number_format($head->IntBal, 2) }}
                    </td>
                </tr>
                @php
                    $counter = 0;
<<<<<<< HEAD
                    $Loan_Amount_Start = ((float) $head->IntBal > 0 ? $head->IntBal : $head->LoanAmt  + $head->Interest);
=======
                    $Loan_Amount_Start = (float) $head->IntBal > 0 ? $head->IntBal : $head->LoanAmt + $head->Interest;
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                @endphp
                <!-- w -->
                @foreach ($body as $val)
                    @php
                        $RefDate = date('F d, Y', strtotime($val['RefDate']));
                        $date = date('F d, Y', strtotime($val['Date']));

                        if ($RefDate == 'January 01, 1970') {
                            $RefDate = $date;
                        }

                        $Loan_Amount_Start -= $val['LoanAmt'];

                        $Proper_Ending_Bal = $Loan_Amount_Start;

                    @endphp

                    <tr>
                        <td width='15%' style="text-align:left; font-size:10px;">
                            {{ $RefDate }}
                        </td>
                        <td width='35%' style="text-align:left; font-size:10px;">
                            {{ $val['from_payroll'] == 1 ? 'Payroll' : $val['Remarks'] }}
                        </td>
                        <td width='10%' style="text-align:right; font-size:10px;">
                            {{ number_format($val['LoanAmt'], 2) }}
                        </td>
                        <td width='10%' style="text-align:right; font-size:10px;">
                            0.00</td>
                        <td width='10%' style="text-align:right; font-size:10px;">
                            0.00</td>
                        <td width='10%' style="text-align:right; font-size:10px;">
                            {{ number_format($Proper_Ending_Bal, 2) }}
                        </td>
                    </tr>


                    <!-- break page -->
                    @php $counter++; @endphp

                    @if ($counter >= 45)
            </table>
        </div>
        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
<<<<<<< HEAD

=======
                    
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                    echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
        <div style="page-break-after:always;"></div>

        <div id="table-container" style="position: relative; top:05mm; bottom:0mm; width:205mm; ">
            <div
                style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; height: 8mm; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>PAYMENT DETAILS</label>
            </div>

            <table width="100%" style="margin-bottom:10px">
                <tr>
                    <th width='15%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Date
                    </th>
                    <th width='35%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Reference
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Amount
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Principal
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Interest
                    </th>
                    <th width='10%'
                        style="border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Balance
                    </th>
                </tr>
                @php $counter = 0; @endphp
                @endif
                <!-- page break end -->
                @endforeach
            </table>
        </div>

        <?php
<<<<<<< HEAD

=======
        
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
        ?>
        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
<<<<<<< HEAD
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run date:<?php echo date('j-F Y h:i a'); ?> |
=======
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php echo date('j-F Y h:i a'); ?> |
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                            LOAN-LEDGER</b></td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
