<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>PERSONNEL RECORD - {{ $head->FullName }}</title>

@php
    $company_logos = (array) [
        'EGMPC' => 'eg_logo.png',
        'CREMATORY' => 'ecc_logo.png',
        'MORTUARY' => 'chapels.png',
        'VENTURES' => 'batven.png',
        'KIA' => 'primelegacy.png',
        'GARDEN PAWS' => 'pawcrem.png',
    ];

@endphp

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        body {
            font-family: Arial, sans-serif;
        }

        footer {
            position: fixed;
            bottom: -25px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        hr {
            border: none;
            height: 3px;
            background-color: gray;
        }
    </style>
</head>

<body>

    @php
        $row_count = 0;

        $total_pages = 1;

        $level_of_position = (array) [
            '1' => 'Executive',
            '2' => 'Managerial',
            '3' => 'Supervisory',
            '4' => 'Rank & File',
            '4.1' => 'Consultant',
        ];

        function getImage($imgsrc_png)
        {
            if (!empty($imgsrc_png) && $imgsrc_png != null) {
                // test image
                return $imgsrc_png;
            }
            // Default to NoUser.png if none are found
            return 'NoUser.png';
        }

    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            @include('InfoSheet.components.header')
        </header>

        <div width=100% style="margin-top: 35mm;">
            <table width=100%>
                {{-- Initial --}}
                <tr>
                    <td width="75%" align="left">
                        <table>
                            <tr>
                                <td style="font-size: 19px;">{{ $head->FullName }}</td>
                            </tr>
                            <tr style="font-size: 12px;">
                                <td>{{ $head->HAddr ? trim($head->HAddr) : 'No home address provided' }}</td>
                            </tr>
                            <tr style="font-size: 12px;">
                                <td>{{ $head->PAddr ? trim($head->PAddr) : 'No provincial address provided' }}</td>
                            </tr>
                            <tr style="font-size: 12px;">
                                <td>{{ $head->TelNum ? $head->TelNum : 'Contact number not provided.' }}</td>
                            </tr>
                            <tr style="font-size: 12px;">
                                <td>{{ $head->EmailAddress ? $head->EmailAddress : 'Email Address not provided.' }}</td>
                            </tr>
                        </table>
                    </td>
                    <td width="25%" align="right">
                        <table>
                            <tr>
                                <td rowspan="5"> <img src={{ getImage($head->img_src) }} height="175"
                                        width="175" /></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                {{-- POS AND ID --}}
                <tr>
                    <td width="100%" colspan="2">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width="75%" style="font-size: 17px; font-weight:bold; text-align: left;">
                        {{ $head->Position }}

                    </td>
                    <td width="25%" style="text-align: center;">
                        {{ date('y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) }}-{{ date('m', strtotime($head->DOB)) . date('y', strtotime($head->DOB)) }}-{{ $head->EmpID }}
                    </td>
                </tr>
                <tr>
                    <td width="100%" colspan="2">
                        <hr />
                    </td>
                </tr>
            </table>
        </div>


        <table width=100%>
            {{-- Second Row --}}
            <tr>
                <td width="50%" align="left">
                    <table width="100%" style="font-size: 12px; ">
                        <tr>
                            <td width="34%">GENDER</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->Sex }}</td>
                        </tr>
                        <tr>
                            <td width="34%">BIRTHDATE</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ date('F d, Y', strtotime($head->DOB)) }}</td>
                        </tr>
                        <tr>
                            <td width="34%">AGE</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->Age }}</td>
                        </tr>
                        <tr>
                            <td width="34%">PLACE OF BIRTH</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->POB }}</td>
                        </tr>
                        <tr>
                            <td width="34%">CIVIL STATUS</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->CStatus }}</td>
                        </tr>
                    </table>
                </td>
                <td width="50%" align="left">
                    <table width="100%" style="font-size: 12px; ">
                        <tr>
                            <td width="34%">DIVISION</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->Division }}</td>
                        </tr>
                        <tr>
                            <td width="34%">DEPARTMENT</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->Department }}</td>
                        </tr>
                        <tr>
                            <td width="34%">LEVEL</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $level_of_position[$head->LevelID] }}</td>
                        </tr>
                        <tr>
                            <td width="34%">EMPLOYEE STATUS</td>
                            <td width="1%">:</td>
                            <td width="65%">{{ $head->eStatus }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" width="100%">&nbsp;</td>

                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- GOVT ACCOUNTS --}}
        <hr />
        <table width="100%" style="font-size: 12px;">
            <tr>
                <td width="25%" style="text-align: center;">SSS:{{ $head->SSSNo }}</td>
                <td width="25%" style="text-align: center;">PHILHEALTH:{{ $head->PhilHealthID }}</td>
                <td width="25%" style="text-align: center;">PAG-IBIG:{{ $head->PAGNo }}</td>
                <td width="25%" style="text-align: center;">TIN:{{ $head->TIN }}</td>
            </tr>
        </table>
        <hr />
        {{-- EDUC --}}
        <table width="100%" style="font-size: 12px;">
            <tr style="font-weight:bold; font-style:italic; font-size:14px !important;">
                <td colspan="3" style="text-align: center;">HIGHEST EDUCATIONAL ATTAINMENT</td>
            </tr>
            <tr style="font-weight:bold;">
                <td width="40%" style="text-align: left;">SCHOOL</td>
                <td width="40%" style="text-align: left;">PROGRAM / COURSE</td>
                <td width="20%" style="text-align: center;">YEAR GRADUATED</td>
            </tr>

            <tr>
                <td width="40%" style="text-align: left;">{{ trim($head->School) }}</td>
                <td width="40%" style="text-align: left;">{{ trim($head->Course) }}</td>
                <td width="20%" style="text-align: center;">{{ $head->YearGrad }}</td>
            </tr>
        </table>

        {{-- RECORDS --}}
        <hr />
        <div width="100%" style="font-size:14px;">
            <p align="center">EMPLOYEE RECORD
            </p>
        </div>
        <hr />

        {{-- date of keme --}}
        <table width="100%" style="font-size: 12px; text-align:center;">
            <tr>
                <th width="33%" style="font-weight: bold; font-style:italic; font-size:14px !important;">DATE HIRED
                </th>
                <th width="34%" style="font-weight: bold; font-style:italic; font-size:14px !important;">DATE OF
                    PERMANENCY</th>
                <th width="33%" style="font-weight: bold; font-style:italic; font-size:14px !important;">DATE OF
                    SEPARATION</th>
            </tr>
            <tr>
                <th width="33%">
                    {{ str_replace([':AM', ':PM'], '', $head->dHired) ? date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) : '' }}
                </th>
                <th width="34%">{{ $head->permanency ? date('F d, Y', strtotime($head->permanency)) : '' }}</th>
                <th width="33%">{{ $head->separatedate ? date('F d, Y', strtotime($head->separatedate)) : '' }}
                </th>
            </tr>

        </table>
        {{-- Promotions --}}
        @if (count($records['promotion']) > 0)
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="6"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Records
                    </th>

                </tr>
                <tr>
                    <th width="10%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        DATE
                    </th>
                    <th width="20%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        POSITION</th>
                    <th width="15%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        DIVISION</th>
                    <th width="15%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        DEPARTMENT</th>
                    <th width="30%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        REMARKS</th>
                    <th width="10%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:right;">
                        SALARY</th>

                </tr>
                @foreach ($records['promotion'] as $record)
                    <tr>
                        <td style="text-align:center;">
                            {{ $record->dFrom ? date('m/d/Y', strtotime($record->dFrom)) : '' }}
                        </td>
                        <td style="text-align:left;">{{ $record->Positn ? trim($record->Positn) : '' }}</td>
                        <td style="text-align:left;">{{ $record->division ? trim($record->division) : '' }}</td>
                        <td style="text-align:left;">{{ $record->Department ? trim($record->Department) : '' }}</td>
                        <td style="text-align:left;">{{ $record->Remarks ? trim($record->Remarks) : '' }}</td>
                        @php
                            $userLevel = $user ? ((int) $user->LevelID === 4 ? 3 : (int) $user->LevelID) : 4;
                        @endphp

                        <td style="text-align:right;">
                            {{ $record->Salary && (int) $userLevel > $head->LevelID ? '0.00' : number_format($record->Salary, 2) }}
                        </td>
                    </tr>

                    @php
                        //check which is more then divide it by its breakpoint

                        $row_to_add = max(
                            ceil(strlen($record->Positn) / 20),
                            ceil(strlen($record->division) / 16),
                            ceil(strlen($record->Department) / 17),
                            ceil(strlen($record->Remarks) / 30),
                            1,
                        );

                        $row_count += round($row_to_add);
                    @endphp

                    @if (($row_count > 48 && $total_pages == 1) || ($total_pages == 2 && $row_count > 112))
            </table>
            @php
                $row_count = 0;
                $total_pages++;
            @endphp
            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        echo date('j-F Y h:i a'); ?> |
                                PeopleHub
                                |
                                Employee`s Personnel Record</b></td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                                data-total-pages={{ $total_pages }}></strong>
                        </td>
                    </tr>
                </table>
            </footer>
            <div style="page-break-after: always; "></div>
            <header>

                @include('InfoSheet.components.header')
            </header>
            <div width=100% style="margin-top: 35mm;"></div>
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="5"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Records
                    </th>

                </tr>
                <tr>
                    <th width="10%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        DATE
                    </th>
                    <th width="30%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        POSITION</th>
                    <th width="15%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        DEPARTMENT</th>
                    <th width="30%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        REMARKS</th>
                    <th width="15%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:right;">
                        SALARY</th>

                </tr>
        @endif
        @endforeach
        </table>
        @endif
        {{-- Seminars --}}
        @if (count($records['seminars']) > 0)
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="4"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Seminars Attended
                    </th>

                </tr>
                <tr>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Start
                        Date
                    </th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        End Date</th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Topic</th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Speaker</th>

                </tr>

                @foreach ($records['seminars'] as $record)
                    @php
                        $row_to_add = max(ceil(strlen($record->SemTitle) / 26), ceil(strlen($record->Speaker) / 35), 1);
                        $row_count += round($row_to_add);
                    @endphp

                    <tr>
                        <td style="text-align:center;">
                            {{ $record->SemDateFrom ? date('m/d/Y', strtotime($record->SemDateFrom)) : 'Not Indicated' }}
                        </td>
                        <td style="text-align:center;">
                            {{ $record->SemDateTo ? date('m/d/Y', strtotime($record->SemDateTo)) : 'Not Indicated' }}
                        </td>
                        <td style="text-align:left;">
                            {{ $record->SemTitle ? trim($record->SemTitle) : 'Not Indicated' }}
                        </td>
                        <td style="text-align:left;">{{ $record->Speaker ? trim($record->Speaker) : 'Not Indicated' }}
                        </td>

                    </tr>

                    @if (($row_count > 48 && $total_pages == 1) || ($total_pages == 2 && $row_count > 112))
            </table>
            @php
                $row_count = 0;
                $total_pages++;
            @endphp
            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        echo date('j-F Y h:i a'); ?> |
                                PeopleHub
                                |
                                Employee`s Personnel Record</b></td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                                data-total-pages={{ $total_pages }}></strong>
                        </td>
                    </tr>
                </table>
            </footer>
            <div style="page-break-after: always; "></div>
            <header>

                @include('InfoSheet.components.header')
            </header>
            <div width=100% style="margin-top: 35mm;"></div>
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="4"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Seminars Attended
                    </th>

                </tr>
                <tr>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Start
                        Date
                    </th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        End Date</th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Topic</th>
                    <th width="25%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Speaker</th>
                </tr>
        @endif
        @endforeach
        </table>
        @endif
        {{-- ee record --}}

        {{-- Awards --}}
        @if (count($records['recognition']) > 0)
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="3"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Awards and Recognitions
                    </th>

                </tr>
                <tr>
                    <th width="34%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Date
                    </th>
                    <th width="33%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Award</th>
                    <th width="33%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Remarks</th>
                </tr>

                @foreach ($records['recognition'] as $record)
                    @php

                        $row_to_add = max(ceil(strlen($record->Awards) / 45), ceil(strlen($record->remarks) / 40), 1);
                        $row_count += round($row_to_add);

                    @endphp

                    <tr>
                        <td style="text-align:center;">
                            {{ $record?->Date ? date('m/d/Y', strtotime(str_replace([':AM', ':PM'], '', $record->Date))) : 'Not Indicated' }}
                        </td>
                        <td style="text-align:left;">{{ $record->Awards ? trim($record->Awards) : 'Not Indicated' }}
                        </td>
                        <td style="text-align:left;">{{ $record->remarks ? trim($record->remarks) : 'Not Indicated' }}
                        </td>

                    </tr>

                    @if (($row_count > 48 && $total_pages == 1) || ($total_pages == 2 && $row_count > 112))
            </table>
            @php
                $row_count = 0;
                $total_pages++;
            @endphp
            <footer>
                <table class='page_footer' style='width: 100%; font-size:15px; '>
                    <tr style="border-top: solid 1px #A7A7A7;">
                        <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                        echo date('j-F Y h:i a'); ?> |
                                PeopleHub
                                |
                                Employee`s Personnel Record</b></td>
                        <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                                data-total-pages={{ $total_pages }}></strong>
                        </td>
                    </tr>
                </table>
            </footer>
            <div style="page-break-after: always; "></div>
            <header>

                @include('InfoSheet.components.header')
            </header>
            <div width=100% style="margin-top: 35mm;"></div>
            <table width="100%" style="font-size: 12px;">
                <tr>
                    <th colspan="3"
                        style="font-weight: bold; font-style:italic; font-size:16px !important;  text-align:left;">
                        Awards and Recognitions
                    </th>

                </tr>
                <tr>
                    <th width="34%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Date
                    </th>
                    <th width="33%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Award</th>
                    <th width="33%"
                        style="font-weight: bold; font-style:italic; font-size:14px !important;  text-align:center;">
                        Remarks</th>

                </tr>
        @endif
        @endforeach
        </table>
        @endif
        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 50%; font-size:9px;'><b>Run date:<?php
                    echo date('j-F Y h:i a'); ?> |
                            PeopleHub |
                            Employee`s Personnel Record</b></td>
                    <td style='text-align: right; width: 50%; font-size:9px;'><strong class="page-number"
                            data-total-pages={{ $total_pages }}></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
