<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>EXIT INTERVIEW FORM - {{ $head->Wname }}</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 80px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .answers {
            font-style: italic;
        }

        .questions {
            font-weight: bold;
            font-size: 16px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        hr {
            border: none;
            height: 3px;
            background-color: lightgray;
        }
    </style>
</head>

@php

    $company_logos = (array) [
        'EGMPC' => 'eg_logo.png',
        'CREMATORY' => 'ecc_logo.png',
        'MORTUARY' => 'chapels.png',
        'VENTURES' => 'batven.png',
        'KIA' => 'primelegacy.png',
        'GARDEN PAWS' => 'pawcrem.png',
    ];

    $header = (array) [
        'ENGLISH' => (object) [
            'name' => 'Name',
            'division' => 'Division',
            'pos1' => 'Entry Position',
            'hire' => 'Date Hired',
            'year' => 'Years in Service',
            'sal1' => 'Salary Upon Entry',
            'sup' => 'Supervisor',
            'gender' => 'Gender',
            'rank' => 'Level of position',
            'dept' => 'Department',
            'pos2' => 'Exit Position',
            'separate' => 'Separation Date',
            'sal2' => 'Salary Upon Leaving',
            'manager' => 'Manager',
        ],
        'TAGALOG' => (object) [
            'name' => 'Pangalan',
            'division' => 'Sangay',
            'pos1' => 'Unang Posisyon',
            'hire' => 'Araw ng pagkatanggap',
            'year' => 'Taon sa serbisyo',
            'sal1' => 'Panimulang Sahod',
            'sup' => 'Agarang Tagapamahala',
            'gender' => 'Kasarian',
            'rank' => 'Antas ng posisyon',
            'dept' => 'Departamento',
            'pos2' => 'Huling Posisyon',
            'separate' => 'Araw ng pagliban',
            'sal2' => 'Huling Sahod',
            'manager' => 'Tagapamahala',
        ],
    ];

    $question25opts = (array) [
        'ENGLISH' => (object) [
            'job' => 'Job Knowledge',
            'work' => 'Concern for Work',
            'skills' => 'Human Relations Skills',
            'worker' => 'Concern for Workers',
            'leader' => 'Leadership Skills',
            'super' => 'Supervisory Skills',
            'admin' => 'Administration Skills',
        ],
        'TAGALOG' => (object) [
            'job' => 'Kaalaman sa Trabaho',
            'work' => 'Malasakit sa Trabaho',
            'skills' => 'Kakayahan sa Pakikisama',
            'worker' => 'Malasakit sa Empleyado',
            'leader' => 'Kakayahan sa Pamumuno',
            'super' => 'Kakayahan sa Pangangasiwa',
            'admin' => 'Kakayahan sa Pamamahala',
        ],
    ];

    $options = (array) [
        'ENGLISH' => (object) [
            'vg' => 'Very Good',
            'ad' => 'Adequate',
            'la' => 'Lacking',
        ],
        'TAGALOG' => (object) [
            'vg' => 'Labis',
            'ad' => 'Sapat',
            'la' => 'Hindi Sapat',
        ],
    ];

    $level = (array) [
        1 => 'Executive',
        2 => 'Manager',
        3 => 'Supervisor',
        4 => 'Rank and File',
    ];
@endphp

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        @php
            // initialize
            date_default_timezone_set('Asia/Hong_Kong');
        @endphp

        <table width=100%>
            <thead>
                <tr>
                    <td colspan="2" align="left">
                        @include('ExitInterview.AnswerSheet.components.header')</td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td width="50%" align="left">
                        <table width="100%">
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->name }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Wname }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->division }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ trim($head->Division) }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->pos1 }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->entry_position }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->hire }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">
                                    {{ str_replace([':AM', ':PM'], '', $head->dHired) ? date('F d, Y', strtotime(str_replace([':AM', ':PM'], '', $head->dHired))) : '' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->year }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->lengthofservice }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->sal1 }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">
                                    {{ number_format($head->entry_salary, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->sup }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Supervisor }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">Email Address</td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">
                                    {{ $head?->email ? $head?->email : 'Not Provided' }}</td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" align="right">
                        <table width="100%">
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->gender }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Sex }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->rank }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $level[(int) $head->levelid] }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->dept }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Department }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->pos2 }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Positn }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">
                                    {{ $header[$head->language]->separate }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">
                                    {{ $head->separatedate ? date('F d, Y', strtotime($head->separatedate)) : '' }}
                                </td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">{{ $header[$head->language]->sal2 }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ number_format($head->bsamt, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">
                                    {{ $header[$head->language]->manager }}
                                </td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">{{ $head->Manager }}</td>
                            </tr>
                            <tr>
                                <td width="33%" style="font-size: 11px;">Contact Number</td>
                                <td width="2%" style="font-size: 11px;">:</td>
                                <td width="65%" style="font-size: 11px;">
                                    {{ $head?->contact_number ? $head?->contact_number : 'Not Provided' }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <hr />
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: left; font-size:19px; font-weight:bold;">I.
                        {{ $head->language == 'ENGLISH' ? 'QUESTIONS' : 'MGA KATANUNGAN' }}</td>
                </tr>
                <tr>
                    <td colspan="2">
                        <hr />
                    </td>
                </tr>

                {{-- Initial --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['1'] }}
                    </td>
                </tr>
                <tr>
                    <td width="50%" align="left">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 1 ? true : false) />

                                </td>
                                <td style="text-align: left;">
                                    Career
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 2 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Salary
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 3 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Management
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 4 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Health
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td width="50%" align="right">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 5 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Family Matters
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 6 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Further Studies
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 7 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Relocation/Migration/Work Abroad
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <input type="checkbox" @checked(trim($head->check1) == 8 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Retirement
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td width="50%" align="left" style="vertical-align: top;">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 9 ? true : false) />

                                </td>
                                <td style="text-align: left;">
                                    End of Contract
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 10 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Drug Test Positive
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 11 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    AWOL
                                </td>
                            </tr>

                        </table>
                    </td>
                    <td width="50%" align="right" style="vertical-align: top;">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 12 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Terminated
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 13 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Deceased
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <input type="checkbox" @checked(trim($head->check1) == 14 ? true : false) />
                                </td>
                                <td style="text-align: left;">
                                    Others
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                @if ($head->check1 == 14)
                    <tr>
                        <td colspan="2" class="answers">- {{ $head->question1 }}</td>
                    </tr>
                @endif
                {{-- question 2 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['2'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>

                                <td class="questions" style="text-align: left;">
                                    Company
                                </td>
                                <td class="questions" style="text-align: left;">
                                    Address
                                </td>
                                <td class="questions" style="text-align: left;">
                                    Job
                                </td>
                                <td class="questions" style="text-align: center;">
                                    Rate
                                </td>
                            </tr>
                            <tr style="font-size: 13px;">
                                <td class="answers" style="text-align: left; padding-left:2mm;">
                                    {{ $head->company ? $head->company : 'Not Provided' }}
                                </td>
                                <td class="answers" style="text-align: left; padding-left:2mm;">
                                    {{ $head->address ? $head->address : 'Not Provided' }}
                                </td>
                                <td class="answers" style="text-align: left; padding-left:2mm;">
                                    {{ $head->job ? $head->job : 'Not Provided' }}
                                </td>
                                <td class="answers" style="text-align: right; padding-left:2mm;">
                                    {{ $head->rate ? $head->rate : 'Not Provided' }}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                {{-- question 3 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['3'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question3 }}
                    </td>
                </tr>
                {{-- question 4 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['4'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question4 }}
                    </td>
                </tr>
                {{-- question 5 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['5'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question5 }}
                    </td>
                </tr>
                {{-- question 6 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['6'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question6 }}
                    </td>
                </tr>
                {{-- question 7 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['7'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio7 }}
                    </td>
                </tr>
                {{-- question 8 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['8'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio8 }}
                    </td>
                </tr>
                {{-- question 9 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['9'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio9 . ($head->question9 ? ', ' . $head->question9 : '') }}
                    </td>
                </tr>
                {{-- question 10 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['10'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question10 }}
                    </td>
                </tr>
                {{-- question 11 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['11'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio11 }}
                    </td>
                </tr>
                {{-- question 12 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['12'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio12 }}
                    </td>
                </tr>


                {{-- question 13 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['13'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio13 }}
                    </td>
                </tr> {{-- question 14 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['14'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio14 }}
                    </td>
                </tr>
                {{-- question 15 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['15'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question15 }}
                    </td>
                </tr>
                {{-- question 16 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['16'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question16 }}
                    </td>
                </tr>{{-- question 17 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['17'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio17 }}
                    </td>
                </tr> {{-- question 18 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['18'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question18 }}
                    </td>
                </tr> {{-- question 19 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['19'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio19 }}
                    </td>
                </tr> {{-- question 20 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['20'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio20 . ($head->question20 ? ', ' . $head->question20 : '') }}
                    </td>
                </tr>{{-- question 21 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['21'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio21 }}
                    </td>
                </tr>{{-- question 22 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['22'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio22 . ($head->question22 ? ', ' . $head->question22 : '') }}
                    </td>
                </tr>{{-- question 23 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['23'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question23 }}
                    </td>
                </tr>
                {{-- question 24 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['24'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio24 . ($head->question24 ? ', ' . $head->question24 : '') }}
                    </td>
                </tr>
                {{-- question 25 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['25'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio25 . ($head->question25 ? ', ' . $head->question25 : '') }}
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="questions">
                        {{ $head->language == 'ENGLISH'
                            ? 'How would you rate your immediate supervisor/officer in terms of the following:'
                            : 'Paano mo susukatin ang iyong superior tungkol sa mga sumusunod:' }}
                    </td>
                </tr>
                {{-- 25 part 2 --}}
                <tr>
                    <td width="100%" align="right" colspan="2">
                        <table width="100%" cellspacing='0' cellpadding='0'>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->job }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->job25 == $options[$head->language]->vg || $head->job25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->job25 == $options[$head->language]->ad || $head->job25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->job25 == $options[$head->language]->la || $head->job25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->work }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->work25 == $options[$head->language]->vg || $head->work25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->work25 == $options[$head->language]->ad || $head->work25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->work25 == $options[$head->language]->la || $head->work25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->skills }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->skills25 == $options[$head->language]->vg || $head->skills25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->skills25 == $options[$head->language]->ad || $head->skills25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->skills25 == $options[$head->language]->la || $head->skills25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->worker }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->worker25 == $options[$head->language]->vg || $head->worker25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->worker25 == $options[$head->language]->ad || $head->worker25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->worker25 == $options[$head->language]->la || $head->worker25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->leader }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->leader25 == $options[$head->language]->vg || $head->leader25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->leader25 == $options[$head->language]->ad || $head->leader25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->leader25 == $options[$head->language]->la || $head->leader25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->super }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->super25 == $options[$head->language]->vg || $head->super25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->super25 == $options[$head->language]->ad || $head->super25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->super25 == $options[$head->language]->la || $head->super25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                            <tr>
                                <td align="left" width="35%" class='questions'>
                                    {{ $question25opts[$head->language]->admin }}
                                </td>
                                <td width="2%">:</td>
                                <input type="checkbox" @checked($head->admin25 == $options[$head->language]->vg || $head->admin25 == 'Very Good') />
                                <td>{{ $options[$head->language]->vg }}</td>
                                <input type="checkbox" @checked($head->admin25 == $options[$head->language]->ad || $head->admin25 == 'Adequate') />
                                <td>{{ $options[$head->language]->ad }}</td>
                                <input type="checkbox" @checked($head->admin25 == $options[$head->language]->la || $head->admin25 == 'Lacking') />
                                <td>{{ $options[$head->language]->la }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['26'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio26 }}
                    </td>
                </tr>
                {{-- question 27 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['27'] }}
                    </td>
                </tr>

                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio27 }}
                    </td>
                </tr>

                {{-- question 28 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['28'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio28 }}
                    </td>
                </tr>
                {{-- question 29 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['29'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question29 }}
                    </td>
                </tr>
                {{-- question 30 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['30'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio30 }}
                    </td>
                </tr>
                {{-- question 31 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['31'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio31 }}
                    </td>
                </tr>
                {{-- question 32 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['32'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio32 . ($head->question32 ? ', ' . $head->question32 : '') }}
                    </td>
                </tr>
                {{-- question 33 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['33'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question33 }}
                    </td>
                </tr>
                {{-- question 34 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['34'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question34 }}
                    </td>
                </tr>
                {{-- question 35 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['35'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio35 . ($head->question35 ? ', ' . $head->question35 : '') }}
                    </td>
                </tr> {{-- question 36 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['36'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio36 . ($head->question36 ? ', ' . $head->question36 : '') }}
                    </td>
                </tr>{{-- question 37 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['37'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->radio37 . ($head->question37 ? ', ' . $head->question37 : '') }}
                    </td>
                </tr>
                {{-- question 38 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['38'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question38 }}
                    </td>
                </tr>
                {{-- question 39 --}}
                <tr>
                    <td colspan=2 align="left" class='questions'>
                        {{ $questions['39'] }}
                    </td>
                </tr>
                <tr>
                    <td colspan=2 class='answers'>
                        - {{ $head->question39 }}
                    </td>
                </tr>
            </tbody>
        </table>


        <footer>
            <table class='page_footer' style='width: 100%; font-size:15px; '>
                <tr style="border-top: solid 1px #A7A7A7;">
                    <td colspan="2" style='text-align: left; width: 100%; font-size:9px;'><b>PeopleHub | Run
                            date:<?php
                            echo date('j-F Y h:i a'); ?> |
                            Exit Interview</b></td>
                </tr>
            </table>
        </footer>
    </page>
</body>

</html>
