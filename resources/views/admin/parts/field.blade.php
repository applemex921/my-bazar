@switch($type)
@case('checkbox')<label class="tick f"><input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : $value)>{{ $label }}@if ($help)<small>{{ $help }}</small>@endif</label>@break
@case('html')<div class="f"><span>{{ $label }}</span>@include('admin.parts.html', ['name' => $name, 'value' => old($name, $value)])</div>@break
@case('image')<div class="f"><span>{{ $label }}</span>@if ($value)<img class="shot" src="{{ image_url($value) }}" alt="">@endif<input type="file" name="{{ $name }}" accept="image/*" data-preview aria-label="{{ $label }}">@if ($help)<small>{{ $help }}</small>@endif</div>@break
@case('json')<label class="f"><span>{{ $label }}</span><textarea name="{{ $name }}" rows="7" class="mono" spellcheck="false">{{ old($name, $value) }}</textarea>@if ($help)<small>{{ $help }}</small>@endif</label>@break
@case('secret')<label class="f"><span>{{ $label }} @if ($value)<em class="pill delivered">Saved</em>@endif</span><input name="{{ $name }}" type="password" autocomplete="new-password" placeholder="{{ $value ? 'Saved. Write here only to change it.' : '' }}"></label>@break
@default
<label class="f"><span>{{ $label }}</span>
@if ($type === 'textarea')<textarea name="{{ $name }}" rows="3" @if (Str::contains($name, 'description') && Str::contains($name, ['meta', 'seo'])) data-letters="{{ $name === 'seo_description' ? '110-165' : '70-165' }}" @endif>{{ old($name, $value) }}</textarea>
@elseif ($type === 'select')<select name="{{ $name }}"><option value="">Choose</option>@foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>@endforeach</select>
@else<input name="{{ $name }}" type="{{ $type }}" @if ($type === 'number') step="any" @endif value="{{ old($name, $value) }}" @if (in_array($name, ['meta_title', 'seo_title'], true)) data-letters="{{ $name === 'seo_title' ? '30-65' : '20-65' }}" @endif>@endif
@if ($help)<small>{{ $help }}</small>@endif</label>
@endswitch
