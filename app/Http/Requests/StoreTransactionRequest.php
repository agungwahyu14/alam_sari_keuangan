<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Map the form's income/expense category field into a single category
     * and normalize Indonesian Rupiah formatted amount (e.g. "150.000.000" -> "150000000").
     */
    protected function prepareForValidation(): void
    {
        $category = $this->input('type') === 'expense'
            ? $this->input('expense_category')
            : $this->input('income_category');

        $amount = $this->input('amount');
        if (is_string($amount)) {
            $cleaned = preg_replace('/^Rp\.?\s*/i', '', trim($amount));
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
                $amount = str_replace('.', '', $cleaned);
            } else {
                $amount = $cleaned;
            }
        }

        $this->merge([
            'category' => $category ?: null,
            'amount' => $amount,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'type' => 'required|in:income,expense',
            'amount' => 'required|numeric|min:1',
            'transaction_date' => 'required|date',
            'service_id' => 'required_if:type,income|nullable|exists:services,id',
            'description' => 'required_if:type,expense|nullable|string',
            'category' => [
                'nullable',
                'string',
                Rule::in($this->input('type') === 'expense' ? Transaction::EXPENSE_CATEGORIES : Transaction::INCOME_CATEGORIES),
            ],
            'payment_method' => 'nullable|string|max:100',
            'notary_notes' => 'nullable|string|max:255',
            'agent_id' => 'nullable|exists:users,id',
        ];

        // For admin users, user_id is required for income transactions
        // For employees, user_id will be automatically set to their own ID
        if (auth()->user() && auth()->user()->role === 'admin') {
            $rules['user_id'] = 'required_if:type,income|nullable|exists:users,id';
        } else {
            // For employees, user_id is optional in validation since it's auto-set
            $rules['user_id'] = 'nullable|exists:users,id';
        }

        return $rules;
    }

    /**
     * Prevent property payments from exceeding the outstanding balance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('type') !== 'income' || !$this->filled('service_id')) {
                return;
            }

            $category = $this->input('category');
            $service = Service::find($this->input('service_id'));
            if (!$service) {
                return;
            }

            $current = $this->route('transaksi');
            $excludeId = $current instanceof Transaction ? $current->id : null;

            // Validate notary & legality fee payments separately from property price
            if ($category === Transaction::CATEGORY_NOTARY_FEE) {
                if (!$service->requires_notary || $service->notary_fee <= 0) {
                    $validator->errors()->add('service_id', 'Properti ini tidak memerlukan biaya notaris / legalisasi.');
                    return;
                }

                $notarySummary = $service->notarySummary($excludeId);

                if ($notarySummary['remaining'] <= 0) {
                    $validator->errors()->add('service_id', 'Biaya notaris / legalisasi untuk properti ini sudah lunas.');
                    return;
                }

                if ((int) $this->input('amount') > $notarySummary['remaining']) {
                    $validator->errors()->add(
                        'amount',
                        'Nominal melebihi sisa biaya notaris (Rp ' . number_format($notarySummary['remaining'], 0, ',', '.') . ').'
                    );
                }
                return;
            }

            if ($category !== null && !in_array($category, Transaction::PROPERTY_PAYMENT_CATEGORIES, true)) {
                return;
            }

            $summary = $service->paymentSummary($excludeId);

            if ($summary['remaining'] <= 0) {
                $validator->errors()->add('service_id', 'Properti ini sudah lunas, tidak ada sisa tagihan.');
                return;
            }

            if ((int) $this->input('amount') > $summary['remaining']) {
                $validator->errors()->add(
                    'amount',
                    'Nominal melebihi sisa tagihan (Rp ' . number_format($summary['remaining'], 0, ',', '.') . ').'
                );
            }
        });
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Jenis transaksi harus dipilih.',
            'type.in' => 'Jenis transaksi tidak valid.',
            'amount.required' => 'Jumlah transaksi harus diisi.',
            'amount.numeric' => 'Jumlah transaksi harus berupa angka.',
            'amount.min' => 'Jumlah transaksi minimal Rp 1.',
            'transaction_date.required' => 'Tanggal transaksi harus diisi.',
            'transaction_date.date' => 'Format tanggal tidak valid.',
            'user_id.required_if' => 'Agen harus dipilih untuk transaksi pemasukan.',
            'user_id.exists' => 'Agen yang dipilih tidak valid.',
            'service_id.required_if' => 'Layanan harus dipilih untuk transaksi pemasukan.',
            'service_id.exists' => 'Layanan yang dipilih tidak valid.',
            'description.required_if' => 'Keterangan harus diisi untuk transaksi pengeluaran.',
            'description.string' => 'Keterangan harus berupa teks.',
            'category.in' => 'Kategori transaksi tidak valid.',
            'agent_id.exists' => 'Agen yang dipilih tidak valid.',
        ];
    }
}
