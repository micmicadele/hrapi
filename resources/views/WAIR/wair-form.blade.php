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
        <p style="text-align: right; font-size:10px; margin:0;">if illness, fill only gray blanks
        </p>
        <p style="text-align: right; font-size:10px; margin:0;">If injury, complete fill in all
            blanks as
            appropriate</p>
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
            reportable work-related illness, including COVID cases, through the DOLE Establishment Report System
            (ERS).
            This <span style="font-weight: bold;">WAIR</span> Form may also be used as a supporting document for
            filing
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
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->establishment }}
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">2. Address</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->address }}</td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;&nbsp;&nbsp;Nature of Business</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
                                {{ $data->nature_of_business }}
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">3. Name of Employer</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->name_of_employer }}
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;&nbsp;&nbsp;Nationality</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->nationality }}</td>
                        </tr>
                        <tr>
                            <td width="29%">4. No. of Employees</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="7%">Male: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->no_of_male_employees }}</td>
                                        <td width="7%">Female: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->no_of_female_employees }}</td>
                                        <td width="7%">Total: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->no_of_male_employees + $data->no_of_female_employees }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            {{-- Injured --}}
<<<<<<< HEAD
=======
            @php $firstBody = $data->body->first(); @endphp
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    INJURED/ILL PERSON (use WAIR-B for multiple injured workers)
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td width="29%">5. Name</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->name }}
=======
                                {{ $firstBody->name ?? '' }}
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">&nbsp;</td>
                            <td width="1%">&nbsp;</td>
                            <td width="70%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="7%">Age: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ $data->body[0]->age }}</td>
                                        <td width="7%">Sex: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->body[0]->sex }}</td>
                                        <td width="7%">Civil Status:</td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->body[0]->civil_status }}</td>
=======
                                            {{ $firstBody->age ?? '' }}</td>
                                        <td width="7%">Sex: </td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody->sex ?? '' }}</td>
                                        <td width="7%">Civil Status:</td>
                                        <td width="26.3%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody->civil_status ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">6. Address</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->address }}</td>
=======
                                {{ $firstBody->address ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>
                        <tr>
                            <td width="29%">7. Average Weekly Wage</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->avg_weekly_wage }}</td>
=======
                                {{ $firstBody->avg_weekly_wage ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>
                        <tr>
                            <td width="29%">8. Length of Service prior to accident or illness</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->length_of_service }}</td>
=======
                                {{ $firstBody->length_of_service ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>
                        <tr>
                            <td width="29%">9. Employment Status</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->employment_status }}</td>
=======
                                {{ $firstBody->employment_status ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>
                        <tr>
                            <td width="29%">10. Occupation</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->occupation }}</td>
=======
                                {{ $firstBody->occupation ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>
                        <tr>
                            <td width="29%">11. Work Shift Start</td>
                            <td width="1%">:</td>
                            <td colspan="3" width="100%">
                                <table style="justify-content: space-between; width: 100%;">
                                    <tr>
                                        <td width="14.2%" style="text-align:center; border-bottom: 1px solid black;">
                                            &nbsp;</td>
                                        <td width="14.2%">Work Shift End:
                                        </td>
                                        <td width="14.2%" style="text-align:center; border-bottom: 1px solid black;">
                                            &nbsp;</td>
                                        <td width="14.2%">Hours of work/day: </td>
                                        <td width="14.2%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ $data->body[0]->hours_worked_per_day }}</td>
=======
                                            {{ $firstBody->hours_worked_per_day ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                        <td width="14.2%">Day/Week:</td>
                                        <td width="14.2%" style="text-align:center; border-bottom: 1px solid black;">
                                            &nbsp;</td>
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
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ $data->body[0]->reportable_illness }}</td>
=======
                                {{ $firstBody->reportable_illness ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>

                        <td width="29%">If reported illness is COVID-19, was it fatal?</td>
                        <td width="1%">:</td>
                        <td width="70%">
                            <table style="width: 30%; align-items:left;">
                                <tr>
                                    <td>
                                        <input type="checkbox" id="yes" name="yes" value="Yes">
                                    </td>
                                    <td>
                                        <label for="yes">Yes</label>
                                    </td>
                                    <td>
                                        <input type="checkbox" id="no" name="no" value="No">
                                    </td>
                                    <td>
                                        <label for="no">No</label>
                                    </td>

                                </tr>
                            </table>
                        </td>
                        <tr>
                            <td width="29%">13. Affected worker's work location</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
                                <table style="width: 100%; align-items:left;">
                                    <tr>
                                        <td>
                                            <input type="checkbox" id="onsite" name="onsite" value="onsite">
                                        </td>
                                        <td>
                                            <label for="onsite">Physically Reporting to Work</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="alternative" name="alternative"
                                                value="alternative">
                                        </td>
                                        <td>
                                            <label for="alternative">In Alternative Work Arrangement</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="hybrid" name="hybrid" value="hybrid">
                                        </td>
                                        <td>
                                            <label for="hybrid">Hybrid/Combination</label>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">14. Date Illness begun</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="width: 100%; align-items:left;">
                                    <tr>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ date('m/d/Y', strtotime($data->body[0]->date_of_illness)) }}</td>
                                        <td width="33%" style="text-align:right;">Date Returned to Work:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ date('m/d/Y', strtotime($data->body[0]->date_returned_to_work_due_to_illness)) }}
