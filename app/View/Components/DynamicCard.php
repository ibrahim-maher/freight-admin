<?php

// app/View/Components/DynamicCard.php
namespace App\View\Components;

use Illuminate\View\Component;

class DynamicCard extends Component
{
    public string $color;
    public string $size;
    public bool $shadow;
    public bool $border;
    public string $rounded;

    public function __construct(
        string $color = 'white',
        string $size = 'normal',
        bool $shadow = true,
        bool $border = false,
        string $rounded = 'lg'
    ) {
        $this->color = $color;
        $this->size = $size;
        $this->shadow = $shadow;
        $this->border = $border;
        $this->rounded = $rounded;
    }

    public function render()
    {
        return view('components.dynamic-card');
    }

    public function getClasses(): string
    {
        $classes = [];

        // Background colors
        $classes[] = match ($this->color) {
            'white' => 'bg-white',
            'gray' => 'bg-gray-50',
            'blue' => 'bg-blue-50',
            'green' => 'bg-green-50',
            'yellow' => 'bg-yellow-50',
            'red' => 'bg-red-50',
            'indigo' => 'bg-indigo-50',
            'purple' => 'bg-purple-50',
            'pink' => 'bg-pink-50',
            default => 'bg-white'
        };

        // Padding based on size
        $classes[] = match ($this->size) {
            'sm' => 'p-3',
            'normal' => 'p-4',
            'lg' => 'p-6',
            'xl' => 'p-8',
            default => 'p-4'
        };

        // Shadow
        if ($this->shadow) {
            $classes[] = 'shadow-sm hover:shadow-md transition-shadow duration-200';
        }

        // Border
        if ($this->border) {
            $classes[] = match ($this->color) {
                'blue' => 'border border-blue-200',
                'green' => 'border border-green-200',
                'yellow' => 'border border-yellow-200',
                'red' => 'border border-red-200',
                'indigo' => 'border border-indigo-200',
                'purple' => 'border border-purple-200',
                'pink' => 'border border-pink-200',
                default => 'border border-gray-200'
            };
        }

        // Rounded corners
        $classes[] = match ($this->rounded) {
            'none' => '',
            'sm' => 'rounded-sm',
            'normal' => 'rounded',
            'md' => 'rounded-md',
            'lg' => 'rounded-lg',
            'xl' => 'rounded-xl',
            '2xl' => 'rounded-2xl',
            'full' => 'rounded-full',
            default => 'rounded-lg'
        };

        return implode(' ', array_filter($classes));
    }
}
