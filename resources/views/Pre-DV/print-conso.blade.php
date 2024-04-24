<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PAYROLL PRE-DV-CONSOLIDATED DATA</title>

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
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#222222; text-align:center; position:absolute; width:342mm; height:10mm; left:0mm; top:0mm; border:solid 0px; background:#A7A7A7; font-size:22px;'>
                <b>PAYROLL PRE-DV-CONSOLIDATED DATA</b>
            </div>

            <div style='position:absolute; width:24mm; height:10mm; left:0mm; top:0mm; background:#7e7e7e; '></div>

            {{-- left side --}}
            <div style='position:absolute; left:2mm; top:18mm; font-size:14px;'>
                <strong>Payroll Group: {{ strtoupper($head['PayCo']) }} </strong>
            </div>

            {{-- right side --}}
            <div style='position:absolute; left:2mm; top:22mm; font-size:14px;'>
                <b>Payroll Period : {{ $head['period'] }}</b>
            </div>

            <div style='position:absolute; width:284mm; height:7mm; left:0mm; top:25mm;'>
                <table style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>ACCOUNT CODE</b>
                        </td>
                        <td width="14mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>ACCOUNT NAME</b>
                        </td>
                        <td width="10mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>DEBIT</b>
                        </td>
                        <td width="10mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                            <b>CREDIT</b>
                        </td>
                    </tr>
                </table>
            </div>
        </header>

        <div id="table-container" style="position: relative; top:23mm; bottom:0mm; width:284mm; ">
            <table width="100%" style='font-size:15px; position:relative; '>
                @php
                    $total_rows = 1;
                @endphp
                @foreach ($data as $row)
                    @php
                        // here
                        $tDebit = $tCredit = 0;
                    @endphp
                    <tr style="border:1px solid #A7A7A7">
                        <td width="50mm" align="left" style="font-size:10px;">
                            {{ $row['AcctCode'] }}
                        </td>
                        <td width="14mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['AcctName'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['Debit'] == intval($row['Debit']) ? intval($row['Debit']) : $row['Debit'] }}
                        </td>
                        <td width="10mm" align="center" style="padding:1px 0 1px 0 ; font-size:10px;">
                            {{ $row['Credit'] == intval($row['Credit']) ? intval($row['Credit']) : $row['Credit'] }}
                        </td>
                    </tr>
                    @php
                        $tDebit = $row['Debit'] == intval($row['Debit']) ? intval($row['Debit']) : $row['Debit'];
                        $tCredit = $row['Credit'] == intval($row['Credit']) ? intval($row['Credit']) : $row['Credit'];
                        $total_rows = $count != 0 ? ($total_rows += $count) : $total_rows + 1;
                    @endphp
                    @if ($total_rows > 30)
                        @php
                            $total_rows = 1;
                        @endphp
            </table>

            <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                <table style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b>
                        </td>
                        <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="page-break-after: always; "></div>

            <table width="100%" style='position:relative; border:1px solid #7e7e7e; font-size:11px; top:-25mm;'>
                <tr>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>ACCOUNT CODE</b>
                    </td>
                    <td width="14mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>ACCOUNT NAME</b>
                    </td>
                    <td width="10mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>DEBIT</b>
                    </td>
                    <td width="10mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>CREDIT</b>
                    </td>
                </tr>
                @endif
                @endforeach

                {{-- total --}}
                <tr>
                    <td colspan="2">
                        <b>TOTAL</b>
                    </td>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                </tr>
            </table>

        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>

                <tr style="border-top: solid 1px #A7A7A7;"></tr>
                <tr>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td width="50mm" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                </tr>
                <tr>
                    <td width="50mm" style="height:16mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>{{ $head['prepared_by']['wname'] }}</b> <br />
                        {{ $head['prepared_by']['Positn'] }}
                    </td>
                    <td width="50mm" style="height:16mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>{{ $head['noted_by']['wname'] }}</b> <br />
                        {{ $head['noted_by']['Positn'] }}
                    </td>
                </tr>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
