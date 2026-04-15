<!doctype html>
<?php
/*Just for your server-side code*/
header('Content-Type: text/html; charset=ISO-8859-1');
?>
<html lang="en">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Disciplinary Action Report</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        /** Define the margins of your page **/
        @page {
            margin: 5px 10px;
        }

        header {
            position: fixed;
            top: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            left: 0px;
            right: 0px;
            height: 80px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>
@php
    $logo = 'eg_logo.png';

    if (trim($head->Company) == 'VENTURES') {
        $logo = 'batven.png';
    } elseif (trim($head->Company) == 'CREMATORY') {
        $logo = 'ecc_logo.png';
    } elseif (trim($head->Company) == 'MORTUARY') {
        $logo = 'chapels.png';
    } elseif (trim($head->Company) == 'KIA') {
        $logo = 'primelegacy.png';
    } elseif (trim($head->Company) == 'GARDEN PAWS') {
        $logo = 'pawcrem.png';
    } else {
        $logo = 'eg_logo.png';
    }

@endphp

<body>

    <header>
        <div
            style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
            <img style="margin: 5px;" src={{ $logo }} height=70 />
        </div>

        <div
            style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:22mm; border:solid 0px; background:#e0dede; font-size:18px;'>
            <b>NOTICE OF NON REPORTING</b>
        </div>
        <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:22mm; background:#7e7e7e; '></div>
        <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:22mm; background:#7e7e7e; '></div>
    </header>

    <div
        style='color:#222222; text-align:left; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; margin:7mm; border:solid 0px; font-size:14px;'>
        <p style="text-indent: 12mm;">
            This is to inform you that based on our attendance records, you have not reported for work starting
            {{ \Carbon\Carbon::parse(str_replace([':AM', ':PM'], '', $head?->last_log))->format('F d, Y') }} up to the
            present.

        <p style="text-indent: 12mm;">
            In view of this, the following period will be <strong>tagged as ABSENT</strong>:
        <p>

        <ul style="margin-left: 14px">
            <li>
                {{ \Carbon\Carbon::parse(str_replace([':AM', ':PM'], '', $head->periodFrom))->format('F d, Y') }}
                to
                {{ \Carbon\Carbon::parse(str_replace([':AM', ':PM'], '', $head->periodTo))->format('F d, Y') }}
            </li>
        </ul>

        <p style="text-indent: 12mm;">
            Please be advised that failure to report for work without proper authorization or approved leave may be
            subject to disciplinary action in accordance with company policies.

            You are hereby directed to report to the office immediately and coordinate with the Human Resources
            Department to explain your absence.

            Should you have any valid justification, you are required to submit supporting documents within 3 days
            from receipt of this memorandum.
        </p>



        <p style="text-align: justify; margin-left: 24px;  margin-top:25; width:190mm; font-size: small; ">
            <span>Received by:</span> <br /><br />
            <b>{{ ucwords(strtolower($head->Wname)) }}</b>
            <br />
            {{ ucwords(strtolower($head->Positn)) }}
        </p><br />
        <p style="text-align: justify; margin-left: 24px;  margin-top:25; width:190mm; font-size: small; ">
            <span>Noted:</span> <br /><br />
            <b>EVAN ROJALES-MOJICA</b>
            <br />
            AVP - HRMD
        </p><br />

    </div>

</body>

</html>
