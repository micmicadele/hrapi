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
            content: "Page: " counter(page) " / " attr(data-total-pages);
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

            {{-- right side --}}
            <div style='position:absolute; right:2mm; top:12mm; font-size:12px;'>
                <strong>{{ ucwords(strtolower($head->fullname)) }}</strong>
            </div>

            <div style='position:absolute; width:200mm; height:7mm; left:0mm; top:30mm;'>
                <table cellspacing='0' cellpadding='0' style='border:1px solid #7e7e7e; font-size:11px;' width="100%">
                    <tr>
                        <th width="20mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>DATE</b>
                        </th>
                        <th width="45mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="45mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                        <th width="45mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>IN</b>
                        </th>
                        <th width="45mm" style="font-size:11px; height:6mm; text-align:center; color:#222222;"
                            align='center' bgcolor='E3E3E3'>
                            <b>OUT</b>
                        </th>
                    </tr>


                    @foreach ($data->rows as $dt)
                        <tr style="border:1px solid #A7A7A7; font-weight:bolder; {{ $style }}">

                            <td width="20mm" align="left"
                                style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                                {{ date('j-M Y', strtotime($row->trdate)) }}
                            </td>
                            <td width="45mm" align="center"
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7">
                                {{ $row->in1 ? date('n-j > h:i A', strtotime($row->in1)) : '-- : --' }} -
                                {{ $row->in1Loc }}
                            </td>
                            <td width="45mm" align="center"
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->out1 ? date('n-j > h:i A', strtotime($row->out1)) : '-- : --' }} -
                                {{ $row->out1Loc }}
                            </td>
                            <td width="45mm" align="center"
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->in2 ? date('n-j > h:i A', strtotime($row->in2)) : '-- : --' }} -
                                {{ $row->in2Loc }}
                            </td>
                            <td width="45mm" align="center"
                                style="padding-top:1mm; font-size:9px; border:1px solid #A7A7A7 ">
                                {{ $row->out2 ? date('n-j > h:i A', strtotime($row->out2)) : '-- : --' }} -
                                {{ $row->out2Loc }}
                            </td>

                        </tr>
                    @endforeach

                    <tr>
                        <td width="200mm" align="center"
                            style="padding-top:1mm; padding-left:1mm; font-size:9px; border:1px solid #A7A7A7;">
                            -------------------------------------------------- nothing follows
                            --------------------------------------------------
                        </td>
                    </tr>
                </table>
            </div>



            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        echo date('j-F Y h:i a'); ?> | HRv2
                                |
                                DTR - Per Employee</b></td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                                data-total-pages={{ 1 }}></strong>
                        </td>
                    </tr>
                </table>
            </footer>
        </div>


    </page>
</body>

</html>
