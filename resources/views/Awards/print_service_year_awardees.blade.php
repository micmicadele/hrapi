<!DOCTYPE html>

<html lang="en">
<meta charset="UTF-8" />
<title>SERVICE YEAR AWARDEES</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css" />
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
    </style>
</head>

<body>
    <page backtop="35mm" backbottom="5mm" backleft="1mm" backright="1mm">
        <header>
            <div
                style="
                        text-align: left;
                        position: absolute;
                        width: 200mm;
                        height: 10mm;
                        left: 0mm;
                        top: 0mm;
                        border: solid 0px;
                        font-size: 22px;
                    ">
                <img style="margin: 5px" src="eg_logo.png" height="70" />
            </div>

            <div
                style="
                        color: #222222;
                        text-align: center;
                        position: absolute;
                        width: 200mm;
                        height: 8mm;
                        left: 0mm;
                        top: 18mm;
                        border: solid 0px;
                        background: #e0dede;
                        font-size: 18px;
                    ">
                <b>HUMAN RESOURCES MANAGEMENT</b>
            </div>
            <div
                style="
                        position: absolute;
                        width: 18mm;
                        height: 8mm;
                        left: 0mm;
                        top: 18mm;
                        background: #7e7e7e;
                    ">
            </div>
            <div
                style="
                        position: absolute;
                        width: 18mm;
                        height: 8mm;
                        right: 0mm;
                        top: 18mm;
                        background: #7e7e7e;
                    ">
            </div>
            <div
                style="
                        text-align: left;
                        position: absolute;
                        width: 200mm;
                        height: 8mm;
                        left: 0mm;
                        top: 30mm;
                        border: solid 0px;
                        font-size: 14px;
                        font-weight: bold;
                    ">
                Below are employees who, according to our records, have demonstrated dedication and hard work. They are
                long-serving employees who have been with the company for a considerable amount of time and deserve
                recognition.
                <hr
                    style="
                            border: none;
                            height: 2px;
                            background-color: black;
                        " />
            </div>
        </header>

        <div id="table-container" style="position: relative; top: 35mm; bottom: 0mm; width: 200mm">
            <table width="100%"
                style="font-size: 16px; position: relative; font-weight: bold; border-collapse: collapse;">
                @php
                    $total_rows = 0;

                @endphp
                @foreach ($awardees as $index => $row)
                    <tr>
                        <td width="40mm" align="left" style="font-size: 13px;">
                            {{ $row['division'] }}
                        </td>
                        <td width="160mm" align="left" style="padding: 1px 0 1px 0; font-size: 11px;">
                            <table width="100%"
                                style="font-size: 9px!important; position: relative; font-weight: bold; border-collapse: collapse; ">
                                <tr style="font-weight:bold; ">
                                    <th width="35%" align="left">
                                        NAME
                                    </th>
                                    <th width="35%" align="left">
                                        POSITION
                                    </th>
                                    <th width="15%" align="left">
                                        YEARS
                                    </th>
                                    <th width="15%" align="left">
                                        HIRE DATE
                                    </th>
                                </tr>
                                @foreach ($row['awardees'] as $employee)
                                    <tr>
                                        <td width="35%" align="left">
                                            {{ $employee['Wname'] }}
                                        </td>
                                        <td width="35%" align="left">
                                            {{ $employee['Positn'] }}
                                        </td>
                                        <td width="15%" align="left">
                                            {{ $employee['yrs_in_service'] }}
                                        </td>
                                        <td width="15%" align="left">
                                            {{ date('F, d Y', strtotime($employee['dHired'])) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>
                    @php
                        $total_rows += count($row['awardees']);
                    @endphp
                    @if ($total_rows < 23)
                        <tr style="height: 5px;">
                            <td colspan="2" style="border-bottom: 1px solid #000;"></td>
                        </tr>
                    @endif

                    @if ($total_rows > 23)
                        @php
                            $total_rows = 1;
                        @endphp

                        <div style="position: fixed; bottom: 10px; left: 0px; right: 0px; height: 50px;">
                            <table class='page_footer' style='width: 100%; font-size:12px;'>
                                <tr>
                                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                                            date:<?php
                                            echo date('j-F Y h:i a'); ?></b></td>
                                    <td style='text-align: right; width: 50%; font-size:9px;'><strong
                                            class="page-number"></strong>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div
                            style="
                                text-align: left;
                                position: absolute;
                                width: 200mm;
                                height: 0mm;
                                left: 0mm;

                                border: solid 0px;
                                font-size: 14px;
                                font-weight: bold;
                            ">

                            <hr
                                style="
                                    border: none;
                                    height: 2px;
                                    background-color: black;
                                " />
                        </div>
                        <div style="page-break-after: always;"></div>

                        <div
                            style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:-50mm; border:solid 0px; font-size:22px;'>
                            <img style="margin: 5px;" src="eg_logo.png" height=70 />
                        </div>

                        <div
                            style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:-33mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                            <b>HUMAN RESOURCES MANAGEMENT</b>
                        </div>
                        <div
                            style='position:absolute; width:18mm; height:8mm; left:0mm; top:-33mm;; background:#7e7e7e; '>
                        </div>
                        <div
                            style='position:absolute; width:18mm; height:8mm; right:0mm; top:-33mm;; background:#7e7e7e; '>
                        </div>
                        <div
                            style="
        text-align: left;
        position: absolute;
        width: 200mm;
        height: 8mm;
        left: 0mm;
        top: -23mm;
        border: solid 0px;
        font-size: 14px;
        font-weight: bold;
    ">
                            Below are employees who, according to our records, have demonstrated dedication and hard
                            work. They are long-serving employees who have been with the company for a considerable
                            amount of time and deserve recognition.
                            <hr
                                style="
            border: none;
            height: 2px;
            background-color: black;
        " />
                        </div>
                    @endif
                @endforeach
            </table>

        </div>

        <footer>
            <table class="page_footer" style="width: 100%; font-size: 12px">

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="2" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                </tr>
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="2"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->prepared['Positn'] }}</p>
                    </td>
                </tr>
                <tr>

                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?></b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
