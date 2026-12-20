<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Service model for Alam Sari Properti
 * Now used for property assets management
 *
 * @property int $id
 * @property string $name
 * @property string $property_type
 * @property string|null $location
 * @property int $price
 * @property bool $requires_notary
 * @property int $notary_fee
 * @property string $status
 * @property string|null $description
 *
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Service extends Model
{
	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array<int, string>
	 */
	protected $fillable = [
        'name',
        'property_type',
        'location',
        'price',
        'requires_notary',
        'notary_fee',
        'status',
        'description',
	];

	/**
	 * The attributes that should be cast.
	 *
	 * @var array<string, string>
	 */
	protected $casts = [
	    'price' => 'integer',
	    'requires_notary' => 'boolean',
	    'notary_fee' => 'integer',
	];

	/**
	 * Get the transactions related to this property.
	 */
	public function transactions()
	{
		return $this->hasMany(Transaction::class);
	}

	/**
	 * Payment summary (harga, total bayar, sisa, status) for this property.
	 */
	public function paymentSummary(?int $excludeTransactionId = null): array
	{
		$paid = (int) $this->transactions()
			->propertyPayments()
			->when($excludeTransactionId, fn ($q) => $q->where('id', '!=', $excludeTransactionId))
			->sum('amount');

		$price = (int) $this->price;
		$remaining = max($price - $paid, 0);

		if ($price > 0 && $remaining === 0) {
			$status = 'lunas';
		} elseif ($paid > 0) {
			$status = 'cicilan';
		} else {
			$status = 'belum_bayar';
		}

		return [
			'price' => $price,
			'paid' => $paid,
			'remaining' => $remaining,
			'status' => $status,
			'notary' => $this->notarySummary($excludeTransactionId),
		];
	}

	/**
	 * Notary & legality fee payment summary for this property (separate from property price).
	 */
	public function notarySummary(?int $excludeTransactionId = null): array
	{
		$fee = $this->requires_notary ? (int) $this->notary_fee : 0;
		$paid = (int) $this->transactions()
			->notaryPayments()
			->when($excludeTransactionId, fn ($q) => $q->where('id', '!=', $excludeTransactionId))
			->sum('amount');

		$remaining = max($fee - $paid, 0);

		if ($fee > 0 && $remaining === 0) {
			$status = 'lunas';
		} elseif ($paid > 0) {
			$status = 'cicilan';
		} else {
			$status = 'belum_bayar';
		}

		return [
			'requires_notary' => (bool) $this->requires_notary,
			'fee' => $fee,
			'paid' => $paid,
			'remaining' => $remaining,
			'status' => $status,
		];
	}

	/**
	 * Sync property status with its payment progress.
	 */
	public function syncPaymentStatus(): void
	{
		$summary = $this->paymentSummary();

		$status = match ($summary['status']) {
			'lunas' => 'sold',
			'cicilan' => 'pending',
			default => in_array($this->status, ['sold', 'pending'], true) ? 'available' : $this->status,
		};

		if ($status !== $this->status) {
			$this->update(['status' => $status]);
		}
	}
}
