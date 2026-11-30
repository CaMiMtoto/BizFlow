<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

new class extends Component
{
    private const RANGE_OPTIONS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This week',
        'last_week' => 'Last week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'custom' => 'Custom',
    ];

    public string $range = 'this_month';

    public ?string $from = null;

    public ?string $to = null;

    public function rangeOptions(): array
    {
        return self::RANGE_OPTIONS;
    }

    public function setRange(string $range): void
    {
        if (! array_key_exists($range, self::RANGE_OPTIONS)) {
            return;
        }

        $this->range = $range;
        $this->resetValidation();
    }

    public function updatedRange(string $value): void
    {
        if (! array_key_exists($value, self::RANGE_OPTIONS)) {
            $this->range = 'this_month';
        }
    }

    public function updated(string $property): void
    {
        if (! in_array($property, ['from', 'to'], true) || $this->range !== 'custom') {
            return;
        }

        if (blank($this->from) || blank($this->to)) {
            $this->resetValidation();

            return;
        }

        $this->validate($this->customDateRules());
    }

    /**
     * @return array{label: string, dates: string}
     */
    public function period(): array
    {
        if ($this->range === 'custom') {
            return $this->customPeriod();
        }

        $today = CarbonImmutable::today();

        [$label, $start, $end] = match ($this->range) {
            'today' => ['Today', $today, $today],
            'yesterday' => ['Yesterday', $today->subDay(), $today->subDay()],
            'this_week' => ['This week', $today->startOfWeek(), $today->endOfWeek()],
            'last_week' => ['Last week', $today->subWeek()->startOfWeek(), $today->subWeek()->endOfWeek()],
            'last_month' => ['Last month', $today->subMonth()->startOfMonth(), $today->subMonth()->endOfMonth()],
            default => ['This month', $today->startOfMonth(), $today->endOfMonth()],
        };

        return [
            'label' => $label,
            'dates' => $this->formatDateRange($start, $end),
        ];
    }

    /**
     * @return array{label: string, dates: string}
     */
    private function customPeriod(): array
    {
        if (blank($this->from) || blank($this->to)) {
            return ['label' => 'Custom', 'dates' => 'Select dates'];
        }

        if (Validator::make(['from' => $this->from, 'to' => $this->to], $this->customDateRules())->fails()) {
            return ['label' => 'Custom', 'dates' => 'Select a valid date range'];
        }

        return [
            'label' => 'Custom',
            'dates' => $this->formatDateRange(
                CarbonImmutable::parse($this->from),
                CarbonImmutable::parse($this->to),
            ),
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function customDateRules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    private function formatDateRange(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $startDate = $start->format('M j, Y');
        $endDate = $end->format('M j, Y');

        return $startDate === $endDate ? $startDate : "{$startDate} – {$endDate}";
    }
};
?>

@php($period = $this->period())

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Dashboard</flux:heading>
            <flux:text class="mt-1">Overview of sales, purchases, inventory and finance across your branches.</flux:text>
        </div>
        <flux:badge color="indigo" icon="calendar-days">{{ $period['label'] }} · {{ $period['dates'] }}</flux:badge>
    </div>

    <div class="flex flex-col gap-3">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Dashboard date range">
            @foreach ($this->rangeOptions() as $key => $label)
                <flux:button
                    wire:key="dashboard-range-{{ $key }}"
                    wire:click="setRange('{{ $key }}')"
                    size="sm"
                    :variant="$range === $key ? 'filled' : 'outline'"
                    :color="$range === $key ? 'indigo' : 'zinc'"
                >{{ $label }}</flux:button>
            @endforeach
        </div>

        @if ($range === 'custom')
            <div class="flex flex-wrap items-end gap-3">
                <div class="w-48">
                    <flux:label for="dashboard-from">From</flux:label>
                    <flux:input id="dashboard-from" type="date" wire:model.live="from" />
                    <flux:error name="from" />
                </div>
                <div class="w-48">
                    <flux:label for="dashboard-to">To</flux:label>
                    <flux:input id="dashboard-to" type="date" wire:model.live="to" />
                    <flux:error name="to" />
                </div>
            </div>
        @endif

        <flux:text class="text-xs">Displayed figures are sample data and do not yet change with this date range.</flux:text>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['label' => 'Sales today', 'value' => 'RWF 2,140,000', 'description' => 'Total sales value today', 'icon' => 'banknotes', 'accent' => 'border-t-emerald-500 dark:border-t-emerald-500', 'tint' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400'],
            ['label' => 'Sales this month', 'value' => 'RWF 48,250,000', 'description' => 'Monthly sales performance', 'icon' => 'chart-bar', 'accent' => 'border-t-blue-500 dark:border-t-blue-500', 'tint' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400'],
            ['label' => 'Gross profit', 'value' => 'RWF 14,475,000', 'description' => 'Sales less cost of goods sold', 'icon' => 'arrow-trending-up', 'accent' => 'border-t-violet-500 dark:border-t-violet-500', 'tint' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400'],
            ['label' => 'Cash and bank', 'value' => 'RWF 36,820,000', 'description' => 'Available cash and bank balances', 'icon' => 'building-library', 'accent' => 'border-t-teal-500 dark:border-t-teal-500', 'tint' => 'bg-teal-50 text-teal-600 dark:bg-teal-500/10 dark:text-teal-400'],
            ['label' => 'Customer receivables', 'value' => 'RWF 9,640,000', 'description' => 'Outstanding customer debts', 'icon' => 'document-text', 'accent' => 'border-t-amber-500 dark:border-t-amber-500', 'tint' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'],
            ['label' => 'Supplier payables', 'value' => 'RWF 6,310,000', 'description' => 'Outstanding supplier debts', 'icon' => 'truck', 'accent' => 'border-t-rose-500 dark:border-t-rose-500', 'tint' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400'],
        ] as $stat)
            <div class="rounded-xl border border-t-2 border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900 {{ $stat['accent'] }}">
                <div class="flex items-center justify-between">
                    <flux:text>{{ $stat['label'] }}</flux:text>
                    <div class="rounded-lg p-2 {{ $stat['tint'] }}">
                        <flux:icon :name="$stat['icon']" class="size-5" />
                    </div>
                </div>
                <flux:heading size="xl" class="mt-3">{{ $stat['value'] }}</flux:heading>
                <flux:text class="mt-2 text-xs">{{ $stat['description'] }}</flux:text>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 xl:col-span-2 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Recent sales invoices</flux:heading>
                <flux:badge size="sm" color="blue">Last 5</flux:badge>
            </div>

            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>Invoice</flux:table.column>
                    <flux:table.column>Customer</flux:table.column>
                    <flux:table.column>Branch</flux:table.column>
                    <flux:table.column>Amount</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ([
                        ['number' => 'INV-2026-0418', 'customer' => 'Kigali Fresh Market', 'branch' => 'Kigali HQ', 'amount' => 'RWF 1,850,000', 'status' => 'Paid', 'color' => 'green'],
                        ['number' => 'INV-2026-0417', 'customer' => 'Virunga Hardware Ltd', 'branch' => 'Musanze', 'amount' => 'RWF 4,320,000', 'status' => 'Partially paid', 'color' => 'amber'],
                        ['number' => 'INV-2026-0416', 'customer' => 'Lake Kivu Traders', 'branch' => 'Rubavu', 'amount' => 'RWF 760,000', 'status' => 'Unpaid', 'color' => 'red'],
                        ['number' => 'INV-2026-0415', 'customer' => 'Akagera Supplies', 'branch' => 'Kigali HQ', 'amount' => 'RWF 2,975,000', 'status' => 'Paid', 'color' => 'green'],
                        ['number' => 'INV-2026-0414', 'customer' => 'Huye Stationers', 'branch' => 'Huye', 'amount' => 'RWF 540,000', 'status' => 'Draft', 'color' => 'zinc'],
                    ] as $invoice)
                        <flux:table.row>
                            <flux:table.cell variant="strong">{{ $invoice['number'] }}</flux:table.cell>
                            <flux:table.cell>{{ $invoice['customer'] }}</flux:table.cell>
                            <flux:table.cell>{{ $invoice['branch'] }}</flux:table.cell>
                            <flux:table.cell>{{ $invoice['amount'] }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge size="sm" :color="$invoice['color']">{{ $invoice['status'] }}</flux:badge>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">Low stock alerts</flux:heading>
                <flux:icon name="exclamation-triangle" class="size-5 text-amber-500" />
            </div>

            <div class="mt-4 flex flex-col gap-4">
                @foreach ([
                    ['item' => 'Cement 50kg bag', 'warehouse' => 'Kigali Main Warehouse', 'quantity' => 18, 'reorder' => 100],
                    ['item' => 'Roofing sheet 3m', 'warehouse' => 'Musanze Store', 'quantity' => 42, 'reorder' => 120],
                    ['item' => 'PVC pipe 2 inch', 'warehouse' => 'Rubavu Store', 'quantity' => 9, 'reorder' => 60],
                    ['item' => 'Paint 20L white', 'warehouse' => 'Kigali Main Warehouse', 'quantity' => 14, 'reorder' => 40],
                ] as $alert)
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <flux:text variant="strong">{{ $alert['item'] }}</flux:text>
                            <flux:text class="text-xs">{{ $alert['quantity'] }} / {{ $alert['reorder'] }}</flux:text>
                        </div>
                        <flux:text class="text-xs">{{ $alert['warehouse'] }}</flux:text>
                        <div class="mt-2 h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-1.5 rounded-full bg-amber-500" style="width: {{ round($alert['quantity'] / $alert['reorder'] * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach ([
            ['title' => 'Pending purchase orders', 'value' => '7', 'description' => 'Awaiting supplier delivery', 'icon' => 'truck', 'tint' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400'],
            ['title' => 'Active branches', 'value' => '4', 'description' => 'Kigali HQ, Musanze, Rubavu, Huye', 'icon' => 'building-office-2', 'tint' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400'],
            ['title' => 'Active users', 'value' => '23', 'description' => 'Across all roles and branches', 'icon' => 'users', 'tint' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400'],
        ] as $card)
            <div class="flex items-center gap-4 rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="rounded-lg p-3 {{ $card['tint'] }}">
                    <flux:icon :name="$card['icon']" class="size-6" />
                </div>
                <div>
                    <flux:text>{{ $card['title'] }}</flux:text>
                    <flux:heading size="lg">{{ $card['value'] }}</flux:heading>
                    <flux:text class="text-xs">{{ $card['description'] }}</flux:text>
                </div>
            </div>
        @endforeach
    </div>
</div>