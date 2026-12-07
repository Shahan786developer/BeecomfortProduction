<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeLedger;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $employees = Employee::query()
            ->withSum(['ledgers as total_credit' => fn ($query) => $query->where('type', 'credit')], 'amount')
            ->withSum(['ledgers as total_debit' => fn ($query) => $query->where('type', 'debit')], 'amount')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('cnic', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalPayable = (float) EmployeeLedger::query()->credit()->sum('amount')
            - (float) EmployeeLedger::query()->debit()->sum('amount');

        return view('ledgers.index', compact('employees', 'q', 'totalPayable'));
    }

    public function show(Employee $employee)
    {
        $employee->load(['ledgers' => fn ($query) => $query->orderBy('entry_date')->orderBy('id')]);

        $rows = [];
        $balance = 0.0;

        foreach ($employee->ledgers as $ledger) {
            $balance += $ledger->type === 'credit' ? (float) $ledger->amount : -(float) $ledger->amount;
            $rows[] = [
                'ledger' => $ledger,
                'running' => $balance,
            ];
        }

        $totalCredit = (float) $employee->ledgers->where('type', 'credit')->sum('amount');
        $totalDebit = (float) $employee->ledgers->where('type', 'debit')->sum('amount');

        return view('ledgers.show', compact('employee', 'rows', 'totalCredit', 'totalDebit', 'balance'));
    }
}
