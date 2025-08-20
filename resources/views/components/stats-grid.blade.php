<!-- resources/views/components/stats-grid.blade.php -->
@props(['stats' => [], 'columns' => 4])

<div class="grid grid-cols-1 md:grid-cols-{{ $columns }} gap-6">
    @foreach($stats as $stat)
        <x-dynamic-card :color="$stat['color'] ?? 'white'" class="text-center">
            <div class="space-y-2">
                @if(isset($stat['icon']))
                    <div class="mx-auto h-12 w-12 text-{{ $stat['color'] ?? 'blue' }}-600">
                        {!! $stat['icon'] !!}
                    </div>
                @endif
                
                <div class="text-3xl font-bold text-gray-900">
                    {{ $stat['value'] }}
                </div>
                
                <div class="text-sm font-medium text-gray-600">
                    {{ $stat['label'] }}
                </div>
                
                @if(isset($stat['change']))
                    <div class="flex items-center justify-center text-sm">
                        @if($stat['change'] > 0)
                            <svg class="h-4 w-4 text-green-500 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 9.707a1 1 0 010-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 01-1.414 1.414L11 7.414V15a1 1 0 11-2 0V7.414L6.707 9.707a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            <span class="text-green-600">+{{ $stat['change'] }}%</span>
                        @elseif($stat['change'] < 0)
                            <svg class="h-4 w-4 text-red-500 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M14.707 10.293a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 111.414-1.414L9 12.586V5a1 1 0 012 0v7.586l2.293-2.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                            </svg>
                            <span class="text-red-600">{{ $stat['change'] }}%</span>
                        @else
                            <span class="text-gray-500">No change</span>
                        @endif
                    </div>
                @endif
                
                @if(isset($stat['description']))
                    <p class="text-xs text-gray-500">{{ $stat['description'] }}</p>
                @endif
            </div>
        </x-dynamic-card>
    @endforeach
</div>