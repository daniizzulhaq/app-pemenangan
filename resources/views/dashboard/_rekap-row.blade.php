<div class="min-w-0 flex-1">
    <div class="flex items-baseline justify-between gap-2">
        <p class="truncate text-sm font-semibold text-gray-900">{{ $row['nama'] }}</p>
        <p class="shrink-0 text-sm font-bold tabular-nums">{{ number_format($row['total'], 0, ',', '.') }}</p>
    </div>
    <div class="mt-1.5 flex items-center gap-2">
        <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100">
            <div class="h-full rounded-full bg-red-500" style="width: {{ round($row['total'] / $max * 100) }}%"></div>
        </div>
        @if ($row['hari_ini'] > 0)
            <span class="shrink-0 text-xs font-semibold text-green-600">+{{ $row['hari_ini'] }} hari ini</span>
        @endif
    </div>
</div>
