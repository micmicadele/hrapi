<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Payroll Adjustment Report</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 10px 10px 80px 10px;
            /* top right bottom left */
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 70px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e;' width="100%">
            <thead>
                <tr>
                    <th colspan="10">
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
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">No</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Division</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">File Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Name</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Date</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Description</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">MIN</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">DAY</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">Reason</th>
                    <th style="font-size: 12px; font-weight: bold;  text-align: center;" align="center">HR Remarks</th>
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

                        <td width="30mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="left">
                            {{ $row->Description }}
                        </td>

                        <td width="10mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="center">
                            {{ $row->min == 0 ? '-' : $row->min }}
                        </td>
                        <td width="10mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="center">
                            {{ $row->day == 0 ? '-' : $row->day }}
                        </td>
                        <td width="30mm" style="font-size:11px; padding-left:1mm;" align="left">
                            {{ $row->reason }}
                        </td>

                        <td width="30mm" style="font-size:11px; padding-left:1mm; font-weight: bold;" align="left">
                            {{ $row->remarks }}
                        </td>

                    </tr>
                @endforeach
            </tbody>

        </table>


        <footer>
            <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size: 12px;'
                width="100%">
                <tr style="border: 1px solid #7e7e7e">
                    <td width="25%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>CHECKED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td width="25%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->preparedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->preparedBy->Position }}
                        </p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->checkedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->checkedBy->Position }}
                        </p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->notedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->notedBy->Position }}
                        </p>
                    </td>
                    <td width="25%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->approvedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->approvedBy->Position }}</p>
                    </td>
                </tr>

            </table>
        </footer>
    </page>
</body>

</html>
