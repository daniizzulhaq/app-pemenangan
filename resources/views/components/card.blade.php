@props(['title' => null, 'padding' => true])
<section {{ $attributes->merge(['class' => 'rounded-2xl bg-white shadow-sm ring-1 ring-gray-200/70']) }}>
    @if ($title || isset($header))
        <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-4 py-3 sm:px-5">
            <h2 class="font-semibold text-gray-900">{{ $title }}</h2>
            {{ $header ?? '' }}
        </div>
    @endif
    <div @class(['p-4 sm:p-5' => $padding])>{{ $slot }}</div>
</section>
