<!doctype html>
<?php
/*Just for your server-side code*/
header('Content-Type: text/html; charset=ISO-8859-1');
?>
<html lang="en">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Disciplinary Action Report</title>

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
            left: 0px;
            right: 0px;
            height: 130px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>
@php
    $logo = 'eg_logo.png';

    if (trim($head->Company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($head->Company) == 'CREMATORY') {
        $logo = 'ecc_logo.png';
    } elseif (trim($head->Company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($head->Company) == 'KIA') {
        $logo = 'primelegacy.png';
    } else {
        $logo = 'eg_logo.png';
    }

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:22mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>DISCIPLINARY ACTION REPORT</b>
            </div>
            <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:22mm; background:#7e7e7e; '></div>
            <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:22mm; background:#7e7e7e; '></div>

            {{-- vdate --}}
            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px; font-size:12px;'>
                <b>{{ date('F Y', strtotime($head->vdate)) }}</b>
            </div>
            {{-- header --}}
            <div style='position:absolute; width:200mm; height:5mm; left:5mm; top:34mm;'>
                <table style='font-size:14px;' width="100%">
                    <tr>
                        <td width="100mm" style="text-align:left;">
                            <table>
                                <tr>
                                    <td width="25mm" style="text-align:left;">
                                        Name
                                    </td>
                                    <td width="75mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->Wname }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="25mm" style="text-align:left;">
                                        Position
                                    </td>
                                    <td width="75mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->Positn }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td width="100mm" style="text-align:left;">
                            <table>
                                <tr>
                                    <td width="25mm" style="text-align:left;">
                                        Date Serve
                                    </td>
                                    <td width="75mm" style="text-align:left; font-weight:bold;">
                                        {{ $head->memoserved ? date('F d, Y', strtotime($head->memoserved)) : 'Pending' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="25mm" style="text-align:left;">
                                        Division
                                    </td>
                                    <td width="75mm" style="text-align:left; font-weight:bold;">
                                        {{ strtoupper($head->Division) }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
        </header>

        <div id="table-container" style="position: relative; top:37mm; bottom:0mm; width:200mm; ">

            <div
                style="width: 40mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>DETAILS</label>
            </div>
            <table width="100%" style="border: 1px dotted black; ">

                <tr>
                    <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                        Violation</th>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                    <td width='145mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight:bold; padding-right: 3mm;">
                        {{ $head->violationtype }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">Date
                        Filed</th>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                    <td width='145mm' height='15'
                        style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                        {{ $head->datefiled }}
                    </td>
                </tr>
                @php
                    $first_chunk = '';
                    $second_chunk = '';

                    if ((int) mb_strlen($head->description) > 2500) {
                        $chunks = str_split($head->description, 2500);

                        foreach ($chunks as $index => $chunk) {
                            if ($index == 0) {
                                $first_chunk = $chunk;
                            } else {
                                $second_chunk = $chunk;
                            }
                        }
                    }

                @endphp
                @if ((int) mb_strlen($head->description) > 2500)
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Particulars</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $head->detail }} <br />
                            &nbsp;&nbsp;{{ str_replace('â€•', "'", str_replace('â€“', '-', str_replace('â€œ', "'", str_replace('â€™', "'", $first_chunk)))) }}

                        </td>
                    </tr>

                    <tr>
                        <td colspan="3">
                            <div style="page-break-after:always;"></div>
                        </td>
                    </tr>

                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Particulars</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $head->detail }} <br />
                            &nbsp;&nbsp;{{ str_replace('â€•', "'", str_replace('â€“', '-', str_replace('â€œ', "'", str_replace('â€™', "'", $second_chunk)))) }}

                        </td>
                    </tr>
                @else
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Particulars</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $head->detail }} <br />
                            &nbsp;&nbsp;{{ str_replace('â€•', "'", str_replace('â€“', '-', str_replace('â€œ', "'", str_replace('â€™', "'", trim($head->description))))) }}

                        </td>
                    </tr>
                @endif
                <tr>
                    <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">Penalty
                        </th>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                    <td width='145mm' height='15'
                        style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                        {{ $head->penalty }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                        Date(s)
                        of Suspension</th>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                    <td width='145mm' height='15'
                        style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                        {{ $head->susdates }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                        Remarks
                        </th>
                    <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                    <td width='145mm' height='15'
                        style="text-align:justify; font-size:13px; font-weight:bold; padding-right: 3mm;">
                        {{ $head->remarks }}
                    </td>
                </tr>
            </table>

            @if (!empty($second_violation))
                @if (
                    (int) mb_strlen((int) mb_strlen($head->description) > 2500 ? $second_chunk : $head->description) +
                        (int) mb_strlen($second_violation->description) >
                        2500)
                    <div style="page-break-after:always;"></div>

                    <div
                        style="width: 40mm;margin-top:-20mm;  border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                        <label style='color:#000000'>PREVIOUS</label>
                    </div>
                @else
                    <div
                        style="width: 40mm;margin-top:5mm;  border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                        <label style='color:#000000'>PREVIOUS</label>
                    </div>
                @endif

                <table width="100%" style="border: 1px dotted black;">

                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Violation</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px;">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px; font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->violationtype }}
                        </td>
                    </tr>
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Date Filed</th>
                        <td width='15' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->datefiled }}
                        </td>
                    </tr>
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Particulars</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->detail }} <br />
                            &nbsp;&nbsp;{{ str_replace('â€•', "'", str_replace('â€“', '-', str_replace('â€œ', "'", str_replace('â€™', "'", $second_violation->description)))) }}

                        </td>
                    </tr>
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Penalty</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->penalty }}
                        </td>
                    </tr>
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Date(s) of Suspension</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px;font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->susdates }}
                        </td>
                    </tr>
                    <tr>
                        <td width='40mm' height='15' style="text-align:left; font-size:13px; font-weight:bold;">
                            Remarks</th>
                        <td width='15mm' height='15' style="text-align:center; font-size:13px; ">:</td>
                        <td width='145mm' height='15'
                            style="text-align:justify; font-size:13px; font-weight:bold; padding-right: 3mm;">
                            {{ $second_violation->remarks }}
                        </td>
                    </tr>
                </table>
            @endif
        </div>


        <footer
            style="{{ str_contains($head->penalty, 'SUSPENSION') ? 'position: fixed; bottom: 20px;' : 'bottom:-10px' }}">
            <table class="page_footer" style="width: 100%; font-size:12px;">

                @if (str_contains($head->penalty, 'SUSPENSION'))
                    <tr>
                        <td colspan=4>
                            <font style='font-size:15px;'>
                                <b>*Policy Reminder:</b> <span style="font-style:italic;">It is stated in our policy
                                    that
                                    unserved suspension of resigned
                                    employees
                                    will be treated as accountability and deducted from their final pay.</span>
                            </font>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td>
                        <font style='font-size:12px; font-weight:bolder;'>CC:
                            {{ ucwords(strtolower(str_replace('Ñ', 'ñ', $head->Wname))) }}<br />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;201
                            File<br />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Supervisor/BM
                        </font>
                    </td>
                </tr>
                <tr style="border: 1px solid #7e7e7e">
                    <td width="25%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>RECEIVED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->prepared['Positn'] }}
                        </p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->noted['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->noted['Positn'] }}</p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->approved['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->approved['Positn'] }}
                        </p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->received['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->received['Positn'] }}
                        </p>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
