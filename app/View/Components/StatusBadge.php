<?php

// app/View/Components/StatusBadge.php
namespace App\View\Components;

use Illuminate\View\Component;

class StatusBadge extends Component
{
    public string $status;
    public string $size;
    public string $variant;

    public function __construct(
        string $status,
        string $size = 'normal',
        string $variant = 'default'
    ) {
        $this->status = $status;
        $this->size = $size;
        $this->variant = $variant;
    }

    public function render()
    {
        return view('components.status-badge');
    }

    public function getClasses(): string
    {
        $classes = ['inline-flex items-center font-medium'];

        // Size classes
        $classes[] = match ($this->size) {
            'xs' => 'px-2 py-0.5 text-xs',
            'sm' => 'px-2.5 py-0.5 text-xs',
            'normal' => 'px-3 py-1 text-sm',
            'lg' => 'px-4 py-1.5 text-base',
            default => 'px-3 py-1 text-sm'
        };

        // Status-based colors
        $colorClasses = $this->getStatusColors($this->status);
        $classes[] = $colorClasses;

        // Rounded
        $classes[] = 'rounded-full';

        return implode(' ', $classes);
    }

    private function getStatusColors(string $status): string
    {
        return match (strtolower($status)) {
            'active', 'completed', 'delivered', 'verified', 'approved' => 
                'bg-green-100 text-green-800 border border-green-200',
            'pending', 'posted', 'assigned' => 
                'bg-yellow-100 text-yellow-800 border border-yellow-200',
            'in_transit', 'in_progress', 'processing' => 
                'bg-blue-100 text-blue-800 border border-blue-200',
            'cancelled', 'rejected', 'failed', 'inactive' => 
                'bg-red-100 text-red-800 border border-red-200',
            'draft', 'paused' => 
                'bg-gray-100 text-gray-800 border border-gray-200',
            'bidding' => 
                'bg-purple-100 text-purple-800 border border-purple-200',
            default => 
                'bg-gray-100 text-gray-800 border border-gray-200'
        };
    }

    public function getFormattedStatus(): string
    {
        return ucfirst(str_replace('_', ' ', $this->status));
    }
}