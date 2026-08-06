<div class="bg-white rounded-xl border border-gray-100 p-6 shadow-sm hover:shadow-md transition-shadow">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">{{ $title }}</p>
            <h3 class="text-2xl font-bold text-gray-900 mt-2">{{ $value }}</h3>
            @if(isset($subtitle))
                <p class="text-xs text-gray-500 mt-1">{{ $subtitle }}</p>
            @endif
        </div>
        @if(isset($icon))
            <div class="w-12 h-12 rounded-lg flex items-center justify-center" style="background-color: rgba(0, 33, 71, 0.08); color: #002147;">
                {{ $icon }}
            </div>
        @endif
    </div>
</div>
