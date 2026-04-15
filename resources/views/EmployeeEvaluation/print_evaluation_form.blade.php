<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Performance Review - {{ $head['employee_name'] }}</title>
    <style>
        {!! file_get_contents(resource_path('css/evaluation-form-print.css')) !!}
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

        <table class="meta-table">
            <tr>
                <td><strong>Name</strong></td>
                <td>{{ $head['employee_name'] }}</td>
                <td><strong>Period Covered</strong></td>
                <td>{{ $head['period_covered'] }}</td>
            </tr>
            <tr>
                <td><strong>Branch</strong></td>
                <td>{{ $head['branch'] }}</td>
                <td><strong>Evaluation Type</strong></td>
                <td>{{ $head['evaluation_type'] }}</td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td>{{ $head['department'] }}</td>
                <td><strong>Years in Service</strong></td>
                <td>{{ $head['years_in_service'] }}</td>
            </tr>
            <tr>
                <td><strong>Position</strong></td>
                <td>{{ $head['position'] }}</td>
                <td><strong>Form No.</strong></td>
                <td>{{ $head['id'] }}</td>
            </tr>
        </table>

        <div class="instruction-block">
            <div class="section-title">Instruction</div>
            <p>
                Rate objectively the personnel concerned on the items below by placing a mark on the
                box corresponding to your chosen value.
            </p>
        </div>

        <div class="legend-block">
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
        <table class="rating-table professional-table">
            <thead>
                <tr>
                    <th class="w-no">No.</th>
                    <th class="w-skill">Professional Skills</th>
                    <th colspan="4">Punctuality</th>
                    <th colspan="4">Accuracy</th>
                    <th class="w-na">NA</th>
                    <th class="w-remarks">Evaluator Remarks</th>
                </tr>
                <tr>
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
                    <td colspan="12">
                        {{ $section['ordinal'] }}. {{ $section['title'] }}
                    </td>
                </tr>

                @foreach ($section['items'] as $item)
                <tr>
                    <td class="center">{{ $item['sub'] }}</td>
                    <td>{{ $item['attribute'] }}</td>

                    <td class="center">{{ $mark($item['punctual'] === 1) }}</td>
                    <td class="center">{{ $mark($item['punctual'] === 2) }}</td>
                    <td class="center">{{ $mark($item['punctual'] === 3) }}</td>
                    <td class="center">{{ $mark($item['punctual'] === 4) }}</td>

                    <td class="center">{{ $mark($item['accuracy'] === 1) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 2) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 3) }}</td>
                    <td class="center">{{ $mark($item['accuracy'] === 4) }}</td>

                    <td class="center">{{ $mark($item['na']) }}</td>
                    <td class="text-block">{{ $item['evaluatorremarks'] }}</td>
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

        <table class="meta-table compact-meta">
            <tr>
                <td><strong>Name</strong></td>
                <td>{{ $head['employee_name'] }}</td>
                <td><strong>Period Covered</strong></td>
                <td>{{ $head['period_covered'] }}</td>
            </tr>
            <tr>
                <td><strong>Branch</strong></td>
                <td>{{ $head['branch'] }}</td>
                <td><strong>Evaluation Type</strong></td>
                <td>{{ $head['evaluation_type'] }}</td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td>{{ $head['department'] }}</td>
                <td><strong>Years in Service</strong></td>
                <td>{{ $head['years_in_service'] }}</td>
            </tr>
            <tr>
                <td><strong>Position</strong></td>
                <td>{{ $head['position'] }}</td>
                <td><strong>Form No.</strong></td>
                <td>{{ $head['id'] }}</td>
            </tr>
        </table>

        <div class="section-title">Work Attributes</div>
        <table class="rating-table">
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
        <table class="rating-table">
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

        <table class="meta-table compact-meta">
            <tr>
                <td><strong>Name</strong></td>
                <td>{{ $head['employee_name'] }}</td>
                <td><strong>Period Covered</strong></td>
                <td>{{ $head['period_covered'] }}</td>
            </tr>
            <tr>
                <td><strong>Branch</strong></td>
                <td>{{ $head['branch'] }}</td>
                <td><strong>Evaluation Type</strong></td>
                <td>{{ $head['evaluation_type'] }}</td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td>{{ $head['department'] }}</td>
                <td><strong>Years in Service</strong></td>
                <td>{{ $head['years_in_service'] }}</td>
            </tr>
            <tr>
                <td><strong>Position</strong></td>
                <td>{{ $head['position'] }}</td>
                <td><strong>Form No.</strong></td>
                <td>{{ $head['id'] }}</td>
            </tr>
        </table>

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

        <table class="meta-table compact-meta">
            <tr>
                <td><strong>Name</strong></td>
                <td>{{ $head['employee_name'] }}</td>
                <td><strong>Period Covered</strong></td>
                <td>{{ $head['period_covered'] }}</td>
            </tr>
            <tr>
                <td><strong>Branch</strong></td>
                <td>{{ $head['branch'] }}</td>
                <td><strong>Evaluation Type</strong></td>
                <td>{{ $head['evaluation_type'] }}</td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td>{{ $head['department'] }}</td>
                <td><strong>Years in Service</strong></td>
                <td>{{ $head['years_in_service'] }}</td>
            </tr>
            <tr>
                <td><strong>Position</strong></td>
                <td>{{ $head['position'] }}</td>
                <td><strong>Form No.</strong></td>
                <td>{{ $head['id'] }}</td>
            </tr>
        </table>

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

        <div class="two-column-grid mt-24">
            <div class="panel">
                <div class="panel-title">Over-all Assessment of Performance</div>
                <table class="summary-table">
                    <tr>
                        <td>Professional Skills</td>
                        <td class="right">{{ $summary['professional'] }}</td>
                    </tr>
                    <tr>
                        <td>Work Attributes</td>
                        <td class="right">{{ $summary['work'] }}</td>
                    </tr>
                    <tr>
                        <td>Personal Attributes</td>
                        <td class="right">{{ $summary['personal'] }}</td>
                    </tr>
                    <tr class="summary-total">
                        <td>Total Rating</td>
                        <td class="right">{{ $summary['total'] }}</td>
                    </tr>
                    <tr>
                        <td>Adjectival Rating</td>
                        <td class="right">{{ $summary['adjectival'] }}</td>
                    </tr>
                </table>
            </div>

            <div class="panel">
                <div class="panel-title">Recommended Personnel Action</div>
                <div class="checkbox-list compact">
                    @foreach ($remarks['employment_status_options'] as $option)
                    <div class="checkbox-item">
                        <span class="checkbox-box">{{ $mark($option['checked']) }}</span>
                        <span>{{ $option['label'] }}</span>
                    </div>
                    @endforeach
                </div>

                <div class="mini-divider"></div>

                <div class="checkbox-list compact">
                    @foreach ($remarks['transfer_options'] as $option)
                    <div class="checkbox-item">
                        <span class="checkbox-box">{{ $mark($option['checked']) }}</span>
                        <span>Transfer: {{ $option['label'] }}</span>
                    </div>
                    @endforeach
                </div>

                <div class="text-block mt-16">
                    <strong>Other Area / Department:</strong><br>
                    {{ $remarks['other_areas_to_explore'] }}
                </div>
            </div>
        </div>
    </section>
</body>

</html>
