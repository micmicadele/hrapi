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
        @page {
            margin: 42mm 8px 45mm 8px;
        }

        body {
            margin: 0;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.35;
        }

        .report-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #ffffff;
        }

        .report-header table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-body {
            width: 100%;
        }

        .section-label {
            width: 70mm;
            border: 1px solid black;
            text-align: center;
            background-color: #e0dede;
            font-size: 14px;
            font-weight: bold;
        }

        .details-box {
            border: 1px dotted black;
            margin-bottom: 4mm;
            page-break-inside: auto;
            break-inside: auto;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .detail-table td {
            padding: 0.5mm 1.5mm;
            font-size: 13px;
            vertical-align: top;
        }

        .detail-label {
            width: 40mm;
            font-weight: bold;
            text-align: left;
            white-space: normal;
            word-break: normal;
        }

        .detail-separator {
            width: 15mm;
            text-align: center;
            white-space: nowrap;
        }

        .detail-value {
            width: 145mm;
            text-align: justify;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        .detail-value.emphasis {
            font-style: italic;
            font-weight: bold;
        }

        .description-block {
            padding: 0 2mm 0 2mm;
            margin: 1mm 0 1.5mm;
            text-align: justify;
            font-size: 13px;
            line-height: 1.45;
            white-space: normal;
            word-wrap: break-word;
            overflow-wrap: break-word;
            page-break-inside: auto;
            break-inside: auto;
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
    } elseif (trim($head->Company) == 'GARDEN PAWS') {
        $logo = 'pawcrem.png';
    } else {
        $logo = 'eg_logo.png';
    }

    function formatDescriptionForBlade($description)
    {
        $replacements = [
            'â€•' => "'",
            'â€“' => '-',
            'â€œ' => "'",
            'â€™' => "'",
            "\r\n" => '<br/>',
            "\n" => '<br/>',
            "\r" => '<br/>',
        ];

        // Replace peso symbol with P
        $description = str_replace('₱', 'P', $description);
        // make font-size consistent
        $description = preg_replace('/font-size:\s*[\d.]+/', 'font-size: 13', $description);

        return str_replace(array_keys($replacements), array_values($replacements), trim($description));
    }
@endphp

<body>
    <div class="report-header">
        <table width="100%" cellpadding="0" cellspacing="0" style="table-layout: fixed;">
            <tr>
                <th colspan="3">
                    <img style="margin: 5px; display:block;" src="{{ $logo }}" height="70" />
                </th>
            </tr>
            <tr>
                <th colspan="3" style="padding:0;">
                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <td style="width:18mm; height:8mm; background:#7e7e7e;"></td>
                            <td style="height:8mm; background:#e0dede; text-align:center; font-size:18px; color:#222;">
                                <b>DISCIPLINARY ACTION REPORT</b>
                            </td>
                            <td style="width:18mm; height:8mm; background:#7e7e7e;"></td>
                        </tr>
                    </table>
                </th>
            </tr>
            <tr>
                <th colspan="3">
                    <table style="font-size:14px; width:100%; table-layout: fixed; border-collapse: collapse;">
                        <tr>
                            <td width="100mm" style="text-align:left;">
                                <table style="width:100%; table-layout: fixed; border-collapse: collapse;">
                                    <tr>
                                        <td width="24mm" style="text-align:left;">Name</td>
                                        <td width="2mm">:</td>
                                        <td width="74mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->Wname }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td width="24mm" style="text-align:left;">Position</td>
                                        <td width="2mm">:</td>
                                        <td width="74mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->Positn }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                            <td width="100mm" style="text-align:left;">
                                <table style="width:100%; table-layout: fixed; border-collapse: collapse;">
                                    <tr>
                                        <td width="24mm" style="text-align:left;">Date Served</td>
                                        <td width="2mm">:</td>
                                        <td width="74mm" style="text-align:left; font-weight:bold;">
                                            {{ $head->memoserved ? date('F d, Y', strtotime($head->memoserved)) : 'Pending' }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td width="24mm" style="text-align:left;">Division</td>
                                        <td width="2mm">:</td>
                                        <td width="74mm" style="text-align:left; font-weight:bold;">
                                            {{ strtoupper($head->Division) }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </th>
            </tr>
        </table>
    </div>

    <div class="report-body">
        <div class="section-label">DETAILS OF OFFENSE</div>
        <div class="details-box">
            <table class="detail-table">
                <tr>
                    <td class="detail-label">Date of Offense</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value">
                        {{ date('F d, Y', strtotime($head->vdate)) }}
                    </td>
                </tr>
                <tr>
                    <td class="detail-label">Particulars</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value">
                        {{ $head->detail ? $head->detail : '-' }}
                    </td>
                </tr>
            </table>

            <div class="description-block">
                {!! formatDescriptionForBlade($head->description) !!}
            </div>

            <table class="detail-table">
                <tr>
                    <td class="detail-label">Violation</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value emphasis">
                        {{ $head->violationtype }}
                    </td>
                </tr>
                <tr>
                    <td class="detail-label">Penalty</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value emphasis">
                        {{ $head->penalty }}
                    </td>
                </tr>
                <tr>
                    <td class="detail-label">Date(s) of Suspension</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value">
                        {{ $head->susdates ? $head->susdates : '-' }}
                    </td>
                </tr>
                <tr>
                    <td class="detail-label">Consequences of further violation(s)</td>
                    <td class="detail-separator">:</td>
                    <td class="detail-value">
                        {{ trim($head->remarks) !== '' || $head->remarks ? trim($head->remarks) : '-' }}
                    </td>
                </tr>
            </table>
        </div>

        @if (!empty($second_violation))
            <div class="section-label" style="margin-top:5mm;">PREVIOUS OFFENSE</div>
            <div class="details-box">
                <table class="detail-table">
                    <tr>
                        <td class="detail-label">Date of Offense</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value">
                            {{ date('F d, Y', strtotime($second_violation->vdate)) }}
                        </td>
                    </tr>
                    <tr>
                        <td class="detail-label">Particulars</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value">
                            {{ $second_violation->detail ? $second_violation->detail : '-' }}
                        </td>
                    </tr>
                </table>

                <div class="description-block">
                    {!! formatDescriptionForBlade($second_violation->description) !!}
                </div>

                <table class="detail-table">
                    <tr>
                        <td class="detail-label">Violation</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value emphasis">
                            {{ $second_violation->violationtype }}
                        </td>
                    </tr>
                    <tr>
                        <td class="detail-label">Penalty</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value emphasis">
                            {{ $second_violation?->penalty }}
                        </td>
                    </tr>
                    <tr>
                        <td class="detail-label">Date(s) of Suspension</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value">
                            {{ $second_violation->susdates ? $second_violation->susdates : '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="detail-label">Consequences of further violation(s)</td>
                        <td class="detail-separator">:</td>
                        <td class="detail-value">
                            {{ trim($second_violation->remarks) !== '' || $second_violation->remarks ? trim($second_violation->remarks) : '-' }}
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>

    <footer style="bottom: {{ str_contains($head->penalty, 'SUSPENSION') ? '75px' : '40px' }};">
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
                <td colspan="4">
                    <font style='font-size:12px; font-weight:bolder;'>CC:
                        {{ ucwords(strtolower(str_replace('Ñ', 'ñ', $head->Wname))) }}
                        <div style="margin-left:6mm;">201 File</div>
                        <div style="margin-left:6mm;">Supervisor/BM </div>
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
                    <b>{{ $signatories->prepared['NameOtherFormat'] }}</b> <br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->prepared['Positn'] }}
                    </p>
                </td>
                <td width="25%" colspan="1"
                    style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->noted['NameOtherFormat'] }}</b> <br />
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
                    <b>{{ $signatories->received['NameOtherFormat'] }}</b> <br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->received['Positn'] }}
                    </p>
                </td>
            </tr>

            <tr>
                <td colspan="3" style='text-align: left; width: 90%; font-size:9px;'><b>PeopleHub | Run
                        date:<?php
                        echo date('j-F Y h:i a'); ?> | Disciplinary Action Form
                        {{ $head->memoserved ? '| Served - ' . date('F d, Y', strtotime($head->memoserved)) : '' }}</b>
                </td>
                <td colspan="1" style='text-align: right; width: 10%; font-size:9px;'><strong
                        class="page-number"></strong></td>
            </tr>
        </table>
    </footer>

</body>

</html>
