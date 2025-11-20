<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>ORGANIZATIONAL CHART</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        body,
        html {
            height: 100%;
            margin: 0;
        }

        .bg {
            /* The image used */
            /* background-image: url("cert-bg.png"); */
            /* Full height */
            height: 100%;

            /* Center and scale the image nicely */
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
        }

        .name {
            font-size: 48px;
            color: #333;
        }

        .chip {
            padding: 0 12px;
            font-size: 12px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        /* ADDED TWO CHIPS DEPENDS ON HOW MANY MEMBERS UNDER THE THE PERSON */
        /* FOR MEDIUM ARRAY DATA */
        .chip1 {
            padding: 0 12px;
            font-size: 10px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;
            align-items: center;
            justify-content: center;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        /* FOR LARGE ARRAY DATA */
        .chip2 {
            padding: 0 12px;
            width: 90%;
            font-size: 7px;
            line-height: 12px;
            border-radius: 16px;
            background-color: #03b6fc;
            color: black;
            text-align: center;
            white-space: nowrap;

            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: auto;
        }

        /* Tree structure styles */
        .org-tree-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 30px;
            width: 100%;
        }

        .team-container {
            border: 2px solid #03b6fc;
            border-radius: 15px;
            padding: 20px;
            background-color: #f9f9f9;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            margin: 10px;
        }

        .supervisor-section {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #03b6fc;
        }

        .employee-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .employee-card {
            text-align: center;
            padding: 10px;
            border-radius: 10px;
            background-color: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    @php

        $ranks = (array) [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank & File',
        ];

    @endphp


    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">

            <!-- header -->
            @include('OrgChart.component.header')

            <div style="text-align: center; width: 275mm; padding: 5px; margin-top: 140px;">

                {{-- BUILD HIERARCHICAL TREE STRUCTURE --}}
                @php
                    // Build tree structure from flat data
                    $orgTree = [];
                    $employeeData = [];

                    // First, create a lookup array for all employees
                    foreach ($head['cols'] as $employee) {
                        $employeeData[$employee['empid']] = $employee;
                    }

                    // Group employees by hierarchy level and supervisor
                    $hierarchy = [];
                    foreach ($head['cols'] as $employee) {
                        $level = $employee['row'];
                        $supervisor = $employee['col'];

                        if (!isset($hierarchy[$level])) {
                            $hierarchy[$level] = [];
                        }
                        if (!isset($hierarchy[$level][$supervisor])) {
                            $hierarchy[$level][$supervisor] = [];
                        }
                        $hierarchy[$level][$supervisor][] = $employee;
                    }

                    // Sort levels
                    ksort($hierarchy);
                @endphp

                <div style="display: flex; flex-direction: column; align-items: center; gap: 30px;">
                    {{-- Render each hierarchy level --}}
                    @php
                        $previousLevelTitle = '';
                        $isFirstLevel = true;
                    @endphp

                    @foreach ($hierarchy as $level => $supervisors)
                        @php
                            $currentLevelTitle =
                                collect($head['rows'])->where('row', $level)->first()['title'] ?? 'Level ' . $level;
                        @endphp

                        {{-- Add page break if level title changed and it's not the first level --}}
                        @if (!$isFirstLevel && $currentLevelTitle !== $previousLevelTitle)
                            <div style="page-break-before: always;"></div>
                        @endif

                        <div style="width: 100%; margin-bottom: 40px;">
                            {{-- Level Title --}}
                            <div style="text-align: center; margin-bottom: 20px;">
                                <h3
                                    style="font-family: 'Courier New', Courier, monospace; font-size: 1.2em; margin: 0; padding: 10px; background-color: #f0f0f0; border-radius: 5px;">
                                    {{ $currentLevelTitle }}
                                </h3>
                            </div>

                            {{-- Display supervisors and their teams --}}
                            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 30px;">
                                @foreach ($supervisors as $supervisorId => $employees)
                                    <div
                                        style="border: 2px solid #03b6fc; border-radius: 15px; padding: 20px; background-color: #f9f9f9; min-width: 300px; max-width: 500px;">

                                        {{-- Show supervisor info if exists --}}
                                        @if (isset($employeeData[$supervisorId]))
                                            @php $supervisor = $employeeData[$supervisorId]; @endphp
                                            <div
                                                style="text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #03b6fc;">
                                                <div style="margin-bottom: 10px;">
                                                    <img src="{{ 'placeholder.png' }}" alt="{{ $supervisor['Name'] }}"
                                                        height="80" width="80"
                                                        style="border-radius: 50%; object-fit: cover; border: 3px solid #03b6fc;" />
                                                </div>
                                                <div
                                                    style="font-size: 0.8em; font-weight: bold; color: #333; margin-bottom: 5px;">
                                                    {{ $supervisor['Name'] }}
                                                </div>
                                                <div class="chip"
                                                    style="font-size: 0.7em; color: white; margin-bottom: 5px;">
                                                    {{ $supervisor['Position'] }}
                                                </div>
                                                @if ($supervisor['job_classification'])
                                                    <div style="font-size: 0.6em; color: red; font-weight: bold;">
                                                        ({{ $supervisor['job_classification'] }})
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- Show team members in vertical columns with dynamic sizing --}}
                                        @php
                                            // Group employees by job classification
                                            $employeesByClassification = [];
                                            foreach ($employees as $employee) {
                                                $classification = $employee['job_classification'] ?? 'Unclassified';
                                                if (!isset($employeesByClassification[$classification])) {
                                                    $employeesByClassification[$classification] = [];
                                                }
                                                $employeesByClassification[$classification][] = $employee;
                                            }
                                            // Sort classifications
                                            ksort($employeesByClassification);

                                            // Set maximum rows to 5
                                            $maxRows = 5;

                                            // Determine sizing based on employee counts
                                            $totalEmployees = array_sum(array_map('count', $employeesByClassification));
                                            $avgEmployeesPerClass = $totalEmployees / count($employeesByClassification);
                                        @endphp

                                        {{-- Create table with dynamic sizing based on employee count --}}
                                        <table style="width: 100%; border-collapse: collapse; margin-top: 8px;">
                                            {{-- Header row with job classifications --}}
                                            <thead>
                                                <tr>
                                                    @foreach ($employeesByClassification as $classification => $classEmployees)
                                                        @php
                                                            $employeeCount = count($classEmployees);
                                                            // Dynamic sizing based on employee count
                                                            if ($employeeCount < 3) {
                                                                $headerPadding = '3px';
                                                                $headerFont = '0.5em';
                                                                $countFont = '0.4em';
                                                            } elseif ($employeeCount == 5) {
                                                                $headerPadding = '6px';
                                                                $headerFont = '0.7em';
                                                                $countFont = '0.6em';
                                                            } else {
                                                                $headerPadding = '4px';
                                                                $headerFont = '0.6em';
                                                                $countFont = '0.5em';
                                                            }
                                                        @endphp
                                                        <th
                                                            style="border: 2px solid #03b6fc; background-color: #03b6fc; color: white; padding: {{ $headerPadding }}; text-align: center; font-size: {{ $headerFont }}; font-weight: bold; vertical-align: middle; width: {{ 100 / count($employeesByClassification) }}%;">
                                                            {{ $classification }}
                                                            <br>
                                                            <span
                                                                style="font-size: {{ $countFont }}; font-weight: normal;">({{ $employeeCount }})</span>
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>

                                            {{-- Body rows with employees stacked vertically (max 5 rows) --}}
                                            <tbody>
                                                @for ($row = 0; $row < $maxRows; $row++)
                                                    <tr>
                                                        @foreach ($employeesByClassification as $classification => $classEmployees)
                                                            @php
                                                                $employeeCount = count($classEmployees);
                                                                // Enhanced dynamic sizing for optimal print layout
                                                                if ($employeeCount == 1) {
                                                                    // Single employee - compact but readable
                                                                    $cellPadding = '3px';
                                                                    $photoSize = 28;
                                                                    $nameFont = '0.38em';
                                                                    $posFont = '0.28em';
                                                                    $nameMB = '2px';
                                                                    $photoMB = '2px';
                                                                    $chipPadding = '2px 3px';
                                                                    $emptyHeight = '45px';
                                                                    $charLimit = 16;
                                                                } elseif ($employeeCount == 2) {
                                                                    // Two employees - balanced spacing
                                                                    $cellPadding = '4px';
                                                                    $photoSize = 30;
                                                                    $nameFont = '0.4em';
                                                                    $posFont = '0.3em';
                                                                    $nameMB = '3px';
                                                                    $photoMB = '3px';
                                                                    $chipPadding = '2px 3px';
                                                                    $emptyHeight = '48px';
                                                                    $charLimit = 17;
                                                                } elseif ($employeeCount == 3) {
                                                                    // Three employees - optimal for print without too much empty space
                                                                    $cellPadding = '4px';
                                                                    $photoSize = 32;
                                                                    $nameFont = '0.42em';
                                                                    $posFont = '0.32em';
                                                                    $nameMB = '3px';
                                                                    $photoMB = '3px';
                                                                    $chipPadding = '3px 4px';
                                                                    $emptyHeight = '52px';
                                                                    $charLimit = 18;
                                                                } elseif ($employeeCount == 4) {
                                                                    // Four employees - slightly more compact to prevent overcrowding
                                                                    $cellPadding = '5px';
                                                                    $photoSize = 33;
                                                                    $nameFont = '0.43em';
                                                                    $posFont = '0.33em';
                                                                    $nameMB = '3px';
                                                                    $photoMB = '3px';
                                                                    $chipPadding = '3px 4px';
                                                                    $emptyHeight = '55px';
                                                                    $charLimit = 19;
                                                                } elseif ($employeeCount == 5) {
                                                                    // Five employees - maximum efficiency, no empty space
                                                                    $cellPadding = '5px';
                                                                    $photoSize = 34;
                                                                    $nameFont = '0.44em';
                                                                    $posFont = '0.34em';
                                                                    $nameMB = '4px';
                                                                    $photoMB = '4px';
                                                                    $chipPadding = '3px 4px';
                                                                    $emptyHeight = '58px';
                                                                    $charLimit = 20;
                                                                } else {
                                                                    // More than 5 employees - very compact
                                                                    $cellPadding = '3px';
                                                                    $photoSize = 26;
                                                                    $nameFont = '0.36em';
                                                                    $posFont = '0.26em';
                                                                    $nameMB = '2px';
                                                                    $photoMB = '2px';
                                                                    $chipPadding = '2px 3px';
                                                                    $emptyHeight = '42px';
                                                                    $charLimit = 15;
                                                                }
                                                            @endphp
                                                            <td
                                                                style="border: 1px solid #03b6fc; padding: {{ $cellPadding }}; text-align: center; vertical-align: top; background-color: white;">
                                                                @if (isset($classEmployees[$row]))
                                                                    @php $employee = $classEmployees[$row]; @endphp

                                                                    {{-- Employee photo --}}
                                                                    <div style="margin-bottom: {{ $photoMB }};">
                                                                        <img src="{{ 'placeholder.png' }}"
                                                                            alt="{{ $employee['Name'] }}"
                                                                            height="{{ $photoSize }}"
                                                                            width="{{ $photoSize }}"
                                                                            style="border-radius: 50%; object-fit: cover; border: 1px solid #03b6fc;" />
                                                                    </div>

                                                                    {{-- Employee name --}}
                                                                    <div
                                                                        style="font-size: {{ $nameFont }}; font-weight: bold; color: #333; margin-bottom: {{ $nameMB }}; min-height: 1.2em; display: flex; align-items: center; justify-content: center; word-wrap: break-word; overflow-wrap: break-word; line-height: 1.0;">
                                                                        {{ $employee['Name'] }}
                                                                    </div>

                                                                    {{-- Employee position --}}
                                                                    @php
                                                                        // Smart word wrapping - keep words together, cut if too long overall
                                                                        $position = $employee['Position'];

                                                                        // If position fits in one line, keep it as is
                                                                        if (strlen($position) <= $charLimit) {
                                                                            $positionLines = $position;
                                                                        } else {
                                                                            // Position is too long, try to fit words together first
                                                                            $words = explode(' ', $position);
                                                                            $lines = [];
                                                                            $currentLine = '';

                                                                            foreach ($words as $word) {
                                                                                $testLine = empty($currentLine)
                                                                                    ? $word
                                                                                    : $currentLine . ' ' . $word;

                                                                                // If adding this word fits within the limit
                                                                                if (strlen($testLine) <= $charLimit) {
                                                                                    $currentLine = $testLine;
                                                                                } else {
                                                                                    // Current line is full, save it and start new line
                                                                                    if (!empty($currentLine)) {
                                                                                        $lines[] = $currentLine;
                                                                                        $currentLine = $word;
                                                                                    } else {
                                                                                        // Single word is too long, we need to cut it
                                                                                        $lines[] = substr(
                                                                                            $word,
                                                                                            0,
                                                                                            $charLimit,
                                                                                        );
                                                                                        $remaining = substr(
                                                                                            $word,
                                                                                            $charLimit,
                                                                                        );
                                                                                        $currentLine = $remaining;
                                                                                    }
                                                                                }
                                                                            }

                                                                            // Add the last line if not empty
                                                                            if (!empty($currentLine)) {
                                                                                $lines[] = $currentLine;
                                                                            }

                                                                            $positionLines = implode("\n", $lines);
                                                                        }
                                                                    @endphp

                                                                    <div class="chip"
                                                                        style="font-size: {{ $posFont }}; color: white; padding: {{ $chipPadding }}; margin-bottom: 1px; min-height: 1.2em; display: flex; align-items: center; justify-content: center; word-wrap: break-word; overflow-wrap: break-word; line-height: 1.0;">
                                                                        {!! nl2br(e($positionLines)) !!}
                                                                    </div>
                                                                @else
                                                                    {{-- Empty cell with dynamic height --}}
                                                                    <div style="height: {{ $emptyHeight }};"></div>
                                                                @endif
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endfor
                                            </tbody>
                                        </table> {{-- Team count --}}
                                        <div
                                            style="text-align: center; margin-top: 15px; font-size: 0.7em; color: #666;">
                                            Total Team Members: {{ count($employees) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        @php
                            $previousLevelTitle = $currentLevelTitle;
                            $isFirstLevel = false;
                        @endphp
                    @endforeach
                </div>
            </div>
        </div>
    </page>
</body>

</html>
