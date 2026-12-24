{{-- District and thana lists. $prefix is "" or "billing", $values holds the starting choices. --}}
@php($name = fn ($key) => ($prefix ?? '') === '' ? $key : $prefix.'['.$key.']')
<div class="two" data-places>
    <div class="field"><span>{{ __('Select District') }} <em>*</em></span><div class="pick"><input type="hidden" name="{{ $name('district') }}" value="{{ $values['district'] ?? '' }}"><button type="button" class="pick-button blank" data-blank="Select District" aria-haspopup="listbox" aria-expanded="false"><span>{{ __('Select District') }}</span>{{ icon('chevron-down', 17) }}</button></div></div>
    @unless ($districtOnly ?? false)
        <div class="field"><span>{{ __('Select Thana (Optional)') }}</span><div class="pick"><input type="hidden" name="{{ $name('thana') }}" value="{{ $values['thana'] ?? '' }}"><button type="button" class="pick-button blank" data-blank="Select Thana" aria-haspopup="listbox" aria-expanded="false"><span>{{ __('Select Thana') }}</span>{{ icon('chevron-down', 17) }}</button></div></div>
    @endunless
</div>
