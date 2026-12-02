<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>ACCOMPLISHMENT REPORT</title>


    <style>
        @page {
            margin: 10mm 10mm 15mm 10mm;
        }

        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }

        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -8mm;
            width: 100%;
        }

        .page_footer {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }

        .page_footer td {
            border-top: 1px solid #A7A7A7;
            padding-top: 3px;
        }

        .chip {
            display: inline-block;
            padding: 0 12px;
            height: 30px;
            font-size: 12px;
            line-height: 22px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-row-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .content {
            width: 100%;
        }
    </style>
</head>

<body>
    @foreach ($header as $key => $head)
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

            $level = (array) [
                '1' => 'Executive',
                '2' => 'Manager',
                '3' => 'Supervisor',
                '4' => 'Rank & File',
<<<<<<< HEAD
=======
                '4.1' => 'Consultant',
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
            ];
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');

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

        <div class="footer">
            <table class="page_footer">
                <tr>
                    <td style="text-align: left;">
                        <b>
                            PeopleHub | Run date: {{ now()->format('j-F Y h:i a') }} |
                            Work Accomplishment Report |
                            {{ strtoupper(date('F d', strtotime($head->date_from))) . ' - ' . strtoupper(date('F d', strtotime($head->date_to))) . ' / ' . date('Y', strtotime($head->date_to)) }}

                        </b>
                    </td>
                    <td style="text-align: right;"><strong class="page-number"></strong></td>
                </tr>
            </table>
        </div>

        <div class="content">
            <table>
                <thead>
                    <tr>
                        <th colspan="3">

                            <div
                                style='color:#222222; padding-left:5px; text-align:left; left:16mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                                <b>ACCOMPLISHMENT REPORT &nbsp;
                                </b>
                            </div>
                        </th>
                    </tr>
                    <tr>
                        <th colspan="2" style="text-align: left"> <img src={{ $logo }} height=70 /> </th>
                        <th> {{ strtoupper(date('F d', strtotime($head->date_from))) . ' - ' . strtoupper(date('F d', strtotime($head->date_to))) . ' / YEAR ' . date('Y', strtotime($head->date_to)) }}
                        </th>
                    </tr>

                    <tr>
                        <th colspan="3">
                            <table style='font-size:13px;' width="100%">
                                <tr>
                                    <td style="text-align:left;'">
                                        <table>
                                            <tr>
                                                <td width="25mm" style="text-align:left;'">
                                                    Name
                                                </td>
                                                <td width="5mm" style="text-align:left;'">
                                                    :
                                                </td>
                                                <td width="90mm" style="text-align:left; font-weight:bold;">
                                                    {{ $head->Wname }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td width="25mm" style="text-align:left;'">
                                                    Position
                                                </td>
                                                <td width="5mm" style="text-align:left;'">
                                                    :
                                                </td>
                                                <td width="90mm" style="text-align:left; font-weight:bold;">
                                                    {{ $head->Positn }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td width="25mm" style="text-align:left;'">
                                                    Department
                                                </td>
                                                <td width="5mm" style="text-align:left;'">
                                                    :
                                                </td>
                                                <td width="90mm" style="text-align:left; font-weight:bold;">
                                                    {{ $head->Department }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td width="25mm" style="text-align:left;'">
                                                    Division
                                                </td>
                                                <td width="5mm" style="text-align:left;'">
                                                    :
                                                </td>
                                                <td width="90mm" style="text-align:left; font-weight:bold;">
                                                    {{ $head->Division }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td width="25mm" style="text-align:left;'">
                                                    Level of Position
                                                </td>
                                                <td width="5mm" style="text-align:left;'">
                                                    :
                                                </td>
                                                <td width="90mm" style="text-align:left; font-weight:bold;">
                                                    {{ $level[$head->LevelID] }}
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </th>
                    </tr>
                    <tr style="border: solid 1px black">
                        <th width='24%' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            DATE</th>
                        <th width='1%' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            &nbsp;</th>
                        <th width='75%' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            DETAILS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($head['body'] as $details)
                        <tr>

                            <td width='24%' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                                {{ date('l F d, Y', strtotime($details->tr_date)) }}</th>
                            <td width='1%' height='15'
                                style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                                :</td>
                            <td width='75%' height='15' style="padding:5px; text-align:justify; font-size:11px;">

                                {!! $details->accomplishment != '' ? formatDescriptionForBlade($details->accomplishment) : 'NO REPORT' !!}

                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="{{ !$loop->last ? 'page-break-after: always;' : '' }}">
        </div>
    @endforeach
</body>

</html>
