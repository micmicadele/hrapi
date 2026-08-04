<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Internship (OJT DTR Form)</title>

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
                    <th colspan="6" style="text-align: center;">
                        <div style=' left:2mm; font-size:14px;'>
                            <strong>ETERNAL GARDENS MEMORIAL PARK CORPORATION</strong>
                        </div>

                        <div style=' left:2mm; font-size:14px;'>
                            Attendance Sheet
                        </div>
                        <br />

                    </th>
                </tr>

                <tr>
                    <th colspan="6">
                        <table width="100%">
                            <tr style=" font-size:11px;">
                                <th width="13%" style="text-align: left;">Name</th>
                                <th width="1%">:</th>
                                <th colspan="4" style="padding-left: 2px;">{{ $head->fullname }}</th>
                            </tr>
                            <tr style=" font-size:11px;">
                                <th width="13%" style="text-align: left;">Position</th>
                                <th width="1%">:</th>
                                <th colspan="4" style="padding-left: 2px;">ON-THE-JOB-TRAINEE/S (OJT)</th>
                            </tr>
                            <tr style=" font-size:11px;">
                                <th width="13%" style="text-align: left;">Company</th>
                                <th width="1%">:</th>
                                <th colspan="4" style="padding-left: 2px;"></th>
                            </tr>
                            <tr style=" font-size:11px;">
                                <th width="13%" style="text-align: left;">Department</th>
                                <th width="1%">:</th>
                                <th colspan="4" style="padding-left: 2px;"></th>
                            </tr>

                            {{-- section 2 --}}
                            <tr style=" font-size:11px;">
                                <th width="13%" style="text-align: left;">Schedule</th>
                                <th width="1%">:</th>
                                <th width="36%" style="padding-left: 2px;"></th>
                                <th width="25%" style="text-align: left;">Target Hours to Render:</th>
                                <th width="25%" style="text-align: left;">Remaining Hours:</th>
                            </tr>

                        </table>
                    </th>

                </tr>

                {{-- header --}}
                <tr style=" font-size:12px;">
                    <th style="text-align:center;">DATE</th>
                    <th style="text-align:center;">ALLOWANCE</th>
                    <th style="text-align:center;">TIME IN</th>
                    <th style="text-align:center;">TIME OUT</th>
                    <th style="text-align:center;">HOURS</th>
                    <th style="text-align:center;">OVERTIME APPROVAL</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($data as $row)
                @endforeach
            </tbody>

            <tfoot>
                <tr>
                    <th style=" font-size:11px; text-align:center;">TOTAL ALLOWANCE</th>
                    <th style=" font-size:11px; text-align: right;"></th>
                    <th style=" font-size:11px; text-align:center;">-</th>
                    <th style=" font-size:11px; text-align:center;">-</th>
                    <th style=" font-size:11px; text-align:center;">Total Hours and Minutes Rendered for chosen period:
                    </th>
                    <th style=" font-size:11px; text-align:center;"></th>
                </tr>
            </tfoot>

        </table>


        <footer>
            <table border="1" cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size: 12px;'
                width="100%">
                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Certified By</b>
                    </td>
                    <td width="50%" colspan="1" style="height:3.5mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>Checked By</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->checkedBy->EmpName }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">
                            {{ $signatories->checkedBy->Position }}
                        </p>
                    </td>
                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:15mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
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
