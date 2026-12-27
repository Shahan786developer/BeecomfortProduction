<?php

namespace Tests\Feature;

use App\Models\CashPayment;
use App\Models\Employee;
use App\Models\ProductionEntry;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsProductionData;
use Tests\TestCase;

class PaymentWorkReportTest extends TestCase
{
    use BuildsProductionData;
    use RefreshDatabase;

    private CashPayment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpProductionData();
        $this->createPaymentFixture();
    }

    /**
     * Payment for today (PV-00001, Rs 500). Work window for the voucher is
     * today-6 .. today.
     *
     * - Recent (today-2): Cutting 2 dz std + 3 plus = 27 pcs, Rs 276.
     * - Old (today-10): Cutting 1 dz std = 12 pcs, Rs 120 (outside default).
     * - Other employee (today): Cutting 1 dz std = 12 pcs, Rs 120 (must not
     *   appear in this employee's work report).
     * - Older payment (today-10): PV-00002, Rs 250.
     */
    private function createPaymentFixture(): void
    {
        $today = now()->toDateString();
        $recentDate = now()->subDays(2)->toDateString();
        $oldDate = now()->subDays(10)->toDateString();

        $this->recent = $this->postProduction('cutting', ['size_32' => 2, 'size_44' => 3], $this->employee, $recentDate);
        $this->old = $this->postProduction('cutting', ['size_32' => 1], $this->employee, $oldDate);

        $otherEmployee = Employee::factory()->create(['name' => 'Other Worker']);
        $this->otherEntry = $this->postProduction('cutting', ['size_32' => 1], $otherEmployee, $today);

        $payments = app(PaymentService::class);
        $this->payment = $payments->create([
            'employee_id' => $this->employee->id,
            'payment_date' => $today,
            'amount' => 500,
            'notes' => 'Advance payment',
        ]);
        $this->oldPayment = $payments->create([
            'employee_id' => $this->employee->id,
            'payment_date' => $oldDate,
            'amount' => 250,
            'notes' => 'Old payment',
        ]);

        $this->flushSession();
    }

    private ProductionEntry $recent;

    private ProductionEntry $old;

    private ProductionEntry $otherEntry;

    private CashPayment $oldPayment;

    public function test_payment_index_defaults_to_last_seven_days_with_all_time_toggle(): void
    {
        $response = $this->get(route('payments.index'))->assertOk();

        $response->assertViewHas('from', now()->subDays(6)->toDateString());
        $response->assertViewHas('to', now()->toDateString());
        $response->assertViewHas('all', false);
        $response->assertViewHas('isDefaultRange', true);
        $response->assertViewHas('summary', fn (array $s): bool => $s['count'] === 1 && abs($s['amount'] - 500.0) < 0.001);
        $response->assertViewHas('payments', fn ($p): bool => $p->total() === 1 && $p->first()->voucher_no === 'PV-00001');

        $response->assertSee('Cash Payments');
        $response->assertSee('PV-00001');
        $response->assertDontSee('PV-00002');
        $response->assertSee('last 7 days');
        $response->assertSee('All Time');
        $response->assertSee('Rs 500.00');
        $response->assertSee(route('payments.print', $this->payment), false);

        // All time includes the older voucher.
        $all = $this->get(route('payments.index', ['all' => 1]))->assertOk();
        $all->assertViewHas('all', true);
        $all->assertViewHas('from', null);
        $all->assertViewHas('to', null);
        $all->assertViewHas('isDefaultRange', false);
        $all->assertViewHas('summary', fn (array $s): bool => $s['count'] === 2 && abs($s['amount'] - 750.0) < 0.001);
        $all->assertSee('PV-00001');
        $all->assertSee('PV-00002');
        $all->assertSee('Rs 750.00');
        $all->assertSee('Last 7 Days');

        // Explicit range around the old payment.
        $oldDate = now()->subDays(10)->toDateString();
        $range = $this->get(route('payments.index', ['from' => $oldDate, 'to' => $oldDate]))->assertOk();
        $range->assertViewHas('from', $oldDate);
        $range->assertViewHas('to', $oldDate);
        $range->assertViewHas('all', false);
        $range->assertViewHas('isDefaultRange', false);
        $range->assertViewHas('summary', fn (array $s): bool => $s['count'] === 1 && abs($s['amount'] - 250.0) < 0.001);
        $range->assertSee('PV-00002');
        $range->assertDontSee('PV-00001');

        // Search is applied within the default window and with all time.
        $search = $this->get(route('payments.index', ['q' => 'PV-00002']))->assertOk();
        $search->assertViewHas('summary', fn (array $s): bool => $s['count'] === 0);
        $search->assertSee('No payments found');

        $searchAll = $this->get(route('payments.index', ['q' => 'PV-00002', 'all' => 1]))->assertOk();
        $searchAll->assertViewHas('summary', fn (array $s): bool => $s['count'] === 1 && abs($s['amount'] - 250.0) < 0.001);
        $searchAll->assertSee('PV-00002');
    }

    public function test_payment_show_displays_work_report_for_seven_days_by_default(): void
    {
        $response = $this->get(route('payments.show', $this->payment))->assertOk();

        $response->assertViewHas('isDefaultRange', true);
        $response->assertViewHas('all', false);
        $response->assertViewHas('defaultFrom', $this->payment->payment_date->copy()->subDays(6)->toDateString());
        $response->assertViewHas('defaultTo', $this->payment->payment_date->toDateString());
        $response->assertViewHas('from', $this->payment->payment_date->copy()->subDays(6)->toDateString());
        $response->assertViewHas('to', $this->payment->payment_date->toDateString());
        $response->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 1
                && $s['std_qty'] === 24
                && $s['plus_qty'] === 3
                && $s['qty'] === 27
                && abs($s['amount'] - 276.0) < 0.001;
        });
        $response->assertViewHas('entries', function ($entries): bool {
            return $entries->count() === 1
                && $entries->first()->id === $this->recent->id;
        });

        // Voucher details.
        $response->assertSee('Payment Voucher');
        $response->assertSee('PV-00001');
        $response->assertSee($this->employee->name);
        $response->assertSee('Rs 500.00');
        $response->assertSee('Five Hundred Rupees Only');
        $response->assertSee('Advance payment');

        // Work report details.
        $response->assertSee('Work Report');
        $response->assertSee($this->recent->voucher_no);
        $response->assertSee('2 dz (24 pcs)');
        $response->assertSee('44: 3 pcs');
        $response->assertSee('Rs 10.00');
        $response->assertSee('Rs 12.00');
        $response->assertSee('Rs 276.00');
        $response->assertDontSee('CUT-00002');
        $response->assertDontSee('CUT-00003');
        $response->assertDontSee('Other Worker');
        $response->assertDontSee('Old payment');

        // Print button and filters.
        $response->assertSee(route('payments.print', $this->payment), false);
        $response->assertSee(route('payments.show', ['payment' => $this->payment->id, 'all' => 1]), false);
    }

    public function test_payment_show_work_report_supports_all_time_and_date_overrides(): void
    {
        // All time includes the old Cutting entry but not another employee's.
        $all = $this->get(route('payments.show', ['payment' => $this->payment->id, 'all' => 1]))->assertOk();
        $all->assertViewHas('all', true);
        $all->assertViewHas('isDefaultRange', false);
        $all->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 2
                && $s['std_qty'] === 36
                && $s['plus_qty'] === 3
                && $s['qty'] === 39
                && abs($s['amount'] - 396.0) < 0.001;
        });
        $all->assertSee($this->old->voucher_no);
        $all->assertSee($this->recent->voucher_no);
        $all->assertDontSee($this->otherEntry->voucher_no);
        $all->assertSee('Rs 396.00');
        $all->assertSee('Last 7 Days');

        // Explicit range covering only the old entry.
        $oldDate = now()->subDays(10)->toDateString();
        $range = $this->get(route('payments.show', [
            'payment' => $this->payment->id,
            'from' => $oldDate,
            'to' => $oldDate,
        ]))->assertOk();
        $range->assertViewHas('from', $oldDate);
        $range->assertViewHas('to', $oldDate);
        $range->assertViewHas('all', false);
        $range->assertViewHas('isDefaultRange', false);
        $range->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 1
                && $s['std_qty'] === 12
                && $s['plus_qty'] === 0
                && $s['qty'] === 12
                && abs($s['amount'] - 120.0) < 0.001;
        });
        $range->assertSee($this->old->voucher_no);
        $range->assertDontSee($this->recent->voucher_no);
        $range->assertSee('1 dz (12 pcs)');
        $range->assertSee('Rs 120.00');

        // A window with no work shows the empty state.
        $future = now()->addDays(30)->toDateString();
        $empty = $this->get(route('payments.show', [
            'payment' => $this->payment->id,
            'from' => $future,
            'to' => $future,
        ]))->assertOk();
        $empty->assertViewHas('summary', fn (array $s): bool => $s['entries'] === 0 && $s['qty'] === 0);
        $empty->assertSee('No production work in this period');
    }

    public function test_payment_print_includes_voucher_and_seven_day_work_report(): void
    {
        $print = $this->get(route('payments.print', $this->payment))->assertOk();

        $print->assertViewHas('isDefaultRange', true);
        $print->assertViewHas('all', false);
        $print->assertViewHas('from', $this->payment->payment_date->copy()->subDays(6)->toDateString());
        $print->assertViewHas('to', $this->payment->payment_date->toDateString());
        $print->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 1
                && $s['std_qty'] === 24
                && $s['plus_qty'] === 3
                && $s['qty'] === 27
                && abs($s['amount'] - 276.0) < 0.001;
        });

        // Voucher header and amount.
        $print->assertSee('Payment Voucher & Work Report');
        $print->assertSee('Hashmi Brothers');
        $print->assertSee('CASH PAYMENT');
        $print->assertSee('PV-00001');
        $print->assertSee($this->employee->name);
        $print->assertSee($this->employee->cnic);
        $print->assertSee('Advance payment');
        $print->assertSee('Rs 500.00');
        $print->assertSee('Five Hundred Rupees Only');

        // Work report: items, dozens, pieces, separate rates and totals.
        $print->assertSee('Work Report — '.$this->employee->name);
        $print->assertSee('Default: last 7 days ending on the payment date.');
        $print->assertSee($this->recent->voucher_no);
        $print->assertSee($this->article->name);
        $print->assertSee($this->color->name);
        $print->assertSee('2 dz (24 pcs)');
        $print->assertSee('44: 3 pcs');
        $print->assertSee('Rate 32–42');
        $print->assertSee('Rate 44–50');
        $print->assertSee('Rs 10.00');
        $print->assertSee('Rs 12.00');
        $print->assertSee('Rs 240.00'); // std 24 x 10
        $print->assertSee('Rs 36.00');  // plus 3 x 12
        $print->assertSee('Rs 276.00');
        $print->assertSee('Grand Total');
        $print->assertSee('2 dz'); // summary std dozens
        $print->assertSee('Rs 276.00'); // grand total
        $print->assertDontSee($this->old->voucher_no);
        $print->assertDontSee($this->otherEntry->voucher_no);

        // Signature row.
        $print->assertSee('Prepared By');
        $print->assertSee('Employee Signature');
        $print->assertSee('Authorized By');
    }

    public function test_payment_print_respects_all_time_and_date_filters(): void
    {
        $all = $this->get(route('payments.print', ['payment' => $this->payment->id, 'all' => 1]))->assertOk();
        $all->assertViewHas('all', true);
        $all->assertViewHas('isDefaultRange', false);
        $all->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 2
                && $s['std_qty'] === 36
                && $s['plus_qty'] === 3
                && $s['qty'] === 39
                && abs($s['amount'] - 396.0) < 0.001;
        });
        $all->assertSee($this->old->voucher_no);
        $all->assertSee($this->recent->voucher_no);
        $all->assertSee('3 dz'); // 36 std pcs
        $all->assertSee('Rs 396.00');
        $all->assertDontSee($this->otherEntry->voucher_no);

        $oldDate = now()->subDays(10)->toDateString();
        $range = $this->get(route('payments.print', [
            'payment' => $this->payment->id,
            'from' => $oldDate,
            'to' => $oldDate,
        ]))->assertOk();
        $range->assertViewHas('from', $oldDate);
        $range->assertViewHas('to', $oldDate);
        $range->assertViewHas('summary', function (array $s): bool {
            return $s['entries'] === 1
                && $s['std_qty'] === 12
                && $s['plus_qty'] === 0
                && $s['qty'] === 12
                && abs($s['amount'] - 120.0) < 0.001;
        });
        $range->assertSee($this->old->voucher_no);
        $range->assertDontSee($this->recent->voucher_no);
        $range->assertSee('1 dz (12 pcs)');
        $range->assertSee('Rs 120.00');
    }
}
