<!-- resources/views/components/status-badge.blade.php -->
<span {{ $attributes->merge(['class' => $getClasses()]) }}>
    {{ $getFormattedStatus() }}
</span>