=======
                                            {{ $firstBody?->date_of_illness ? date('m/d/Y', strtotime($firstBody->date_of_illness)) : '' }}</td>
                                        <td width="33%" style="text-align:right;">Date Returned to Work:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody?->date_returned_to_work_due_to_illness ? date('m/d/Y', strtotime($firstBody->date_returned_to_work_due_to_illness)) : '' }}
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">15. Days Lost</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
                                <table style="width: 100%; align-items:left;">
                                    <tr>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ $data->body[0]->days_lost_due_to_illness }}</td>
                                        <td width="33%" style="text-align:right;">and/or Days Charged:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->body[0]->days_charged_due_to_illness }}</td>
=======
                                            {{ $firstBody->days_lost_due_to_illness ?? '' }}</td>
                                        <td width="33%" style="text-align:right;">and/or Days Charged:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody->days_charged_due_to_illness ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                    </tr>
                                </table>
                            </td>
                        </tr>

                    </table>
                </td>
            </tr>

            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    ACCIDENT
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">
                        <tr>
                            <td width="29%">16. Date of accident</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                {{ date('m/d/Y', strtotime($data->date_of_incident)) }}</td>
=======
                                {{ $data->date_of_incident ? date('m/d/Y', strtotime($data->date_of_incident)) : '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        </tr>

                        <td width="29%">17. The accident involved</td>
                        <td width="1%">:</td>
                        <td width="70%">
                            <table style="width: 50%; align-items:left;">
                                <tr>
                                    <td>
                                        <input type="checkbox" id="personal" name="personal" value="personal">
                                    </td>
                                    <td>
                                        <label for="personal">Personal Injury</label>
                                    </td>
                                    <td>
                                        <input type="checkbox" id="property" name="property" value="property">
                                    </td>
                                    <td>
                                        <label for="property">Property Damage</label>
                                    </td>

                                </tr>
                            </table>
                        </td>

                        <tr>
                            <td colspan="3">18. Description of accident (Give full details on how accident
                                occured)
                            </td>

                        </tr>

                        <tr>
                            <td colspan="3" style="border-bottom: 1px solid black;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan="3" width=100%>
                                <table style="width: 100%; align-items:left;">
                                    <tr>

                                        <td width="50%">
                                            19. Was injured during regular part of job at time of
                                            accident:
                                        </td>
                                        <td style="border-bottom: 1px solid black;">&nbsp;</td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            <table style="width: 100%; align-items:left;">
                                                <td width="10%">
                                                    If not, why?
                                                </td>
                                                <td width="90%" style="border-bottom: 1px solid black;">&nbsp;
                                                </td>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            </td>

                        </tr>
                    </table>
                </td>
            </tr>

            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    NATURE & EXTENT OF INJURY/IES
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">

                        <tr>
                            <td colspan="3">20. Extent of disability</td>
                        </tr>
                        <tr>
                            <td colspan="3" width="100%">
                                <table style="width: 100%; align-items:left;">
                                    <tr>

                                    </tr>
                                    <tr>
                                        <td>
                                            <input type="checkbox" id="medical" name="medical" value="medical">
                                        </td>
                                        <td>
                                            <label for="medical">Medical Treatment</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="fatal" name="fatal" value="fatal">
                                        </td>
                                        <td>
                                            <label for="fatal">Fatal</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="perm_partial" name="perm_partial"
                                                value="perm_partial">
                                        </td>
                                        <td>
                                            <label for="perm_partial">Permanent Partial</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="temp_total" name="temp_total"
                                                value="temp_total">
                                        </td>
                                        <td>
                                            <label for="temp_total">Temporary Total</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="perm_total" name="perm_total"
                                                value="perm_total">
                                        </td>
                                        <td>
                                            <label for="perm_total">Permanent Total</label>
                                        </td>

                                    </tr>
                                </table>
                            </td>
                        </tr>

                        <tr>
                            <td width="29%">21. Nature of Injury</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="width: 35%; align-items:left;">
                                    <tr>
                                        <td style="text-align:center; border-bottom: 1px solid black;">
                                            (see ILO reference tab)</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" width="100%">
                                <table style="width: 100%; align-items:left;">
                                    <tr>

                                        <td colspan="12">Part/s of Body affected</td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <input type="checkbox" id="head" name="head" value="head">
                                        </td>
                                        <td>
                                            <label for="head">Head</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="chest" name="chest" value="chest">
                                        </td>
                                        <td>
                                            <label for="chest">Chest</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="leftarm" name="leftarm" value="leftarm">
                                        </td>
                                        <td>
                                            <label for="leftarm">Left Arm</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="rightarm" name="rightarm" value="rightarm">
                                        </td>
                                        <td>
                                            <label for="rightarm">Right Arm</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="groin" name="groin" value="groin">
                                        </td>
                                        <td>
                                            <label for="groin">Groin</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="leftleg" name="leftleg" value="leftleg">
                                        </td>
                                        <td>
                                            <label for="leftleg">Left Leg</label>
                                        </td>

                                    </tr>

                                    <tr>
                                        <td>
                                            <input type="checkbox" id="frontneck" name="frontneck"
                                                value="frontneck">
                                        </td>
                                        <td>
<<<<<<< HEAD
                                            <label for="frontneck">Font Neck</label>
=======
                                            <label for="frontneck">Front Neck</label>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                        </td>
                                        <td>
                                            <input type="checkbox" id="abdomen" name="abdomen" value="abdomen">
                                        </td>
                                        <td>
                                            <label for="abdomen">Abdomen</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="leftforearm" name="leftforearm"
                                                value="leftforearm">
                                        </td>
                                        <td>
                                            <label for="leftforearm">Left Forearm</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="rightforearm" name="rightforearm"
                                                value="rightforearm">
                                        </td>
                                        <td>
                                            <label for="rightforearm">Right Forearm</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="buttocks" name="buttocks" value="buttocks">
                                        </td>
                                        <td>
                                            <label for="buttocks">Buttocks</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="leftfoot" name="leftfoot" value="leftfoot">
                                        </td>
                                        <td>
                                            <label for="leftfoot">Left Foot</label>
                                        </td>

                                    </tr>

                                    <tr>
                                        <td>
                                            <input type="checkbox" id="backneck" name="backneck" value="backneck">
                                        </td>
                                        <td>
                                            <label for="backneck">Back Neck</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="upperback" name="upperback"
                                                value="upperback">
                                        </td>
                                        <td>
                                            <label for="upperback">Upper Back</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="lefthand" name="lefthand" value="lefthand">
                                        </td>
                                        <td>
                                            <label for="lefthand">Left Hand</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="righthand" name="righthand"
                                                value="righthand">
                                        </td>
                                        <td>
                                            <label for="righthand">Right Hand</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="leftthigh" name="leftthigh"
                                                value="leftthigh">
                                        </td>
                                        <td>
                                            <label for="leftthigh">Left Thigh</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="rightleg" name="rightleg" value="rightleg">
                                        </td>
                                        <td>
                                            <label for="rightleg">Right Leg</label>
                                        </td>

                                    </tr>

                                    <tr>
                                        <td colspan="2">
                                            &nbsp;
                                        </td>
                                        <td>
                                            <input type="checkbox" id="lowerback" name="lowerback"
                                                value="lowerback">
                                        </td>
                                        <td>
                                            <label for="lowerback">Lower Back</label>
                                        </td>
                                        <td colspan="4">
                                            &nbsp;
                                        </td>
                                        <td>
                                            <input type="checkbox" id="rightthigh" name="rightthigh"
                                                value="rightthigh">
                                        </td>
                                        <td>
                                            <label for="rightthigh">Right Thigh</label>
                                        </td>
                                        <td>
                                            <input type="checkbox" id="Right Foot" name="Right Foot"
                                                value="Right Foot">
                                        </td>
                                        <td>
                                            <label for="Right Foot">Right Foot</label>
                                        </td>

                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">22. Date Disability Begun</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="width: 100%; align-items:left;">
                                    <tr>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ $data->body[0]->days_lost_due_to_disability }}</td>
                                        <td width="33%" style="text-align:right;">Date Returned to Work:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ date('m/d/Y', strtotime($data->body[0]->date_returned_to_work_due_to_disability)) }}
