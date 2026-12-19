<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOut extends Model
{
    public const STATUS_WAITING = 'menunggu_ttd';
    public const STATUS_DONE = 'selesai';
    public const STATUS_CANCELLED = 'dibatalkan';

    protected $fillable = [
        'product_id', 'reason', 'qty', 'status', 'letter_number', 'letter_date',
        'regency_id', 'recipient', 'purpose', 'signer_name', 'signer_position',
        'signed_file_path', 'requested_by', 'completed_at',
        'first_name', 'first_position', 'first_address', 'first_nip',
        'second_name', 'second_position', 'second_address', 'second_nip',
        'knows_name', 'knows_position', 'knows_nip',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function regency()
    {
        return $this->belongsTo(Regency::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function transaction()
    {
        return $this->hasOne(StockTransaction::class);
    }

    public function isWaiting(): bool
    {
        return $this->status === self::STATUS_WAITING;
    }

    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'diseminasi' => 'Diseminasi',
            'mati' => 'Produk Mati',
            default => '-',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'Menunggu Surat TTD',
            self::STATUS_DONE => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'bg-[#EAB308] text-white',
            self::STATUS_DONE => 'bg-[#166534] text-white',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}