</table>

<div style="position: absolute; left: 0px; right: 0px; height: 30px;">
    <table class='page_footer' style='width: 100%; font-size:12px;'>
        <tr>
            <td colspan="1" style='text-align: left; width: 33%; font-size:9px;'><b>Run
<<<<<<< HEAD
                    date:<?php 
                            echo date('j-F Y h:i a'); ?></b></td>
=======
                    date:<?php
                    echo date('j-F Y h:i a'); ?></b></td>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
            <td colspan="1" style='text-align: left; width: 33%; font-size:9px;'>&nbsp;</td>
            <td colspan="1" style='text-align: right; width: 33%; font-size:9px;'><strong class="page-number"></strong>
            </td>
        </tr>
    </table>
</div>

<div style="page-break-after: always;"></div>

<div style='position:absolute; width:15mm; height:8mm; left:0mm; top:-60mm; background:#7e7e7e;'></div>

<<<<<<< HEAD
<div style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:-60mm; border:solid 0px; background:#e0dede; font-size:18px;'>
=======
<div
    style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:-60mm; border:solid 0px; background:#e0dede; font-size:18px;'>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
    <b>ACCOMPLISHMENT REPORT &nbsp;
    </b>
</div>

<<<<<<< HEAD
<div style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:-53mm; border:solid 0px; font-size:22px;'>
=======
<div
    style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:-53mm; border:solid 0px; font-size:22px;'>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
    <img style="margin: 5px;" src={{ $logo }} height=70 />
</div>

<div style='text-align:left; position:absolute; width:110mm; height:10mm; right:0mm; top:-48mm; border:solid 0px;'>
    <table style='font-size:13px;' width="100%">
        <tr>
            <td width="110mm" style="text-align:left;'">
                <table>
                    <tr>
                        <td width="110mm" style="text-align:left; font-weight:bold;">
                            {{ strtoupper(date('F d', strtotime($head->date_from))) . ' - ' . strtoupper(date('F d', strtotime($head->date_to))) . ' / YEAR ' . date('Y', strtotime($head->date_to)) }}
                        </td>
                    </tr>

                </table>
            </td>

        </tr>
    </table>
</div>


<div style='position:absolute; width:130mm; height:5mm; left:5mm; top:-35mm;'>
    <table style='font-size:13px;' width="100%">
        <tr>
            <td width="130mm" style="text-align:left;'">
                <table>
                    <tr>
                        <td width="35mm" style="text-align:left;'">
                            Name
                        </td>
                        <td width="5mm" style="text-align:left;'">
                            :
                        </td>
                        <td width="90mm" style="text-align:left; font-weight:bold;">
                            {{ $head->Wname }}
                        </td>
                    </tr>

                    <tr>
                        <td width="35mm" style="text-align:left;'">
                            Position
                        </td>
                        <td width="5mm" style="text-align:left;'">
                            :
                        </td>
                        <td width="90mm" style="text-align:left; font-weight:bold;">
                            {{ $head->Positn }}
                        </td>
                    </tr>

                    <tr>
                        <td width="35mm" style="text-align:left;'">
                            Department
                        </td>
                        <td width="5mm" style="text-align:left;'">
                            :
                        </td>
                        <td width="90mm" style="text-align:left; font-weight:bold;">
                            {{ $head->Department }}
                        </td>
                    </tr>

                    <tr>
                        <td width="35mm" style="text-align:left;'">
                            Division
                        </td>
                        <td width="5mm" style="text-align:left;'">
                            :
                        </td>
                        <td width="90mm" style="text-align:left; font-weight:bold;">
                            {{ $head->Division }}
                        </td>
                    </tr>

                    <tr>
                        <td width="35mm" style="text-align:left;'">
                            Level of Position
                        </td>
                        <td width="5mm" style="text-align:left;'">
                            :
                        </td>
                        <td width="90mm" style="text-align:left; font-weight:bold;">
                            {{ $level[$head->LevelID] }}
                        </td>
                    </tr>
                </table>
            </td>

        </tr>
    </table>
</div>
<<<<<<< HEAD
<div style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
=======
<div
    style="width: 50mm; border:1px solid black; text-align:center; background-color:#e0dede; font-size:12px; font-weight:bold;">
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
    <label style='color:#000000; padding:5px;'>REPORT</label>
</div>
<table width="100%" style="border: 1px solid black; margin-bottom:10px;  top:-43mm; ">
    <tr>
        <th width='45mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
            DATE</th>
        <th width='5mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
            &nbsp;</th>
        <th width='210mm' height='15' style="padding:5px; text-align:left; font-size:12px; ">
            DETAILS</th>
<<<<<<< HEAD
    </tr>
=======
    </tr>
>>>>>>> adfffd8f4c475b2b68320d0bf10fbee2fc3f7519
