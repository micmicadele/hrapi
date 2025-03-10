<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>EXIT INTERVIEW ( TAGALOG )</title>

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
            $hired_date = new DateTime($head->dHired);
            $interval = $now->diff($hired_date);

            // Calculate the total number of months
            $total_months = $interval->y * 12 + $interval->m;
        @endphp
        <!-- Define header and footer blocks before your content -->
        <header>
            <div style='position:relative; width:100%; height:12px; left:2mm; top:0mm;'>
                <center><img src="hr-header.png" width=300 height=100 /></center>
            </div>
        </header>

        <div id="table-container" style="position: relative; top:15mm; bottom:0mm; width:190mm; font-size:9px; ">
            <table width="100%" style='font-size:9px; position:relative; margin-left: 24px;'>
                <tr>
                    <td style="font-weight:bold;">
                        {{ $head->Sex == 'Male' ? 'GINOONG' : 'BINIBINING' }}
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

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                {{ $head->Sex == 'Male' ? 'Ginoong' : 'Binibining' }}
                {{ mb_convert_case(mb_strtolower($head->Lname, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') . ', ' }}
            </p>

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Ito ay tungkol sa pagtanggap namin sa iyong {{ $head->separatereason }} sa tungkulin bilang <b>
                    {{ $head->Positn }}</b>
                ng {{ $head->Division }}, epektibo ang ika-huling araw sa iyong trabaho sa
                <b> {{ date('F d, Y', strtotime($head->separatedate)) }}.</b> Ito ay sasailalim sa paglilinaw ng iyong
                mga pananagutan sa kumpanya.
            </p>

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Maaari lamang na ibalik ang mga sumusunod sa HR Department:
            </p>
            {{-- di ko alam kung kung static din ito --}}
            <ol type="1" style="text-align: justify; margin-left: 28px; width:182mm;">
                <li>Company I.D.</li>
                <li>HMO I.D. (if any)</li>
                <li>Company Uniform (if any)</li>
            </ol>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Mangyaring mapaalalahanan na ikaw ay nararapat paring pumasok sa trabaho sa huling <b>
                    {{ $head->notice }} araw </b>
                bago ang bisa ng iyong {{ $head->separatereason }} sa trabaho. Anumang hiling na mahabang pagliban ay
                hindi papayagan
                maliban na lamang kung mayroong pahintulot ng <i> management </i>. <b>Ang hindi pag-ulat sa trabaho ay
                    magbigbigay-karapatan sa kumpanya na magbawas ng kabuuang halaga hanggang kalahati ng iyong suweldo
                    mula
                    sa iyong matatanggap na <i> final pay </i> at mga angkop na katulad ng anyo ng parusa.</b> Ang
                kumpanya ay
                maaring gumawa ng aksyon kung mayroon mang pinsalang maiwan o matuklasan na labag sa kapakanan ng ating
                kumpanya.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                <b>
                    Kasunod nito, ang lahat ng iyong pananagutan at pangangalaga tulad ng mga dokumento at gamit
                    pang-opisina ay maaari lamang na ilipat / iendorso gamit ang <i> IPMS sa tulong ng supervisor </i>,
                    habang ang mga hindi pa natatapos na gawain ay dapat ihabilin at tanggapin ng kung sino man ang
                    maatasan na magpatuloy nito.
                </b>
                Upang maiwasan ang pagkaka-antala, mangyaring pumirma sa itaas ng pangalan na makikita sa ilalim na
                bahagi nitong sulat. Maaring magtanong sa Personnel department kung mayroon mang mga katanungan ukol sa
                mga nasaad.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Ang iyong
                <b>
                    <i>Certificate of Employment, Certificate of Contribution and copy of your loans</i>
                </b>
                (kung mayroon man) ay ibibigay kasabay ng iyong final pay. Paalala lamang na ang lahat ng iyong
                <i>government contributions at loan remittances</i> ay ibabawas mula sa iyong huling <i>payroll</i>.
                Tatanggalin din naming ang iyong <i>payroll account</i> sa loob ng 30 araw pagkapos matanggap ang iyong
                final pay, marapat na ubusin an gang laman nito sa mabilis ng panahon.
            </p>

            {{-- check if prob or regular --}}
            @if ($head->eStatus == 'Regular')
                <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                    Kaugnay pa nito, sa iyong {{ $head->separatereason }}, ikaw ay may pribilehiyong iconvert ang iyong
                    group life
                    insurance na maging individual permanent policy sa mga sumusunod ng kundisyon;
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
                $meeting_time = date('h:i', strtotime($head->interviewdate));
                $meeting_meridiem = date('a', strtotime($head->interviewdate));
            @endphp
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Bilang wakas, ikaw ay iniimbitahan sa isang
                <b>
                    <i>
                        {{ empty($head->interview_status) || $head->interview_status == 0
                            ? 'face-to-face exit interview kay Ms. ' . ucwords(strtolower('MARIA SOLEDAD LUNA - REYES')) . ' sa kanyang opisina'
                            : 'online exit interview via zoom kay Ms. ' .
                                ucwords(strtolower('MARIA SOLEDAD LUNA - REYES')) .
                                ' sa kanyang opisina, sa pamamagitan ng zoom,' .
                                ', Meeting ID: ' .
                                $head->meetingid .
                                ', Passcode: ' .
                                $head->passcode }}
                    </i>
                </b>

                <b>
                    sa
                    {{ $meeting_date . ' ' . $meeting_time . ($meeting_meridiem == 'am' ? ' ng umaga' : ' ng hapon') }}.
                </b>
                <i>Kailangan</i> magsagot ng <i>exit interview form sa e-Portal</i> na makikita sa iyong
                <i>notification</i> at pirmahan ang <i>clearance form</i> bago ang araw ng nasabing <i>interview</i>.
                Pinapaalalahanan din na ayusin ang <b><i>transfer of accountability</i></b> sa tulong ng iyong
                <i>supervisor</i>. Ang hindi pag gawa nito ay maaring magpa bagal ng proseso ng iyong <i>clearance</i>.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Maaari kang mag follow up ng status ng clearance kay Mary Mae Pajado - Compensation & Benefits Staff sa
                pamamagitan ng pag
                tawag/text sa HR department phones: Globe: 0917-542-7102, Smart: 0908-886-4507 or sa kanyang email
                <u>mmpajado@eternalgardens.ph</u>
                <b> mula Lunes- Huwebes (8:00 a.m - 6:00p.m) and Friday (8:00 a.m - 5:00 p.m.) lamang.</b>
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm; font-weight:bold; ">
                <i>
                    Please be advised that final pay shall be released only after all accountabilities have been fully
                    paid. Be reminded that the company shall prioritize the deduction of your accountability from the
                    company, outstanding balance of your loans from KTF and other work-related liabilities, and finally
                    your balance from SSS or Pag-IBIG loans. In case your receivables from the company are not
                    sufficient to cover your SSS or Pag-ibig loans, the said balance shall be paid by you or by your
                    subsequent employer. It is herein understood that the company shall not be liable from any
                    accountabilities arising from your nonpayment of SSS or Pag-IBIG loans or the implementation of the
                    preference of deductions.
                </i>
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Sa pagkuha naman ng iyong final pay (kung mayroon man), kapag ito ay handa na, mahigpit na
                kinakailangang dalhin ang iyong
                <b><i> SSS ID, TIN ID </i></b> o anumang valid ID. Kung sakaling hindi mo ito makukuha ng personal,
                mangyari lamang na magdala ng
                <b>
                    Special Power of Attorney,
                </b>
                iyong valid ID at valid ID ng iyong itatalagang kumuha.
            </p>
            <p
                style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm; font-weight:bold; font-size:10px;">
                <i>
                    “MONETARY CLAIMS CAN BE CLAIMED ONLY WITHIN THREE (3) YEARS FROM SEPARATION OTHERWISE THE SAME SHALL
                    BE FORFEITED IN FAVOR OF THE COMPANY”
                </i>
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Hangad naming ang iyong tagumpay sa iyong mga hinaharap na pagsikapan.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Sumasaiyo,
            </p>

            {{-- signatory --}}

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                <b>{{ $hr_manager->Wname }} </b>
                <br />
                {{ trim($hr_manager->Positn) }}
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                <b>{{ !empty($president) ? $president->Wname : 'NUMERIANO B. RODRIN' }}</b>
                <br />
                {{ !empty($president) ? trim($president->position) : 'President & COO' }}
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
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
