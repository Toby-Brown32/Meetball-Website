<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class DataTable extends Component
{
    public bool $highlightFirst;

    public bool $striped;

    /**
     * @param  iterable<int, mixed>  $rows  Arrays or objects, one per table row.
     * @param  array<int, array<string, mixed>>  $columns  Column definitions (label, key, align, class, cellClass, render, hideOnMobile, hideBelowMd, hideBelowLg).
     * @param  bool|string  $highlightFirst  Ring the first row.
     * @param  bool|string  $striped  Alternate the row backgrounds.
     */
    public function __construct(
        public iterable $rows,
        public array $columns,
        bool|string $highlightFirst = false,
        bool|string $striped = true,
        public string $tableClass = '',
        public string $theadClass = '',
        public string $tbodyClass = '',
        public string $rowClass = '',
        public string $cellClass = '',
    ) {
        $this->highlightFirst = $highlightFirst === true || $highlightFirst === 'true';
        $this->striped = $striped === true || $striped === 'true';
    }

    /**
     * @param  array<string, mixed>  $column
     */
    public function visibilityClass(array $column): string
    {
        if (! empty($column['hideOnMobile'])) {
            return 'hidden sm:table-cell';
        }

        if (! empty($column['hideBelowMd'])) {
            return 'hidden md:table-cell';
        }

        if (! empty($column['hideBelowLg'])) {
            return 'hidden lg:table-cell';
        }

        return '';
    }

    public function render(): View
    {
        return view('components.data-table');
    }
}
