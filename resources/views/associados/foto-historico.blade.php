<div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
    @foreach ($fotos as $foto)
        @php
            $url = $record->getMediaUrl($foto);
        @endphp
        <div class="flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="block aspect-[3/4] overflow-hidden bg-gray-100 dark:bg-gray-800">
                <img
                    src="{{ $url }}"
                    alt="Foto arquivada em {{ $foto->created_at?->format('d/m/Y H:i') }}"
                    class="h-full w-full object-cover transition hover:opacity-90"
                >
            </a>
            <div class="flex items-center justify-between gap-2 px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
                <span>{{ $foto->created_at?->format('d/m/Y H:i') }}</span>
                <a
                    href="{{ $url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="font-medium text-primary-600 hover:underline dark:text-primary-400"
                >
                    Abrir
                </a>
            </div>
        </div>
    @endforeach
</div>
