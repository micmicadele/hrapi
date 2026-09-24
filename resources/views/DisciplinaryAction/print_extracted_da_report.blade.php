<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Extracted Disciplinary Action Report</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 80px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>
@php
    $map = [
        'LATE' => 'LATE FILING OF ' . $head->type,
        'NON' => 'NON FILING OF ' . $head->type,
        'TARDINESS' => 'TARDINESS',
    ];
@endphp


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead>
                <tr>
                    <th colspan="4">
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS MEMORIAL PARK CORPORATION</strong>
                        </div> <br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            EXTRACTED DISCIPLINARY ACTION - {{ $map[$head->category] ?? 'HABITUAL ABSENCES' }} </div>
                        <br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            {{ $head->start_period }} - {{ $head->end_period }} {{ $head->pay_freq }}
                        </div>
                        <br />
                        <div style='position:absolute; left:2mm; font-size:10px;'>
                            <b>Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | PeopleHub
                            </b>
                        </div>
                    </th>
                </tr>
                <tr style="background-color:gray">
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Employee ID</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Name</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Division</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Particulars</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($details as $row)
                    <tr>
                        <td width="15mm" style="font-size:11px; padding-left:1mm; vertical-align: top;"
                            align="center">
                            {{ $row['EmpID'] }}
                        </td>

                        <td width="40mm" style="font-size:11px; padding-left:1mm;  vertical-align: top;"
                            align="left">
                            {{ $row['Wname'] }}
                        </td>

                        <td width="40mm" style="font-size:11px; padding-left:1mm;  vertical-align: top;"
                            align="left">
                            {{ $row['Division'] }}
                        </td>

                        <td width="105mm" style="font-size:11px; padding-left:1mm;" align="left">
                            @if ($head->type == 'ABS')
                                @foreach ($row['particulars'] as $item)
                                    {{ $item['type'] . ': ' . date('F, d Y', strtotime(str_replace([':AM', ':PM'], '', $item['ViolDate']))) . ' - # of Days: ' . $item['total'] }}

                                    <br />
                                @endforeach
                            @else
                                {{ $row['particulars'] }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>


        <footer>
            <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size: 12px;'
                width="100%">
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="height:5mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->preparedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->preparedBy->Position }}
                        </p>
                    </td>
                </tr>

            </table>
        </footer>
    </page>
</body>

</html>
