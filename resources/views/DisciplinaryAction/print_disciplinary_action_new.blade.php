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
            margin: 50mm 5mm 46mm 5mm;
        }

        header {
            position: fixed;
            top: -48mm;
            left: 0px;
            right: 0px;
            height: 46mm;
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
            'â€"' => '-',
            'â€œ' => "'",
            'â€™' => "'",
            "\r\n" => '<br/>',
            "\n" => '<br/>',
            "\r" => '<br/>',
        ];

        // Replace peso symbol with P
        $description = str_replace('₱', 'P', $description);
        // Strip Word/Outlook XML namespace artifacts
        // $description = preg_replace('/<\/?o:p>/', '', $description);
        // Reduce excessive Word paragraph margins (e.g. margin: 0cm 0px 16px) to compact spacing
        // $description = preg_replace('/margin:\s*[^;"]+/', 'margin: 0 0 6px 0', $description);
        // Strip font-family overrides so the document font applies uniformly
        // $description = preg_replace('/font-family:\s*[^;"]+;?\s*/', '', $description);
        // make font-size consistent
        $description = preg_replace('/font-size:\s*[\d.]+/', 'font-size: 10', $description);

        return str_replace(array_keys($replacements), array_values($replacements), trim($description));
    }
@endphp

<body>

    <header>
        <div style='text-align:left; position:absolute; width:200mm; left:0mm; top:0mm;'>
            <img style="margin: 5px;" src={{ $logo }} height=70 />
        </div>

        <div
            style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:22mm; border:solid 0px; background:#e0dede; font-size:18px;'>
            <b>DISCIPLINARY ACTION REPORT</b>
        </div>
        <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:22mm; background:#7e7e7e;'></div>
        <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:22mm; background:#7e7e7e;'></div>

        <div style='position:absolute; width:200mm; left:5mm; top:32mm;'>
            <table style='font-size:13px;' width="100%">
                <tr>
                    <td width="100mm" style="text-align:left;">
                        <table>
                            <tr>
                                <td width="24mm" style="text-align:left;">Name</td>
                                <td width="1mm">:</td>
                                <td width="74mm" style="text-align:left; font-weight:bold;">{{ $head->Wname }}</td>
                            </tr>
                            <tr>
                                <td width="24mm" style="text-align:left;">Position</td>
                                <td width="1mm">:</td>
                                <td width="74mm" style="text-align:left; font-weight:bold;">{{ $head->Positn }}</td>
                            </tr>
                        </table>
                    </td>
                    <td width="100mm" style="text-align:left;">
                        <table>
                            <tr>
                                <td width="24mm" style="text-align:left;">Date Served</td>
                                <td width="1mm">:</td>
                                <td width="74mm" style="text-align:left; font-weight:bold;">
                                    {{ $head->memoserved ? date('F d, Y', strtotime($head->memoserved)) : 'Pending' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="24mm" style="text-align:left;">Division</td>
                                <td width="1mm">:</td>
                                <td width="74mm" style="text-align:left; font-weight:bold;">
                                    {{ strtoupper($head->Division) }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    </header>

    <div style="width: 200mm; top:20mm;">

        <div
            style="width: 70mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
            <label style='color:#000000'>DETAILS OF OFFENSE</label>
        </div>

        <table width="100%" style="border: 1px dotted black; border-bottom: none;">
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Date of Offense</td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                    {{ date('F d, Y', strtotime($head->vdate)) }}
                </td>
            </tr>
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Particulars</td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                    {{ $head->detail ? $head->detail : '-' }}
                </td>
            </tr>
        </table>

        <div
            style="width:99.6%; text-align:justify; font-size:12.5px; padding: 0mm 3mm 2mm 2mm; text-indent: 5mm;
                   border-left: 1px dotted black; border-right: 1px dotted black;">
            {!! formatDescriptionForBlade($head->description) !!}
        </div>

        <table width="100%" style="border: 1px dotted black; border-top: none;">
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Violation</td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm'
                    style="text-align:justify; font-size:12.5px; font-style:italic; font-weight:bold; padding-right: 3mm;">
                    {{ $head->violationtype }}
                </td>
            </tr>
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Penalty</td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm'
                    style="text-align:justify; font-size:12.5px; font-weight:bold; font-style:italic; padding-right: 3mm;">
                    {{ $head->penalty }}
                </td>
            </tr>
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Date(s) of Suspension
                </td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                    {{ $head->susdates ? $head->susdates : '-' }}
                </td>
            </tr>
            <tr>
                <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">
                    Consequences of further violation(s)
                </td>
                <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                    {{ trim($head->remarks) !== '' || $head->remarks ? trim($head->remarks) : '-' }}
                </td>
            </tr>
        </table>

        @if (!empty($second_violation))
            <div
                style="width: 70mm; margin-top:5mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:14px; font-weight:bold;">
                <label style='color:#000000'>PREVIOUS OFFENSE</label>
            </div>

            <table width="100%" style="border: 1px dotted black; border-top: none; border-bottom: none;">
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Date of Offense</td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                        {{ date('F d, Y', strtotime($second_violation->vdate)) }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Particulars</td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                        {{ $second_violation->detail ? $second_violation->details : '-' }}
                    </td>
                </tr>
            </table>

            <div
                style="width=200mm; text-align:justify; border-left: 1px dotted black; border-right: 1px dotted black;">
                <span style="font-size:12.5px; padding: 2mm 3mm 2mm 2mm; text-indent: 5mm;">
                    {!! formatDescriptionForBlade($second_violation->description) !!}</span>
            </div>

            <table width="100%" style="border: 1px dotted black; border-top: none; border-bottom: none;">
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Violation</td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm'
                        style="text-align:justify; font-size:12.5px; font-style:italic; font-weight:bold; padding-right: 3mm;">
                        {{ $second_violation->violationtype }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Penalty</td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm'
                        style="text-align:justify; font-size:12.5px; font-weight:bold; font-style:italic; padding-right: 3mm;">
                        {{ $second_violation->penalty }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">Date(s) of
                        Suspension
                    </td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                        {{ $second_violation->susdates ? $second_violation->susdates : '-' }}
                    </td>
                </tr>
                <tr>
                    <td width='40mm' style="text-align:left; font-size:12.5px; font-weight:bold;">
                        Consequences of further violation(s)
                    </td>
                    <td width='15mm' style="text-align:center; font-size:12.5px;">:</td>
                    <td width='145mm' style="text-align:justify; font-size:12.5px; padding-right: 3mm;">
                        {{ trim($second_violation->remarks) !== '' || $second_violation->remarks ? trim($second_violation->remarks) : '-' }}
                    </td>
                </tr>
            </table>
        @endif

    </div>{{-- end body wrapper --}}

    <div style="position: fixed; bottom: -40mm; left: 0px; right: 0px;">

        @if (str_contains($head->penalty, 'SUSPENSION'))
            <font style='font-size:12.5px;'>
                <b>*Policy Reminder:</b> <span style="font-style:italic;">It is stated in our policy that
                    unserved suspension of resigned employees will be treated as accountability and deducted from their
                    final pay.</span>

            </font>
            <br />
        @endif

        <font style='font-size:11px; font-weight:bolder;'>CC:
            {{ ucwords(strtolower(str_replace('Ñ', 'ñ', $head->Wname))) }}
            <div style="margin-left:6mm;">201 File</div>
            <div style="margin-left:6mm;">Supervisor/BM </div>
        </font>

        <table width="100%" style="font-size:12px;">
            <tr style="border: 1px solid #7e7e7e">
                <td width="25%" style="height:4mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                    <b>PREPARED BY</b>
                </td>
                <td width="25%" style="height:4mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                    <b>NOTED BY</b>
                </td>
                <td width="25%" style="height:4mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                    <b>APPROVED BY</b>
                </td>
                <td width="25%" style="height:4mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                    <b>RECEIVED BY</b>
                </td>
            </tr>
            <tr style="border: 1px solid #7e7e7e">
                <td width="25%"
                    style="border: 1px solid #7e7e7e; height:14mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->prepared['NameOtherFormat'] }}</b><br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->prepared['Positn'] }}</p>
                </td>
                <td width="25%"
                    style="border: 1px solid #7e7e7e; height:14mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->noted['NameOtherFormat'] }}</b><br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->noted['Positn'] }}</p>
                </td>
                <td width="25%"
                    style="border: 1px solid #7e7e7e; height:14mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->approved['Wname'] }}</b><br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->approved['Positn'] }}</p>
                </td>
                <td width="25%"
                    style="border: 1px solid #7e7e7e; height:14mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->received['NameOtherFormat'] }}</b><br />
                    <p style="font-size:8px!important;margin-bottom:0mm;">{{ $signatories->received['Positn'] }}</p>
                </td>
            </tr>
            <tr>
                <td colspan="3" style='text-align: left; font-size:9px;'><b>PeopleHub | Run
                        date:<?php echo date('j-F Y h:i a'); ?> | Disciplinary Action Form
                        {{ $head->memoserved ? '| Served - ' . date('F d, Y', strtotime($head->memoserved)) : '' }}</b>
                </td>
                <td colspan="1" style='text-align: right; font-size:9px;'><strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </div>

</body>

</html>
