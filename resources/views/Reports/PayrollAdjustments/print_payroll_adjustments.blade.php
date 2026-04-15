<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Payroll Adjustment Report</title>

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
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

@php
    $status = (array) [
        '0' => 'For BM Approval',
        '1' => 'For HR Approval',
        '2' => 'For HR Approval',
        '3' => 'For ERM Approval',
        '4' => 'For RSD Approval',
        '5' => 'For MCT Approval',
        '6' => 'Approved',
        '7' => 'Disapproved',
        '10' => 'LATE APPROVAL MOVED DATE',
    ];
@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead>
                <tr>
                    <th colspan="11" align="center">
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS MEMORIAL PARK CORPORATION</strong>
                        </div> <br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            {{ strtoupper(strtolower($head->payfreq)) }} PAYROLL ADJUSTMENT REPORT
                        </div><br />
                        <div style='position:absolute; left:2mm; font-size:14px;'>
                            {{ $head->month ? strtoupper(strtolower($head->month)) . ' | ' : '' }} {{ $head->year }}
                        </div>
                        <br />
                        <div style='position:absolute; left:2mm; font-size:10px;'>
                            <b>Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | PeopleHub
                            </b>
                        </div><br />
                    </th>
                </tr>
                <tr style="background-color:gray">
                    <th style="font-size: 12px; font-weight: bold; text-align: center;" align="center">No</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Division</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">File Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Name</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Description</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">MIN</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">DAY</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Reason</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">HR Remarks</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Status</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($data as $row)
                    <tr>
                        <td width="10mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="center">
                            {{ $row->adjid }}
                        </td>

                        <td width="25mm" style="font-size:11px; padding-left:1mm;" align="left">
                            {{ $row->Division }}
                        </td>

                        <td width="15mm" style="font-size:11px; padding-left:1mm;" align="center">
                            {{ date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $row->dateencode))) }}
                        </td>

                        <td width="25mm" style="font-size:11px; padding-left:1mm;" align="left">
                            {{ $row->Lname }}, {{ $row->Fname }}
                        </td>

                        <td width="15mm" style="font-size:11px; padding-left:1mm;" align="center">
                            {{ date('Y-m-d', strtotime(str_replace([':AM', ':PM'], '', $row->adjdate))) }}
                        </td>

                        <td width="25mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="left">
                            {{ $row->Description }}
                        </td>

                        <td width="10mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="center">
                            {{ $row->min == 0 ? '-' : $row->min }}
                        </td>
                        <td width="10mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="center">
                            {{ $row->day == 0 ? '-' : $row->day }}
                        </td>
                        <td width="25mm" style="font-size:11px; padding-left:1mm;" align="left">
                            {{ $row->reason }}
                        </td>

                        <td width="30mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="left">
                            {{ $row->remarks }}
                        </td>
                        <td width="10mm" style="font-size:11px; padding-left:1mm;" align="center">
                            {{ isset($status[$row->status]) ? $status[$row->status] : 'Pending' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>
    </page>
</body>

</html>
