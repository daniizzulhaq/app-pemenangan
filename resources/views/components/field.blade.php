@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])
<div>
    <label for="{{ $attributes->get('id', $name) }}" class="mb-1.5 block text-sm font-semibold text-gray-700">
        {{ $label }} @if ($required)<span class="text-red-600">*</span>@endif
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $attributes->get('id', $name) }}" name="{{ $name }}" rows="3" @required($required)
            {{ $attributes->except('id')->class(['block w-full rounded-xl border-gray-300 text-base shadow-sm focus:border-red-500 focus:ring-red-500', 'border-red-400' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $attributes->get('id', $name) }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" @required($required)
            {{ $attributes->except('id')->class(['block min-h-12 w-full rounded-xl border-gray-300 text-base shadow-sm focus:border-red-500 focus:ring-red-500', 'border-red-400' => $errors->has($name)]) }}>
    @endif
    @if ($hint && ! $errors->has($name))
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
