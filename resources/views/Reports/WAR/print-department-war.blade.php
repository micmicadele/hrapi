<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>ACCOMPLISHMENT REPORT</title>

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
    </style>
</head>

<body>
    @foreach ($header as $key => $head)
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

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
                ];
                // initialize
                date_default_timezone_set('Asia/Hong_Kong');
            @endphp
            <!-- Define header and footer blocks before your content -->
            <header>
                @include('Reports.WAR.components.war-header', [
                    'head' => $head,
                ])
            </header>

            <div id="table-container" style="position: relative; top:50mm; bottom:0mm; width:265mm; ">
                <div
                    style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
                    <label style='color:#000000; padding:5px;'>REPORT</label>
                </div>
                <table width="100%" style="border: 1px solid black; margin-bottom:10px">
                    <tr>
                        <th width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            DATE</th>
                        <th width='5mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            &nbsp;</th>
                        <th width='210mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                            DETAILS</th>
                    </tr>
                    @php
                        $total_rows = 0;
                    @endphp
                    @foreach ($head['body'] as $details)
                        <tr>

                            <td width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
                                {{ date('l F d, Y', strtotime($details->tr_date)) }}</th>
                            <td width='5mm' height='15'
                                style="padding:5px; text-align:justify; font-size:11px; font-weight:bold;">
                                :</td>
                            <td width='210mm' height='15' style="padding:5px; text-align:justify; font-size:11px;">
                                {{ $details->accomplishment != '' ? $details->accomplishment : 'NO REPORT' }}
                            </td>
                        </tr>
                        @php
                            $total_rows += 1;
                        @endphp
                        @if ($total_rows >= 14)
                            @php
                                $total_rows = 1;
                            @endphp
                            @include('Reports.WAR.components.war-extension-header', [
                                'head' => $head,
                            ])
                        @endif
                    @endforeach

                </table>
            </div>


            @if ($key == count($header) - 1)
                <footer>
                @else
                    <footer style="page-break-after: always; ">
            @endif
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php date_default_timezone_set('Asia/Hong_Kong');
                    
                    echo date('j-F Y h:i a'); ?></b>
                    </td>
                    <td colspan="2" style='text-align: right; width: 50%; font-size:9px;'><strong
                            class="page-number"></strong>
                    </td>
                </tr>
            </table>
            </footer>
        </page>
    @endforeach
</body>

</html>
