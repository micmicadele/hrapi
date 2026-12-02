<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>DTR - PER EMPLOYEE</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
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


<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp
        <!-- Define header and footer blocks before your content -->
        <div width=100%>
            <div
                style='color:#222222; text-align:left; position:absolute; width:191mm; height:7mm; left:14mm; top:0mm; border:solid 0px; background:lightgray; font-size:17px;'>
                <b>&nbsp; DAILY TIME RECORD</b>
            </div>
            <div style='position:absolute; width:14mm; height:7mm; left:0mm; top:0mm; background:#A7A7A7; '>
            </div>


            <div style='position:absolute; left:2mm; top:12mm; font-size:12px;'>
                Employee Name: <strong>{{ ucwords(strtolower($head->fullname)) }}</strong>
            </div>
            <div style='position:absolute; left:2mm; top:15mm; font-size:12px;'>
                Employee ID: <strong>{{ $head->empid }}</strong>
            </div>
            <div style='position:absolute; width:200mm; height:7mm; left:0mm; top:30mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    @php
                        $columnsPerSection = 3; // how many vertical sections
                        $rowsPerSection = ceil(count($data) / $columnsPerSection); // number of rows per vertical section
                    @endphp

                    {{-- Header row --}}
                    <tr bgcolor="#E3E3E3" style="color:#222222; font-size:11px; text-align:center; height:6mm;">
                        @for ($col = 0; $col < $columnsPerSection; $col++)
                            <th width="15mm"><b>DATE</b></th>
                            <th width="25mm"><b>LOG</b></th>
                        @endfor
                    </tr>

                    {{-- Data rows vertical --}}
                    @for ($row = 0; $row < $rowsPerSection; $row++)
                        <tr>
                            @for ($col = 0; $col < $columnsPerSection; $col++)
                                @php
                                    $index = $row + $col * $rowsPerSection;
                                @endphp

                                @if ($index < count($data))
                                    <td width="20mm"
<<<<<<< HEAD
                                        style="padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                                        {{ date('j-M Y', strtotime($data[$index]->TransactionTime)) }}
                                    </td>
                                    <td width="30mm" align="center" style="font-size:9px; border:1px solid #A7A7A7;">
=======
                                        style="padding-left:1mm; font-size:10px; border:1px solid #A7A7A7;">
                                        {{ date('j-M Y', strtotime($data[$index]->TransactionTime)) }}
                                    </td>
                                    <td width="30mm" align="center" style="font-size:10px; border:1px solid #A7A7A7;">
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                        {{ $data[$index]->TransactionTime ? date('n-j > h:i A', strtotime($data[$index]->TransactionTime)) : '-- : --' }}
                                    </td>
                                @else
                                    {{-- Empty cells if no data --}}
                                    <td width="20mm" style="border:1px solid #A7A7A7;"></td>
                                    <td width="30mm" style="border:1px solid #A7A7A7;"></td>
                                @endif
                            @endfor
                        </tr>
                    @endfor


                    <tr>
                        <td width="200mm" colspan="6" align="center"
                            style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                            -------------------------------------------------- nothing follows
                            --------------------------------------------------
                        </td>
                    </tr>
                </table>
            </div>



            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border: 1px solid #7e7e7e">
                        <td width="33%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>PREPARED BY</b>
                        </td>
                        <td width="33%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>CHECKED BY</b>
                        </td>
                        <td width="33%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                            bgcolor='E3E3E3'>
                            <b>APPROVED BY</b>
                        </td>
                    </tr>

                    <tr style="border: 1px solid #7e7e7e">
                        <td width="33%" colspan="1"
                            style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                            <b>{{ $signatories->preparedBy->EmpName }}</b> <br />
                            <p style="font-size:8px!important;margin-bottom:0;">
                                {{ $signatories->preparedBy->Position }}
                            </p>
                        </td>
                        <td width="33%" colspan="1"
                            style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                            <b>{{ $signatories->checkedBy->EmpName }}</b> <br />
                            <p style="font-size:8px!important;margin-bottom:0;">
                                {{ $signatories->checkedBy->Position }}
                            </p>
                        </td>
                        <td width="33%" colspan="1"
                            style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                            <b>{{ $signatories->approvedBy->EmpName }}</b> <br />
                            <p style="font-size:8px!important;margin-bottom:0;">
                                {{ $signatories->approvedBy->Position }}</p>
                        </td>
                    </tr>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td colspan="2" style='text-align: left; width: 66%; font-size:9px;'><b>Run
                                date:<?php
                                echo date('j-F Y h:i a'); ?> | PeopleHub
                                |
                                DTR - Per Employee (SEC)</b></td>
                        <td style='text-align: right; width: 33%; font-size:9px;'><strong class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>
        </div>


    </page>
</body>

</html>
