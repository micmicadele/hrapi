<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>WAIR - Employees</title>

<head>
<<<<<<< HEAD
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

=======
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }

<<<<<<< HEAD
=======
        table.wair-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.wair-table th,
        table.wair-table td {
            border: 1px solid #333;
            padding: 4px 6px;
            font-size: 11px;
        }

        table.wair-table thead {
            display: table-header-group;
            background-color: #f0f0f0;
            font-weight: bold;
        }

        table.wair-table tr {
            page-break-inside: avoid;
        }

>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
        header {
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .logos-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .logos-wrapper img {
            height: 80px;
        }

        .title-wrapper {
            text-align: center;
            line-height: 1.2;
        }

        .title-wrapper span {
            display: block;
            font-size: 12px;
        }

        .title-wrapper .bold {
            font-weight: bold;
            font-size: 14px;
        }

        .main-title {
            margin: 15px 0;
            font-weight: bold;
            font-size: 16px;
        }

        .note {
            font-size: 11px;
            line-height: 1.4;
        }

        .wair-a {
            position: absolute;
            top: 26mm;
            right: 10px;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 10px;
            border: 2px solid black;
            background-color: white;
        }
    </style>
</head>

<body>
    <header>
        <p style="text-align: right; font-size:10px; margin:0;">if illness, fill only gray blanks
        </p>
        <p style="text-align: right; font-size:10px; margin:0;">If injury, complete fill in all
            blanks as
            appropriate</p>
        <div class="logos-wrapper">
            <table width="100%">
                <tr>
                    <td align="right" width="25%">
                        <img src="wairIMG1.png" alt="IMG 1">
                    </td>
                    <td align="center" width="50%">
                        <div class="title-wrapper">
                            <span>Republic of the Philippines</span>
                            <span>Department of Labor and Employment</span>
                            <span class="bold">BUREAU OF WORKING CONDITIONS</span>
                            <span>Manila</span>
                        </div>
                    </td>
                    <td align="left" width="25%">
                        <img src="wairIMG2.png" alt="IMG 2 ">
                    </td>
                </tr>
            </table>
        </div>
        <div class="main-title">EMPLOYER'S WORK ACCIDENT/ILLNESS REPORT</div>
        <div class="note">
            (This report shall be submitted by the employer to the DOLE every 30th of the month, with or without any
            accidents or
            reportable work-related illness, including COVID cases, through the DOLE Establishment Report System
            (ERS).
            This <span style="font-weight: bold;">WAIR</span> Form may also be used as a supporting document for
            filing
            of claims.)
        </div>

        <div class="wair-a">WAIR-B</div>
    </header>

    <div>
<<<<<<< HEAD
        @php
            $row_count = 0;
        @endphp
        <table class="table table-bordered table-sm">
            <thead class="thead-light">
=======
        <table class="wair-table">
            <thead>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Address</th>
                    <th>Occupation</th>
                    <th>Length of Service</th>
                    <th>Reportable Illness</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data->body as $index => $employee)
                    <tr>
                        <td>{{ (int) $index + 1 }}</td>
                        <td>{{ $employee['name'] }}</td>
                        <td>{{ $employee['age'] }}</td>
                        <td>{{ $employee['address'] }}</td>
                        <td>{{ $employee['occupation'] }}</td>
                        <td>
                            {{ $employee['length_of_service'] > 0 ? $employee['length_of_service'] . ' years' : '' }}
                        </td>
                        <td>{{ $employee['reportable_illness'] }}</td>
                    </tr>
<<<<<<< HEAD

                    @if ($row_count > 6)
                        @include('WAIR.components.wair-b-page-cut')
                        @php
                            $row_count = 0;
                        @endphp
                    @endif

                    @php
                        $row_count++;
                    @endphp
=======
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
                @endforeach
            </tbody>
        </table>
    </div>
</body>

</html>
