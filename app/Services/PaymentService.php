<?php

namespace App\Services;

use App\Models\CashPayment;
use App\Models\EmployeeLedger;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private VoucherNumberService $voucherNumbers,
    ) {
    }

    public function create(array $data): CashPayment
    {
        return DB::transaction(function () use ($data) {
            $payment = CashPayment::create([
                'voucher_no' => $this->voucherNumbers->next('payment', 'PV'),
                'employee_id' => $data['employee_id'],
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'method' => 'Cash',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncLedger($payment);

            return $payment;
        });
    }

    public function update(CashPayment $payment, array $data): CashPayment
    {
        return DB::transaction(function () use ($payment, $data) {
            $payment->update([
                'employee_id' => $data['employee_id'],
                'payment_date' => $data['payment_date'],
                'amount' => $data['amount'],
                'method' => 'Cash',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncLedger($payment);

            return $payment;
        });
    }

    public function delete(CashPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            EmployeeLedger::query()
                ->where('reference_type', CashPayment::class)
                ->where('reference_id', $payment->id)
                ->delete();

            $payment->delete();
        });
    }

    private function syncLedger(CashPayment $payment): void
    {
        EmployeeLedger::updateOrCreate(
            [
                'reference_type' => CashPayment::class,
                'reference_id' => $payment->id,
            ],
            [
                'employee_id' => $payment->employee_id,
                'entry_date' => $payment->payment_date,
                'type' => 'debit',
                'amount' => $payment->amount,
                'description' => "Cash payment - {$payment->voucher_no}",
            ]
        );
    }
}
