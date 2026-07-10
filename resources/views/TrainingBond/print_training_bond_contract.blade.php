<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRAINING CONTRACT</title>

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
    </style>
</head>

@php

    function returnCompanyName($company)
    {
        if ($company == 'KIA') {
            return 'PLMI';
        } elseif ($company == 'VENTURES') {
            return 'BVPMC';
        } elseif ($company == 'MORTUARY') {
            return 'ECMC';
        } elseif ($company == 'GARDEN PAWS') {
            return 'EPC';
        } elseif ($company == 'CREMATORY') {
            return 'ECC';
        } else {
            return 'EGMPC';
        }

        return $company;
    }

    function returnCompanyWhole($company)
    {
        if ($company == 'KIA') {
            return 'Prime Legacy Motors, Inc.';
        } elseif ($company == 'VENTURES') {
            return 'Batangas Ventures Properties & Management Coporation';
        } elseif ($company == 'MORTUARY') {
            return 'Eternal Chapel and Mortuary Corporation';
        } elseif ($company == 'GARDEN PAWS') {
            return 'Garden Paws Corporation';
        } elseif ($company == 'CREMATORY') {
            return 'Eternal Crematory Corporation';
        } else {
            return 'Eternal Gardens Memorial Park Corporation';
        }

        return $company;
    }

@endphp

