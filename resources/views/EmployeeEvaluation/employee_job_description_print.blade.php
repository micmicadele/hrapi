<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>{{ $head->Positn }}</title>


<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        body {
            font-family: Arial, sans-serif;
        }

        footer {
            position: fixed;
            bottom: -70px;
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

    @endphp

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <table width=100% top='-20mm' style="margin-top: -20mm;">
                {{-- POS AND ID --}}
                <tr>
                    <td width="100%" colspan="2" style="padding:0px;">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width="100%" align="center" colspan="2" style="padding:0px;">
                        <h2 style="font-size: 18px; font-weight: bold;">JOB DESCRIPTION</h2>
                    </td>
                </tr>
                <tr>
                    <td width="100%" colspan="2" style="padding:0px;">
                        <hr />
                    </td>
                </tr>

                <tr>
                    <td colspan="2">
                        <table width="100%">
                            <tr>
                                <td width="13%">
                                    NAME
                                </td>
                                <td width="2%">
                                    :
                                </td>
                                <td width="85%">
                                    {{ ($employee['name'] ?? null) ?: 'Not Defined' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="13%">
                                    BRANCH
                                </td>
                                <td width="2%">
                                    :
                                </td>
                                <td width="85%">
                                    {{ ($employee['branch'] ?? null) ?: 'Not Defined' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="13%">
                                    DEPARTMENT
                                </td>
                                <td width="2%">
                                    :
                                </td>
                                <td width="85%">
                                    {{ ($employee['department'] ?? null) ?: 'Not Defined' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="13%">
                                    POSITION
                                </td>
                                <td width="2%">
                                    :
                                </td>
                                <td width="85%">
                                    {{ $head->Positn }}
                                </td>
                            </tr>
                            <tr>
                                <td width="13%">
                                    JOB CLASS
                                </td>
                                <td width="2%">
                                    :
                                </td>
                                <td width="85%">
                                    {{ $head->job_classification ? $head->job_classification : 'Not Defined' }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </header>

        <div width=100% style="margin-top: 20mm;">
            <table width=100% top='-20mm' style="margin-top: -20mm;">
                {{-- POS AND ID --}}
                <tr>
                    <td width="100%" colspan="2" style="padding:0px;">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td width="100%" align="center" colspan="2" style="padding:0px; font-size:12px;">
                        DUTIES AND RESPONSIBILITY
                    </td>
                </tr>
                <tr>
                    <td width="100%" colspan="2" style="padding:0px;">
                        <hr />
                    </td>
                </tr>
            </table>


            <table width=100% style="margin-top: -5px;">
                @php
                    $curr_row = 1;
                @endphp

                @if (count($jd) == 0)
                    <tr>
                        <td width="100%" align="center" style="padding:0px; font-size:13px;">
                            No Job Description Found
                        </td>
                    </tr>
                @endif

                @foreach ($jd as $detail)
                    <tr style=" font-size:12px;">
                        <td width="5%" style="padding:0px;">
                            {{ $curr_row }}.
                        </td>
                        <td width="95%" style="padding:0px; font-weight:bold; font-style:italic;">
                            {{ $detail->desc }}
                        </td>
                    </tr>
                    {{-- SUB --}}
                    @php
                        $sub_row = 'A';
                    @endphp
                    @foreach ($detail->subDescription as $sub)
                        <tr style=" font-size:11px;">
                            <td width="5%" align="right">
                                {{ $sub_row }}. &nbsp;
                            </td>
                            <td width="95%">
                                {{ $sub->desc }}
                            </td>
                        </tr>
                        @php
                            $sub_row++;

                            strlen($sub->desc) > 142 ? ($row_count += 2) : $row_count++;

                        @endphp

                        @if ($row_count >= 33)
                            @include('EmployeeEvaluation.components.jd-break')
                            @php
                                $row_count = 0;
                            @endphp
                        @endif
                    @endforeach
                    @php
                        $curr_row++;

                        strlen($detail->desc) > 142 ? ($row_count += 2) : $row_count++;

                    @endphp
                    @if ($row_count >= 33)
                        @include('EmployeeEvaluation.components.jd-break')
                        @php
                            $row_count = 0;
                        @endphp
                    @endif
                @endforeach

            </table>
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td style='text-align: left; width: 90%; font-size:9px;'><b>Run date:<?php
                    echo date('j-F Y h:i a'); ?> |
                            PeopleHub
                            |
                            JOB DESCRIPTION FOR {{ $head->Positn }}</b></td>
                    <td style='text-align: right; width: 10%; font-size:9px;'><strong class="page-number"></strong>
                    </td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
