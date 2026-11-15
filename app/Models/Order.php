<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'order_code',
        'game_id',
        'product_id',
        'game_user_id',
        'game_server_id',
        'nickname',
        'customer_contact',
        'product_name',
        'price',
        'cost_price',
        'status',
        'handled_by',
        'provider_ref',
        'note',
        'paid_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost_price' => 'integer',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // Pelanggan pemilik pesanan (kosong kalau pesan tanpa login)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class)->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    // Admin atau owner yang menangani pesanan
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Percobaan top up ke penyedia (bisa lebih dari satu kalau pernah dikirim ulang)
    public function topups(): HasMany
    {
        return $this->hasMany(TopupAttempt::class);
    }

    // Keuntungan per pesanan
    public function getProfitAttribute(): int
    {
        return $this->price - $this->cost_price;
    }
}
