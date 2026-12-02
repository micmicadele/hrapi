<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Evaluation Form</title>

    <style>
        @page {
            margin: 7mm 6mm 14mm;
        }

        body {
            margin: 0;
            color: #111827;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.3;
        }

        footer {
            position: fixed;
            right: 0;
            bottom: -17mm;
            left: 0;
            height: 12mm;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        .page {
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .header {
            margin-bottom: 8px;
        }

        .header.compact {
            margin-bottom: 6px;
        }

        .brand-row {
            min-height: 66px;
            text-align: center;
        }

        .company-logo {
            display: block;
            max-height: 64px;
            width: auto;
            margin: 0 auto;
        }

        .rule {
            margin: 4px 0;
            border-top: 1px solid #9ca3af;
        }

        .rule.light {
            margin-top: 2px;
            border-top-color: #d1d5db;
        }

        .title {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-align: center;
            text-transform: uppercase;
        }

        .meta-table,
        .rating-table,
        .signature-table,
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table {
            margin-bottom: 6px;
            table-layout: fixed;
        }

        .compact-meta {
            margin-bottom: 4px;
        }

        .meta-table td {
            padding: 1px 4px;
            line-height: 1.2;
            vertical-align: top;
        }

        .meta-table td:nth-child(1),
        .meta-table td:nth-child(3) {
            width: 14%;
            white-space: nowrap;
        }

        .meta-table td:nth-child(2),
        .meta-table td:nth-child(4) {
            width: 36%;
        }

        .meta-table strong {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .meta-table td:nth-child(2)::before,
        .meta-table td:nth-child(4)::before {
            content: ": ";
            font-weight: 700;
        }

        .meta-table td.no-colon::before {
            content: "";
        }

        .section-title,
        .panel-title {
            margin: 8px 0 4px;
            padding: 3px 5px;
            border-top: 1px solid #9ca3af;
            border-bottom: 1px solid #d1d5db;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
            text-transform: uppercase;
        }

        .instruction-block p {
            margin: 0;
        }

        .section-spacing,
        .review-block,
        .prompt-item {
            margin-bottom: 6px;
        }

        .prompt-item.tight,
        .compact-meta+.section-title {
            margin-bottom: 4px;
        }

        .legend-grid {
            margin-top: 3px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .legend-grid span {
            display: inline-block;
            margin: 0 10px 4px 0;
        }

        .legend-grid strong {
            display: inline-block;
            min-width: 12px;
        }

        .rating-table {
            table-layout: fixed;
        }

        .rating-table th,
        .rating-table td,
        .signature-table td,
        .summary-table td {
            padding: 4px 5px;
            border: 1px solid #000;
        }

        .rating-table th {
            font-size: 10px;
            font-weight: 700;
            line-height: 1.2;
            text-align: center;
            text-transform: uppercase;
            vertical-align: middle;
        }

        .rating-table td {
            font-size: 11px;
            vertical-align: top;
        }

        .center {
            text-align: center;
            vertical-align: middle;
        }

        .checkbox-box {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            font-weight: bold;
            color: #008000;
            display: inline-block;
            text-align: center;
            line-height: 1;
        }

        .professional-skills-table .prof-col-no {
            width: 5%;
        }

        .professional-skills-table .prof-col-particulars {
            width: 39%;
        }

        .professional-skills-table .prof-col-score {
            width: 5%;
        }

        .professional-skills-table .prof-col-na {
            width: 5%;
        }

        .professional-skills-table .prof-col-remarks {
            width: 11%;
        }

        .professional-skills-table .professional-section-title,
        .section-row td {
            font-weight: 700;
            background: #f3f4f6;
        }

        .professional-skills-table .professional-section-title {
            text-align: left;
        }

        .professional-skills-table .skill-text,
        .professional-skills-table .remarks-cell,
        .text-block {
            white-space: pre-line;
        }

        .professional-skills-table .skill-text,
        .professional-skills-table .remarks-cell {
            line-height: 1.2;
        }

        .professional-skills-table th {
            padding: 3px 3px;
        }

        .professional-skills-table td {
            padding: 2px 3px;
        }

        .professional-skills-table .score-cell {
            padding-right: 1px;
            padding-left: 1px;
            line-height: 1;
            vertical-align: middle;
        }

        .professional-skills-table .skill-text {
            padding-left: 4px;
        }

        .professional-skills-table .skill-indent {
            display: inline-block;
            width: 12px;
        }

        .w-no {
            width: 8%;
        }

        .w-skill {
            width: 52%;
        }

        .w-na {
            width: 5%;
        }

        .w-remarks {
            width: 11%;
        }

        .rating-col {
            width: 6%;
        }

        .prompt-label {
            margin-bottom: 2px;
            font-weight: 700;
        }

        .prompt-answer {
            min-height: 22px;
            padding: 5px 6px;
            border: 1px solid #9ca3af;
        }

        .option-row {
            padding-top: 6px;
        }

        .option-item {
            display: inline-block;
            min-width: 150px;
            margin: 0 18px 7px 0;
        }

        .option-check {
            display: inline-block;
            width: 14px;
            height: 14px;
            margin-right: 8px;
            line-height: 13px;
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
        }

        .signature-table {
            table-layout: fixed;
        }

        .signature-box {
            min-height: 68px;
            padding: 5px;
            text-align: center;
        }

        .signature-line {
            margin: 28px 0 4px;
            border-bottom: 1px solid #000;
        }

        .signature-name {
            font-weight: 700;
            text-transform: uppercase;
        }

        .signature-position,
        .signature-date {
            margin-top: 2px;
            font-size: 10px;
        }

        .two-column-grid.single-panel .panel {
            width: 100%;
        }

        .overall-performance-panel {
            max-width: 68%;
        }

        .summary-table {
            margin-top: 4px;
        }

        .summary-total td {
            font-weight: 700;
            background: #f3f4f6;
        }

        .right {
            text-align: right;
        }

        .large-space {
            min-height: 40px;
        }

        .empty-row {
            padding: 8px 0;
            font-style: italic;
            text-align: center;
        }

        .mt-24 {
            margin-top: 14px;
        }

        @media print {
            body {
                font-size: 11px;
            }

            img {
                max-width: 100%;
            }

            .page-break {
                page-break-before: always;
            }
        }
    </style>
</head>

<body>
    @php
        $mark = fn($checked) => $checked ? '<span class="checkbox-box">&#10004;</span>' : '';
        $signatureCount = max(count($signatureEvaluators), 1);
        $logo = 'eg_logo.png';

        if (trim($head['company']) == 'VENTURES') {
            $logo = 'batven.png';
        } elseif (trim($head['company']) == 'CREMATORY') {
            $logo = 'ecc_logo.png';
        } elseif (trim($head['company']) == 'MORTUARY') {
            $logo = 'chapels.png';
        } elseif (trim($head['company']) == 'KIA') {
            $logo = 'primelegacy.png';
        } elseif (trim($head['company']) == 'GARDEN PAWS') {
            $logo = 'pawcrem.png';
        }

        $logoPath = public_path($logo);
        $metaRows = [
            ['Name', $head['employee_name'], 'Period Covered', $head['period_covered']],
            ['Branch', $head['branch'], 'Evaluation Type', $head['evaluation_type']],
            ['Department', $head['department'], 'Years in Service', $head['years_in_service']],
            ['Position', $head['position'], '', ''],
        ];
    @endphp

    <footer>
        <table class="page_footer" style="width: 100%; font-size:15px; border-collapse: collapse;">
            <tr>
                <td style="text-align: left; width: 90%; font-size:9px; border-top: solid 1px #A7A7A7;">
                    <b>Run date: <?php echo date('j-F Y h:i a'); ?> | PeopleHub | Performance Review for {{ $head['employee_name'] }} |
                        {{ $head['evaluation_type'] }} | {{ $head['period_covered'] }}</b>
                </td>
                <td style="text-align: right; width: 10%; font-size:9px; border-top: solid 1px #A7A7A7;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>

    <section class="page">
        <div class="header">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo" style="height: 64px;">
            </div>
            <div class="rule"></div>
            <div class="title">PERFORMANCE REVIEW</div>
            <div class="rule light"></div>
        </div>

        @include('EmployeeEvaluation.partials.evaluation_meta_table', [
            'class' => 'meta-table',
            'rows' => $metaRows,
        ])

        <div class="instruction-block" style="text-align: center;">
            <div class="section-title">Instruction</div>
            <p>
                Rate objectively the personnel concerned on the items below by placing a mark on the
                box corresponding to your chosen value.
            </p>
        </div>

        <div class="legend-block section-spacing" style="text-align: center;">
            <div class="section-title">Ratings</div>
            <div class="legend-grid">
                <span><strong>1 - Needs Improvement</strong></span>
                <span><strong>2 - Average</strong></span>
                <span><strong>3 - Above Average</strong></span>
                <span><strong>4 - Excellent</strong></span>
                <span><strong>NA - Not Applicable</strong></span>
            </div>
        </div>

        <div class="section-title">Professional Skills</div>
        <table class="rating-table bw-print-table professional-skills-table">
            <colgroup>
                <col class="prof-col-no">
                <col class="prof-col-particulars">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-score">
                <col class="prof-col-na">
                <col class="prof-col-remarks">
            </colgroup>
            <thead>
                <tr class="professional-header-top">
                    <th rowspan="2" class="w-no">No</th>
                    <th rowspan="2" class="w-skill">Particulars</th>
                    <th colspan="4">Punctuality / Timeliness</th>
                    <th colspan="4">Accuracy / Correctness</th>
                    <th rowspan="2" class="w-na">NA</th>
                    <th rowspan="2" class="w-remarks">Remarks</th>
                </tr>
                <tr class="professional-header-sub">
                    <!-- <th></th>
                    <th></th> -->
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                    <!-- <th></th>
                    <th></th> -->
                </tr>
            </thead>
            <tbody>
                @forelse ($professionalSkills as $section)
                    @php
                        $parent = $section['parent'];
                        $children = $section['children'];
                        $professionalColspan = 12;
                    @endphp

                    @if ($children->count() > 0)
                        <tr class="professional-section-row">
                            <td colspan="{{ $professionalColspan }}" class="professional-section-title">
                                {{ $section['ordinal'] ?? '' }}. {{ $parent['attribute'] }}
                            </td>
                        </tr>

                        @foreach ($children as $item)
                            <tr class="professional-item-row">
                                <td class="center score-cell">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="skill-text"><span class="skill-indent"></span>{{ $item['attribute'] }}</td>

                                <td class="center score-cell">{!! $mark($item['punctual'] == 1) !!}</td>
                                <td class="center score-cell">{!! $mark($item['punctual'] == 2) !!}</td>
                                <td class="center score-cell">{!! $mark($item['punctual'] == 3) !!}</td>
                                <td class="center score-cell">{!! $mark($item['punctual'] == 4) !!}</td>

                                <td class="center score-cell">{!! $mark($item['accuracy'] == 1) !!}</td>
                                <td class="center score-cell">{!! $mark($item['accuracy'] == 2) !!}</td>
                                <td class="center score-cell">{!! $mark($item['accuracy'] == 3) !!}</td>
                                <td class="center score-cell">{!! $mark($item['accuracy'] == 4) !!}</td>

                                <td class="center score-cell">{!! $mark($item['na']) !!}</td>
                                <td class="text-block remarks-cell">{{ $item['evaluatorremarks'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr class="professional-item-row">
                            <td class="center score-cell">
                                {{ $section['ordinal'] ?? '' }}
                            </td>

                            <td class="skill-text">{{ $parent['attribute'] }}</td>

                            <td class="center score-cell">{!! $mark($parent['punctual'] == 1) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['punctual'] == 2) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['punctual'] == 3) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['punctual'] == 4) !!}</td>

                            <td class="center score-cell">{!! $mark($parent['accuracy'] == 1) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['accuracy'] == 2) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['accuracy'] == 3) !!}</td>
                            <td class="center score-cell">{!! $mark($parent['accuracy'] == 4) !!}</td>

                            <td class="center score-cell">{!! $mark($parent['na']) !!}</td>
                            <td class="text-block remarks-cell">{{ $parent['evaluatorremarks'] ?? '' }}</td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="12" class="center empty-row">No professional skills found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="page">
        <div class="header compact">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo">
            </div>
            <div class="rule"></div>
            <div class="title">PERFORMANCE REVIEW</div>
            <div class="rule light"></div>
        </div>

        @include('EmployeeEvaluation.partials.evaluation_meta_table', [
            'class' => 'meta-table compact-meta',
            'rows' => $metaRows,
        ])

        <div class="section-title">Work Attributes</div>
        <table class="rating-table bw-table">
            <thead>
                <tr>
                    <th class="w-no">No.</th>
                    <th>Attribute</th>
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($workAttributes as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $item['attribute'] }}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 1) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 2) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 3) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 4) !!}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="center empty-row">No work attributes found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="section-title mt-24">Personal Attributes</div>
        <table class="rating-table bw-table">
            <thead>
                <tr>
                    <th class="w-no">No.</th>
                    <th>Attribute</th>
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($personalAttributes as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td>{{ $item['attribute'] }}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 1) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 2) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 3) !!}</td>
                        <td class="center">{!! $mark($item['accuracy'] === 4) !!}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="center empty-row">No personal attributes found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="page">
        <div class="header compact">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo">
            </div>
            <div class="rule"></div>
            <div class="title">PERFORMANCE REVIEW</div>
            <div class="rule light"></div>
        </div>

        @include('EmployeeEvaluation.partials.evaluation_meta_table', [
            'class' => 'meta-table compact-meta',
            'rows' => $metaRows,
        ])

        <div class="section-title">Comments, Suggestions, Recommendations and Areas for Improvement</div>
        <div class="review-block">
            <div class="prompt-item">
                <div class="prompt-label">1. Among subject's strengths, I appreciate the most his/her:</div>
                <div class="prompt-answer text-block">
                    @forelse ($commentEvaluators as $evaluator)
                        <div><strong>{{ $evaluator['label'] }}:</strong> {{ $evaluator['strengths'] }}</div>
                    @empty
                        &nbsp;
                    @endforelse
                </div>
            </div>
            <div class="prompt-item">
                <div class="prompt-label">2. Among subject's weaknesses, the most limiting or least appreciated is
                    his/her:</div>
                <div class="prompt-answer text-block">
                    @forelse ($commentEvaluators as $evaluator)
                        <div><strong>{{ $evaluator['label'] }}:</strong> {{ $evaluator['weaknesses'] }}</div>
                    @empty
                        &nbsp;
                    @endforelse
                </div>
            </div>
            <div class="prompt-item">
                <div class="prompt-label">3. Recommendations</div>
                <div class="prompt-answer text-block">
                    @forelse ($commentEvaluators as $evaluator)
                        <div><strong>{{ $evaluator['label'] }}:</strong> {{ $evaluator['recommendations'] }}</div>
                    @empty
                        &nbsp;
                    @endforelse
                </div>
            </div>
        </div>

        <div class="prompt-item tight">
            <div class="prompt-label">4. Employment Status Recommendation</div>
            <div class="option-row">
                @foreach ($remarks['employment_status_options'] as $option)
                    <div class="option-item">
                        <span class="option-check">{!! $mark($option['checked']) !!}</span>
                        <span>{{ $option['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="section-title mt-24">Comments of Evaluated Employee</div>
        <div class="prompt-item tight">
            <div class="prompt-label">Comments of the employee:</div>
            <div class="prompt-answer text-block large-space">{{ $remarks['employee_comments'] }}</div>
        </div>
        <div class="prompt-item tight">
            <div class="prompt-label">Other areas/department that you would want to explore at work:</div>
            <div class="prompt-answer text-block large-space">{{ $remarks['other_areas_to_explore'] }}</div>
        </div>
        <div class="prompt-item tight">
            <div class="prompt-label">Are you willing to relocate or transfer to another branch?</div>
            <div class="option-row">
                @foreach ($remarks['transfer_options'] as $option)
                    <div class="option-item">
                        <span class="option-check">{!! $mark($option['checked']) !!}</span>
                        <span>{{ $option['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="page">
        <div class="header compact">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo">
            </div>
            <div class="rule"></div>
            <div class="title">PERFORMANCE REVIEW</div>
            <div class="rule light"></div>
        </div>

        @include('EmployeeEvaluation.partials.evaluation_meta_table', [
            'class' => 'meta-table compact-meta',
            'rows' => $metaRows,
        ])

        <div class="section-title">Evaluator Signature Section</div>
        <table class="signature-table">
            <tr>
                @forelse ($signatureEvaluators as $evaluator)
                    <td style="width: {{ 100 / $signatureCount }}%;">
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <div class="signature-name">{{ $evaluator['name'] }}</div>
                            <div class="signature-position">{{ $evaluator['position'] }}</div>
                            <div class="signature-date">Date: {{ $evaluator['date'] }}</div>
                        </div>
                    </td>
                @empty
                    <td>
                        <div class="signature-box">
                            <div class="signature-line"></div>
                            <div class="signature-name">No evaluator signatory available</div>
                            <div class="signature-position">&nbsp;</div>
                            <div class="signature-date">&nbsp;</div>
                        </div>
                    </td>
                @endforelse
            </tr>
        </table>

        <div class="section-title mt-24">Employee Signature Section</div>
        <table class="signature-table">
            <tr>
                <td style="width: 65%;">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-name">{{ $head['employee_name'] }}</div>
                        <div class="signature-position">{{ $head['position'] }}</div>
                    </div>
                </td>
                <td style="width: 35%;">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-name">Date Signed</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="two-column-grid single-panel mt-24">
            <div class="panel overall-performance-panel">
                <div class="panel-title">Over-all Assessment of Performance (For HR's use only )</div>
                <table class="summary-table">
                    <tr>
                        <td>Professional Skills (60%)</td>
                        <td class="right">{{ $summary['professional'] }} %</td>
                    </tr>
                    <tr>
                        <td>Work Attributes (20%)</td>
                        <td class="right">{{ $summary['work'] }} %</td>
                    </tr>
                    <tr>
                        <td>Personal Attributes (20%)</td>
                        <td class="right">{{ $summary['personal'] }} %</td>
                    </tr>
                    <tr class="summary-total">
                        <td>Total Rating</td>
                        <td class="right">{{ $summary['total'] }} %</td>
                    </tr>
                    <tr>
                        <td>Adjectival Rating</td>
                        <td class="right">{{ $summary['adjectival'] }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="section-title mt-24">Recommended Personnel Action:</div>
        <table class="signature-table personnel-action-table">
            <tr>
                <td style="width: 50%;">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-name">EVAN ROJALES-MOJICA</div>
                        <div class="signature-position">AVP - HRMD</div>
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-name">{{ $personnelActionSignatory['name'] }}</div>
                        <div class="signature-position">{{ $personnelActionSignatory['position'] }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </section>
</body>

</html>
