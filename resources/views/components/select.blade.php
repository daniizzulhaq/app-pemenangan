@props(['label' => null, 'name', 'required' => false])
<div>
    @if ($label)
        <label for="{{ $attributes->get('id', $name) }}" class="mb-1.5 block text-sm font-semibold text-gray-700">
            {{ $label }} @if ($required)<span class="text-red-600">*</span>@endif
        </label>
    @endif
    <select id="{{ $attributes->get('id', $name) }}" name="{{ $name }}" @required($required)
        {{ $attributes->except('id')->class(['block min-h-12 w-full rounded-xl border-gray-300 text-base shadow-sm focus:border-red-500 focus:ring-red-500 disabled:bg-gray-100 disabled:text-gray-400', 'border-red-400' => $errors->has($name)]) }}>
        {{ $slot }}
    </select>
    @error($name)
        <p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
