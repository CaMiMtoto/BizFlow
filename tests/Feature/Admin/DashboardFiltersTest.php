<?php

use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

dataset('dashboard date ranges', [
    'today' => ['today', 'Today', 'Nov 18, 2026'],
    'yesterday' => ['yesterday', 'Yesterday', 'Nov 17, 2026'],
    'this week' => ['this_week', 'This week', 'Nov 16, 2026 – Nov 22, 2026'],
    'last week' => ['last_week', 'Last week', 'Nov 9, 2026 – Nov 15, 2026'],
    'this month' => ['this_month', 'This month', 'Nov 1, 2026 – Nov 30, 2026'],
    'last month' => ['last_month', 'Last month', 'Oct 1, 2026 – Oct 31, 2026'],
]);

it('shows the resolved date range for each preset', function (string $range, string $label, string $dates) {
    $this->travelTo(Carbon::parse('2026-11-18 14:46:00'));

    Livewire::actingAs(User::factory()->create())
        ->test('pages::admin.dashboard')
        ->call('setRange', $range)
        ->assertSee($label)
        ->assertSee($dates);
})->with('dashboard date ranges');

it('shows a selected custom date range', function () {
    $this->travelTo(Carbon::parse('2026-11-18 14:46:00'));

    Livewire::actingAs(User::factory()->create())
        ->test('pages::admin.dashboard')
        ->call('setRange', 'custom')
        ->set('from', '2026-11-04')
        ->set('to', '2026-11-12')
        ->assertSee('Custom')
        ->assertSee('Nov 4, 2026 – Nov 12, 2026');
});

it('asks for dates when a custom range is incomplete', function () {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::admin.dashboard')
        ->call('setRange', 'custom')
        ->assertSee('Select dates');
});

it('rejects a custom end date before its start date', function () {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::admin.dashboard')
        ->call('setRange', 'custom')
        ->set('from', '2026-11-12')
        ->set('to', '2026-11-04')
        ->assertHasErrors(['to' => 'after_or_equal']);
});

it('ignores unknown date range keys', function () {
    $this->travelTo(Carbon::parse('2026-11-18 14:46:00'));

    Livewire::actingAs(User::factory()->create())
        ->test('pages::admin.dashboard')
        ->call('setRange', 'invalid')
        ->assertSet('range', 'this_month')
        ->assertSee('This month')
        ->assertSee('Nov 1, 2026 – Nov 30, 2026');
});
