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
            background-image: url("cert-bg.png");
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
            padding: 8px 12px;
            font-size: 12px;
            line-height: 1.2;
            border-radius: 16px;
            background-color: #03b6fc;
            color: white;
            text-align: center;
            word-wrap: break-word;
            overflow-wrap: break-word;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 40px;
            box-sizing: border-box;
        }

        /* Enhanced responsive styles for different grid sizes */
        .employee-card {
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 10px;
        }

        .employee-card:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        /* Grid layout styles */
        .org-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            width: 100%;
            max-width: 100%;
        }

        /* Responsive image container */
        .employee-image-container {
            position: relative;
            display: inline-block;
            margin-bottom: 10px;
        }

        .employee-image-container img {
            border: 3px solid #ddd;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .employee-image-container:hover img {
            border-color: #03b6fc;
            transform: scale(1.05);
        }

        /* Job classification badge */
        .job-classification {
            display: inline-block;
            background: linear-gradient(45deg, #ff4757, #ff6b7a);
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.6em;
            font-weight: bold;
            margin-top: 5px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }

        /* Page break utilities */
        .page-break {
            page-break-before: always;
        }

        /* Title styles */
        .rank-title {
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
            color: #2c3e50;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
            margin-bottom: 10px;
        }

        .job-class-title {
            color: #7f8c8d;
            font-weight: 600;
            margin-bottom: 20px;
        }

        /* Employee name styling */
        .employee-name {
            font-weight: bold;
            color: #53dd57;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
            margin-bottom: 5px;
        }

        /* Employee ID styling */
        .employee-id {
            color: #888;
            font-size: 0.5em;
            margin-bottom: 5px;
            opacity: 0.8;
        }
    </style>
</head>

<body>

    @php
        $ranks = [
            1 => 'Executive',
            2 => 'Manager',
            3 => 'Supervisor',
            4 => 'Rank & File',
<<<<<<< HEAD
=======
            4.1 => 'Consultant',
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
        ];

        // Group employees by rank and job classification, ordered by rank hierarchy
        $groupedEmployees = [];

        // Initialize all ranks to maintain order
        foreach ($ranks as $rankNum => $rankTitle) {
            $groupedEmployees[$rankNum] = [];
        }

        // Group employees by rank and job classification
        foreach ($head->cols as $employee) {
            $rank = (int) $employee['row'];
            $jobClass = $employee['job_classification'];

            if (!isset($groupedEmployees[$rank][$jobClass])) {
                $groupedEmployees[$rank][$jobClass] = [];
            }
            $groupedEmployees[$rank][$jobClass][] = $employee;
        }

        // Remove empty ranks
        $groupedEmployees = array_filter($groupedEmployees);

    @endphp

    @foreach ($groupedEmployees as $rankLevel => $jobClasses)
        @foreach ($jobClasses as $jobClass => $employees)
            @php
                // Calculate how many rows this job class will need
                $totalEmployees = count($employees);
                $maxColumns = 4;
                $rowsNeeded = ceil($totalEmployees / $maxColumns);

                // If more than 5 rows needed, chunk into pages
                $maxRowsPerPage = 5;
                $employeesPerPage = $maxRowsPerPage * $maxColumns; // 20 employees max per page

                if ($rowsNeeded > $maxRowsPerPage) {
                    $employeeChunks = array_chunk($employees, $employeesPerPage);
                } else {
                    $employeeChunks = [$employees]; // Single page
                }

                // Determine image size based on number of employees in this job class
                if ($totalEmployees <= 3) {
                    $imageSize = 100; // Large images for very small groups
                    $fontSize = '0.8em';
                    $nameSize = '0.8em';
                } elseif ($totalEmployees <= 8) {
                    $imageSize = 80; // Medium-large images
                    $fontSize = '0.7em';
                    $nameSize = '0.7em';
                } elseif ($totalEmployees <= 15) {
                    $imageSize = 60; // Medium images
                    $fontSize = '0.6em';
                    $nameSize = '0.6em';
                } else {
                    $imageSize = 45; // Small images for large groups
                    $fontSize = '0.5em';
                    $nameSize = '0.5em';
                }
            @endphp

            @foreach ($employeeChunks as $chunkIndex => $employeeChunk)
                <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
                    <div class="bg">
                        <!-- header -->
                        @include('OrgChart.component.header')
                        <div style="text-align: center; width: 275mm; padding: 5px; margin-top: 200px;">
                            <!-- Rank and Job Class Title -->
                            <div style="text-align: center; margin-bottom: 30px;">
                                <h2
                                    style="font-size: 1.8em; font-family: 'Courier New', Courier, monospace; margin-bottom: 15px; color: #2c3e50; text-shadow: 1px 1px 2px rgba(0,0,0,0.1);">
                                    {{ $ranks[$rankLevel] }}
                                </h2>
                                <h3 style="font-size: 1.3em; color: #34495e; margin-bottom: 10px; font-weight: 600;">
                                    Job Classification: {{ $jobClass }}
                                </h3>
                                @if (count($employeeChunks) > 1)
                                    <p style="font-size: 1em; color: #7f8c8d; margin-bottom: 5px;">
                                        Page {{ $chunkIndex + 1 }} of {{ count($employeeChunks) }}
                                    </p>
                                @endif
                                <p style="font-size: 0.9em; color: #95a5a6;">
                                    Total Employees: {{ count($employeeChunk) }}
                                    @if (count($employeeChunks) > 1)
                                        ({{ $totalEmployees }} total in {{ $jobClass }})
                                    @endif
                                </p>
                            </div>

                            <!-- Employee Grid -->
                            <table width="100%" style="border-collapse: separate; border-spacing: 20px;">
                                @php
                                    $employeeCounter = 0;
                                    $maxColumns = 4;
                                    $currentPageRows = ceil(count($employeeChunk) / $maxColumns);
                                @endphp

                                @foreach ($employeeChunk as $employee)
                                    @if ($employeeCounter % $maxColumns == 0)
                                        <tr>
                                    @endif

                                    <td
                                        style="padding: 15px; text-align: center; vertical-align: top; width: 25%; height: 180px;">
                                        <div
                                            style="background: rgba(255,255,255,0.1); border-radius: 15px; padding: 15px; height: 100%; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                                            <!-- Employee Image -->
                                            <div class="employee-image-container">
                                                <img src="{{ $employee['img_src'] ?? 'placeholder.png' }}"
                                                    alt="{{ $employee['Name'] }}" height="{{ $imageSize }}"
                                                    width="{{ $imageSize }}"
                                                    style="border-radius: 50%; object-fit: cover; display: block; margin: 0 auto 15px auto; border: 4px solid #ecf0f1; box-shadow: 0 4px 8px rgba(0,0,0,0.1);" />
                                            </div>

                                            <!-- Employee Info -->
                                            <div
                                                style="flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                                <!-- Employee Name -->
                                                <div
                                                    style="font-size: {{ $nameSize }}; color: #27ae60; font-weight: bold; margin-bottom: 8px; line-height: 1.2; text-shadow: 1px 1px 2px rgba(0,0,0,0.1);">
                                                    {{ $employee['Name'] }}
                                                </div>

                                                <!-- Employee ID -->
                                                <div
                                                    style="font-size: 0.5em; color: #7f8c8d; margin-bottom: 8px; opacity: 0.9;">
                                                    ID: {{ $employee['empid'] }}
                                                </div>

                                                <!-- Position -->
                                                @php
                                                    $positionLength = strlen($employee['Position']);
                                                    // Adjust word wrap based on total employees and image size
                                                    if ($totalEmployees <= 3) {
                                                        $maxLength = 35;
                                                    } elseif ($totalEmployees <= 8) {
                                                        $maxLength = 30;
                                                    } elseif ($totalEmployees <= 15) {
                                                        $maxLength = 25;
                                                    } else {
                                                        $maxLength = 20;
                                                    }
                                                    $positionLines = wordwrap($employee['Position'], $maxLength, "\n");
                                                @endphp

                                                <div class="chip"
                                                    style="font-size: {{ $fontSize }}; color: white; padding: 10px; margin-bottom: 8px; min-height: 45px; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #3498db, #2980b9); border-radius: 12px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);">
                                                    {!! nl2br(e($positionLines)) !!}
                                                </div>

                                                <!-- Job Classification -->
                                                <div class="job-classification"
                                                    style="font-size: 0.6em; color: white; font-weight: bold; background: linear-gradient(45deg, #e74c3c, #c0392b); padding: 5px 10px; border-radius: 15px; display: inline-block; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                    {{ $employee['job_classification'] }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    @php $employeeCounter++; @endphp

                                    @if ($employeeCounter % $maxColumns == 0 || $loop->last)
                                        @if ($employeeCounter % $maxColumns != 0)
                                            @for ($i = $employeeCounter % $maxColumns; $i < $maxColumns; $i++)
                                                <td style="width: 25%;"></td>
                                            @endfor
                                        @endif
                                        </tr>
                                    @endif
                                @endforeach

                                <!-- Fill remaining rows to maintain exactly 5-row layout -->
                                @php
                                    $maxRows = 5;
                                @endphp

                                @for ($row = $currentPageRows; $row < $maxRows; $row++)
                                    <tr style="height: 180px;">
                                        @for ($col = 0; $col < $maxColumns; $col++)
                                            <td style="width: 25%;"></td>
                                        @endfor
                                    </tr>
                                @endfor
                            </table>
                        </div>
                    </div>
                </page>
            @endforeach
        @endforeach
    @endforeach
</body>

</html>