=======
                                            {{ $firstBody?->date_of_accident ? date('m/d/Y', strtotime($firstBody->date_of_accident)) : '' }}</td>
                                        <td width="33%" style="text-align:right;">Date Returned to Work:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody?->date_returned_to_work_due_to_disability ? date('m/d/Y', strtotime($firstBody->date_returned_to_work_due_to_disability)) : '' }}
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td width="29%">23. Days Lost</td>
                            <td width="1%">:</td>
                            <td width="70%">
                                <table style="width: 100%; align-items:left;">
                                    <tr>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
<<<<<<< HEAD
                                            {{ $data->body[0]->days_lost_due_to_disability }}</td>
                                        <td width="33%" style="text-align:right;"> and/or Days Charged:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $data->body[0]->days_charged_due_to_disability }}</td>
=======
                                            {{ $firstBody->days_lost_due_to_disability ?? '' }}</td>
                                        <td width="33%" style="text-align:right;"> and/or Days Charged:
                                        </td>
                                        <td width="33%" style="text-align:center; border-bottom: 1px solid black;">
                                            {{ $firstBody->days_charged_due_to_disability ?? '' }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>

            <tr style="border-bottom: 2px solid black;">
                <td width="15%" style="font-size:13px;">
                    CAUSE OF ACCIDENT
                </td>
                <td width="85%" style="font-size:11px;">
                    <table width="100%" style="border-collapse: collapse;">

                        <tr>
                            <td width="29%">24. The Agency Involved</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">(i.e Machine, equipment,
                                chemical) {{ $data->agency_involved }}</td>
                        </tr>

                        <tr>
                            <td width="29%">25. The Agency part involved</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">(Specific part of
                                equipment/machine) {{ $data->agency_part_involved }}</td>
                        </tr>

                        <tr>
                            <td width="29%">26. Accident Type</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">(see ILO reference tab)
                                {{ $data->accident_type }}
                            </td>
                        </tr>


                        <tr>
                            <td width="29%">27. Unsafe Mechanical of Physical Condition</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->unsafe_condition }}
                            </td>
                        </tr>


                        <tr>
                            <td width="29%">28. The unsafe act</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">{{ $data->unsafe_act }}</td>
                        </tr>


                        <tr>
                            <td width="29%">29. Contributing Factor</td>
                            <td width="1%">:</td>
                            <td width="70%" style="border-bottom: 1px solid black;">
                                {{ $data->contributing_factor }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- second page --}}
        <div style="page-break-after: always;"></div>
        <div>
            <p style="text-align: right; font-size:10px; margin:0;">if illness, fill only gray blanks
            </p>
            <p style="text-align: right; font-size:10px; margin:0;">If injury, complete fill in all
                blanks as
                appropriate</p>

            <table width="100%" style="border-collapse: collapse; ">
                <tr style="border-bottom: 2px solid black;">
                    <td width="15%" style="font-size:13px;">
                        CONTROL / PREVENTIVE MEASURES
                    </td>
                    <td width="85%" style="font-size:11px;">
                        <table width="100%" style="border-collapse: collapse;">
                            <tr>
                                <td width="29%">30. Preventive measures (taken or recommended)</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->preventive_measures }}</td>
                            </tr>

                            <tr>
                                <td width="29%">31. Mechanical guards, personal protective equipment and other
                                    safeguards</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->protective_equipment }}</td>
                            </tr>

                            <tr>
                                <td width="29%">32. Were all safeguards in use?</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>
                                            <td width="7%">
