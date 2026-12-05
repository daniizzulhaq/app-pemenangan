@props(['title' => 'Belum ada data', 'icon' => 'users'])
<div class="flex flex-col items-center px-4 py-12 text-center">
    <span class="grid h-14 w-14 place-items-center rounded-full bg-gray-100 text-gray-400">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>
    <p class="mt-4 font-semibold text-gray-900">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-sm text-sm text-gray-500">{{ $slot }}</div>
    @endif
    @if (isset($action))
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
