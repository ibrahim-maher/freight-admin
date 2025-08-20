<?php

// app/View/Components/DataTable.php
namespace App\View\Components;

use Illuminate\View\Component;

class DataTable extends Component
{
    public array $headers;
    public array $data;
    public array $actions;
    public bool $striped;
    public bool $hover;
    public string $size;

    public function __construct(
        array $headers = [],
        array $data = [],
        array $actions = [],
        bool $striped = true,
        bool $hover = true,
        string $size = 'normal'
    ) {
        $this->headers = $headers;
        $this->data = $data;
        $this->actions = $actions;
        $this->striped = $striped;
        $this->hover = $hover;
        $this->size = $size;
    }

    public function render()
    {
        return view('components.data-table');
    }

    public function getTableClasses(): string
    {
        $classes = ['min-w-full divide-y divide-gray-200'];
        return implode(' ', $classes);
    }

    public function getRowClasses(int $index): string
    {
        $classes = [];

        if ($this->striped && $index % 2 === 0) {
            $classes[] = 'bg-gray-50';
        }

        if ($this->hover) {
            $classes[] = 'hover:bg-gray-100 transition-colors duration-150';
        }

        return implode(' ', $classes);
    }

    public function getCellClasses(): string
    {
        return match ($this->size) {
            'sm' => 'px-3 py-2 text-sm',
            'normal' => 'px-6 py-4 text-sm',
            'lg' => 'px-8 py-6 text-base',
            default => 'px-6 py-4 text-sm'
        };
    }
}