<<<<<<< HEAD
                                                <input type="checkbox" id="yes" name="yes" value="yes">
                                            </td>
                                            <td width="7%">
                                                <label for="yes">Yes</label>
                                            </td>
                                            <td width="7%">
                                                <input type="checkbox" id="no" name="no" value="no">
                                            </td>
                                            <td width="7%">
                                                <label for="no">No</label>
=======
                                                <input type="checkbox" id="safeguards_yes" name="safeguards_yes" value="yes" {{ $data->protective_equipment_is_used ? 'checked' : '' }}>
                                            </td>
                                            <td width="7%">
                                                <label for="safeguards_yes">Yes</label>
                                            </td>
                                            <td width="7%">
                                                <input type="checkbox" id="safeguards_no" name="safeguards_no" value="no" {{ !$data->protective_equipment_is_used ? 'checked' : '' }}>
                                            </td>
                                            <td width="7%">
                                                <label for="safeguards_no">No</label>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                                            </td>

                                            <td width="20%" style="text-align: right;">If not, why?</td>
                                            <td width="52%" style="border-bottom: 1px solid black;">&nbsp;</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr>
                                <td colspan="3">33. Control instituted:</td>
                            </tr>
                            <tr>
                                <td width="29%">Engineering</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>
                                            <td width="60%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_engineering }}</td>
                                            <td width="10%" style="text-align: right;">Cost</td>
                                            <td width="30%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_cost_engineering }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td width="29%">Administrative</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>
                                            <td width="60%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_administrative }}</td>
                                            <td width="10%" style="text-align: right;">Cost</td>
                                            <td width="30%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_cost_administrative }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                            <tr>
                                <td width="29%">PPE</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>
                                            <td width="60%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_others }}</td>
                                            <td width="10%" style="text-align: right;">Cost</td>
                                            <td width="30%" style="border-bottom: 1px solid black;">
                                                {{ $data->control_measures_cost_others }}</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>


                <tr style="border-bottom: 2px solid black;">
                    <td width="15%" style="font-size:13px;">
                        MANPOWER
                    </td>
                    <td width="85%" style="font-size:11px;">
                        <table width="100%" style="border-collapse: collapse;">
                            <tr>
                                <td width="29%">34. Compensation</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">{{ $data->compensation }}
                                </td>
                            </tr>
                            <tr>
                                <td width="29%">35. Medical and Hospitalization</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->medical_and_hospitalization }}</td>
                            </tr>
                            <tr>
                                <td width="29%">36. Burial</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->burial_expenses }}</td>
                            </tr>
                            <tr>
                                <td width="29%">37. Time lost on day of injury</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td width="15%" style="text-align: right;">
                                                Hours:
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_lost_on_day_of_accident_hours }}</td>
                                            <td width="15%" style="text-align: right;">
                                                Mins:
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_lost_on_day_of_accident_mins }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>
                            <tr>
                                <td width="29%">38. Time lost on Subsequent days (treatment or other reasons)
                                </td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td width="15%" style="text-align: right;">
                                                Hours:
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_lost_on_subsequent_days_hours }}</td>
                                            <td width="15%" style="text-align: right;">
                                                Mins:
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_lost_on_subsequent_days_mins }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>
                            <tr>
                                <td width="29%">39. Time on light work or reduced output</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td colspan="2" width="50%" style="text-align: right;">
                                                &nbsp;
                                            </td>

                                            <td width="15%" style="text-align: right;">
                                                Day (s):
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_on_light_work_days }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" width="30%">&nbsp;</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>
                                            <td width="10%">&nbsp;</td>
                                            <td width="25%" style="text-align: right;">
                                                Percent Output:
                                            </td>
                                            <td width="65%" style="border-bottom: 1px solid black;">
                                                {{ $data->time_on_light_work_percentage }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>


                        </table>
                    </td>
                </tr>

                <tr>
                    <td width="15%" style="font-size:13px;">
                        MACHINERY AND TOOLS
                    </td>
                    <td width="85%" style="font-size:11px;">
                        <table width="100%" style="border-collapse: collapse;">
                            <tr>
                                <td width="29%">40. Damage to Machinery and Tools (Describe)</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->damage_on_machinery }}</td>
                            </tr>

                            <tr style="border-bottom: 1px solid black; height:25px;">
                                <td colspan="3">&nbsp;</td>
                            </tr>

                            <tr>
                                <td width="29%">41. Cost of repair or replacement</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
