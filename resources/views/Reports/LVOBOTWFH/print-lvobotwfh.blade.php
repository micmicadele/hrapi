<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>LVOBOTWFH REPORT</title>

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
            content: "Page: " counter(page);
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
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            $logo = 'eg_group_new.png';

            $types = (array) [
                'LV' => 'LEAVE',
                'OT' => 'OVERTIME',
                'UT' => 'UNDERTIME',
                'OBT' => 'OFFICIAL BUSINESS TRIP',
                'OBL' => 'OFFICIAL BUSINESS LUNCH',
                'CRD' => 'CHANGE REST DAY',
                'WFH' => 'WORK FROM HOME',
                'LTCONSIDERATION' => 'LATE ARRIVAL CONSIDERATION',
            ];

        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>

            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:265mm; height:8mm; left:0mm; top:17mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>LVOBOTWFH REPORT - {{ $types[$header->Type] }} &nbsp;
                </b>
            </div>


        </header>

        <div id="table-container" style="position: relative; top:15mm; bottom:0mm; width:265mm; ">
            <div
                style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                <label style='color:#000000; padding:5px;'>DETAILS</label>
            </div>
            <table width="100%" style="border: 1px solid black; margin-bottom:10px">
                <tr>
                    <th width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                        #</th>
                    <th width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                        App Date</th>
                    <th width='37mm' height='15' style=" text-align:center; font-size:12px; ">
                        From | To</th>
                    <th width='39mm' height='15' style=" text-align:center; font-size:12px; ">
                        Particulars</th>
                    <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                        1st Appr</th>
                    <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                        2nd Appr</th>
                    <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                        3rd Appr</th>
                    <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                        4th Appr</th>
                    <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                        5th Appr</th>
                    <th width='15mm' height='15' style=" text-align:center; font-size:12px; ">
                        Status</th>
                </tr>
                @php
                    $total_rows = 0;

                    $status = (array) [
                        '0' => 'Pending',
                        '1' => 'Approved',
                        '2' => 'Disapproved',
                        '99' => 'Cancelled',
                    ];
                @endphp
                @foreach ($data as $details)
                    <tr>
                        <td width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ $details->Others }}

                        </td>
                        <td width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ date('F d, Y', strtotime($details->date_filed)) }}

                        </td>
                        <td width='37mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ $details->first_date }} </br>
                            {{ $details->second_date == null ? '' : $details->second_date }}
                        </td>
                        <td width='39mm' height='15' style=" text-align:left; font-size:12px; ">
                            {{ $details->particulars }}
                        </td>
                        <td width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ trim($details->first_approver) == '0 |' ? '-' : $details->first_approver }}
                        </td>
                        <td width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ trim($details->second_approver) == '0 |' ? '-' : $details->second_approver }}
                        </td>
                        <td width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ trim($details->third_approver) == '0 |' ? '-' : $details->third_approver }}
                        </td>
                        <td width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ trim($details->fourth_approver) == '0 |' ? '-' : $details->fourth_approver }}
                        </td>
                        <td width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            {{ trim($details->fifth_approver) == '0 |' ? '-' : $details->fifth_approver }}
                        </td>
                        <td width='15mm' height='15' style=" text-align:center; font-size:12px; color: white; ">
                            <div class="chip"> {{ $status[$details->is_deleted == 1 ? '99' : $details->status] }}
                            </div>
                        </td>
                    </tr>

                    @php
                        $total_rows++;

                        if (strlen($details->particulars) >= 20) {
                            $total_rows += max(1, ceil(strlen($details->particulars) / 21));
                        }

                    @endphp

                    @if ($total_rows == 35)
                        @php
                            $total_rows = 0;
                        @endphp
            </table>
        </div>
        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run date:<?php echo date('j-F Y h:i a'); ?>
                            |
                            LVOBOTWFH Report | {{ $header->start_date }} - {{ $header->end_date }}</b></td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
        <div style="page-break-after: always"></div>

        {{-- header --}}
        <header>
            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src={{ $logo }} height=70 />
            </div>

            <div
                style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:265mm; height:8mm; left:0mm; top:17mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>LVOBOTWFH REPORT - {{ $types[$header->Type] }} &nbsp;
                </b>
            </div>
            <div id="table-container" style="position: relative; top:30mm; bottom:0mm; width:265mm; ">
                <div
                    style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                    <label style='color:#000000; padding:5px;'>DETAILS</label>
                </div>
                <table width="100%" style="border: 1px solid black; margin-bottom:10px">
                    <tr>
                        <th width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                            #</th>
                        <th width='28mm' height='15' style=" text-align:center; font-size:12px; ">
                            App Date</th>
                        <th width='37mm' height='15' style=" text-align:center; font-size:12px; ">
                            From | To</th>
                        <th width='38mm' height='15' style=" text-align:center; font-size:12px; ">
                            Particulars</th>
                        <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            1st Appr</th>
                        <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            2nd Appr</th>
                        <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            3rd Appr</th>
                        <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            4th Appr</th>
                        <th width='21mm' height='15' style=" text-align:center; font-size:12px; ">
                            5th Appr</th>
                        <th width='15mm' height='15' style=" text-align:center; font-size:12px; ">
                            Status</th>
                    </tr>
                    @endif
                    @endforeach

                </table>
            </div>


            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>PeopleHub | Run date:<?php echo date('j-F Y h:i a'); ?>
                                |
                                LVOBOTWFH Report | {{ $header->start_date }} - {{ $header->end_date }}</b></td>
                        <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                                class="page-number"></strong>
                        </td>
                    </tr>
                </table>
            </footer>
    </page>
</body>

</html>
