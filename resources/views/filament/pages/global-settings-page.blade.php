<x-filament-panels::page>
    @php
        $settings = $this->getSettings();
    @endphp
    <div class="grid gap-4 md:grid-cols-2">
        @foreach($settings as $key => $row)
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ str_replace('_', ' ', $key) }}</div>
                <div class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ is_array($row['value']) ? json_encode($row['value']) : $row['value'] }}</div>
                <div class="mt-1 text-xs text-gray-500">Version: {{ $row['version'] }}</div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
