@extends('layouts.app')

@section('title', 'Manajemen Transaksi')

<style>
    /* --- Custom Animations & Styles --- */
    .fade-in-up {
        animation: fadeInUp 0.7s cubic-bezier(.39, .575, .565, 1) both;
    }

    @keyframes fadeInUp {
        0% {
            opacity: 0;
            transform: translateY(40px);
        }

        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .table-row-hover {
        transition: background 0.2s, border-left-color 0.2s;
    }

    .table-row-hover:hover {
        background: #f0fdf4;
        border-left: 4px solid #22c55e;
    }

    .modal-content-enhanced {
        border: 0;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.18);
        border-radius: 1rem;
        padding: 0;
    }

    .modal-header {
        padding: 1.25rem 1.5rem 1rem 1.5rem;
        border-bottom: 1px solid #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .modal-title {
        font-size: 1.25rem;
        font-weight: 700;
    }

    .btn-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: #888;
        cursor: pointer;
        transition: color 0.2s;
    }

    .btn-close:hover {
        color: #222;
    }

    .modal-body {
        padding: 1.5rem;
    }

    .modal-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid #f3f4f6;
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
    }

    .btn-cta {
        background: linear-gradient(to right, #22c55e, #16a34a);
        color: #fff;
        font-weight: bold;
        box-shadow: 0 2px 8px rgba(34, 197, 94, 0.15);
        border-radius: 0.5rem;
        padding: 0.5rem 1.5rem;
        transition: background 0.2s;
    }

    .btn-cta:hover {
        background: linear-gradient(to right, #16a34a, #166534);
    }

    .btn-secondary {
        background: #f3f4f6;
        color: #222;
        border-radius: 0.5rem;
        font-weight: 500;
        padding: 0.5rem 1.5rem;
        transition: background 0.2s;
    }

    .btn-secondary:hover {
        background: #e5e7eb;
    }

    input:focus,
    select:focus {
        outline: none;
        box-shadow: 0 0 0 2px #22c55e;
        border-color: #22c55e;
        transition: box-shadow 0.2s;
    }
</style>

@section('content')
    <div class="container mx-auto py-8 fade-in-up">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <h1 class="text-2xl font-bold">Manajemen Transaksi</h1>
            <button id="add-transaction-btn" class="btn-cta w-full sm:w-auto">Tambah Transaksi</button>
        </div>

        <!-- Filter Section -->
        <div class="bg-white rounded-lg shadow-lg p-4 mb-6" style="box-shadow: 0 4px 24px rgba(34,197,94,0.08);">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label for="month-filter" class="font-semibold text-gray-700 whitespace-nowrap text-sm">Filter Bulan:</label>
                    <input type="month" id="month-filter"
                        class="border border-gray-300 rounded px-3 py-2 flex-1 sm:flex-none focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 text-sm"
                        value="{{ date('Y-m') }}">
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button id="filter-btn" class="btn-cta px-4 py-2 flex-1 sm:flex-none">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                    <button id="clear-filter-btn" class="btn-secondary px-4 py-2 flex-1 sm:flex-none">
                        <i class="fas fa-times mr-2"></i>Hapus Filter
                    </button>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-4 sm:p-6" style="box-shadow: 0 4px 24px rgba(34,197,94,0.08);">
            <div class="overflow-x-auto">
                <table id="transactions-table" class="min-w-full table-auto border">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 border">Tanggal</th>
                            <th class="px-4 py-2 border">Keterangan</th>
                            <th class="px-4 py-2 border">Deskripsi</th>
                            <th class="px-4 py-2 border">Karyawan</th>
                            <th class="px-4 py-2 border">Jumlah</th>
                            @if (auth()->user()->role === 'admin')
                                <th class="px-4 py-2 border">Aksi</th>
                            @else
                                <th class="px-4 py-2 border">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <!-- Modal Structure -->
        <div id="transaction-modal" class="fixed inset-0 z-[99999] hidden overflow-y-auto" aria-labelledby="modal-title"
            role="dialog" aria-modal="true">
            <!-- Backdrop -->
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Backdrop Element -->
                <div class="fixed inset-0 bg-gray-900 bg-opacity-75 transition-opacity" aria-hidden="true"></div>

                <!-- This element is to trick the browser into centering the modal contents. -->
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal Panel -->
                <div
                    class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <!-- Modal Header -->
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Tambah Transaksi
                            </h3>
                            <button type="button"
                                class="text-gray-400 bg-white hover:text-gray-500 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                onclick="closeModal()">
                                <span class="sr-only">Close</span>
                                <!-- Heroicon name: outline/x -->
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Modal Body -->
                    <form id="transaction-form" class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        @csrf
                        <input type="hidden" name="_method" id="_method" value="POST">
                        
                        <div class="mb-4">
                            <label class="block font-semibold mb-2">Jenis Transaksi</label>
                            <div class="flex gap-6">
                                <label class="flex items-center">
                                    <input type="radio" name="type" value="income" checked class="mr-2"
                                        id="modal-radio-income">
                                    <span>Pemasukan</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="type" value="expense" class="mr-2"
                                        id="modal-radio-expense">
                                    <span>Pengeluaran</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="modal-transaction-date" class="block font-semibold mb-2">Tanggal</label>
                            <input type="date" name="transaction_date" id="modal-transaction-date"
                                class="w-full border rounded px-3 py-2" value="{{ date('Y-m-d') }}">
                        </div>
                        
                        <div class="mb-4">
                            <label for="modal-amount" class="block font-semibold mb-2">Jumlah (Rp)</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 font-semibold">Rp</span>
                                <input type="text" inputmode="numeric" autocomplete="off" data-rupiah name="amount" id="modal-amount"
                                    class="w-full border rounded pl-10 pr-3 py-2" placeholder="0"
                                    required>
                            </div>
                            <small id="amount-hint" class="text-gray-500 text-sm">Akan terisi otomatis saat memilih layanan</small>
                        </div>

                        <!-- Income Fields -->
                        <div id="modal-income-fields">
                            <div class="mb-4">
                                <label for="modal-income-category" class="block font-semibold mb-2">Kategori Pemasukan</label>
                                <select name="income_category" id="modal-income-category" class="w-full border rounded px-3 py-2">
                                    <option value="Penjualan Properti">Penjualan Properti (Pelunasan)</option>
                                    <option value="Pembayaran Termin">Pembayaran Termin / Bertahap (Notaris)</option>
                                    <option value="Biaya Notaris & Legalisasi">Biaya Legalisasi & Notaris</option>
                                    <option value="DP Pembelian Properti">Uang Muka / DP Pembelian</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="modal-service-id" class="block font-semibold mb-2">Unit Properti / Layanan</label>
                                <select name="service_id" id="modal-service-id" class="w-full border rounded px-3 py-2" onchange="calculateAgentCommission()">
                                    <option value="">Pilih Properti / Layanan</option>
                                    @foreach ($services ?? [] as $service)
                                        <option value="{{ $service->id }}" data-price="{{ $service->price }}">{{ $service->name }} (Rp {{ number_format($service->price, 0, ',', '.') }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="payment-summary" class="mb-4 p-3 bg-gray-50 border border-gray-200 rounded-lg text-sm" style="display:none;">
                                <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-black/10">
                                    <span class="font-semibold text-gray-700 text-xs uppercase tracking-wide">Ringkasan</span>
                                    <span id="summary-category-badge" class="inline-block px-2 py-0.5 rounded text-xs font-semibold"></span>
                                </div>
                                <div id="summary-property-rows" class="space-y-1">
                                    <div class="flex justify-between"><span>Harga Properti</span><span class="font-semibold" id="summary-price">Rp 0</span></div>
                                    <div class="flex justify-between"><span>Sudah Dibayar</span><span class="font-semibold text-green-600" id="summary-paid">Rp 0</span></div>
                                    <div class="flex justify-between"><span id="summary-input-label">Pembayaran Ini</span><span class="font-semibold text-blue-600" id="summary-input-amount">+ Rp 0</span></div>
                                    <div class="flex justify-between border-t border-black/10 mt-1 pt-1"><span>Sisa Tagihan</span><span class="font-bold text-red-600" id="summary-remaining">Rp 0</span></div>
                                    <div class="flex justify-between mt-1"><span>Status</span><span id="summary-status"></span></div>
                                </div>
                                <div id="summary-notary-rows" class="space-y-1" style="display:none;">
                                    <div class="flex justify-between"><span>Unit Terkait</span><span class="font-semibold text-gray-800" id="summary-notary-unit">-</span></div>
                                    <div class="flex justify-between"><span>Biaya Notaris / Legalisasi</span><span class="font-semibold" id="summary-notary-fee">Rp 0</span></div>
                                    <div class="flex justify-between"><span>Sudah Dibayar</span><span class="font-semibold text-green-600" id="summary-notary-paid">Rp 0</span></div>
                                    <div class="flex justify-between"><span>Pembayaran Legalitas Ini</span><span class="font-semibold text-purple-700" id="summary-notary-amount">+ Rp 0</span></div>
                                    <div class="flex justify-between border-t border-purple-200 mt-1 pt-1"><span>Sisa Biaya Notaris</span><span class="font-bold text-red-600" id="summary-notary-remaining">Rp 0</span></div>
                                    <div class="flex justify-between mt-1"><span>Status Legalitas</span><span id="summary-notary-status"></span></div>
                                    <p class="text-xs text-purple-700 pt-1 border-t border-purple-200">Biaya di luar harga properti (tidak mengurangi sisa tagihan unit).</p>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="modal-payment-method" class="block font-semibold mb-2">Metode Pembayaran</label>
                                <select name="payment_method" id="modal-payment-method" class="w-full border rounded px-3 py-2">
                                    <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                                    <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                    <option value="Escrow Notaris">Escrow Notaris</option>
                                    <option value="Tunai">Tunai / Cash</option>
                                </select>
                            </div>
                            
                            <div class="mb-4">
                                <label for="modal-notary-notes" class="block font-semibold mb-2">Catatan Notaris / No. Referensi</label>
                                <input type="text" name="notary_notes" id="modal-notary-notes" class="w-full border rounded px-3 py-2" placeholder="Contoh: Akta Notaris Hendra No. 45/2026">
                            </div>

                            <div class="mb-4">
                                <label for="modal-user-id" class="block font-semibold mb-2">Karyawan / Agen Penanggung Jawab</label>
                                @if (auth()->user()->role === 'admin')
                                    <select name="user_id" id="modal-user-id" class="w-full border rounded px-3 py-2">
                                        <option value="">Pilih Karyawan / Agen</option>
                                        @foreach ($users ?? [] as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }} ({{ ucfirst($user->role) }})</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" value="{{ auth()->user()->name }}" class="w-full border rounded px-3 py-2 bg-gray-100" readonly>
                                    <input type="hidden" name="user_id" id="modal-user-id" value="{{ auth()->id() }}">
                                @endif
                            </div>
                        </div>
                        
                        <!-- Expense Fields -->
                        <div id="modal-expense-fields" style="display:none;">
                            <div class="mb-4">
                                <label for="modal-expense-category" class="block font-semibold mb-2">Kategori Pengeluaran</label>
                                <select name="expense_category" id="modal-expense-category" class="w-full border rounded px-3 py-2" onchange="toggleAgentCommissionSection(this.value)">
                                    <option value="Komisi Perantara">Komisi Perantara / Agen Freelance (5%)</option>
                                    <option value="Operasional Kantor">Operasional & Administrasi Kantor</option>
                                    <option value="Biaya Legalitas Notaris">Biaya Legalitas & Notaris</option>
                                    <option value="Perizinan & Pajak">Biaya Perizinan & Pajak Properti</option>
                                </select>
                            </div>

                            <div id="agent-commission-panel" class="p-4 bg-green-50 border border-green-200 rounded-lg mb-4">
                                <div class="font-bold text-green-800 text-sm mb-2"><i class="fas fa-percentage mr-1"></i> Perhitungan Komisi Agen Freelance (5%)</div>
                                <div class="mb-3">
                                    <label for="modal-agent-id" class="block font-semibold mb-1 text-xs">Pilih Agen Penerima Komisi</label>
                                    <select name="agent_id" id="modal-agent-id" class="w-full border rounded px-3 py-2 text-sm bg-white" onchange="updateAgentBankInfo(this)">
                                        <option value="">-- Pilih Agen Freelance --</option>
                                        @foreach ($users ?? [] as $u)
                                            @if($u->role === 'agen')
                                                <option value="{{ $u->id }}" data-account="{{ $u->bank_account }}">{{ $u->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div id="agent-bank-info" class="text-xs bg-white p-2.5 rounded border border-green-200 text-gray-700">
                                    <span class="font-semibold text-gray-900 block mb-0.5">Informasi Rekening Bank:</span>
                                    <span id="bank-detail-text">Silakan pilih agen untuk menampilkan nomor rekening.</span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="modal-description" class="block font-semibold mb-2">Keterangan / Deskripsi Pengeluaran</label>
                                <input type="text" name="description" id="modal-description" class="w-full border rounded px-3 py-2" placeholder="Masukkan keterangan detail pengeluaran">
                            </div>
                        </div>
                    </form>

                    <!-- Modal Footer -->
                    <!-- Modal Footer -->
                    <div class="bg-gray-100 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <!-- Simpan Button -->
                        <button type="submit" form="transaction-form"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors duration-200">
                            <i class="fas fa-save mr-2"></i>
                            Simpan
                        </button>
                        <!-- Batal Button -->
                        <button type="button" onclick="closeModal()"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-100 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <!-- SweetAlert Helper -->
    <script src="{{ asset('js/sweetalert-helper.js') }}"></script>
    <!-- jQuery & DataTables CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />
    <script>
        // Property payment categories (reduce outstanding balance)
        const propertyPaymentCategories = @json(\App\Models\Transaction::PROPERTY_PAYMENT_CATEGORIES);
        let propertyOptions = @json($propertyOptions ?? []);
        let editingTransactionId = null;
        let editingServiceId = null;
        let summaryRequest = null;
        let currentPaymentSummary = null;

        const categorySummaryConfig = {
            'Penjualan Properti': {
                label: 'Pelunasan Properti',
                inputLabel: 'Nominal Pelunasan',
                panelClass: 'bg-green-50 border-green-200',
                badgeClass: 'bg-green-100 text-green-800',
                hint: 'Terisi otomatis sesuai sisa tagihan properti',
                isNotary: false
            },
            'Pembayaran Termin': {
                label: 'Pembayaran Termin',
                inputLabel: 'Pembayaran Termin Ini',
                panelClass: 'bg-blue-50 border-blue-200',
                badgeClass: 'bg-blue-100 text-blue-800',
                hint: 'Masukkan nominal pembayaran termin sesuai cicilan',
                isNotary: false
            },
            'DP Pembelian Properti': {
                label: 'Uang Muka / DP',
                inputLabel: 'Uang Muka (DP) Ini',
                panelClass: 'bg-amber-50 border-amber-200',
                badgeClass: 'bg-amber-100 text-amber-800',
                hint: 'Masukkan nominal uang muka (DP) pembelian',
                isNotary: false
            },
            'Biaya Notaris & Legalisasi': {
                label: 'Biaya Legalisasi & Notaris',
                inputLabel: 'Pembayaran Legalitas Ini',
                panelClass: 'bg-purple-50 border-purple-200',
                badgeClass: 'bg-purple-100 text-purple-800',
                hint: 'Terisi otomatis sesuai sisa biaya notaris properti (di luar harga unit)',
                isNotary: true
            }
        };

        function getCategoryConfig(category) {
            return categorySummaryConfig[category] || categorySummaryConfig['Penjualan Properti'];
        }

        function parseAmountInput() {
            const digits = String($('#modal-amount').val() || '').replace(/\D/g, '');
            return digits ? parseInt(digits, 10) : 0;
        }

        function propertyMatchesCategory(property, category) {
            // Preserve the transaction's own property in edit mode even if it is now lunas
            if (editingServiceId && String(property.id) === String(editingServiceId)) {
                return true;
            }

            if (category === 'DP Pembelian Properti') {
                return property.payment_status === 'belum_bayar';
            }
            if (category === 'Pembayaran Termin' || category === 'Penjualan Properti') {
                return property.payment_status !== 'lunas';
            }
            if (category === 'Biaya Notaris & Legalisasi') {
                return Boolean(property.requires_notary) &&
                    property.notary_fee > 0 &&
                    property.notary_payment_status !== 'lunas';
            }
            return true;
        }

        function populatePropertyDropdown(preferredServiceId = null) {
            const select = $('#modal-service-id');
            const category = $('#modal-income-category').val();
            const targetId = preferredServiceId !== null ? String(preferredServiceId) : String(select.val() || '');
            const filtered = propertyOptions.filter(p => propertyMatchesCategory(p, category));

            select.empty();
            select.append('<option value="">Pilih Properti / Layanan</option>');

            if (filtered.length === 0) {
                select.append('<option value="" disabled>Tidak ada properti sesuai kategori ini</option>');
            } else {
                filtered.forEach(function(p) {
                    let label = p.name;
                    if (category === 'Biaya Notaris & Legalisasi') {
                        if (p.notary_payment_status === 'lunas') {
                            label = `${p.name} (Notaris Lunas)`;
                        } else if (p.notary_payment_status === 'cicilan') {
                            label = `${p.name} (Sisa Notaris: ${formatRupiah(p.notary_remaining)})`;
                        } else {
                            label = `${p.name} (Biaya Notaris: ${formatRupiah(p.notary_fee)})`;
                        }
                    } else {
                        let suffix;
                        if (p.payment_status === 'lunas') {
                            suffix = 'Lunas';
                        } else if (p.payment_status === 'cicilan') {
                            suffix = `Sisa: ${formatRupiah(p.remaining)}`;
                        } else {
                            suffix = formatRupiah(p.price);
                        }
                        label = `${p.name} (${suffix})`;
                    }

                    const option = $('<option></option>')
                        .val(p.id)
                        .attr('data-price', p.price)
                        .attr('data-name', p.name)
                        .text(label);
                    select.append(option);
                });
            }

            const hasTarget = targetId && filtered.some(p => String(p.id) === targetId);
            if (hasTarget) {
                select.val(targetId);
            } else {
                select.val('');
                $('#payment-summary').hide();
                if ($('#modal-radio-income').is(':checked')) {
                    $('#modal-amount').val('').removeClass('bg-gray-100');
                }
            }
        }

        function refreshPropertyOptions(onDone) {
            $.get('{{ route('transaksi.properties') }}')
                .done(function(res) {
                    if (res && Array.isArray(res.data)) {
                        propertyOptions = res.data;
                        populatePropertyDropdown();
                    }
                    if (typeof onDone === 'function') {
                        onDone();
                    }
                });
        }

        function formatRupiah(value) {
            return 'Rp ' + (parseInt(value) || 0).toLocaleString('id-ID');
        }

        function paymentStatusBadge(status) {
            if (status === 'overpay') {
                return '<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-red-100 text-red-700">Melebihi Sisa Tagihan</span>';
            }
            if (status === 'lunas') {
                return '<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-green-100 text-green-700">Lunas</span>';
            }
            if (status === 'cicilan') {
                return '<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-yellow-100 text-yellow-700">Belum Lunas</span>';
            }
            return '<span class="inline-block px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-600">Belum Ada Pembayaran</span>';
        }

        function isPropertyPaymentCategory() {
            return propertyPaymentCategories.includes($('#modal-income-category').val());
        }

        function renderPaymentSummary() {
            const serviceId = $('#modal-service-id').val();
            const panel = $('#payment-summary');
            const category = $('#modal-income-category').val();
            const config = getCategoryConfig(category);

            $('#amount-hint').text(config.hint);

            if (!serviceId || !$('#modal-radio-income').is(':checked')) {
                panel.hide();
                return;
            }

            const inputAmount = parseAmountInput();
            panel.attr('class', `mb-4 p-3 border rounded-lg text-sm ${config.panelClass}`);
            $('#summary-category-badge')
                .attr('class', `inline-block px-2 py-0.5 rounded text-xs font-semibold ${config.badgeClass}`)
                .text(config.label);

            if (config.isNotary) {
                if (!currentPaymentSummary || !currentPaymentSummary.notary) {
                    panel.hide();
                    return;
                }

                const notary = currentPaymentSummary.notary;
                const selectedOpt = $('#modal-service-id option:selected');
                const unitName = selectedOpt.attr('data-name') || selectedOpt.text();
                const fee = notary.fee;
                const paidBefore = notary.paid;
                const totalAfter = paidBefore + inputAmount;
                const rawRemaining = fee - totalAfter;
                const isOverpay = inputAmount > notary.remaining;
                const projectedRemaining = Math.max(rawRemaining, 0);

                let projectedStatus = 'belum_bayar';
                if (isOverpay) {
                    projectedStatus = 'overpay';
                } else if (fee > 0 && projectedRemaining === 0) {
                    projectedStatus = 'lunas';
                } else if (totalAfter > 0) {
                    projectedStatus = 'cicilan';
                }

                $('#summary-property-rows').hide();
                $('#summary-notary-rows').show();
                $('#summary-notary-unit').text(unitName);
                $('#summary-notary-fee').text(formatRupiah(fee));
                $('#summary-notary-paid').text(formatRupiah(paidBefore));
                $('#summary-notary-amount').text(`+ ${formatRupiah(inputAmount)}`);

                const notaryRemEl = $('#summary-notary-remaining');
                if (isOverpay) {
                    notaryRemEl.removeClass('text-green-600').addClass('text-red-600')
                        .text(`Lebih ${formatRupiah(Math.abs(rawRemaining))}`);
                } else if (projectedRemaining === 0) {
                    notaryRemEl.removeClass('text-red-600').addClass('text-green-600')
                        .text('Rp 0');
                } else {
                    notaryRemEl.removeClass('text-green-600').addClass('text-red-600')
                        .text(formatRupiah(projectedRemaining));
                }

                $('#summary-notary-status').html(paymentStatusBadge(projectedStatus));
                panel.show();
                return;
            }

            if (!currentPaymentSummary) {
                panel.hide();
                return;
            }

            const price = currentPaymentSummary.price;
            const paidBefore = currentPaymentSummary.paid;
            const totalAfter = paidBefore + inputAmount;
            const rawRemaining = price - totalAfter;
            const isOverpay = inputAmount > currentPaymentSummary.remaining;
            const projectedRemaining = Math.max(rawRemaining, 0);

            let projectedStatus = 'belum_bayar';
            if (isOverpay) {
                projectedStatus = 'overpay';
            } else if (price > 0 && projectedRemaining === 0) {
                projectedStatus = 'lunas';
            } else if (totalAfter > 0) {
                projectedStatus = 'cicilan';
            }

            let inputDisplay = `+ ${formatRupiah(inputAmount)}`;
            if (category === 'DP Pembelian Properti' && price > 0 && inputAmount > 0) {
                const pct = ((inputAmount / price) * 100).toFixed(1).replace('.', ',');
                inputDisplay += ` (${pct}%)`;
            }

            $('#summary-notary-rows').hide();
            $('#summary-property-rows').show();
            $('#summary-price').text(formatRupiah(price));
            $('#summary-paid').text(formatRupiah(paidBefore));
            $('#summary-input-label').text(config.inputLabel);
            $('#summary-input-amount').text(inputDisplay);

            const remainingEl = $('#summary-remaining');
            if (isOverpay) {
                remainingEl.removeClass('text-green-600').addClass('text-red-600')
                    .text(`Lebih ${formatRupiah(Math.abs(rawRemaining))}`);
            } else if (projectedRemaining === 0) {
                remainingEl.removeClass('text-red-600').addClass('text-green-600')
                    .text('Rp 0');
            } else {
                remainingEl.removeClass('text-green-600').addClass('text-red-600')
                    .text(formatRupiah(projectedRemaining));
            }

            $('#summary-status').html(paymentStatusBadge(projectedStatus));
            panel.show();
        }

        // Load payment summary for selected property; optionally autofill amount with remaining balance
        function loadPaymentSummary(autofill) {
            const serviceId = $('#modal-service-id').val();
            const panel = $('#payment-summary');
            const category = $('#modal-income-category').val();
            const config = getCategoryConfig(category);

            $('#amount-hint').text(config.hint);

            if (summaryRequest) {
                summaryRequest.abort();
            }

            if (!serviceId || !$('#modal-radio-income').is(':checked')) {
                currentPaymentSummary = null;
                panel.hide();
                return;
            }

            const amountInput = $('#modal-amount');
            const url = `{{ route('transaksi.payment-summary', ':id') }}`.replace(':id', serviceId);
            summaryRequest = $.get(url, editingTransactionId ? { exclude: editingTransactionId } : {})
                .done(function(summary) {
                    currentPaymentSummary = summary;

                    if (autofill) {
                        if (config.isNotary) {
                            const notaryRemaining = summary.notary ? summary.notary.remaining : 0;
                            amountInput.val(notaryRemaining > 0 ? window.formatRupiahDigits(notaryRemaining) : '').addClass('bg-gray-100');
                        } else {
                            const shouldFill = category === 'Penjualan Properti' ||
                                !amountInput.val() ||
                                amountInput.hasClass('bg-gray-100');
                            if (shouldFill) {
                                amountInput.val(summary.remaining > 0 ? window.formatRupiahDigits(summary.remaining) : '').addClass('bg-gray-100');
                            }
                        }
                    }

                    renderPaymentSummary();
                })
                .fail(function(xhr, status) {
                    if (status !== 'abort') {
                        currentPaymentSummary = null;
                        panel.hide();
                    }
                });
        }

        // --- DataTables Initialization ---
        let table;
        $(document).ready(function() {
            table = $('#transactions-table').DataTable({
                ajax: {
                    url: '{{ route('transaksi.data') }}',
                    dataSrc: 'data',
                    data: function(d) {
                        d.month = $('#month-filter').val();
                    }
                },
                order: [
                    [0, 'desc']
                ], // Sort by first column (date) in descending order (newest first)
                columns: [{
                        data: 'transaction_date',
                        render: function(data) {
                            if (!data) return '-';
                            const d = new Date(data);
                            return d.toLocaleDateString('id-ID', {
                                day: '2-digit',
                                month: 'short',
                                year: 'numeric'
                            });
                        }
                    },
                    {
                        data: null,
                        render: function(row) {
                            const label = row.service ? row.service.name : (row.type === 'expense' ?
                                'Pengeluaran' : 'Pemasukan');
                            if (row.payment_summary) {
                                return `${label}<div class="mt-1">${paymentStatusBadge(row.payment_summary.status)}</div>` +
                                    `<div class="text-xs text-gray-500">Sisa: ${formatRupiah(row.payment_summary.remaining)}</div>`;
                            }
                            return label;
                        }
                    },
                    {
                        data: 'description',
                        render: function(data, type, row) {
                            const parts = [row.category, data, row.notary_notes].filter(Boolean);
                            return parts.length ? parts.join(' - ') : '-';
                        }
                    },
                    {
                        data: 'user',
                        render: function(user) {
                            return user ? user.name : '-';
                        }
                    },
                    {
                        data: 'amount',
                        render: function(data, type, row) {
                            const color = row.type === 'income' ? 'text-green-600' : 'text-red-600';
                            return `<span class="font-bold ${color}">Rp${parseInt(data).toLocaleString('id-ID')}</span>`;
                        }
                    }, {
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(id, type, row) {
                            @if (auth()->user()->role === 'admin')
                                return `
								<button class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 mr-2" onclick="openModal('edit', ${id})">
									<i class='fas fa-edit'></i>
								</button>
								<button class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600" onclick="deleteTransaction(${id})">
									<i class='fas fa-trash'></i>
								</button>
							`;
                            @else
                                // For employees, only show edit/delete for their own transactions
                                if (row.user && row.user.id === {{ auth()->id() }}) {
                                    return `
									<button class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 mr-2" onclick="openModal('edit', ${id})">
										<i class='fas fa-edit'></i>
									</button>
									<button class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600" onclick="deleteTransaction(${id})">
										<i class='fas fa-trash'></i>
									</button>
								`;
                                } else {
                                    return '<span class="text-gray-400">-</span>';
                                }
                            @endif
                        }
                    }
                ],
                createdRow: function(row) {
                    $(row).addClass('table-row-hover');
                },
                language: {
                    processing: "Sedang memproses...",
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ entri",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                    infoFiltered: "(disaring dari _MAX_ total entri)",
                    infoPostFix: "",
                    loadingRecords: "Sedang memuat...",
                    zeroRecords: "Tidak ada data yang cocok ditemukan",
                    emptyTable: "Tidak ada data yang tersedia pada tabel",
                    paginate: {
                        first: "Pertama",
                        previous: "Sebelumnya",
                        next: "Selanjutnya",
                        last: "Terakhir"
                    },
                    aria: {
                        sortAscending: ": aktifkan untuk mengurutkan kolom secara ascending",
                        sortDescending: ": aktifkan untuk mengurutkan kolom secara descending"
                    }
                }
            });

            // --- Add Transaction Button ---
            $('#add-transaction-btn').on('click', function() {
                openModal('create');
            });

            // --- Filter Button ---
            $('#filter-btn').on('click', function() {
                table.ajax.reload();
            });

            // --- Clear Filter Button ---
            $('#clear-filter-btn').on('click', function() {
                $('#month-filter').val('');
                table.ajax.reload();
            });

            // --- Filter on Enter Key ---
            $('#month-filter').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    table.ajax.reload();
                }
            });

            // --- Modal and Form Logic ---
            $('#modal-radio-income').on('change', function(e, skipAutofill) {
                $('#modal-income-fields').show();
                $('#modal-expense-fields').hide();
                if (!skipAutofill) {
                    populatePropertyDropdown();
                }
                // Auto-fill amount with remaining balance when switching back to income
                loadPaymentSummary(!skipAutofill);
            });
            $('#modal-radio-expense').on('change', function() {
                $('#modal-income-fields').hide();
                $('#modal-expense-fields').show();
                $('#payment-summary').hide();
                // Clear amount and enable manual input when switching to expense type
                $('#modal-amount').val('').removeClass('bg-gray-100').removeAttr('max');
            });

            // Auto-fill amount with remaining balance when property is selected
            $('#modal-service-id').on('change', function() {
                if (!$(this).val()) {
                    $('#modal-amount').val('').removeClass('bg-gray-100').removeAttr('max');
                }
                loadPaymentSummary(true);
            });

            // Recalculate when income category changes (termin / pelunasan / biaya notaris)
            $('#modal-income-category').on('change', function() {
                populatePropertyDropdown();
                loadPaymentSummary(true);
            });

            // Allow manual editing of amount field when user focuses on it and update summary live
            $('#modal-amount').on('focus', function() {
                $(this).removeClass('bg-gray-100');
            }).on('input', function() {
                renderPaymentSummary();
            });

            // --- Form Submit Handler ---
            $('#transaction-form').on('submit', function(e) {
                e.preventDefault();
                const mode = $('#_method').val() === 'PUT' ? 'edit' : 'create';
                let url = mode === 'create' ?
                    '{{ route('transaksi.store') }}' :
                    $('#transaction-form').data('action');
                let method = mode === 'create' ? 'POST' : 'PUT';
                const formData = $(this).serialize();

                // Clear previous error messages
                $('.error-message').remove();
                $('.border-red-500').removeClass('border-red-500');

                $.ajax({
                    url: url,
                    type: method,
                    data: formData,
                    success: function(res) {
                        $('#transaction-modal').addClass('hidden');
                        showNotification(res.message, 'success');
                        table.ajax.reload();
                        refreshPropertyOptions();
                    },
                    error: function(xhr) {
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            // Display validation errors
                            const errors = xhr.responseJSON.errors;
                            for (const field in errors) {
                                const errorMessages = errors[field];
                                const inputElement = $(`[name="${field}"]`);

                                // Add red border to input
                                inputElement.addClass('border-red-500');

                                // Add error message
                                const errorText = errorMessages[0]; // Show first error message
                                const errorDiv =
                                    `<div class="error-message text-red-500 text-sm mt-1">${errorText}</div>`;
                                inputElement.closest('.mb-4').append(errorDiv);
                            }
                            showNotification('Mohon periksa input Anda.', 'error');
                        } else {
                            showNotification('Gagal menyimpan transaksi', 'error');
                        }
                    }
                });
            });
        });

        // --- Modal Functions ---
        function openModal(mode, id = null) {
            resetForm();
            if (mode === 'create') {
                editingTransactionId = null;
                editingServiceId = null;
                $('#modal-title').text('Tambah Transaksi');
                $('#_method').val('POST');
                $('#transaction-form').removeData('action');
                populatePropertyDropdown('');
                refreshPropertyOptions();
            } else {
                editingTransactionId = id;
                editingServiceId = null;
                $('#modal-title').text('Edit Transaksi');
                $('#_method').val('PUT');
                $('#transaction-form').data('action', `/transaksi/${id}`);
                fetchTransactionData(id);
            }
            $('#transaction-modal').removeClass('hidden');
        }

        function closeModal() {
            $('#transaction-modal').addClass('hidden');
        }

        function resetForm() {
            $('#transaction-form')[0].reset();
            $('#modal-income-fields').show();
            $('#modal-expense-fields').hide();
            // Clear error messages and styling
            $('.error-message').remove();
            $('.border-red-500').removeClass('border-red-500');
            // Remove gray background from amount field
            $('#modal-amount').removeClass('bg-gray-100').removeAttr('max');
            currentPaymentSummary = null;
            $('#payment-summary').hide();
            $('#agent-commission-panel').show();
            $('#bank-detail-text').text('Silakan pilih agen untuk menampilkan nomor rekening.');
            // Clear email verified date field
            $('#modal-email-verified-at').val('');
            // Reset date to today
            $('#modal-transaction-date').val('{{ date('Y-m-d') }}');

            @if (auth()->user()->role === 'karyawan')
                // For employees, always set their user_id
                $('#modal-user-id').val({{ auth()->id() }});
            @endif
        }

        // --- Fetch Transaction Data for Edit ---
        function fetchTransactionData(id) {
            $.get(`{{ route('transaksi.show', ':id') }}`.replace(':id', id))
                .done(function(data) {
                    console.log('Transaction data received:', data); // Debug log
                    editingServiceId = data.service_id || null;
                    $('#modal-transaction-date').val(data.transaction_date || '{{ date('Y-m-d') }}');
                    $('#modal-payment-method').val(data.payment_method || $('#modal-payment-method option:first').val());
                    $('#modal-notary-notes').val(data.notary_notes || '');
                    if (data.type === 'income') {
                        $('#modal-income-category').val(data.category || 'Penjualan Properti');
                        populatePropertyDropdown(data.service_id || '');
                        $('#modal-radio-income').prop('checked', true).trigger('change', [true]);
                    } else {
                        $('#modal-expense-category').val(data.category || 'Operasional Kantor');
                        $('#modal-radio-expense').prop('checked', true).trigger('change');
                        toggleAgentCommissionSection($('#modal-expense-category').val());
                        $('#modal-agent-id').val(data.agent_id || '');
                        updateAgentBankInfo(document.getElementById('modal-agent-id'));
                    }
                    $('#modal-amount').val(data.amount ? window.formatRupiahDigits(data.amount) : '');
                    if (data.type === 'income') {
                        renderPaymentSummary();
                    }

                    @if (auth()->user()->role === 'admin')
                    $('#modal-user-id').val(data.user_id || '');
                    @else
                        // For employees, user_id is already set to their ID
                        $('#modal-user-id').val({{ auth()->id() }});
                    @endif

                    $('#modal-description').val(data.description || '');
                })
                .fail(function(xhr, status, error) {
                    console.error('Error fetching transaction data:', xhr.responseText);
                    alert('Error loading transaction data: ' + error);
                });
        }

        // --- Delete Transaction Handler ---
        function deleteTransaction(id) {
            Swal.fire({
                title: 'Yakin ingin menghapus transaksi ini?',
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#22c55e',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/transaksi/${id}`,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(res) {
                            showNotification(res.message, 'success');
                            table.ajax.reload();
                            refreshPropertyOptions();
                        },
                        error: function(xhr) {
                            showNotification('Gagal menghapus transaksi', 'error');
                        }
                    });
                }
            });
        }

        // Helper wireframe agent commission & bank info
        function updateAgentBankInfo(select) {
            const selectedOption = select.options[select.selectedIndex];
            const account = selectedOption.getAttribute('data-account') || '';
            const name = selectedOption.text;
            if (select.value) {
                $('#bank-detail-text').html(`<strong>${account}</strong> a/n ${name}`);
            } else {
                $('#bank-detail-text').text('Silakan pilih agen untuk menampilkan nomor rekening.');
            }
        }

        function calculateAgentCommission() {
            const serviceSelect = document.getElementById('modal-service-id');
            const selected = serviceSelect.options[serviceSelect.selectedIndex];
            const price = parseFloat(selected.getAttribute('data-price')) || 0;
            if (price > 0 && $('#modal-radio-expense').is(':checked')) {
                const commission = Math.round(price * 0.05);
                $('#modal-amount').val(window.formatRupiahDigits(commission));
            }
        }

        function toggleAgentCommissionSection(val) {
            if (val === 'Komisi Perantara') {
                $('#agent-commission-panel').show();
            } else {
                $('#agent-commission-panel').hide();
            }
        }

        // --- Laravel Flash Message Toast ---
        @if (session('success'))
            showNotification('{{ session('success') }}', 'success');
        @endif
    </script>
@endpush
