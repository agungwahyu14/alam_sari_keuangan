<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Revisi klien #1 & #2: pembayaran termin, sisa tagihan, dan status lunas.
 *
 * Memakai DatabaseTransactions karena phpunit.xml tidak memakai database testing terpisah.
 */
class TransaksiTerminTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $agen;
    private Service $rumah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->agen = User::factory()->create(['role' => 'agen']);

        $this->rumah = Service::create([
            'name' => 'Rumah Termin Uji ' . uniqid(),
            'property_type' => 'rumah',
            'location' => 'Lokasi Uji',
            'price' => 500_000_000,
            'requires_notary' => true,
            'notary_fee' => 10_000_000,
            'status' => 'available',
        ]);
    }

    private function payTermin(int $amount, string $category = 'Pembayaran Termin')
    {
        return $this->actingAs($this->admin)->postJson(route('transaksi.store'), [
            'type' => 'income',
            'income_category' => $category,
            'expense_category' => 'Komisi Perantara',
            'amount' => $amount,
            'transaction_date' => '2099-02-10',
            'service_id' => $this->rumah->id,
            'user_id' => $this->agen->id,
            'payment_method' => 'Escrow Notaris',
            'notary_notes' => 'Akta No. 45/2099',
        ]);
    }

    public function test_termin_payment_is_recorded_with_category_and_payment_details(): void
    {
        $this->payTermin(100_000_000)->assertOk();

        $this->assertDatabaseHas('transactions', [
            'service_id' => $this->rumah->id,
            'type' => 'income',
            'category' => 'Pembayaran Termin',
            'payment_method' => 'Escrow Notaris',
            'notary_notes' => 'Akta No. 45/2099',
            'amount' => 100_000_000,
        ]);
    }

    public function test_remaining_balance_is_reduced_by_termin_payments(): void
    {
        $this->payTermin(100_000_000, 'DP Pembelian Properti')->assertOk();
        $this->payTermin(150_000_000)->assertOk();

        $this->actingAs($this->admin)
            ->getJson(route('transaksi.payment-summary', $this->rumah))
            ->assertOk()
            ->assertJson([
                'price' => 500_000_000,
                'paid' => 250_000_000,
                'remaining' => 250_000_000,
                'status' => 'cicilan',
            ]);

        $this->assertSame('pending', $this->rumah->fresh()->status);
    }

    public function test_property_becomes_lunas_and_sold_when_remaining_is_zero(): void
    {
        $this->payTermin(200_000_000)->assertOk();
        $this->payTermin(300_000_000, 'Penjualan Properti')->assertOk();

        $this->actingAs($this->admin)
            ->getJson(route('transaksi.payment-summary', $this->rumah))
            ->assertJson(['remaining' => 0, 'status' => 'lunas']);

        $this->assertSame('sold', $this->rumah->fresh()->status);
    }

    public function test_overpayment_is_rejected(): void
    {
        $this->payTermin(400_000_000)->assertOk();

        $this->payTermin(150_000_000)
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_notary_fee_does_not_reduce_remaining_balance(): void
    {
        $this->payTermin(5_000_000, 'Biaya Notaris & Legalisasi')->assertOk();

        $this->actingAs($this->admin)
            ->getJson(route('transaksi.payment-summary', $this->rumah))
            ->assertJson([
                'paid' => 0,
                'remaining' => 500_000_000,
                'notary' => [
                    'requires_notary' => true,
                    'fee' => 10_000_000,
                    'paid' => 5_000_000,
                    'remaining' => 5_000_000,
                    'status' => 'cicilan',
                ],
            ]);

        // Paying full notary fee does not change property status to sold
        $this->payTermin(5_000_000, 'Biaya Notaris & Legalisasi')->assertOk();
        $this->assertSame('available', $this->rumah->fresh()->status);

        // Overpaying notary fee is rejected
        $this->payTermin(1_000_000, 'Biaya Notaris & Legalisasi')
            ->assertStatus(422)
            ->assertJsonValidationErrors('service_id');
    }

    public function test_notary_fee_rejected_for_property_without_notary_flag(): void
    {
        $tanpaNotaris = Service::create([
            'name' => 'Unit Tanpa Notaris ' . uniqid(),
            'property_type' => 'tanah',
            'location' => 'Lokasi Uji',
            'price' => 300_000_000,
            'requires_notary' => false,
            'notary_fee' => 0,
            'status' => 'available',
        ]);

        $this->actingAs($this->admin)->postJson(route('transaksi.store'), [
            'type' => 'income',
            'income_category' => 'Biaya Notaris & Legalisasi',
            'amount' => 5_000_000,
            'transaction_date' => '2099-02-10',
            'service_id' => $tanpaNotaris->id,
            'user_id' => $this->agen->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('service_id');
    }

    public function test_deleting_payment_restores_remaining_and_status(): void
    {
        $this->payTermin(500_000_000, 'Penjualan Properti')->assertOk();
        $this->assertSame('sold', $this->rumah->fresh()->status);

        $transaction = Transaction::where('service_id', $this->rumah->id)->firstOrFail();

        $this->actingAs($this->admin)
            ->deleteJson(route('transaksi.destroy', $transaction))
            ->assertOk();

        $this->assertSame('available', $this->rumah->fresh()->status);
    }

    public function test_transaction_list_includes_payment_summary(): void
    {
        $this->payTermin(100_000_000)->assertOk();

        $row = collect(
            $this->actingAs($this->admin)
                ->getJson(route('transaksi.data', ['month' => '2099-02']))
                ->assertOk()
                ->json('data')
        )->firstWhere('service_id', $this->rumah->id);

        $this->assertNotNull($row);
        $this->assertSame(400_000_000, $row['payment_summary']['remaining']);
        $this->assertSame('cicilan', $row['payment_summary']['status']);
    }

    public function test_properties_endpoint_returns_live_payment_status_for_filtering(): void
    {
        $this->payTermin(100_000_000)->assertOk();

        $item = collect(
            $this->actingAs($this->admin)
                ->getJson(route('transaksi.properties'))
                ->assertOk()
                ->json('data')
        )->firstWhere('id', $this->rumah->id);

        $this->assertNotNull($item);
        $this->assertSame('cicilan', $item['payment_status']);
        $this->assertSame(100_000_000, $item['paid']);
        $this->assertSame(400_000_000, $item['remaining']);
    }
}
