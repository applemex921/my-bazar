{{-- Lets the customer share a place on the map. $place has lat and lng, or is null. --}}
<div class="locate" data-locate data-key="{{ setting('google_maps_key') }}" @if (! empty($first)) data-first @endif>
    <input type="hidden" name="lat" value="{{ $place?->lat }}"><input type="hidden" name="lng" value="{{ $place?->lng }}"><input type="hidden" name="location_accuracy" value="{{ $place?->location_accuracy }}">
    <div class="locate-map" @if (empty($first) && $place?->lat === null) hidden @endif>@include('partials.map', $place?->lat !== null ? ['lat' => $place->lat, 'lng' => $place->lng] : ['lat' => 23.78, 'lng' => 90.4, 'zoom' => 7])</div>
    <p class="locate-text" role="status">{{ $place?->lat !== null ? __('Your saved location will be sent with this order.') : '' }}</p>
    <div class="locate-row"><button type="button" class="btn line" data-here>{{ icon('locate', 18) }}<span>{{ $place?->lat !== null ? __('Use where I am now') : __('Use my current location') }}</span></button><button type="button" class="link red" data-forget @if ($place?->lat === null) hidden @endif>{{ __('Remove') }}</button></div>
</div>
