<!-- resources/views/components/dynamic-card.blade.php -->
<div {{ $attributes->merge(['class' => $getClasses()]) }}>
    @if(isset($header))
        <div class="mb-4 pb-3 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    @if(isset($title))
                        <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
                    @endif
                    @if(isset($subtitle))
                        <p class="text-sm text-gray-600 mt-1">{{ $subtitle }}</p>
                    @endif
                </div>
                @if(isset($actions))
                    <div class="flex items-center space-x-2">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="space-y-4">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <div class="mt-4 pt-3 border-t border-gray-200">
            {{ $footer }}
        </div>
    @endif
</div>
