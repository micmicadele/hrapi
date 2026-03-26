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
        style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:30mm; border:solid 0px; font-size:12px;'>
        <p>
            This is to inform you that based on our attendance records, you have not reported for work starting
            [Last Reported Date] up to the present.

        <div class="">
            In view of this, the following period will be <strong>tagged as ABSENT</strong>:
        </div>

        <ul class="">
            <li>
                {{ \Carbon\Carbon::parse($from_date)->format('F d, Y') }}
                to
                {{ \Carbon\Carbon::parse($to_date)->format('F d, Y') }}
            </li>
        </ul>

        Please be advised that failure to report for work without proper authorization or approved leave may be
        subject to disciplinary action in accordance with company policies.

        You are hereby directed to report to the office immediately and coordinate with the Human Resources
        Department to explain your absence.

        Should you have any valid justification, you are required to submit supporting documents within 3 days
        from receipt of this memorandum.
        </p>
    </div>

</body>

</html>
