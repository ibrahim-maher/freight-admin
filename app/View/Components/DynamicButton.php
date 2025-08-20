<?php

// app/View/Components/DynamicButton.php
namespace App\View\Components;

use Illuminate\View\Component;

class DynamicButton extends Component
{
    public string $variant;
    public string $size;
    public string $color;
    public bool $loading;
    public bool $disabled;
    public string $type;

    public function __construct(
        string $variant = 'solid',
        string $size = 'normal',
        string $color = 'blue',
        bool $loading = false,
        bool $disabled = false,
        string $type = 'button'
    ) {
        $this->variant = $variant;
        $this->size = $size;
        $this->color = $color;
        $this->loading = $loading;
        $this->disabled = $disabled || $loading;
        $this->type = $type;
    }

    public function render()
    {
        return view('components.dynamic-button');
    }

    public function getClasses(): string
    {
        $classes = [
            'inline-flex items-center justify-center font-medium transition-all duration-200',
            'focus:outline-none focus:ring-2 focus:ring-offset-2',
            'disabled:opacity-50 disabled:cursor-not-allowed'
        ];

        // Size classes
        $classes[] = match ($this->size) {
            'xs' => 'px-2 py-1 text-xs rounded',
            'sm' => 'px-3 py-1.5 text-sm rounded-md',
            'normal' => 'px-4 py-2 text-sm rounded-md',
            'lg' => 'px-6 py-3 text-base rounded-lg',
            'xl' => 'px-8 py-4 text-lg rounded-lg',
            default => 'px-4 py-2 text-sm rounded-md'
        };

        // Variant and color classes
        $classes[] = $this->getVariantClasses();

        return implode(' ', array_filter($classes));
    }

    private function getVariantClasses(): string
    {
        $baseColors = [
            'blue' => ['primary' => 'blue-600', 'hover' => 'blue-700', 'ring' => 'blue-500', 'light' => 'blue-50', 'border' => 'blue-300'],
            'green' => ['primary' => 'green-600', 'hover' => 'green-700', 'ring' => 'green-500', 'light' => 'green-50', 'border' => 'green-300'],
            'red' => ['primary' => 'red-600', 'hover' => 'red-700', 'ring' => 'red-500', 'light' => 'red-50', 'border' => 'red-300'],
            'yellow' => ['primary' => 'yellow-600', 'hover' => 'yellow-700', 'ring' => 'yellow-500', 'light' => 'yellow-50', 'border' => 'yellow-300'],
            'gray' => ['primary' => 'gray-600', 'hover' => 'gray-700', 'ring' => 'gray-500', 'light' => 'gray-50', 'border' => 'gray-300'],
            'indigo' => ['primary' => 'indigo-600', 'hover' => 'indigo-700', 'ring' => 'indigo-500', 'light' => 'indigo-50', 'border' => 'indigo-300'],
        ];

        $colors = $baseColors[$this->color] ?? $baseColors['blue'];

        return match ($this->variant) {
            'solid' => "bg-{$colors['primary']} text-white hover:bg-{$colors['hover']} focus:ring-{$colors['ring']}",
            'outline' => "border border-{$colors['border']} text-{$colors['primary']} hover:bg-{$colors['light']} focus:ring-{$colors['ring']}",
            'ghost' => "text-{$colors['primary']} hover:bg-{$colors['light']} focus:ring-{$colors['ring']}",
            'soft' => "bg-{$colors['light']} text-{$colors['primary']} hover:bg-{$colors['primary']} hover:text-white focus:ring-{$colors['ring']}",
            default => "bg-{$colors['primary']} text-white hover:bg-{$colors['hover']} focus:ring-{$colors['ring']}"
        };
    }
}
