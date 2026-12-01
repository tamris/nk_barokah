<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashFlowEntry extends Model
{
    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';

    public const EXPENSE_CATEGORIES = [
        'BBM & Transportasi',
        'Konsumsi Kru',
        'Perawatan & Cuci Kain',
        'Beli / Sewa Perlengkapan',
        'Operasional Gudang',
        'Lain-lain',
    ];

    public const INCOME_CATEGORIES = [
        'Sewa Lepas / Cash',
        'Pendapatan Lainnya',
        'Pengembalian / Refund',
        'Modal / Suntikan Kas',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'transaction_date' => 'date',
        'amount'           => 'decimal:2',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
