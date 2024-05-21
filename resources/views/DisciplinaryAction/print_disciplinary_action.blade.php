<!doctype html>

<html lang="en">
<meta charset="UTF-8">
<title>Disciplinary Action Report</title>

<head>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <style>
        /** Define the margins of your page **/
        @page {
            margin: 70px 25px;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        footer {
            position: fixed;
            bottom: 0px;
            left: 0px;
            right: 0px;
            height: 50px;
        }

        .page-number:before {
            content: "Page: " counter(page);
        }
    </style>
</head>

<body>
    <page backtop='35mm' backbottom='5mm' backleft='1mm' backright='1mm'>

        <header>
            <div
                style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:0mm; border:solid 0px; font-size:22px;'>
                <img style="margin: 5px;" src="eg_logo.png" height=70 />
            </div>

            <div
                style='color:#222222; text-align:center; position:absolute; width:200mm; height:8mm; left:0mm; top:18mm; border:solid 0px; background:#e0dede; font-size:18px;'>
                <b>DISCIPLINARY ACTION REPORT</b>
            </div>
            <div style='position:absolute; width:18mm; height:8mm; left:0mm; top:18mm; background:#7e7e7e; '></div>
            <div style='position:absolute; width:18mm; height:8mm; right:0mm; top:18mm; background:#7e7e7e; '></div>

            <div style='position:absolute; width:80mm; height:5mm; left:0mm; top:27mm; font-weight:bold;'>
                <table style='font-size:11px;' width="100%">
                    <tr>
                        <td width="25mm" style="text-align:left;'">
                            NAME
                        </td>
        
                        <td width="55mm" style="text-align:left;'">
                            IROG DENMARK
                        </td>
                    </tr>
   

                </table>

            
        </header>

        <div id="table-container" style="position: relative; top:55mm; bottom:0mm; width:200mm; ">
          
        </div>

        <footer>
            <table class='page_footer' style='width: 100%; font-size:12px; '>
                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>PREPARED BY</b>
                    </td>
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>NOTED BY</b>
                    </td>
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>APPROVED BY</b>
                    </td>
                    <td colspan="1" style="height:6mm; text-align:center; color:#222222;" bgcolor='E3E3E3'>
                        <b>RECEIVED BY</b>
                    </td>
                </tr>

                <tr style="border: 1px solid #7e7e7e">
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->prepared['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->prepared['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->noted['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->noted['Positn'] }}</p>
                    </td>
                    <td colspan="1"
                    style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                    <b>{{ $signatories->approved['Wname'] }}</b> <br />
                    <p style="font-size:8px!important;">{{ $signatories->approved['Positn'] }}</p>
                </td>
                    <td colspan="1"
                        style="border: 1px solid #7e7e7e; height:17mm; text-align:center; font-size:10px; vertical-align: bottom!important;">
                        <b>{{ $signatories->received['Wname'] }}</b> <br />
                        <p style="font-size:8px!important;">{{ $signatories->received['Positn'] }}</p>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style='text-align: left; width: 50%; font-size:9px;'><b>Run
                            date:<?php echo date('j-F Y h:i a'); ?></b></td>
                    <td colspan="2" style='text-align: right; width: 25%; font-size:9px;'><strong
                            class="page-number"></strong></td>
                </tr>
            </table>
        </footer>

    </page>

</body>

</html>
