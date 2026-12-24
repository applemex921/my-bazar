@php($top = max(1, ...array_values($rows ?: [0])))
<div class="bars">@forelse ($rows as $label => $value)<div data-tip="{{ $label }}: {{ number_format($value) }}"><span>{{ $label }}</span><i><u style="width:{{ $value / $top * 100 }}%"></u></i><b>{{ number_format($value) }}</b></div>@empty<p class="none">No data in this time</p>@endforelse</div>
