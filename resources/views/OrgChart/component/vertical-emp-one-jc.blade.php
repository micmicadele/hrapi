@foreach (filteredColumns($head->cols, $row['row'], $col['col']) as $jobClass => $employees)
    <span style="text-align: center; margin-top: 8px;" class="chip">
        {{ $jobClass }}
    </span>
    @if (count($employees) > 4)
        @include('OrgChart.component.max-ten', [
            'employees' => $employees,
            'head' => $head,
            'row' => $row,
            'col' => $col,
        ])
    @elseif(count($employees) > 10)
        @include('OrgChart.component.max-more', [
            'employees' => $employees,
            'head' => $head,
            'row' => $row,
            'col' => $col,
        ])
    @else
        @include('OrgChart.component.max-four', [
            'employees' => $employees,
            'head' => $head,
            'row' => $row,
            'col' => $col,
        ])
    @endif
@endforeach
