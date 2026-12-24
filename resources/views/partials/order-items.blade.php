@foreach ($order->items as $item)
    <div class="item"><img src="{{ image_url($item->image) }}" alt="" width="54" height="54"><div>{{ $item->name }}<small>{{ taka($item->price, 2) }} × {{ $item->quantity }}</small>@if ($item->combo)<small>{{ collect($item->combo)->map(fn ($part) => $part['name'].' × '.$part['quantity'])->implode(', ') }}</small>@endif</div><b>{{ taka($item->price * $item->quantity, 2) }}</b></div>
@endforeach
