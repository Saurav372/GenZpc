<x-filament-panels::page>
    @php
        $health = $this->getHealth();
    @endphp
    <div class="grid gap-4 md:grid-cols-3">
        @foreach($health as $metric => $value)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ str_replace('_', ' ', $metric) }}</div>
                <div class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">
                    @if(is_bool($value))
                        {{ $value ? 'Yes' : 'No' }}
                    @else
                        {{ $value ?? '-' }}
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
