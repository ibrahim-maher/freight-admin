<!-- resources/views/components/form-input.blade.php -->
@props([
    'label' => null,
    'error' => null,
    'help' => null,
    'required' => false,
    'type' => 'text'
])

<div class="space-y-1">
    @if($label)
        <label {{ $attributes->only('id')->mapWithKeys(fn($value, $key) => ['for' => $value]) }} class="block text-sm font-medium text-gray-700">
            {{ $label }}
            @if($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif
    
    <div class="relative">
        @if($type === 'textarea')
            <textarea {{ $attributes->merge(['class' => 'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm' . ($error ? ' border-red-300 focus:border-red-500 focus:ring-red-500' : '')]) }}>{{ $slot }}</textarea>
        @elseif($type === 'select')
            <select {{ $attributes->merge(['class' => 'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm' . ($error ? ' border-red-300 focus:border-red-500 focus:ring-red-500' : '')]) }}>
                {{ $slot }}
            </select>
        @else
            <input type="{{ $type }}" {{ $attributes->merge(['class' => 'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm' . ($error ? ' border-red-300 focus:border-red-500 focus:ring-red-500' : '')]) }}>
        @endif
        
        @if($error)
            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
            </div>
        @endif
    </div>
    
    @if($help)
        <p class="text-sm text-gray-500">{{ $help }}</p>
    @endif
    
    @if($error)
        <p class="text-sm text-red-600">{{ $error }}</p>
    @endif
</div>