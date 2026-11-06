<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>SUMMARY OF ACCOUNTABILITY BRANCH</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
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

        /* Enlarge the label text */
        label {
            font-size: 1.5em;
        }
    </style>
</head>
@php
    $departments = [
        'hrmd' => [
            'title' => 'HUMAN RESOURCES',
            'signatory' => 'HRMD',
        ],
        'finance' => [
            'title' => 'FINANCE & ADMINISTRATION',
            'signatory' => 'ACCOUNTANT/FINANCE & ADMIN OFFICER',
        ],
        'treasury' => [
            'title' => 'TREASURY',
            'signatory' => 'CASHIER/ACCOUNTANT/FAO',
        ],
        'operations' => [
            'title' => 'OPERATIONS',
            'signatory' => 'FUNERAL DIRECTOR',
        ],
        'sales' => [
            'title' => 'SALES & MARKETING',
            'signatory' => 'MARKETING OFFICER/SALES ADMIN OFFICER',
        ],
        'branch' => [
            'title' => 'BRANCH HEAD',
            'signatory' => 'ASST. BRANCH MANAGER/BRANCH MANAGER',
        ],
    ];
@endphp

<body>

    @foreach ($departments as $department => $details)
        <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

            <header>
                <div
                    style='text-align:center; position:absolute; width:250mm; height:12mm; left:0mm; top:0mm; padding-bottom:5px;'>
                    <img style=" margin: 5px;" src="eg_group_new.png" height="50" />

                </div>


            </header>

            <footer>
                <table class="page_footer" style="width: 100%; border-top: solid 1px #000;">
                    <tr>
                        <td style="text-align: left; width: 100%; font-size: 9px;">
                            <b>
                                PeopleHub |
                                Run date: {{ date('j-F Y h:i a') }} |
                                {{ $details['title'] }}
                            </b>
                        </td>
                    </tr>
                </table>
            </footer>

            <div style="position: relative; bottom:0mm; width:100%; font-size:9px;">

                <div style='text-align:center;  font-size:19px;'>
                    <b>BRANCH OFFICE INTER-OFFICE SUMMARY OF ACCOUNTABILITY</b>
                </div>


                <div style='text-align:left; font-size:12px; padding:2mm'>
                    <p style="text-align: justify;  margin-top:10px; width:100%;">
                        <span style="margin-left: 24px;">Mr/Ms.</span> <u
                            style="font-weight:bold;">{{ $head->Wname }}</u>
                        , <u style="font-weight:bold;"> {{ $head->Positn . ' - ' . $head->Division }}</u> will cease to
                        be
                        connected and <u style="font-weight:bold;">{{ $status->reason }}</u> with the company at the
                        close
                        of office hours on <u
                            style="font-weight:bold;">{{ date('F d, Y', strtotime($status->separation)) }}</u> before
                        final
                        payment on any amount due to employee is made, it is desired that a clearance form from
                        concerned
                        company be secured.
                    </p>

                    <span style='text-align:left; font-size:12px; padding-left:2mm; padding-right:2mm;'>
                        <p>Please indicate the status of the resigned employee on your respective department. </p>
                        <p>Thank you.</p>
                    </span>

                    <table width="100%" cellpadding="0" cellspacing="0">
                        <tr>
                            <!-- Department and remarks -->
                            <td colspan="2" width="100%" valign="top">
                                <b>{{ $details['title'] }}</b>

                                <p style="margin-top: 10px; margin-bottom: 5px;">
                                    Remarks:
                                </p>

                                @for ($i = 0; $i < 3; $i++)
                                    <div
                                        style="
                                        width: 100%;
                                        height: 22px;
                                        border-bottom: 1px solid #000;
                                    ">
                                    </div>
                                @endfor
                            </td>

                        </tr>

                        <tr>
                            <td></td>

                            <!-- Authorized signatory -->
                            <td width="30%" valign="bottom" align="center">
                                <div
                                    style="
                                        margin-top: 75px;
                                        border-top: 1px solid #000;
                                        padding-top: 3px;
                                        text-align: center;
                                        font-weight: bold;
                                    ">
                                    {{ $details['signatory'] }}
                                </div>
                            </td>
                        </tr>
                    </table>

                </div>


                <!-- footer -->

                <div style='text-align:left; font-size:12px; padding-left:2mm; padding-top:2mm; padding-right:2mm; '>
                    <p>The above said remarks from respective departments shall not discharge <u
                            style="font-weight:bold;">
                            {{ $head->Wname }}</u> from liabilities, claims or actions that may be known after the
                        execution of this summary.</p>

                    <p>I understood that this is not a waiver of the company's right to collect whatever due to me that
                        may
                        be known only after the dates indicated & that i am willing to pay said accountabilities in
                        Branch &
                        Head Office departments within ten (10) days from receipt of notice.</p>
                </div>
            </div>

            <!-- final -->
            <div style="display: flex; align-items: flex-start; font-size: 12px; padding: 1mm 2mm; ">
                <!-- Left Section -->
                <div style="text-align: left; flex: 1; ">

                    <table width="100%" style="font-weight:bold;">
                        <tr>
                            <td width="18%">SIGNATURE</td>
                            <td width="2%">:</td>
                            <td width="80%"> <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">
                                    @php
                                        for ($i = 0; $i <= 100; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp
                                </b>
                            </td>
                        </tr>
                        <tr>
                            <td width="18%">DATE</td>
                            <td width="2%">:</td>
                            <td width="80%"> <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">
                                    @php
                                        for ($i = 0; $i <= 100; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp
                                </b>
                            </td>
                        </tr>
                        <tr>
                            <td width="18%">ADDRESS</td>
                            <td width="2%">:</td>
                            <td width="80%"> <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">
                                    @php
                                        for ($i = 0; $i <= 100; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp
                                </b>
                            </td>
                        </tr>
                        <tr>
                            <td width="18%">CONTACT NO.</td>
                            <td width="2%">:</td>
                            <td width="80%">
                                <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">

                                    @php
                                        for ($i = 0; $i <= 100; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp
                                </b>
                            </td>

                        </tr>

                        <tr>
                            <td width="18%">EMP. STATUS</td>
                            <td width="2%">:</td>
                            <td width="80%">
                                <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">

                                    {{ $status->reason }}
                                    @php
                                        $len = 100 - strlen(trim($status->reason));
                                        for ($i = 0; $i <= $len; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp

                                </b>
                            </td>
                        </tr>
                        <tr>
                            <td width="18%">DATE HIRED</td>
                            <td width="2%">:</td>
                            <td width="80%">
                                <b
                                    style="text-decoration: underline; display: inline-block; min-width: 100%; text-align: justify;">
                                    {{ date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) }}
                                    @php
                                        $len =
                                            100 -
                                            strlen(
                                                trim(
                                                    date(
                                                        'F d, Y',
                                                        strtotime(str_replace([':AM', ':PM'], '', $head->dHired)),
                                                    ),
                                                ),
                                            );
                                        for ($i = 0; $i <= $len; $i++) {
                                            echo '&nbsp;';
                                        }
                                    @endphp
                                </b>
                            </td>
                        </tr>


                    </table>


                </div>

            </div>
        </page>

        @if (!$loop->last)
            <div style="page-break-after: always;"></div>
        @endif
    @endforeach

</body>

</html>
