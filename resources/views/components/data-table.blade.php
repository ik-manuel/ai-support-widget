@props(['headers' => []])

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50 border-b border-gray-100 text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    @foreach($headers as $header)
                        <th scope="col" class="px-6 py-4">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if(isset($pagination))
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            {{ $pagination }}
        </div>
    @endif
</div>