<body>



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>


        <div
            style="text-align:center; position:absolute; width:200mm; height:12mm; left:0mm; top:5mm; padding-bottom:5px;">
            <b style="font-size: medium;">TRAINING CONTRACT</b>
        </div>

        <div
            style=" word-spacing: normal;page-break-after: always; text-align:justify; position:absolute; width:200mm; height:12mm; left:0mm; top:20mm; padding-bottom:5px; font-size:medium;">
            <p> <span style="margin-left:20mm;">This CONTRACT </span> and entered into _________________ at Makati City,
                by and
                between <b>{{ $details->WholeName }}</b> of legal age, Filipino and residing at
                {{ $details->HomeAddress }} herein referred to as <b>GRANTEE</b>.</p>


            <p style="text-align: center;">-AND-</p>

            <p> <span style="margin-left:20mm; font-weight:bolder">{{ returnCompanyWhole($details->Company) }}</span>, a
                corporation created by virtue of
                existing laws, herein represented by its <b> {{ $details->signatory['Positn'] }},
                    {{ $details->signatory['Wname'] }}</b>, with full
                authority to do so, hereinafter referred to as the {{ returnCompanyName($details->Company) }}.</p>


            <p style="text-align: center;">-WITNESSETH-</p>


            <p> <span style="margin-left:20mm;">WHEREAS,</span> it is the policy of the
                <b>{{ returnCompanyName($details->Company) }}</b>
                to provide its
                employee with continuing and
                progressive training opportunities in order that they may effectively carry out their roles in the
                service of the company.
            </p>


            <p> <span style="margin-left:20mm;">In accordance with this policy,</span> the
                {{ returnCompanyName($details->Company) }} has
                sponsored the
                GRANTEE,<b style="text-decoration: underline;"> {{ $details->WholeName }}</b>, to attend the <b
                    style="text-decoration: underline;">{{ trim($details->SemTitle) }}</b> on <b
                    style="text-decoration: underline;">{{ date('F d, Y', strtotime($details->SemDateFrom)) }}</b>.</p>


            <p> <span style="margin-left:20mm;">WHEREAS, </span> the GRANTEE recognizes the need to continuously enhance
                his
                potentials and capabilities in the pursuit of career goals and aspirations, has accepted the grant
                and all the conditions appurtenant thereto:</p>

            <p> <span style="margin-left:20mm;">Whereto</span>, in the consideration of the above premises, the
                contracting parties do
                hereby agree to the following conditions:</p>


            <!-- duties -->

            <p> <span style="margin-left:20mm;">I.</span> <span style="margin-left: 10mm;">Duties of the
                    {{ returnCompanyName($details->Company) }} </span>
            </p>
            <p style="margin-left: 30mm;">1. To provide all emoluments due the GRANTEE for the duration of the training,
                in
                addition to those authorized under the training grant. if any, subject to the policy of the company.</p>

            <p style="margin-left: 30mm;">2. To shoulder all incidental fees to his attendance to the training.</p>



            <p> <span style="margin-left:20mm;">II.</span> <span style="margin-left: 10mm;">Duties of the GRANTEE
                </span></p>
            <p style="margin-left: 30mm;">1. To comply with the standards requirements of the course.</p>

            <p style="margin-left: 30mm;">2. To serve and remain under the employment of the
                {{ returnCompanyName($details->Company) }}
                from <span
                    style="text-decoration: underline; font-weight:bold">{{ date('F d, Y', strtotime($details->BondStart)) }}
                    to {{ date('F d, Y', strtotime($details->BondEnd)) }}.</span></p>

            <p style="margin-left: 30mm;">3. In case of resignation, termination, voluntary retirement or any form of
                severance
                of employment relationship prior to the completion of the return service requirement,
                or non-completion of the training for any reason, reimburse to the
                {{ returnCompanyName($details->Company) }} the
                training/incidental/notary fees amounting to <span
                    style="text-decoration: underline; font-weight:bold">P
                    {{ number_format((float) $details->Amount, 2) }}</span> provided by
                {{ returnCompanyName($details->Company) }} to the
                GRANTEE pursuant to this training agreement including legal interest at 12% per
                annum.</p>

            <p style="margin-left: 30mm;">In this regard, the Grantee authorizes
                {{ returnCompanyName($details->Company) }} to
                automatically withhold, deduct
                and
                apply all receivables of the Grantee from {{ returnCompanyName($details->Company) }} whenever
                applicable to the extent
                that training and incidental fees spent in the training and interest have been fully
                reimbursed to {{ returnCompanyName($details->Company) }}. </p>
        </div>


        <div
            style="  word-spacing: normal; text-align:justify; position:absolute; width:200mm; height:12mm; left:0mm; top:10mm; padding-bottom:5px; font-size:medium;">
            <p style="margin-left: 30mm;">Upon resignation, termination, voluntary retirement or severance of employment
                of
                the Grantee from {{ returnCompanyName($details->Company) }}, the Grantee agrees not to obtain
                employment from any
                direct or indirect competitor of {{ returnCompanyName($details->Company) }} or any of its sister
                company or to involve
                herself in any business undertaking which would directly or indirectly compete with
                {{ returnCompanyName($details->Company) }} or any of its sister companies within a period of one (1)
                year from the date
                of the severance of employment relationship.</p>

            <p style="margin-left: 30mm;">4. The grantee during the duration of his employment with
                {{ returnCompanyName($details->Company) }} shall not use
                or
                apply
                his acquired knowledge, skill, training and license in any capacity in the form of service to
                any other entity or person except for the furtherance of the business of
                {{ returnCompanyName($details->Company) }} and
                its
                sister companies, unless prior written consent is obtained from
                {{ returnCompanyName($details->Company) }}.</p>

            <p style="margin-left: 30mm;">5. To comply with all the requirements provided for under the aforementioned
                guidelines.</p>

            <p><span style="margin-left: 30mm;">In</span> Witness whereof, the parties have under set their hands this
                __________ at
                Makati City, Philippines.</p>


            <table width="100%"
                style='margin-top:15mm; font-size:small;text-align:center; font-size:15px; position:relative;'>
                <tr style="background-color: #FFF">
                    <td>
                        <p>
                            <b>{{ $details->signatory['Wname'] }}</b>
                            <br />
                            {{ $details->signatory['Positn'] }}
                        </p>
                    </td>
                    <td>
                        <p style="font-weight: bold;">
                            {{ $details->WholeName }}
                            <br />
                            &nbsp;
                        </p>
                    </td>
                </tr>
            </table>

            <p style="text-align: center; font-size:small">SIGNED IN THE PRESENCE OF:</p>

            <table width="100%"
                style='margin-top:15mm; font-size:small;text-align:center; font-size:15px; position:relative;'>
                <tr style="background-color: #FFF">
                    <td>

                        <p style="font-weight: bold;">
                            EVAN ROJALES-MOJICA
                        </p>

                    </td>
                    <td>
                        <p style="font-weight: bold;">
                            MARVIN C. TIMBOL
                        </p>
                    </td>
                </tr>
            </table>

            <p style="text-align: center; font-size:small">ACKNOWLEDGEMENT</p>


            <p style="text-align: left; font-size:small">Republic of the Philippines</p>
            <p style="text-align: left; font-size:small">Makati City</p>


            <p style="font-size: small;"> <span style="margin-left: 30mm;">BEFORE</span> ME, a NOTARY PUBLIC, for and in
                Makati City this __________________, personally
                appeared: </p>

            <p style="text-align: left; margin-left: 30mm; font-size:small; text-decoration:underline">Name</p>

            <table width="100%"
                style='font-size:small; text-align:left; font-size:15px; position:relative; margin-left:20mm;'>
                <tr style="background-color: #FFF;">
                    <td>
                        <b>{{ $details->signatory['Wname'] }}</b>
                    </td>
                    <td>
                        SSS No
                    </td>
                    <td>
                        03-3398872-1
                    </td>
                </tr>
                <tr style="background-color: #FFF;">
                    <td colspan="3">
                        <b>{{ $details->WholeName }}</b>
                    </td>

                </tr>
            </table>

            <p style="font-size: x-small; margin-top:10mm;">
                <span style="margin-left:30mm;">Both</span> known to me to be the same person who executed the foregoing
                CONTRACT consisting of two
                pages including this page wherein duly signed by the parties and their instrumental witnesses and they
                further
                acknowledged to me the same is their free and voluntary act and deed as well as that of the entities
                they respectively
                represent.
            </p>

            <p style="font-size: x-small;"> <span style="margin-left:30mm;">WITNESS</span> MY HAND AND SEAL at the place
                and on the date first above written. </p>


            <p style="text-align: left; font-size:x-small;">Doc. No. __________;</p>
            <p style="text-align: left; font-size:x-small;">Page No. __________;</p>
            <p style="text-align: left; font-size:x-small;">Book No. __________;</p>
            <p style="text-align: left; font-size:x-small;">Series of __________;</p>


        </div>



    </page>

</body>

</html>
