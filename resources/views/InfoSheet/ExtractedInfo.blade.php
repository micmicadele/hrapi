<!doctype html>
<html lang="en">
<meta charset="UTF-8">
<title>EXTRACTED INFOSHEET</title>



<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">

    <style>
        /** Define the margins of your page **/
        @page {
            margin: 15px 15px;
        }

        body {
            font-family: Arial, sans-serif;
        }

        footer {
            position: fixed;
            bottom: -25px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }

        hr {
            border: none;
            height: 3px;
            background-color: gray;
        }
    </style>
</head>

<body>

    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <div width=100%>

            @php
                $decoded = is_string($data) ? json_decode($data, true) : $data;
            @endphp

            @if (!empty($decoded))
                <table border="1" cellpadding="8">
                    <thead>
                        <tr>
                            @foreach (array_keys($decoded[0]) as $key)
                                <th>{{ $key }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($decoded as $row)
                            <tr>
                                @foreach ($row as $key => $value)
                                    <td>
                                        @if ($key === 'Salary')
                                            {{ number_format($value, 2) }}
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <h3>No records found for the selected filters.</h3>
            @endif
        </div>
    </page>
</body>

</html>
