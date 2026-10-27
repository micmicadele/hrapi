<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>EXIT INTERVIEW ( ENGLISH )</title>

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
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
            $now = new DateTime();
            $hired_date = new DateTime(str_replace([':AM', ':PM'], '', $head->dHired));
            $interval = $now->diff($hired_date);

            // Calculate the total number of months
            $total_months = $interval->y * 12 + $interval->m;
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:relative; width:100%; height:14px; left:2mm; top:0mm;'>
                <center><img src="hr-header.png" width=300 height=100 /></center>
            </div>
        </header>

        <div id="table-container" style="position: relative; top:15mm; bottom:0mm; width:190mm; font-size:9px; ">
            <table width="100%" style='font-size:9px; position:relative; margin-left: 24px;'>
                <tr>
                    <td style="font-weight:bold;">
                        {{ $head->Sex == 'Male' ? 'MR.' : 'MS.' }}
                        {{ $head->Fname . ' ' . $head->Mname . ' ' . $head->Lname }}
                    </td>
                    <td style="padding-top: 0; text-align:right; font-weight:bold; ">
                        {{ date('F d, Y') }}
                    </td>
                </tr>
                <tr>
                    <td>
                        {{ $head->Positn }} <br />
                        {{ $head->Division }}
                    </td>
                </tr>
            </table>

            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                Dear {{ $head->Sex == 'Male' ? 'Mr.' : 'Ms.' }}
                {{ mb_convert_case(mb_strtolower($head->Lname, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') . ', ' }}
            </p>

            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                This acknowledges receipt of your {{ $head->separatereason }} letter dated
                {{ date('F d, Y', strtotime($head->resignation_date)) }} which was submitted to HRMD on
                {{ date('F d, Y', strtotime($head->encoded_date)) }}.
                The company hereby accepts your resignation as {{ trim($head->Positn) }} effective the closing of
                office hours on
                {{ date('F d, Y', strtotime($head->separatedate)) }}
            </p>

            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                In this regard, please surrender on your last day, the following items to HR Department:
            </p>
            <ul>
                <li>Company I.D.</li>
                <li>HMO I.D. (if any)</li>
                <li>Company Uniform (if any)</li>
            </ul>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                Please be reminded that you should be physically present for the last <b> {{ $head->notice }} days
                    prior </b> to your
                last
                day and any request for terminal leave shall not be allowed unless consented by the management.
                <b>Failure
                    to report shall entitle the company to withhold a sum equivalent to half of your salary from your
                    receivables to the company and appropriate the same as form of penalty.</b> This is without
                prejudice to
                the right of the company to commence an action against you if the company suffered damages more than the
                amount of the penalty imposed or its right to file a case against you should the company later on
                discover that you have committed acts detrimental to the interest of the company.
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>
                    Hence, all accountabilities including record, office supplies, equipment under your custodianship
                    should be transferred using the IPMS and pending assignments should be turned-over in writing to
                    whoever will be designated by your immediate superior to accept them.
                </b>
                To avoid delays, please sign / affix your signature on the space provided below. You may coordinate
                other matters relating thereto with the HR Department.
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                You shall be given a
                <b>
                    Certificate of Employment, Certificate of Contribution and copy of your loans
                </b>
                (if there's any) upon signing your quitclaim and/or receiving/claiming your final pay. Also, please be
                reminded that your last government contributions and loan remittances will be deducted on your last
                payroll. We will also delete your payroll account 30 days after the release of your final pay; thus, you
                shall empty your payroll account immediately. However, if you wish to convert it to a savings account,
                approval from the Operation Support Group (OSG) Head at CSBI Head Office Pasig is required. Should you
                wish to continue, you may coordinate with HRM Division for the list of requirements to be submitted.
            </p>

            {{-- check if prob or regular --}}
            @if ($head->eStatus == 'Regular')
                <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                    Furthermore, upon your separation from the company, you shall have the privilege of converting your
                    group life insurance into an individual permanent policy under the following conditions;
                </p>
                <ol type="a" style="text-align: justify; margin-left: 28px; width:182mm;">
                    <li>
                        Written applications for the policy and payment of the first premium thereon, must be made
                        within thirty-one (31) days from the date of your separation from Fortune Life.
                    </li>
                    <li>
                        The individual policy shall be in any of the policy plans then customarily issued by the Company
                        except term preferred risk plans and without supplementary benefits.
                    </li>
                    <li>
                        The individual policy shall be effective at the end of the thirty-one (31) days period after
                        your separation.
                    </li>
                    <li>
                        The amount of insurance shall be equal to or less than the amount of your insurance under the
                        group plan, and
                    </li>
                    <li>
                        The premium rate shall be based upon the Company’s rate applicable to both the class of risk to
                        which you belong and your attained age.
                    </li>
                </ol>
            @endif

            @php
                $meeting_date = date('F d, Y', strtotime($head->interviewdate));
                $meeting_time = date('h:i a', strtotime($head->interviewdate));
            @endphp
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                Lastly, you are invited for a
                <b>
                    {{ empty($head->interview_status) || $head->interview_status == 0
                        ? 'face-to-face exit interview'
                        : 'online exit interview via zoom, Meeting ID: ' . $head->meetingid . ', Passcode: ' . $head->passcode }}
                </b>
                with Ms. {{ ucwords(strtolower('MARIA SOLEDAD LUNA - REYES')) }} -
                {{ trim('Acting Employee Engagement Officer') }}, on
                <b>{{ $meeting_date . ' at ' . $meeting_time }}.</b>
                Please fill out the
                <b>exit interview form</b> that you may find in your e-portal notification. You may also sign the
                <b>inter-office clearance form</b> on or before the day of the interview. Please be reminded to
                <b>accomplish your transfer of accountability before your last day.</b>
                Failure to do so will result to the delay of the process of your final pay.
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                You may follow up the status of your clearance thru Alfred Gabriel Macasaet - Compensation & Benefits
                Staff via
                HR department
                phones:
                Globe: 0917-542-7102, Smart: 0908-886-4507 or via email at <u>ag.macasaet@eternalgardens.ph</u>
                <b> from Monday- Thursday (8:00 a.m - 6:00 p.m) and Friday (8:00 a.m - 5:00 p.m.) only.</b>
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm; font-weight:bold; ">
                Please be advised that final pay shall be released only after all accountabilities have been fully paid.
                Be reminded that the company shall prioritize the deduction of your accountability from the company,
                outstanding balance of your loans from KTF and other work-related liabilities, and finally your balance
                from SSS or Pag-IBIG loans. In case your receivables from the company are not sufficient to cover your
                SSS or Pag-ibig loans, the said balance shall be paid by you or by your subsequent employer. It is
                herein understood that the company shall not be liable from any accountabilities arising from your
                nonpayment of SSS or Pag-IBIG loans or the implementation of the preference of deductions.
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                Upon claiming of your final pay, it is a strict requirement to bring your
                <b> SSS ID, TIN ID</b> or any valid ID. In case you cannot personally claim your final pay a
                <b>
                    Special Power of Attorney, copy of your valid ID and valid ID of authorized person to claim on your
                    behalf will be required.
                </b>
            </p>
            <p
                style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm; font-weight:bold; font-size:10px;">
                <i>
                    “MONETARY CLAIMS CAN BE CLAIMED ONLY WITHIN THREE (3) YEARS FROM SEPARATION OTHERWISE THE SAME SHALL
                    BE FORFEITED IN FAVOR OF THE COMPANY”
                </i>
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                We wish you good luck in your future endeavor.
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                Truly yours,
            </p>

            {{-- signatory --}}
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>{{ $hr_manager->Wname }} </b>
                <br />
                {{ trim($hr_manager->Positn) }}
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>{{ !empty($president) ? $president->Wname : 'NUMERIANO B. RODRIN' }}</b>
                <br />
                {{ !empty($president) ? trim($president->position) : 'President & COO' }}
            </p>
            <p style="text-align: justify; margin-left: 24px;  margin-top:14px; width:190mm;">
                <b>Conforme:</b> <br />
                <span>
                    ____________________________________<br />
                    <b>{{ $head->Fname . ' ' . $head->Mname . ' ' . $head->Lname }}</b><br />
                    Signature over Printed Name<br />
                    cc: Human Resources Dept<br />
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Dept. Head
                </span>
            </p>
        </div>

    </page>

</body>

</html>