<<<<<<< HEAD
                                    {{ $data->cost_of_materials }}</td>
=======
                                    {{ $data->cost_of_repair }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                            </tr>
                            <tr>
                                <td width="29%">42. Lost Production Time</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td colspan="2" width="50%"
                                                style="text-align: right;border-bottom: 1px solid black;">
                                                {{ $data->lost_production }}
                                            </td>

                                            <td width="15%" style="text-align: right;">
                                                Cost
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->lost_production_cost }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>


                        </table>
                    </td>
                </tr>

                <tr style="border-bottom: 2px solid black;">
                    <td width="15%" style="font-size:13px;">
                        MATERIALS
                    </td>
                    <td width="85%" style="font-size:11px;">
                        <table width="100%" style="border-collapse: collapse;">
                            <tr>
                                <td width="29%">43. Damage to Materials (Describe)</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->damage_to_materials }}</td>
                            </tr>

                            <tr style="border-bottom: 1px solid black; height:25px;">
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr>
                                <td width="29%">44. Cost of repair or replacement</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->cost_of_materials }}</td>
                            </tr>
                            <tr>
                                <td width="29%">45. Lost Production Time</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td colspan="2" width="50%"
                                                style="text-align: right;border-bottom: 1px solid black;">
                                                {{ $data->lost_production_materials }}
                                            </td>

                                            <td width="15%" style="text-align: right;">
                                                Cost
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->lost_production_materials_cost }}</td>
                                        </tr>

                                    </table>

                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr style="border-bottom: 2px solid black;">
                    <td width="15%" style="font-size:13px;">
                        EQUIPMENT
                    </td>
                    <td width="85%" style="font-size:11px;">
                        <table width="100%" style="border-collapse: collapse;">
                            <tr>
                                <td width="29%">46. Damage to Equipment (Describe)</td>
                                <td width="1%">:</td>
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->damage_to_equipment }}</td>
                            </tr>

                            <tr style="border-bottom: 1px solid black; height:25px;">
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr>
                                <td width="29%">47. Cost of repair or replacement</td>
                                <td width="1%">:</td>
