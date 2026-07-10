<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TMANE REPORT</title>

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
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        table {

            border-collapse: collapse;

        }
    </style>
</head>
@php
    function convertHoursToReadableDays($hours)
    {
        $days = floor($hours / 8); // Calculate whole days

        return "[$days day" . ($days > 1 ? 's' : '') . ']';
    }

@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <!-- Define header and footer blocks before your content -->
        <header>
            <div
                style='color:#000000; text-align:left; position:absolute; width:185mm; height:7mm; left:16mm; top:0mm; border:solid 0px; background:#A7A7A7; font-size:18px; padding-left:10px;'>
                <b>MONTHLY ATTENDANCE SUMMARY REPORT</b>
            </div>
            <div style='position:absolute; width:15mm; height:7mm; left:0mm; top:0mm; background:#7e7e7e; '>
            </div>
            <div
                style='text-align:left; position:absolute; width:15mm; height:6mm; left:0mm; top:10mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src='eg_logo.png' height=90 width=300 />
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:right; position:absolute; width:185mm; height:6mm; left:19mm; top:30mm; border:solid 0px; font-size:12px;'>
                Period from {{ $date_period->start_period . ' to ' . $date_period->end_period }}
            </div>

        </header>

        <div id="table-container" style="position: relative; top:20mm; bottom:0mm; width:205mm; ">

            <table width="100%" style="margin-bottom:10px;">
                <tr>
                    <th width='60%' colspan="2"
                        style="padding-left:3px; border: 1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Category
                    </th>

                    <th width='13%'
                        style="padding-left:3px; border: 1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Head Office
                    </th>
                    <th width='13%'
                        style="padding-left:3px; border: 1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Branch
                    </th>
                    <th width='13%'
                        style="padding-left:3px; border: 1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                        Total
                    </th>

                </tr>


                <tr>
                    <td width='60%' colspan="2"
                        style="padding-left:3px; border: 1px solid black; text-align:left; font-size:10px;">
                        Total Monthly Average No. of Employees (TMANE)
                    </td>

                    <td width='13%'
                        style="padding-right:3px; border: 1px solid black; text-align:right; font-size:10px;">
                        {{ $tmane['ho'] }}
                    </td>
                    <td width='13%'
                        style="padding-right:3px; border: 1px solid black; text-align:right; font-size:10px;">
                        {{ $tmane['branch'] }}
                    </td>
                    <td width='13%'
                        style="padding-right:3px; border: 1px solid black; text-align:right; font-size:10px;">
                        {{ $tmane['ho'] + $tmane['branch'] }}
                    </td>

                </tr>

                @foreach ($all as $key => $row_val)
                    <tr>
                        <td width='30%'
                            style="padding-left:2px; border: 1px solid black; text-align:left; font-size:10px; font-weight:bold;">
                            {{ $key }}
                        </td>
                        <td width='30%'
                            style="padding-left:2px; border: 1px solid black; text-align:left; font-size:10px;">
                            &nbsp;
                        </td>
                        <td width='13%'
                            style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                            &nbsp;
                        </td>
                        <td width='13%'
                            style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                            &nbsp;
                        </td>
                        <td width='13%'
                            style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                            &nbsp;
                        </td>

                    </tr>

                    @foreach ($row_val['categ'] as $categ_key => $categ_val)
                        @php
                            $ho_data = $row_val['details']['ho']->$categ_key
                                ? $row_val['details']['ho']->$categ_key
                                : 0;
                            $branch_data = $row_val['details']['branch']->$categ_key
                                ? $row_val['details']['branch']->$categ_key
                                : 0;
                        @endphp
                        <tr>
                            <td width='30%'
                                style="padding-left:2px; border: 1px solid black; text-align:left; font-size:10px; font-weight:bold;">
                                &nbsp;
                            </td>
                            <td width='30%'
                                style="padding-left:2px; border: 1px solid black; text-align:left; font-size:10px;">
                                {{ $categ_val }}
                            </td>
                            <td width='13%'
                                style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                                {{ $ho_data }}
                                {{-- {{ str_contains($categ_val, 'hours') ? convertHoursToReadableDays($ho_data) : '' }} --}}
                            </td>
                            <td width='13%'
                                style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                                {{ $branch_data }}
                                {{-- {{ str_contains($categ_val, 'hours') ? convertHoursToReadableDays($branch_data) : '' }} --}}
                            </td>
                            <td width='13%'
                                style="padding-right:2px; border: 1px solid black; text-align:right; font-size:10px;">
                                {{ $ho_data + $branch_data }}
                                {{-- {{ str_contains($categ_val, 'hours') ? convertHoursToReadableDays($ho_data + $branch_data) : '' }} --}}
                            </td>

                        </tr>
                    @endforeach
                @endforeach

            </table>
        </div>


        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td width="50%" colspan="1" style="height:6mm; text-align:center; color:#222222;"
                        bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>

                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">{{ $signatories->prepared['Positn'] }}</p>
                    </td>
                    <td width="50%" colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->noted['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;margin-bottom:0;">{{ $signatories->noted['Positn'] }}</p>
                    </td>
                </tr>

                <tr style="border-top: solid 1px #A7A7A7;">
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php echo date('j-F Y h:i a'); ?> | TMANE REPORT</b></td>

                </tr>
            </table>

        </footer>
    </page>
</body>

</html>
