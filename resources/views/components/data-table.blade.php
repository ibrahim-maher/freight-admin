<!-- resources/views/components/data-table.blade.php -->
<div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
    <table class="{{ $getTableClasses() }}">
        @if(!empty($headers))
        <thead class="bg-gray-50">
            <tr>
                @foreach($headers as $header)
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        {{ $header['label'] ?? $header }}
                    </th>
                @endforeach
                @if(!empty($actions))
                    <th scope="col" class="relative px-6 py-3">
                        <span class="sr-only">Actions</span>
                    </th>
                @endif
            </tr>
        </thead>
        @endif

        <tbody class="bg-white divide-y divide-gray-200">
            @forelse($data as $index => $row)
                <tr class="{{ $getRowClasses($index) }}">
                    @foreach($headers as $headerKey => $header)
                        @php
                            $key = $header['key'] ?? $headerKey;
                            $value = data_get($row, $key, '-');
                            $type = $header['type'] ?? 'text';
                        @endphp
                        
                        <td class="{{ $getCellClasses() }} text-gray-900">
                            @switch($type)
                                @case('status')
                                    <x-status-badge :status="$value" />
                                    @break
                                    
                                @case('badge')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $header['color'] ?? 'gray' }}-100 text-{{ $header['color'] ?? 'gray' }}-800">
                                        {{ $value }}
                                    </span>
                                    @break
                                    
                                @case('currency')
                                    ${{ number_format($value, 2) }}
                                    @break
                                    
                                @case('date')
                                    {{ \Carbon\Carbon::parse($value)->format($header['format'] ?? 'M j, Y') }}
                                    @break
                                    
                                @case('avatar')
                                    <div class="flex items-center">
                                        <div class="h-8 w-8 rounded-full bg-gray-300 flex items-center justify-center">
                                            @if(isset($row['profilePicture']) && $row['profilePicture'])
                                                <img class="h-8 w-8 rounded-full" src="{{ $row['profilePicture'] }}" alt="">
                                            @else
                                                <span class="text-sm font-medium text-gray-700">
                                                    {{ substr($row['firstName'] ?? $row['name'] ?? 'U', 0, 1) }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm font-medium text-gray-900">
                                                {{ ($row['firstName'] ?? '') . ' ' . ($row['lastName'] ?? '') }}
                                            </p>
                                            @if(isset($row['email']))
                                                <p class="text-sm text-gray-500">{{ $row['email'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    @break
                                    
                                @case('boolean')
                                    @if($value)
                                        <svg class="h-5 w-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                        </svg>
                                    @endif
                                    @break
                                    
                                @default
                                    {{ $value }}
                            @endswitch
                        </td>
                    @endforeach
                    
                    @if(!empty($actions))
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end space-x-2">
                                @foreach($actions as $action)
                                    @if(isset($action['condition']) && !$action['condition']($row))
                                        @continue
                                    @endif
                                    
                                    @if($action['type'] === 'link')
                                        <a href="{{ $action['url']($row) }}" 
                                           class="text-{{ $action['color'] ?? 'indigo' }}-600 hover:text-{{ $action['color'] ?? 'indigo' }}-900 transition-colors duration-150"
                                           title="{{ $action['label'] }}">
                                            @if(isset($action['icon']))
                                                {!! $action['icon'] !!}
                                            @else
                                                {{ $action['label'] }}
                                            @endif
                                        </a>
                                    @elseif($action['type'] === 'button')
                                        <button type="button"
                                                onclick="{{ $action['onclick']($row) }}"
                                                class="text-{{ $action['color'] ?? 'indigo' }}-600 hover:text-{{ $action['color'] ?? 'indigo' }}-900 transition-colors duration-150"
                                                title="{{ $action['label'] }}">
                                            @if(isset($action['icon']))
                                                {!! $action['icon'] !!}
                                            @else
                                                {{ $action['label'] }}
                                            @endif
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) + (!empty($actions) ? 1 : 0) }}" class="px-6 py-12 text-center text-gray-500">
                        <div class="flex flex-col items-center">
                            <svg class="h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 48 48">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12l-8 8 8 8m8-16l8 8-8 8"/>
                            </svg>
                            <p class="text-lg font-medium">No data found</p>
                            <p class="text-sm text-gray-400">Get started by adding some data.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
