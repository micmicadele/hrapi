<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WAIR - FORM (A)</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }

        header {
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .logos-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .logos-wrapper img {
            height: 80px;
        }

        .title-wrapper {
            text-align: center;
            line-height: 1.2;
        }

        .title-wrapper span {
            display: block;
            font-size: 12px;
        }

        .title-wrapper .bold {
            font-weight: bold;
            font-size: 14px;
        }

        .main-title {
            margin: 15px 0;
            font-weight: bold;
            font-size: 16px;
        }

        .note {
            font-size: 11px;
            line-height: 1.4;
        }

        .wair-a {
            position: absolute;
            top: 26mm;
            right: 10px;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 10px;
            border: 2px solid black;
            background-color: white;
        }
    </style>
</head>

<body>
    <header>
        <div class="logos-wrapper">
            <table width="100%">
                <tr>
                    <td align="right" width="25%">
                        <img src="wairIMG1.png" alt="IMG 1">
                    </td>
                    <td align="center" width="50%">
                        <div class="title-wrapper">
                            <span>Republic of the Philippines</span>
                            <span>Department of Labor and Employment</span>
                            <span class="bold">BUREAU OF WORKING CONDITIONS</span>
                            <span>Manila</span>
                        </div>
                    </td>
                    <td align="left" width="25%">
                        <img src="wairIMG2.png" alt="IMG 2 ">
                    </td>
                </tr>
            </table>

        </div>

        <div class="main-title">EMPLOYER'S WORK ACCIDENT/ILLNESS REPORT</div>

        <div class="note">
            (This report shall be submitted by the employer to the DOLE every 30th of the month, with or without any
            accidents or
            reportable work-related illness, including COVID cases, through the DOLE Establishment Report System (ERS).
            This <span style="font-weight: bold;">WAIR</span> Form may also be used as a supporting document for filing
            of claims.)
        </div>

        <div class="wair-a">WAIR-A</div>
    </header>

    <div>
        <table width="100%" style="border-collapse: collapse; ">
            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    EMPLOYER
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td width="29%">1. Establishment</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">2. Address</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;&nbsp;&nbsp;Nature of Business</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">3. Name of Employer</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;&nbsp;&nbsp;Nationality</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">4. No. of Employees</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="7%">Male: </td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                        <td width="7%">Female: </td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                        <td width="7%">Total: </td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            {{-- Injured --}}
            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    INJURED/ILL PERSON (use WAIR-B for multiple injured workers)
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td width="29%">5. Name</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;</td>
                            <td width="1%">&nbsp;</td>
                            <td width="70%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="7%">Age:
                                        </td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>

                                        <td width="7%">Sex:
                                        </td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>

                                        <td width="7%">Civil Status:</td>
                                        <td width="26.3%" style="border-bottom: 1px solid black;">&nbsp;</td>

                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">6. Address</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">7. Average Weekly Wage</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">8. Length of Service prior to accident or illness</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">9. Employment Status</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">10. Occupation</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">11. Work Shift Start</td>
                            <td width="1%">:</td>
                            <td colspan="3" width="100%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="14.2%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                        <td width="14.2%">Work Shift End:
                                        </td>

                                        <td width="14.2%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                        <td width="14.2%">Hours of work/day:
                                        </td>
                                        <td width="14.2%" style="border-bottom: 1px solid black;">&nbsp;</td>

                                        <td width="14.2%">Day/Week:</td>
                                        <td width="14.2%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            {{-- Illness --}}
            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    ILLNESS
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td width="29%">12. Reportable illness</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>

                        <td width="29%">If reported illness is COVID-19, was it fatal?</td>
                        <td width="1%">&nbsp;</td>
                        <td width="70%">
                            <table style="justify-content: space-between; width: 100%;">
                                <tr>
                                    <td width="50%">Yes </td>

                                    <td width="50%">No </td>

                                </tr>
                            </table>
                        </td>
                        <tr>
                            <td width="29%">Affected worker's work location</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">Date Illness begun</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td width="29%">Days Lost</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>

                    </table>
                </td>
            </tr>
        </table>

    </div>
</body>

</html>
