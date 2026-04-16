<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Evaluation Form</title>

    <style>
        {!! file_get_contents(public_path('css/print-evaluation.css')) !!}

        @media print {
            .page-break {
                page-break-before: always;
            }
        }
    </style>
</head>

<body>
    @php
        $mark = fn ($checked) => $checked ? "\u{2713}" : '';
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
            ['Position', $head['position'], 'Form No.', $head['id']],
        ];
    @endphp

    <footer>
        <table class="page_footer" style="width: 100%; font-size:15px;">
            <tr style="border-top: solid 1px #A7A7A7;">
                <td style="text-align: left; width: 90%; font-size:9px;">
                    <b>Run date: <?php echo date('j-F Y h:i a'); ?> | PeopleHub | PERFORMANCE REVIEW FOR {{ $head['employee_name'] }}</b>
                </td>
                <td style="text-align: right; width: 10%; font-size:9px;">
                    <strong class="page-number"></strong>
                </td>
            </tr>
        </table>
    </footer>

    <section class="page">
        <div class="header">
            <div class="brand-row">
                <img src="{{ $logoPath }}" alt="Company Logo" class="company-logo">
            </div>
            <div class="rule"></div>
            <div class="title">PERFORMANCE REVIEW</div>
            <div class="rule light"></div>
        </div>

        @include('EmployeeEvaluation.partials.evaluation_meta_table', ['class' => 'meta-table', 'rows' => $metaRows])

        <div class="instruction-block">
            <div class="section-title">Instruction</div>
            <p>
                Rate objectively the personnel concerned on the items below by placing a mark on the
                box corresponding to your chosen value.
            </p>
        </div>

        <div class="legend-block section-spacing">
            <div class="section-title">Ratings</div>
            <div class="legend-grid">
                <span><strong>1</strong> Needs Improvement</span>
                <span><strong>2</strong> Average</span>
                <span><strong>3</strong> Above Average</span>
                <span><strong>4</strong> Excellent</span>
                <span><strong>NA</strong> Not Applicable</span>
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
                    <th class="w-no">No</th>
                    <th class="w-skill">Particulars</th>
                    <th colspan="4">Punctuality / Timeliness</th>
                    <th colspan="4">Accuracy / Correctness</th>
                    <th class="w-na">NA</th>
                    <th class="w-remarks">Remarks</th>
                </tr>
                <tr class="professional-header-sub">
                    <th></th>
                    <th></th>
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                    <th class="rating-col">1</th>
                    <th class="rating-col">2</th>
                    <th class="rating-col">3</th>
                    <th class="rating-col">4</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($professionalSkills as $section)
                <tr class="section-row">
                    <td colspan="12" class="professional-section-title">
                        {{ $section['ordinal'] }}. {{ $section['title'] }}
                    </td>
                </tr>

                @foreach ($section['items'] as $item)
                <tr class="professional-item-row">
                    <td class="center score-cell">{{ $item['sub'] }}</td>
                    <td class="skill-text">{{ $item['attribute'] }}</td>

                    <td class="center score-cell">{{ $mark($item['punctual'] === 1) }}</td>
                    <td class="center score-cell">{{ $mark($item['punctual'] === 2) }}</td>
                    <td class="center score-cell">{{ $mark($item['punctual'] === 3) }}</td>
                    <td class="center score-cell">{{ $mark($item['punctual'] === 4) }}</td>

                    <td class="center score-cell">{{ $mark($item['accuracy'] === 1) }}</td>
                    <td class="center score-cell">{{ $mark($item['accuracy'] === 2) }}</td>
                    <td class="center score-cell">{{ $mark($item['accuracy'] === 3) }}</td>
                    <td class="center score-cell">{{ $mark($item['accuracy'] === 4) }}</td>

                    <td class="center score-cell">{{ $mark($item['na']) }}</td>
                    <td class="text-block remarks-cell">{{ $item['evaluatorremarks'] ?? '' }}</td>
                </tr>
                @endforeach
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

        @include('EmployeeEvaluation.partials.evaluation_meta_table', ['class' => 'meta-table compact-meta', 'rows' => $metaRows])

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
                    <td class="center">{{ $mark($item['accuracy'] === 1) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 2) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 3) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 4) }}</td>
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
                    <td class="center">{{ $mark($item['accuracy'] === 1) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 2) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 3) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 4) }}</td>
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

        @include('EmployeeEvaluation.partials.evaluation_meta_table', ['class' => 'meta-table compact-meta', 'rows' => $metaRows])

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
                <div class="prompt-label">2. Among subject's weaknesses, the most limiting or least appreciated is his/her:</div>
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
                    <span class="checkbox-box">{{ $mark($option['checked']) }}</span>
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
                    <span class="checkbox-box">{{ $mark($option['checked']) }}</span>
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

        @include('EmployeeEvaluation.partials.evaluation_meta_table', ['class' => 'meta-table compact-meta', 'rows' => $metaRows])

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
    </section>
</body>

</html>
