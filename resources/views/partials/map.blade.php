{{-- A plain Google map of one place. It needs no API key. --}}
<iframe class="map" src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z={{ $zoom ?? 16 }}&output=embed" title="{{ __('Map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
