<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Transaction;
use App\Http\Requests\StoreTransactionRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * Display a listing of the transactions.
     */
    public function index()
    {
        $services = \App\Models\Service::all();
        $propertyOptions = $this->buildPropertyOptions();
        $users = \App\Models\User::all();
        $transactions = Transaction::with(['user', 'service'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();
        return view('transaksi.index', compact('services', 'propertyOptions', 'users', 'transactions'));
    }

    /**
     * Return transaction data for DataTables AJAX.
     */
    public function data()
    {
        try {
            $query = Transaction::with(['user', 'service']);
            
            // Role-based filtering: Employees can only see their own transactions
            if (auth()->user()->role === 'agen') {
                $query->where('user_id', auth()->id());
            }
            
            // Apply month filter if provided
            if (request()->has('month') && request()->month) {
                $monthYear = explode('-', request()->month);
                if (count($monthYear) == 2) {
                    $year = $monthYear[0];
                    $month = $monthYear[1];
                    $query->whereYear('transaction_date', $year)
                          ->whereMonth('transaction_date', $month);
                }
            }
            
            $transactions = $query->orderByDesc('transaction_date')
                                 ->orderByDesc('id')
                                 ->get();

            // Attach payment summary (harga, total bayar, sisa, status) per property
            $summaries = Service::whereIn('id', $transactions->pluck('service_id')->filter()->unique())
                ->get()
                ->mapWithKeys(fn ($service) => [$service->id => $service->paymentSummary()]);

            $transactions->each(function ($transaction) use ($summaries) {
                $transaction->setAttribute(
                    'payment_summary',
                    $transaction->type === 'income' ? $summaries->get($transaction->service_id) : null
                );
            });
                
            return response()->json([
                'draw' => request()->get('draw'),
                'recordsTotal' => $transactions->count(),
                'recordsFiltered' => $transactions->count(),
                'data' => $transactions
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Gagal mengambil data transaksi.'], 500);
        }
    }
    /**
     * Return payment summary (harga, total bayar, sisa, status) for a property.
     */
    public function paymentSummary(Service $service)
    {
        $excludeId = request()->integer('exclude') ?: null;

        return response()->json($service->paymentSummary($excludeId));
    }

    /**
     * Return fresh property options with payment status for income category filtering.
     */
    public function properties()
    {
        return response()->json(['data' => $this->buildPropertyOptions()]);
    }

    public function create()
    {
        $services = \App\Models\Service::all();
        $users = \App\Models\User::all();
        return view('transaksi.create', compact('services', 'users'));
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(StoreTransactionRequest $request)
    {
        $data = $this->normalizeData($request->validated());
        
        // For employees, automatically set their user_id for income transactions
        if (auth()->user()->role === 'agen' && $data['type'] === 'income') {
            $data['user_id'] = auth()->id();
        }
        
        DB::transaction(function () use ($data) {
            $transaction = Transaction::create($data);
            $this->syncServiceStatus($transaction->service_id);
        });
        
        // Return JSON for AJAX requests
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transaksi berhasil ditambahkan!']);
        }
        
        // Return with session flash for regular form submissions
        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil ditambahkan!');
    }

    /**
     * Display the specified transaction.
     */
    public function show(Transaction $transaksi)
    {
        // Role-based access: Employees can only view their own transactions
        if (auth()->user()->role === 'agen' && $transaksi->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this transaction.');
        }
        
        $transaksi->load(['user', 'service']);
        
        // Format the data properly for the frontend
        $transactionData = $transaksi->toArray();
        $transactionData['transaction_date'] = $transaksi->transaction_date 
            ? $transaksi->transaction_date->format('Y-m-d') 
            : null;
        
        return response()->json($transactionData);
    }

    /**
     * Show the form for editing the specified transaction.
     */
    public function edit(Transaction $transaksi)
    {
        // Employees can only edit their own transactions
        if (auth()->user()->role === 'agen' && $transaksi->user_id !== auth()->id()) {
            if (request()->expectsJson()) {
                return response()->json(['error' => 'Anda hanya bisa mengedit transaksi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya bisa mengedit transaksi Anda sendiri.');
        }
        
        // Return JSON for AJAX requests
        if (request()->expectsJson()) {
            $transaksi->load(['user', 'service']);
            
            // Format the data properly for the frontend
            $transactionData = $transaksi->toArray();
            $transactionData['transaction_date'] = $transaksi->transaction_date 
                ? $transaksi->transaction_date->format('Y-m-d') 
                : null;
                
            return response()->json($transactionData);
        }
        
        // Return view for regular requests
        $services = \App\Models\Service::all();
        $users = \App\Models\User::all();
        return view('transaksi.edit', compact('transaksi', 'services', 'users'));
    }

    /**
     * Update the specified transaction in storage.
     */
    public function update(StoreTransactionRequest $request, Transaction $transaksi)
    {
        // Employees can only update their own transactions
        if (auth()->user()->role === 'agen' && $transaksi->user_id !== auth()->id()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Anda hanya bisa mengedit transaksi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya bisa mengedit transaksi Anda sendiri.');
        }
        
        $data = $this->normalizeData($request->validated());
        
        // For employees, automatically set their user_id for income transactions
        if (auth()->user()->role === 'agen' && $data['type'] === 'income') {
            $data['user_id'] = auth()->id();
        }
        
        DB::transaction(function () use ($transaksi, $data) {
            $previousServiceId = $transaksi->service_id;
            $transaksi->update($data);
            $this->syncServiceStatus($transaksi->service_id);
            if ($previousServiceId !== $transaksi->service_id) {
                $this->syncServiceStatus($previousServiceId);
            }
        });
        
        // Return JSON for AJAX requests
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Transaksi berhasil diperbarui!']);
        }
        
        // Return with session flash for regular form submissions
        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil diperbarui!');
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaction $transaksi)
    {
        // Employees can only delete their own transactions
        if (auth()->user()->role === 'agen' && $transaksi->user_id !== auth()->id()) {
            if (request()->expectsJson()) {
                return response()->json(['error' => 'Anda hanya bisa menghapus transaksi Anda sendiri.'], 403);
            }
            abort(403, 'Anda hanya bisa menghapus transaksi Anda sendiri.');
        }
        
        DB::transaction(function () use ($transaksi) {
            $serviceId = $transaksi->service_id;
            $transaksi->delete();
            $this->syncServiceStatus($serviceId);
        });
        
        // Return JSON for AJAX requests
        if (request()->expectsJson()) {
            return response()->json(['message' => 'Transaksi berhasil dihapus!']);
        }
        
        // Return with session flash for regular form submissions
        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil dihapus!');
    }

    /**
     * Keep only fields relevant to the transaction type.
     */
    private function normalizeData(array $data): array
    {
        if ($data['type'] === 'income') {
            $data['agent_id'] = null;
        } else {
            $data['payment_method'] = null;
            $data['notary_notes'] = null;
            if (($data['category'] ?? null) !== Transaction::CATEGORY_AGENT_COMMISSION) {
                $data['agent_id'] = null;
            }
        }

        return $data;
    }

    /**
     * Sync property status (available/pending/sold) with its payments.
     */
    private function syncServiceStatus(?int $serviceId): void
    {
        if ($serviceId) {
            Service::find($serviceId)?->syncPaymentStatus();
        }
    }

    /**
     * Build property list with live payment & notary status (belum_bayar / cicilan / lunas) without N+1 queries.
     */
    private function buildPropertyOptions(): \Illuminate\Support\Collection
    {
        $paidByService = Transaction::propertyPayments()
            ->whereNotNull('service_id')
            ->selectRaw('service_id, SUM(amount) as total_paid')
            ->groupBy('service_id')
            ->pluck('total_paid', 'service_id');

        $notaryPaidByService = Transaction::notaryPayments()
            ->whereNotNull('service_id')
            ->selectRaw('service_id, SUM(amount) as total_paid')
            ->groupBy('service_id')
            ->pluck('total_paid', 'service_id');

        return Service::orderBy('name')->get()->map(function (Service $service) use ($paidByService, $notaryPaidByService) {
            $price = (int) $service->price;
            $paid = (int) ($paidByService->get($service->id) ?? 0);
            $remaining = max($price - $paid, 0);

            if ($price > 0 && $remaining === 0) {
                $paymentStatus = 'lunas';
            } elseif ($paid > 0) {
                $paymentStatus = 'cicilan';
            } else {
                $paymentStatus = 'belum_bayar';
            }

            $requiresNotary = (bool) $service->requires_notary;
            $notaryFee = $requiresNotary ? (int) $service->notary_fee : 0;
            $notaryPaid = (int) ($notaryPaidByService->get($service->id) ?? 0);
            $notaryRemaining = max($notaryFee - $notaryPaid, 0);

            if ($notaryFee > 0 && $notaryRemaining === 0) {
                $notaryPaymentStatus = 'lunas';
            } elseif ($notaryPaid > 0) {
                $notaryPaymentStatus = 'cicilan';
            } else {
                $notaryPaymentStatus = 'belum_bayar';
            }

            return [
                'id' => $service->id,
                'name' => $service->name,
                'price' => $price,
                'status' => $service->status,
                'payment_status' => $paymentStatus,
                'paid' => $paid,
                'remaining' => $remaining,
                'requires_notary' => $requiresNotary,
                'notary_fee' => $notaryFee,
                'notary_paid' => $notaryPaid,
                'notary_remaining' => $notaryRemaining,
                'notary_payment_status' => $notaryPaymentStatus,
            ];
        })->values();
    }
}
