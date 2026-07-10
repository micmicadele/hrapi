<div style='position:absolute; width:15mm; height:8mm; left:0mm; top:0mm; background:#7e7e7e;'></div>

<div
    style='color:#222222; padding-left:5px; text-align:left; position:absolute; width:250mm; height:8mm; left:16mm; top:0mm; border:solid 0px; background:#e0dede; font-size:18px;'>
    <b>ACCOMPLISHMENT REPORT &nbsp;
    </b>
</div>

<div
    style='text-align:left; position:absolute; width:200mm; height:10mm; left:0mm; top:10mm; border:solid 0px; font-size:22px;'>
    <img style="margin: 5px;" src={{ $logo }} height=70 />
</div>

<div style='text-align:left; position:absolute; width:110mm; height:10mm; right:0mm; top:15mm; border:solid 0px;'>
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


<div style='position:absolute; width:130mm; height:5mm; left:5mm; top:30mm;'>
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
