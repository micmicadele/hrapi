</td>
</tr>
</table>
</td>
</tr>
</table>

<div style="page-break-after: always;"></div>
<h6>{{ $ranks[$row['row']] }}</h6>

<table style="width:100%; text-align: center;">
    <tr>
        <td style="vertical-align: top; text-align: center;">
            <table style="width:100%; text-align: center;">
                <tr>
                    <td style="text-align: center;" colspan="5">
                        <hr style="width: 100px; border-top: 2px solid #000; margin: 8px auto;" />
                        <img style="border: 1px solid black; {{ visorImg($head->cols, $row['row'], $col['col']) }}"
                            src="{{ $col['img_visor'] ?? 'placeholder.png' }}" alt="supervisor" />
                        <hr style="width: 100px; border-top: 0.5px solid #000; margin: 8px auto;" />
                        <br />
                        <span style="text-align: center; margin-top: 8px;" class="chip">
                            {{ $jobClass }}
                        </span>
                    </td>

                </tr>
                <tr style="vertical-align: middle; text-align: center;" align="center">

                    @foreach ($employees->chunk(5) as $employeeChunk)
                        @foreach ($employeeChunk as $employee)
                            <td style="vertical-align: middle;">
                                <div
                                    style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                    <img src="{{ $employee['img_src'] ?? 'placeholder.png' }}" alt="employee"
                                        style="border:1px solid red; {{ imgStyle($head->cols, $row['row'], $col['col']) }}; margin-bottom: 4px;">
                                    <div class="name1" style="text-align: center; font-size: 10px;">
                                        {!! formatPosition($employee['Name'], 20) !!}
                                    </div>
                                    <div class="chip1" style="text-align: center;">
                                        {!! formatPosition($employee['Position']) !!}
                                    </div>
                                </div>
                            </td>
                        @endforeach
                </tr>
                <tr style="vertical-align: middle; text-align: center;" align="center">
                    @endforeach
