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
            $hired_date = new DateTime(str_replace([':AM', ':PM'], '', $head->dHired));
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
                        {{ $head->Sex == 'Male' ? 'G.' : 'Bb.' }}
                        {{ $head->Fname . ' ' . $head->Mname . ' ' . $head->Lname }}
                    </td>
                    <td style="padding-top: 0; text-align:right; font-weight:bold; ">
                        {{ date('F d, Y') }}
                    </td>
                </tr>
                <tr>
                    {{-- {{ date('F d, Y', strtotime($head->encoded_date)) }}<br /> --}}
                    <td>{{ $head->Positn }} <br />
                        {{ $head->Division }}
                    </td>
                </tr>
            </table>

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                {{ $head->Sex == 'Male' ? 'Mahal na G./Gng.' : 'Mahal na Bb.' }}
                {{ mb_convert_case(mb_strtolower($head->Lname, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') . ', ' }}
            </p>

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Pinababatid na ang kumpanya ay natanggap ang inyong liham ng pagbibitiw na may petsang <b>
                    {{ date('F d, Y', strtotime($head->resignation_date)) }}</b>, na isinumite sa HRMD noong
                <b>{{ date('F d, Y', strtotime($head->encoded_date)) }} </b>. Ang kumpanya ay tinatanggap ang inyong
                pagbibitiw bilang <b style="text-decoration:underline;"> {{ $head->Positn }}</b> epektibo sa pagtatapos
                ng oras ng opisina sa <b>
                    {{ date('F d, Y', strtotime($head->separatedate)) }}</b>.

            </p>

            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Sa pangyayaring ito, mangyaring isauli ang mga sumusunod na bagay sa HR Department sa inyong huling
                araw:
            </p>
            {{-- di ko alam kung kung static din ito --}}
            <ul style="text-align: justify; margin-left: 28px; width:182mm;">
                <li>I.D ng Kumpanya</li>
                <li>I.D ng HMO (kung mayron)</li>
                <li>Uniporme ng Kumpanya (kung mayron)</li>
            </ul>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Ang lahat ng inyong mga pananagutan, kasama ang mga rekord, gamit sa opisina, at kagamitan na nasa
                ilalim ng inyong pangangalaga, ay kailangang mailipat gamit ang IPMS. Ang mga hindi natapos na gawain ay
                kailangan ilipat sa pamamahala ng taong itatalaga ng iyong superyor. Upang maiwasan ang mga pagkaantala,
                mangyaring maglagay ng inyong pirma sa nakalaang espasyo sa ibaba. Maaari kayong makipag-ugnayan sa
                anumang kaugnay na mga usapin sa HR Department.
            </p>

            @if ($head->eStatus == 'Regular')
                <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                    Pagkatapos ng inyong paghihiwalay mula sa kumpanya,maaari ninyong gawing indibidwal na permanenteng
                    polisiya ang inyong group life insurance sa ilalim ng mga sumusunod na kondisyon:
                </p>

                <ul type="a" style="text-align: justify; margin-left: 28px; width:182mm;">
                    <li>Kailangang magsumite ng aplikasyon at bayaran ang unang premium sa loob ng tatlumpu’t isang (31)
                        araw mula sa petsa ng inyong paghihiwalay mula sa Fortune Life o sa Kompanya.</li>
                    <li>Ang indibidwal na polisiya ay ibibigay ayon sa mga karaniwang plano na inaalok ng kumpanya,
                        maliban
                        sa term at preferred risk plans, at walang karagdagang benepisyo.</li>
                    <li>Ang indibidwal na polisiya ay magiging epektibo matapos ang tatlumpu’t isang (31) araw mula sa
                        araw
                        ng iyong pagtatapos sa kompanya.</li>
                    <li>Ang halaga ng insurance ay magiging kapareho o mas mababa sa halaga ng inyong insurance sa
                        ilalim ng
                        group plan.</li>
                    <li>
                        Ang premium rate ay nakabatay sa rate ng kumpanya na naaayon sa klase ng panganib at ang inyong
                        edad.
                    </li>
                </ul>
            @endif

            @php
                $meeting_date = date('F d, Y', strtotime($head->interviewdate));
                $meeting_time = date('h:i', strtotime($head->interviewdate));
                $meeting_meridiem = date('a', strtotime($head->interviewdate));
            @endphp
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">

                Huling paalala, kayo po ay iniimbitahan sa isang
                {{ empty($head->interview_status) || $head->interview_status == 0
                    ? 'face-to-face exit interview kasama si Ms. ' .
                        ucwords(strtolower('MARIA SOLEDAD LUNA - REYES')) .
                        ', Acting Employee Engagement Officer'
                    : 'online exit interview sa pamamagitan ng Zoom kasama si Ms. ' .
                        ucwords(strtolower('MARIA SOLEDAD LUNA - REYES')) .
                        ', Acting Employee Engagement Officer' }},
                sa
                {{ date('F d, Y', strtotime($meeting_date)) }}, alas
                {{ $meeting_time . ($meeting_meridiem == 'am' ? ' ng umaga' : ' ng hapon') }}
                (Meeting ID: {{ $head->meetingid }}, Passcode: {{ $head->passcode }}). Mangyaring punan ang exit
                interview form na makikita
                ninyo sa inyong e-portal notification. Maaari rin kayong mag-sign ng inter-office clearance form bago o
                sa araw ng interview. Siguraduhing kumpletuhin ang inyong transfer of accountability bago ang inyong
                huling araw, dahil ang hindi pagsunod ay magdudulot ng pagkaantala sa proseso ng inyong huling sahod.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Para sa follow-up hinggil sa inyong clearance, maaaring makipag-ugnayan kay Alfred Gabriel Macasaet,
                Compensation & Benefits Staff, gamit ang mga HR department phones: Globe: 0917-542-7102, Smart:
                0908-886-4507, o sa pamamagitan ng pag-email sa ag.macasaet@eternalgardens.ph mula Lunes hanggang
                Huwebes
                (8:00 a.m. - 6:00 p.m.) at Biyernes (8:00 a.m. - 5:00 p.m.).
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm; font-weight:bold; ">
                <i>
                    Ang huling sahod ay ibibigay lamang pagkatapos ng pag-aayos ng lahat ng pananagutan. Ang kumpanya ay
                    magbibigay-prioridad sa pag-audit ng mga hindi nabayarang pananagutan tulad ng inyong balance mula
                    sa KTF loans, mga work-related liabilities tulad ng hindi natapos na suspensyon, at mga loan mula sa
                    SSS o Pag-IBIG. Kung ang inyong mga receivables mula sa kumpanya ay hindi sapat upang bayaran ang
                    inyong mga SSS o Pag-IBIG loans, ang natitirang balanse ay magiging responsibilidad ninyo o ng
                    inyong susunod na employer. Ang kumpanya ay hindi mananagot para sa anumang hindi nabayarang SSS o
                    Pag-IBIG loans o sa pagpapatupad ng mga patakaran sa pagkaltas.
                </i>
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Para sa pagkuha ng inyong huling sahod, kinakailangang magdala ng inyong SSS ID, TIN ID, o anumang valid
                ID. Kung hindi ninyo personal na makukuha ang inyong huling sahod, kinakailangan ng Special Power of
                Attorney, kopya ng inyong valid ID, at valid ID ng taong awtorisadong kumuha ng inyong sahod sa inyong
                pangala
            </p>
            <p
                style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm; font-weight:bold; font-size:10px;">
                <i>
                    “ANG MGA MONETARY CLAIMS AY MAARING I-CLAIM LAMANG SA LOOB NG TATLONG (3) TAON MULA SA PETSA NG
                    PAGHIWALAY, KUNG HINDI AY MAWAWALAN ITO NG KARAPATAN AT MAPUPUNTA SA KUMPANYA.”
                </i>
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Nais naming iparating ang aming pinakamainam na hangarin sa inyong mga susunod na hakbang.
            </p>
            <p style="text-align: justify; margin-left: 24px; margin-top:14px; width:190mm;">
                Lubos na gumagalang,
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
                    Pirma sa ibabaw ng Pangalan<br />
                    cc: Human Resources Dept<br />
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Dept. Head
                </span>
            </p>
        </div>

    </page>

</body>

</html>