<<<<<<< HEAD
                                <td width="70%" style="border-bottom: 1px solid black;">&nbsp;</td>
=======
                                <td width="70%" style="border-bottom: 1px solid black;">
                                    {{ $data->cost_of_equipment }}</td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                            </tr>
                            <tr>
                                <td width="29%">48. Lost Production Time</td>
                                <td width="1%">:</td>
                                <td width="70%">
                                    <table style="width: 100%; align-items:left;">
                                        <tr>

                                            <td colspan="2" width="50%"
                                                style="text-align: right;border-bottom: 1px solid black;">
                                                {{ $data->lost_production_equipment }}
                                            </td>

                                            <td width="15%" style="text-align: right;">
                                                Cost
                                            </td>
                                            <td width="35%" style="border-bottom: 1px solid black;">
                                                {{ $data->lost_production_equipment_cost }}</td>
                                        </tr>

                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- end --}}
                <tr>
                    <td colspan="2"
                        style="padding-top:5mm; font-size:13px; justify-content: center; text-align: center;">
                        I/We hereby certify that the information above is accurate to the best of our knowledge.
                        I/We
<<<<<<< HEAD
                        understand that the data contained herein is protecteed by R.A 10173 or the Data Privacy of
=======
                        understand that the data contained herein is protected by R.A 10173 or the Data Privacy of
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        2012.
                    </td>
                </tr>
            </table>
            {{-- Signatories --}}

            <table width="100%" style="border-collapse: collapse; margin-top: 10px;">
                <tr>
                    <td width="33%" style="text-align: center; font-size: 11px;">
                        <br />
                        <br />
                        <br />
<<<<<<< HEAD
                        {{ date('m/d/Y', strtotime($data->date_of_incident)) }}
=======
                        {{ $data->date_of_incident ? date('m/d/Y', strtotime($data->date_of_incident)) : '' }}
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                        <hr />
                        Date
                    </td>
                    <td width="33%" style="">
                        &nbsp;
                    </td>
                    <td width="33%" style="">
                        &nbsp;
                    </td>
                </tr>

                <tr>
                    <td width="33%" style="text-align: center; font-size: 11px;">
                        <br />
                        <br />
                        <br />
                        {{ $data->safety_officer }}
                        <hr />
                        OH Personnel/Safety Officer
                    </td>
                    <td width="33%" style="">
                        &nbsp;
                    </td>
                    <td width="33%" style="text-align: center; font-size: 11px;">
                        <br />
                        <br />
                        <br />
                        {{ $data->representative }}
                        <hr />
                        Employer Representative
                    </td>
                </tr>

                <tr style=" border-bottom: 1px solid black;">
                    <td colspan="3"> &nbsp; </td>
                </tr>
            </table>
        </div>

    </div>
</body>

</html>
