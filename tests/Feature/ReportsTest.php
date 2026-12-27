<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\ProductionEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsProductionData;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use BuildsProductionData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpProductionData();
    }

    /**
     * Today: Cutting + Ruff (24 std + 2 plus = 26), Complete (12 std + 1 plus = 13),
     * Packing (6 std + 1 plus = 7). Total 72 pcs, Rs 5,904.
     */
    private function createTodaysFullChain(): void
    {
        $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('ruff', ['size_32' => 2, 'size_44' => 2]);
        $this->postProduction('complete', ['size_32' => 1, 'size_44' => 1]);
        $this->postProduction('packing', ['size_32' => 0.5, 'size_44' => 1]);
    }

    public function test_weekly_report_defaults_to_last_seven_days_and_all_members(): void
    {
        $this->createTodaysFullChain();

        $otherEmployee = Employee::factory()->create(['name' => 'Old Worker']);
        $oldDate = now()->subDays(10)->toDateString();
        $old = $this->postProduction('cutting', ['size_32' => 1], $otherEmployee, $oldDate);
        $this->flushSession();

        $response = $this->get(route('reports.weekly'))->assertOk();

        $response->assertViewHas('from', now()->subDays(6)->toDateString());
        $response->assertViewHas('to', now()->toDateString());
        $response->assertViewHas('all', false);
        $response->assertViewHas('isDefaultRange', true);
        $response->assertViewHas('employeeId', null);
        $response->assertViewHas('summary', function (array $summary): bool {
            return $summary['entries'] === 4
                && $summary['std_qty'] === 66
                && $summary['plus_qty'] === 6
                && $summary['qty'] === 72
                && abs($summary['amount'] - 5904.0) < 0.001;
        });

        $entries = $response->viewData('entries');
        $this->assertInstanceOf(LengthAwarePaginator::class, $entries);
        $this->assertSame(4, $entries->total());

        $processNames = $response->viewData('processSummaries')->pluck('process.name')->all();
        $this->assertSame(['Cutting', 'Ruff', 'Complete', 'Packing'], $processNames);

        $response->assertSee('Weekly Production Report');
        $response->assertSee('last 7 days');
        $response->assertSee('All Time');
        $response->assertSee('5.5 dz');
        $response->assertSee('66 pcs');
        $response->assertSee('72 pcs');
        $response->assertSee('Rs 5,904.00');
        $response->assertSee('32: 2 dz (24 pcs)');
        $response->assertSee('Plus: 44: 2 pcs');
        $response->assertSee('CUT-00001');
        $response->assertSee('RUF-00001');
        $response->assertSee('CMP-00001');
        $response->assertSee('PKG-00001');
        $response->assertDontSee($old->voucher_no);
        $response->assertDontSee('CMP-00002');

        // The print link carries the active window.
        $printUrl = route('reports.weekly.print', [
            'from' => now()->subDays(6)->toDateString(),
            'to' => now()->toDateString(),
        ]);
        $response->assertSee(e($printUrl), false);

        // All time shows the old Cutting entry too.
        $all = $this->get(route('reports.weekly', ['all' => 1]))->assertOk();
        $all->assertViewHas('all', true);
        $all->assertViewHas('from', null);
        $all->assertViewHas('to', null);
        $all->assertViewHas('isDefaultRange', false);
        $all->assertViewHas('summary', function (array $summary): bool {
            return $summary['entries'] === 5
                && $summary['std_qty'] === 78
                && $summary['plus_qty'] === 6
                && $summary['qty'] === 84
                && abs($summary['amount'] - 6024.0) < 0.001;
        });
        $all->assertSee($old->voucher_no);
        $all->assertSee('Last 7 Days');
        $this->assertInstanceOf(LengthAwarePaginator::class, $all->viewData('entries'));
        $this->assertSame(5, $all->viewData('entries')->total());
    }

    public function test_weekly_report_filters_by_employee_and_explicit_dates(): void
    {
        $this->createTodaysFullChain();

        $otherEmployee = Employee::factory()->create(['name' => 'Old Worker']);
        $oldDate = now()->subDays(10)->toDateString();
        $old = $this->postProduction('cutting', ['size_32' => 1], $otherEmployee, $oldDate);
        $this->flushSession();

        // Employee filter within the default 7-day window.
        $this->get(route('reports.weekly', ['employee_id' => $this->employee->id]))
            ->assertOk()
            ->assertViewHas('employeeId', $this->employee->id)
            ->assertViewHas('isDefaultRange', true)
            ->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 4 && $s['qty'] === 72);

        // Other employee has no work in the default window.
        $empty = $this->get(route('reports.weekly', ['employee_id' => $otherEmployee->id]))->assertOk();
        $empty->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 0 && $s['qty'] === 0);
        $empty->assertSee('No production entries found');
        $empty->assertSee('Old Worker');

        // Employee + all time shows only their old entry.
        $otherAll = $this->get(route('reports.weekly', ['employee_id' => $otherEmployee->id, 'all' => 1]))->assertOk();
        $otherAll->assertViewHas('employeeId', $otherEmployee->id);
        $otherAll->assertViewHas('all', true);
        $otherAll->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 1 && $s['qty'] === 12);
        $otherAll->assertViewHas('processSummaries', fn ($rows): bool => $rows->count() === 1 && $rows[0]['process']->slug === 'cutting');
        $otherAll->assertSee($old->voucher_no);
        $otherAll->assertDontSee('CUT-00001');

        // Explicit date range overriding the default window.
        $range = $this->get(route('reports.weekly', ['from' => $oldDate, 'to' => $oldDate]))->assertOk();
        $range->assertViewHas('from', $oldDate);
        $range->assertViewHas('to', $oldDate);
        $range->assertViewHas('all', false);
        $range->assertViewHas('isDefaultRange', false);
        $range->assertViewHas('summary', function (array $s) use ($oldDate): bool {
            return $s['entries'] === 1
                && $s['std_qty'] === 12
                && $s['plus_qty'] === 0
                && $s['qty'] === 12
                && abs($s['amount'] - 120.0) < 0.001;
        });
        $range->assertSee($old->voucher_no);
        $range->assertDontSee('CUT-00001');

        // An explicit range with only "from" (open-ended end).
        $fromOnly = $this->get(route('reports.weekly', ['from' => $oldDate]))->assertOk();
        $fromOnly->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 5 && $s['qty'] === 84);

        // Empty date params behave like all time.
        $cleared = $this->get(route('reports.weekly', ['from' => '', 'to' => '']))->assertOk();
        $cleared->assertViewHas('all', true);
        $cleared->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 5);
    }

    public function test_weekly_report_prints_the_filtered_data(): void
    {
        $this->createTodaysFullChain();

        $otherEmployee = Employee::factory()->create();
        $oldDate = now()->subDays(10)->toDateString();
        $old = $this->postProduction('cutting', ['size_32' => 1], $otherEmployee, $oldDate);
        $this->flushSession();

        $print = $this->get(route('reports.weekly.print'))->assertOk();

        $print->assertViewHas('isPrint', true);
        $print->assertViewHas('isDefaultRange', true);
        $print->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 4 && $s['qty'] === 72 && abs($s['amount'] - 5904.0) < 0.001;
        });
        $print->assertViewHas('entries', function ($entries): bool {
            return ! $entries instanceof LengthAwarePaginator
                && $entries instanceof \Illuminate\Support\Collection
                && $entries->count() === 4;
        });

        $print->assertSee('Print Weekly Report');
        $print->assertSee('Hashmi Brothers');
        $print->assertSee('Weekly Production Report');
        $print->assertSee('Prepared By');
        $print->assertSee('Checked By');
        $print->assertSee('Authorized By');
        $print->assertSee('Grand Total');
        $print->assertSee('5.5 dz');
        $print->assertSee('Rs 5,904.00');
        $print->assertSee('CUT-00001');
        $print->assertSee('PKG-00001');
        $print->assertDontSee('CUT-00002');

        // All-time print includes the old entry.
        $allPrint = $this->get(route('reports.weekly.print', ['all' => 1]))->assertOk();
        $allPrint->assertViewHas('isPrint', true);
        $allPrint->assertViewHas('all', true);
        $allPrint->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 5 && $s['qty'] === 84);
        $allPrint->assertSee($old->voucher_no);
        $allPrint->assertSee('6.5 dz');

        // Employee filter on print.
        $employeePrint = $this->get(route('reports.weekly.print', ['employee_id' => $this->employee->id, 'from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]))->assertOk();
        $employeePrint->assertViewHas('selectedEmployee', fn ($e): bool => $e && $e->id === $this->employee->id);
        $employeePrint->assertSee($this->employee->name);
        $employeePrint->assertDontSee($old->voucher_no);
    }

    public function test_cross_check_report_matches_complete_damage_and_packing(): void
    {
        // Complete 102 (96 std + 6 plus), Damaged 6, Packed 96 -> Balance 0.
        $this->postProduction('cutting', ['size_32' => 8, 'size_44' => 6]);
        $this->postProduction('ruff', ['size_32' => 8, 'size_44' => 6]);
        $this->postProduction('complete', ['size_32' => 8, 'size_44' => 6]);

        $this->post(route('damage.store'), $this->damagePayload(['size_44' => 6]))
            ->assertSessionHasNoErrors();
        $this->postProduction('packing', ['size_32' => 8]);
        $this->flushSession();

        $response = $this->get(route('reports.cross-check'))->assertOk();

        $response->assertViewHas('isPrint', false);
        $response->assertViewHas('totals', function (array $totals): bool {
            return $totals['complete'] === 102
                && $totals['damage'] === 6
                && $totals['packing'] === 96
                && $totals['balance'] === 0
                && (float) $totals['packed_pct'] === 94.1;
        });
        $response->assertViewHas('rows', function ($rows): bool {
            if ($rows->count() !== 1) {
                return false;
            }
            $row = $rows->first();

            return $row['article'] === $this->article->name
                && $row['color'] === $this->color->name
                && $row['complete_total'] === 102
                && $row['damage_total'] === 6
                && $row['packing_total'] === 96
                && $row['balance_total'] === 0
                && $row['packing_available']['32'] === 0
                && $row['packing_available']['44'] === 0;
        });
        $response->assertViewHas('completeValue', fn ($value): bool => abs((float) $value - 20640.0) < 0.001);
        $response->assertViewHas('packingValue', fn ($value): bool => abs((float) $value - 19200.0) < 0.001);

        $response->assertSee('Post-Packing Cross-Check Report');
        $response->assertSee('Complete pieces checked against damaged and packed quantities.');
        $response->assertSee('94.1% packed');
        $response->assertSee('All accounted for');
        $response->assertSee($this->article->name);
        $response->assertSee($this->color->name);
        $response->assertSee(route('reports.cross-check.print'), false);

        $print = $this->get(route('reports.cross-check.print'))->assertOk();
        $print->assertViewHas('isPrint', true);
        $print->assertViewHas('totals', function (array $totals): bool {
            return $totals['complete'] === 102
                && $totals['damage'] === 6
                && $totals['packing'] === 96
                && $totals['balance'] === 0;
        });
        $print->assertSee('Print Cross-Check Report');
        $print->assertSee('Hashmi Brothers');
        $print->assertSee('Post-Packing Cross-Check Report');
        $print->assertSee('Complete vs Damaged vs Packed vs Balance');
        $print->assertSee('94.1% packed');
        $print->assertSee('Prepared By');
        $print->assertSee('Packing Incharge');
        $print->assertSee('Authorized By');
        $print->assertSee('Grand Total');

        // Additional complete stock creates a non-zero balance row.
        $this->postProduction('cutting', ['size_32' => 1]);
        $this->postProduction('ruff', ['size_32' => 1]);
        $this->postProduction('complete', ['size_32' => 1]); // 12 std pcs
        $this->flushSession();

        $partial = $this->get(route('reports.cross-check'))->assertOk();
        $partial->assertViewHas('totals', function (array $totals): bool {
            return $totals['complete'] === 114
                && $totals['damage'] === 6
                && $totals['packing'] === 96
                && $totals['balance'] === 12
                && (float) $totals['packed_pct'] === 84.2;
        });
        $partial->assertViewHas('rows', function ($rows): bool {
            $row = $rows->first();

            return $rows->count() === 1
                && $row['balance_total'] === 12
                && $row['packing_available']['32'] === 12
                && $row['packing_available']['44'] === 0;
        });
        $partial->assertSee('84.2% packed');
        $partial->assertDontSee('All accounted for');
        $partial->assertSee('<b>32</b> · 12', false);
    }

    public function test_cross_check_report_shows_empty_state_without_data(): void
    {
        $response = $this->get(route('reports.cross-check'))->assertOk();

        $response->assertViewHas('rows', fn ($rows): bool => $rows->isEmpty());
        $response->assertViewHas('totals', function (array $totals): bool {
            return $totals['complete'] === 0
                && $totals['damage'] === 0
                && $totals['packing'] === 0
                && $totals['balance'] === 0
                && (float) $totals['packed_pct'] === 0.0;
        });
        $response->assertSee('No Complete, Packing or Damage records yet');

        $print = $this->get(route('reports.cross-check.print'))->assertOk();
        $print->assertSee('Print Cross-Check Report');
        $print->assertSee('No Complete, Packing or Damage records yet');
    }
}
