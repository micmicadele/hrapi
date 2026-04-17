<table class="{{ $class ?? 'meta-table' }}">
    @foreach ($rows as [$leftLabel, $leftValue, $rightLabel, $rightValue])
    <tr>
        <td><strong>{{ $leftLabel }}</strong></td>
        <td>{{ $leftValue }}</td>
        <td><strong>{{ $rightLabel }}</strong></td>
        <td class="{{ filled($rightLabel) ? '' : 'no-colon' }}">{{ filled($rightLabel) ? $rightValue : '' }}</td>
    </tr>
    @endforeach
</table>
