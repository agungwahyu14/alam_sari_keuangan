<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds - Transaksi Properti (DP, Termin, Pelunasan, Notaris,
     * Komisi Agen 5%, dan Operasional) untuk 3 bulan terakhir.
     */
    public function run(): void
    {
        $agents = User::isAgen()->get()->keyBy('email');
        $properties = Service::all()->keyBy('name');

        if ($agents->isEmpty() || $properties->isEmpty()) {
            $this->command->error('Jalankan UserSeeder dan ServiceSeeder terlebih dahulu.');
            return;
        }

        $now = Carbon::now();
        $monthNow = $now->copy()->startOfMonth();
        $monthPrev1 = $now->copy()->subMonth()->startOfMonth();
        $monthPrev2 = $now->copy()->subMonths(2)->startOfMonth();

        $budi = $agents->get('budi@alamsari.com') ?? $agents->first();
        $siti = $agents->get('siti@alamsari.com') ?? $agents->first();
        $ahmad = $agents->get('ahmad@alamsari.com') ?? $agents->first();
        $dewi = $agents->get('dewi@alamsari.com') ?? $agents->first();
        $rizky = $agents->get('rizky@alamsari.com') ?? $agents->first();
        $diana = $agents->get('diana@alamsari.com') ?? $agents->first();

        $records = [];

        // 1. LUNAS (sold) - Pembayaran bertahap (DP -> Termin -> Pelunasan)
        // Rumah Minimalis Modern Cluster Elite (Rp 850.000.000)
        if ($rumahElite = $properties->get('Rumah Minimalis Modern Cluster Elite')) {
            $records[] = $this->income($rumahElite, $budi, 'DP Pembelian Properti', 200_000_000, $monthPrev2->copy()->addDays(4), 'Transfer Bank BCA', 'PPJB Notaris Hendra No. 11/2026', 'DP pembelian unit Cluster Elite');
            $records[] = $this->income($rumahElite, $budi, 'Pembayaran Termin', 350_000_000, $monthPrev1->copy()->addDays(9), 'Escrow Notaris', 'Termin 1 Akta No. 24/2026', 'Pembayaran termin 1');
            $records[] = $this->income($rumahElite, $budi, 'Penjualan Properti', 300_000_000, $monthNow->copy()->addDays(3), 'Escrow Notaris', 'AJB Notaris Hendra No. 45/2026', 'Pelunasan akhir - Lunas');
            $records[] = $this->income($rumahElite, $budi, 'Biaya Notaris & Legalisasi', 12_500_000, $monthNow->copy()->addDays(3), 'Transfer Bank BCA', 'Kwitansi AJB & Balik Nama #45', 'Biaya legalisasi & balik nama SHM');
            $records[] = $this->commissionExpense($budi, 42_500_000, $monthNow->copy()->addDays(5), 'Komisi 5% penjualan Rumah Minimalis Modern Cluster Elite');
        }

        // 2. LUNAS (sold) - Pembayaran Cash / Pelunasan Langsung
        // Apartemen Studio Furnished (Rp 375.000.000)
        if ($apartemen = $properties->get('Apartemen Studio Furnished')) {
            $records[] = $this->income($apartemen, $siti, 'Penjualan Properti', 375_000_000, $monthPrev1->copy()->addDays(14), 'Transfer Bank Mandiri', 'AJB Notaris Ratna No. 18/2026', 'Pembelian tunai keras - Lunas');
            $records[] = $this->commissionExpense($siti, 18_750_000, $monthPrev1->copy()->addDays(16), 'Komisi 5% penjualan Apartemen Studio Furnished');
        }

        // 3. LUNAS (sold) - Pembayaran 2 tahap (DP + Pelunasan)
        // Rumah Subsidi Type 36 (Rp 185.000.000)
        if ($rumahSubsidi = $properties->get('Rumah Subsidi Type 36')) {
            $records[] = $this->income($rumahSubsidi, $dewi, 'DP Pembelian Properti', 35_000_000, $monthPrev1->copy()->addDays(6), 'Tunai', 'Booking & DP No. 07/2026', 'Uang muka rumah subsidi');
            $records[] = $this->income($rumahSubsidi, $dewi, 'Penjualan Properti', 150_000_000, $monthNow->copy()->addDays(2), 'Transfer Bank BCA', 'Akad KPR Bank BTN #07', 'Pencairan KPR pelunasan - Lunas');
            $records[] = $this->commissionExpense($dewi, 9_250_000, $monthNow->copy()->addDays(4), 'Komisi 5% penjualan Rumah Subsidi Type 36');
        }

        // 4. LUNAS (sold) - Gudang Industri Besar (Rp 1.800.000.000)
        if ($gudang = $properties->get('Gudang Industri Besar')) {
            $records[] = $this->income($gudang, $ahmad, 'DP Pembelian Properti', 600_000_000, $monthPrev2->copy()->addDays(8), 'Transfer Bank Mandiri', 'PPJB Notaris Hendra No. 09/2026', 'DP 1/3 Gudang Industri');
            $records[] = $this->income($gudang, $ahmad, 'Pembayaran Termin', 600_000_000, $monthPrev2->copy()->addDays(22), 'Escrow Notaris', 'Termin 1 No. 15/2026', 'Termin 1 Gudang Industri');
            $records[] = $this->income($gudang, $ahmad, 'Penjualan Properti', 600_000_000, $monthPrev1->copy()->addDays(18), 'Escrow Notaris', 'AJB Notaris Hendra No. 31/2026', 'Pelunasan Gudang Industri - Lunas');
            $records[] = $this->commissionExpense($ahmad, 90_000_000, $monthPrev1->copy()->addDays(20), 'Komisi 5% penjualan Gudang Industri Besar');
        }

        // 5. CICILAN / TERMIN BERJALAN (pending) - Sisa Rp 1.500.000.000
        // Ruko 3 Lantai Strategis (Rp 2.500.000.000)
        if ($ruko = $properties->get('Ruko 3 Lantai Strategis')) {
            $records[] = $this->income($ruko, $rizky, 'DP Pembelian Properti', 500_000_000, $monthPrev1->copy()->addDays(11), 'Transfer Bank BCA', 'PPJB Notaris Ratna No. 27/2026', 'DP 20% Ruko 3 Lantai');
            $records[] = $this->income($ruko, $rizky, 'Pembayaran Termin', 500_000_000, $monthNow->copy()->addDays(6), 'Escrow Notaris', 'Termin 1 Notaris Ratna No. 52/2026', 'Pembayaran termin 1 (sisa Rp 1,5 M)');
        }

        // 6. CICILAN / TERMIN BERJALAN (pending) - Sisa Rp 750.000.000
        // Rumah Townhouse Alam Sari Blok A3 (Rp 1.200.000.000)
        if ($townhouse = $properties->get('Rumah Townhouse Alam Sari Blok A3')) {
            $records[] = $this->income($townhouse, $diana, 'DP Pembelian Properti', 250_000_000, $monthPrev1->copy()->addDays(20), 'Transfer Bank Mandiri', 'PPJB Notaris Hendra No. 38/2026', 'DP Townhouse Blok A3');
            $records[] = $this->income($townhouse, $diana, 'Pembayaran Termin', 200_000_000, $monthNow->copy()->addDays(8), 'Transfer Bank BCA', 'Termin 1 Kwitansi #58', 'Termin 1 Townhouse Blok A3 (sisa Rp 750 jt)');
            $records[] = $this->income($townhouse, $diana, 'Biaya Notaris & Legalisasi', 8_000_000, $monthNow->copy()->addDays(8), 'Transfer Bank BCA', 'Biaya PPJB #58', 'Biaya pengurusan PPJB notaris');
        }

        // 7. CICILAN / TERMIN BERJALAN (pending) - Sisa Rp 300.000.000
        // Tanah Kavling Siap Bangun (Rp 450.000.000)
        if ($tanah = $properties->get('Tanah Kavling Siap Bangun')) {
            $records[] = $this->income($tanah, $budi, 'DP Pembelian Properti', 150_000_000, $monthNow->copy()->addDays(1), 'Transfer Bank BCA', 'PPJB Kavling Cianjur #49', 'DP pembelian tanah kavling (sisa Rp 300 jt)');
        }

        // Properti lain (Villa, Tanah Pertanian, Ruko Boulevard) dibiarkan tanpa pembayaran -> status 'available'

        // 8. PENGELUARAN OPERASIONAL PROPERTI (3 bulan terakhir)
        $monthlyOperational = [
            [$monthPrev2, [
                ['Operasional Kantor', 6_500_000, 5, 'Sewa kantor pemasaran & utilitas bulanan'],
                ['Biaya Legalitas Notaris', 4_200_000, 12, 'Biaya pengecekan sertifikat BPN & legalitas'],
                ['Perizinan & Pajak', 5_800_000, 19, 'Pajak PPh final & retribusi reklame properti'],
                ['Operasional Kantor', 3_500_000, 24, 'Iklan digital properti & brosur pemasaran'],
            ]],
            [$monthPrev1, [
                ['Operasional Kantor', 6_800_000, 4, 'Sewa kantor pemasaran, listrik, dan internet'],
                ['Biaya Legalitas Notaris', 5_500_000, 15, 'Pengurusan berkas AJB & PPJB notaris'],
                ['Perizinan & Pajak', 7_200_000, 21, 'Pembayaran PBB unit stok & administrasi perizinan'],
                ['Operasional Kantor', 4_100_000, 26, 'Biaya promosi portal properti & survei lokasi'],
            ]],
            [$monthNow, [
                ['Operasional Kantor', 6_500_000, 2, 'Sewa kantor pemasaran & utilitas bulanan'],
                ['Biaya Legalitas Notaris', 3_800_000, 5, 'Legalisasi dokumen akta & pengecekan BPN'],
                ['Perizinan & Pajak', 4_900_000, 7, 'Biaya perizinan & pajak administrasi properti'],
                ['Operasional Kantor', 3_200_000, 9, 'Pemasaran digital & operasional kunjungan survei'],
            ]],
        ];

        foreach ($monthlyOperational as [$monthBase, $items]) {
            foreach ($items as [$category, $amount, $day, $description]) {
                $date = $monthBase->copy()->addDays(min($day, $monthBase->daysInMonth) - 1);
                if ($date->isFuture()) {
                    $date = $now->copy();
                }

                $records[] = [
                    'type' => 'expense',
                    'category' => $category,
                    'payment_method' => null,
                    'notary_notes' => null,
                    'amount' => $amount,
                    'description' => $description,
                    'transaction_date' => $date->toDateString(),
                    'user_id' => null,
                    'service_id' => null,
                    'agent_id' => null,
                    'agent_name' => null,
                    'agent_commission' => 0,
                    'commission_rate' => 5.00,
                ];
            }
        }

        $createdCount = 0;
        foreach ($records as $record) {
            $transaction = Transaction::firstOrCreate(
                [
                    'type' => $record['type'],
                    'category' => $record['category'],
                    'service_id' => $record['service_id'],
                    'transaction_date' => $record['transaction_date'],
                    'amount' => $record['amount'],
                    'description' => $record['description'],
                ],
                $record
            );

            if ($transaction->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        // Sinkronkan status semua properti (available / pending / sold) berdasarkan total bayar
        foreach ($properties as $property) {
            $property->syncPaymentStatus();
        }

        $this->command->info("Transactions seeded: {$createdCount} transaksi baru (total skenario: " . count($records) . ').');
    }

    private function income(
        Service $service,
        User $agent,
        string $category,
        int $amount,
        Carbon $date,
        string $paymentMethod,
        string $notaryNotes,
        string $description
    ): array {
        if ($date->isFuture()) {
            $date = Carbon::now();
        }

        $isPropertyPayment = in_array($category, Transaction::PROPERTY_PAYMENT_CATEGORIES, true);

        return [
            'type' => 'income',
            'category' => $category,
            'payment_method' => $paymentMethod,
            'notary_notes' => $notaryNotes,
            'amount' => $amount,
            'description' => $description,
            'transaction_date' => $date->toDateString(),
            'user_id' => $agent->id,
            'service_id' => $service->id,
            'agent_id' => null,
            'agent_name' => $agent->name,
            'agent_commission' => $isPropertyPayment ? round($amount * Transaction::COMMISSION_RATE, 2) : 0,
            'commission_rate' => 5.00,
        ];
    }

    private function commissionExpense(User $agent, int $amount, Carbon $date, string $description): array
    {
        if ($date->isFuture()) {
            $date = Carbon::now();
        }

        return [
            'type' => 'expense',
            'category' => Transaction::CATEGORY_AGENT_COMMISSION,
            'payment_method' => null,
            'notary_notes' => null,
            'amount' => $amount,
            'description' => $description,
            'transaction_date' => $date->toDateString(),
            'user_id' => null,
            'service_id' => null,
            'agent_id' => $agent->id,
            'agent_name' => $agent->name,
            'agent_commission' => $amount,
            'commission_rate' => 5.00,
        ];
    }
}
