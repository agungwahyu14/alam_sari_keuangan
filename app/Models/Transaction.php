<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaction model for Alam Sari Properti
 * Handles property transactions with 5% agent commission
 *
 * @property int $id
 * @property string $type
 * @property string|null $category
 * @property string|null $payment_method
 * @property string|null $notary_notes
 * @property int $amount
 * @property string|null $description
 * @property string $transaction_date
 * @property int|null $user_id
 * @property int|null $service_id
 * @property int|null $agent_id
 * @property string|null $agent_name
 * @property float $agent_commission
 * @property float $commission_rate
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Transaction extends Model
{
	/**
	 * Agent commission rate (5%).
	 */
	public const COMMISSION_RATE = 0.05;

	/**
	 * Expense category for paid agent commission.
	 */
	public const CATEGORY_AGENT_COMMISSION = 'Komisi Perantara';

	/**
	 * Income category for notary & legality fees (tracked separately from property price).
	 */
	public const CATEGORY_NOTARY_FEE = 'Biaya Notaris & Legalisasi';

	/**
	 * Income categories that reduce the property's outstanding balance.
	 * Legacy income rows without a category are treated as property payments.
	 */
	public const PROPERTY_PAYMENT_CATEGORIES = [
		'Penjualan Properti',
		'Pembayaran Termin',
		'DP Pembelian Properti',
	];

	public const INCOME_CATEGORIES = [
		'Penjualan Properti',
		'Pembayaran Termin',
		'Biaya Notaris & Legalisasi',
		'DP Pembelian Properti',
	];

	public const EXPENSE_CATEGORIES = [
		'Komisi Perantara',
		'Operasional Kantor',
		'Biaya Legalitas Notaris',
		'Perizinan & Pajak',
	];

	/**
	 * The attributes that are mass assignable.
	 *
	 * @var array<int, string>
	 */
	protected $fillable = [
		'type',
		'category',
		'payment_method',
		'notary_notes',
		'amount',
		'description',
		'transaction_date',
		'user_id',
		'service_id',
		'agent_id',
		'agent_name',
		'agent_commission',
		'commission_rate',
	];

	/**
	 * The attributes that should be cast.
	 *
	 * @var array<string, string>
	 */
	protected $casts = [
		'amount' => 'integer',
		'transaction_date' => 'date',
		'agent_commission' => 'decimal:2',
		'commission_rate' => 'decimal:2',
	];

	/**
	 * Get the user who made the transaction.
	 */
	public function user(): BelongsTo
	{
		return $this->belongsTo(User::class);
	}

	/**
	 * Get the service related to the transaction.
	 */
	public function service(): BelongsTo
	{
		return $this->belongsTo(Service::class);
	}

	/**
	 * Get the agent who handled the transaction.
	 */
	public function agent(): BelongsTo
	{
		return $this->belongsTo(User::class, 'agent_id');
	}

	/**
	 * Scope: income rows that count as property payments (DP, termin, pelunasan).
	 */
	public function scopePropertyPayments($query)
	{
		return $query->where('type', 'income')
			->where(function ($q) {
				$q->whereNull('category')
					->orWhereIn('category', self::PROPERTY_PAYMENT_CATEGORIES);
			});
	}

	/**
	 * Scope: income rows for notary & legality fees.
	 */
	public function scopeNotaryPayments($query)
	{
		return $query->where('type', 'income')
			->where('category', self::CATEGORY_NOTARY_FEE);
	}

	/**
	 * Scope: expense rows excluding paid agent commission
	 * (commission is already accrued at 5% in profit & loss).
	 */
	public function scopeOperationalExpenses($query)
	{
		return $query->where('type', 'expense')
			->where(function ($q) {
				$q->whereNull('category')
					->orWhere('category', '!=', self::CATEGORY_AGENT_COMMISSION);
			});
	}
}
