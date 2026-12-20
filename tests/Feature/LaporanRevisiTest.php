<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Reproduksi revisi klien:
 * - #3 Laporan laba rugi selisih besar (beban komisi agen).
 * - #4 Download PDF laporan gagal.
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) karena phpunit.xml
 * tidak memakai database testing terpisah, sehingga data asli tidak terhapus.
 * Data uji ditempatkan di periode 2099-01 agar tidak tercampur data asli.
 */
class LaporanRevisiTest extends TestCase
{
    use DatabaseTransactions;

    private const START = '2099-01-01';
    private const END = '2099-01-31';

    private User $admin;
    private User $agen;
    private Service $rumah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->agen = User::factory()->create(['role' => 'agen']);

        $this->rumah = Service::create([
            'name' => 'Rumah Uji Revisi ' . uniqid(),
            'property_type' => 'rumah',
            'location' => 'Lokasi Uji',
            'price' => 1_000_000_000,
            'status' => 'available',
        ]);

        // Penjualan rumah Rp 1 M
        Transaction::create([
            'type' => 'income',
            'amount' => 1_000_000_000,
            'transaction_date' => '2099-01-10',
            'user_id' => $this->agen->id,
            'service_id' => $this->rumah->id,
        ]);

        // Pengeluaran operasional Rp 10 jt
        Transaction::create([
            'type' => 'expense',
            'amount' => 10_000_000,
            'transaction_date' => '2099-01-15',
            'description' => 'Operasional kantor',
        ]);

        // Pembayaran komisi agen Rp 50 jt (sudah tercakup akrual 5%, tidak boleh dihitung dua kali)
        Transaction::create([
            'type' => 'expense',
            'category' => 'Komisi Perantara',
            'amount' => 50_000_000,
            'transaction_date' => '2099-01-20',
            'description' => 'Bayar komisi agen',
            'agent_id' => $this->agen->id,
        ]);
    }

    /**
     * #3 - Beban komisi agen harus 5% dari pendapatan (sesuai UI & aturan bisnis),
     * bukan 35%. Selisih 30% inilah yang memicu laba rugi meleset ratusan juta.
     */
    public function test_profit_loss_commission_is_five_percent_of_revenue(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('laporan.profit-loss', [
            'start_date' => self::START,
            'end_date' => self::END,
        ]));

        $response->assertOk();

        $this->assertEquals(1_000_000_000, $response->json('revenue'));
        $this->assertEquals(50_000_000, $response->json('employee_costs'), 'Beban komisi agen harus 5% dari pendapatan.');
        $this->assertEquals(10_000_000, $response->json('operational_expenses'));
        $this->assertEquals(60_000_000, $response->json('total_expenses'));
        $this->assertEquals(940_000_000, $response->json('net_profit'));
    }

    /**
     * #4 - Semua endpoint download PDF harus mengembalikan file PDF (200 + application/pdf).
     */
    public function test_profit_loss_pdf_download_returns_pdf_file(): void
    {
        $this->assertPdfDownload('laporan.download.profit-loss');
    }

    public function test_cash_flow_pdf_download_returns_pdf_file(): void
    {
        $this->assertPdfDownload('laporan.download.cash-flow');
    }

    public function test_service_revenue_pdf_download_returns_pdf_file(): void
    {
        $this->assertPdfDownload('laporan.download.service-revenue');
    }

    private function assertPdfDownload(string $routeName): void
    {
        $response = $this->actingAs($this->admin)->get(route($routeName, [
            'start_date' => self::START,
            'end_date' => self::END,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }
}
