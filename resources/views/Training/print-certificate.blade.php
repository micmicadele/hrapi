<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>TRAINING CERTIFICATE</title>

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
    </style>
</head>

<body>



    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>
        <div class="bg">
            <!-- header -->
            @include('Training.component.header')
            <!-- body -->
            <div
                style='text-align:center; position:absolute; width:270mm; height:12mm; left:0mm; top:70mm; padding-bottom:5px;'>
                <p style="font-family:cursive; font-size:48px;">
                    {{ $head->Wname }}
                </p>

                <p style="margin-left:40mm; margin-right:40mm; text-align:center">
                    in recognition for his/her participation in “{{ ucfirst(strtolower($head->event_name)) }}” held on
                    {{ date('F d, Y H:i a', strtotime($head->event_date_time)) }}
                    {{ $head->type_of_event == 2 ? ' at ' . $head->location : ' in a virtual meeting' }}.
                </p>

                <table width="100%"
                    style='margin-top:15mm ;text-align:center; font-size:15px; position:relative; margin-left: 12px;'>
                    <tr style="background-color: #FFF">
                        <td>
                            <p style="font-weight: bold;">
                                Evan Rojales-Mojica
                                <br />
                                AVP-HRMD
                            </p>
                        </td>
                        <td>
                            <p style="font-weight: bold;">
                                Numeriano B. Rodrin
                                <br />
                                President and COO
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

    </page>

</body>

</html>
