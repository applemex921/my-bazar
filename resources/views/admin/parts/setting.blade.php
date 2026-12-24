@php([$key, $label, $type, , $help] = $field)
@if (str_starts_with($type, 'secret'))
    <label class="f"><span>{{ $label }} @if (setting($key))<em class="pill delivered">Saved</em>@endif</span>@if ($type === 'secret')<input name="{{ $key }}" type="password" autocomplete="new-password" placeholder="{{ setting($key) ? 'Saved. Write here only to change it.' : '' }}">@else<textarea name="{{ $key }}" rows="4" autocomplete="off" placeholder="{{ setting($key) ? 'Saved. Paste here only to change it.' : '' }}"></textarea>@endif @if ($help)<small>{{ $help }}</small>@endif</label>
    @if (setting($key))<label class="tick f"><input type="checkbox" name="remove_{{ $key }}" value="1">Remove the saved one</label>@endif
@elseif ($type === 'district')
    @include('admin.parts.field', ['name' => $key, 'type' => 'select', 'value' => setting($key), 'options' => array_combine(array_keys(config('locations')), array_keys(config('locations')))])
@elseif ($type === 'select')
    @include('admin.parts.field', ['name' => $key, 'value' => setting($key, array_key_first($field[5])), 'options' => $field[5]])
@elseif ($type === 'code')
    <label class="f"><span>{{ $label }}</span><textarea name="{{ $key }}" rows="5" class="mono" spellcheck="false">{{ old($key, setting($key)) }}</textarea>@if ($help)<small>{{ $help }}</small>@endif</label>
@else
    @include('admin.parts.field', ['name' => $key, 'value' => $type === 'color' ? setting($key, ['color_main' => '#e88327', 'color_dark' => '#06231e', 'phone_bar_color' => setting('color_main', '#e88327'), 'phone_bar_text' => '#ffffff'][$key] ?? '#000000') : setting($key, in_array($key, App\Support\SettingFields::ON, true) ? '1' : null)])
@endif
