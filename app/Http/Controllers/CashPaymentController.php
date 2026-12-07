<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashPaymentRequest;
use App\Models\CashPayment;
use App\Models\Employee;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class CashPaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
    ) {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $from = $request->query('from');
        $to = $request->query('to');

        $query = CashPayment::query()
            ->with('employee')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('voucher_no', 'like', "%{$q}%")
                        ->orWhereHas('employee', function ($employee) use ($q) {
                            $employee->where('name', 'like', "%{$q}%")
                                ->orWhere('cnic', 'like', "%{$q}%");
                        });
                });
            })
            ->when($from, fn ($sub) => $sub->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($sub) => $sub->whereDate('payment_date', '<=', $to));

        $summary = [
            'count' => (clone $query)->count(),
            'amount' => (float) (clone $query)->sum('amount'),
        ];

        $payments = $query
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('payments.index', compact('payments', 'summary', 'q', 'from', 'to'));
    }

    public function create(Request $request)
    {
        $employees = $this->employeesQuery()->get();
        $selectedEmployeeId = old('employee_id', $request->query('employee_id'));
        $employeeData = $this->employeeData($employees);

        return view('payments.create', compact('employees', 'selectedEmployeeId', 'employeeData'));
    }

    public function store(CashPaymentRequest $request)
    {
        $payment = $this->paymentService->create($request->validated());

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Payment voucher {$payment->voucher_no} saved successfully.");
    }

    public function show(CashPayment $payment)
    {
        $payment->load('employee');

        return view('payments.show', compact('payment'));
    }

    public function edit(CashPayment $payment)
    {
        $payment->load('employee');
        $employees = $this->employeesQuery($payment->employee_id)->get();
        $employeeData = $this->employeeData($employees);

        // The ledger already contains this payment as a debit. Add it back for
        // the summary so "balance after payment" reflects the edited voucher,
        // not the payment counted twice.
        $employeeKey = (string) $payment->employee_id;
        if (isset($employeeData[$employeeKey])) {
            $employeeData[$employeeKey]['balance'] = round(
                $employeeData[$employeeKey]['balance'] + (float) $payment->amount,
                2
            );
        }

        return view('payments.edit', compact('payment', 'employees', 'employeeData'));
    }

    public function update(CashPaymentRequest $request, CashPayment $payment)
    {
        $this->paymentService->update($payment, $request->validated());

        return redirect()
            ->route('payments.show', $payment)
            ->with('success', "Payment voucher {$payment->voucher_no} updated successfully.");
    }

    public function destroy(CashPayment $payment)
    {
        $this->paymentService->delete($payment);

        return redirect()
            ->route('payments.index')
            ->with('success', "Payment voucher {$payment->voucher_no} deleted and the ledger was updated.");
    }

    private function employeesQuery(?int $includeId = null)
    {
        return Employee::query()
            ->where(function ($query) use ($includeId) {
                $query->where('is_active', true);
                if ($includeId) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->withSum(['ledgers as total_credit' => fn ($query) => $query->where('type', 'credit')], 'amount')
            ->withSum(['ledgers as total_debit' => fn ($query) => $query->where('type', 'debit')], 'amount')
            ->orderBy('name');
    }

    private function employeeData($employees): array
    {
        return $employees->mapWithKeys(fn (Employee $employee) => [
            (string) $employee->id => [
                'name' => $employee->name,
                'cnic' => $employee->cnic,
                'phone' => $employee->phone,
                'designation' => $employee->designation,
                'balance' => round((float) ($employee->total_credit ?? 0) - (float) ($employee->total_debit ?? 0), 2),
            ],
        ])->all();
    }
}
