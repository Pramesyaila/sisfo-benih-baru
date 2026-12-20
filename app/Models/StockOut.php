<?php

namespace App\Models;

use App\Services\IndonesianNumberToWords;
use Illuminate\Database\Eloquent\Model;

class StockOut extends Model
{
    public const STATUS_WAITING = 'menunggu_ttd';
    public const STATUS_AWAITING_APPROVAL = 'menunggu_persetujuan';
    public const STATUS_DONE = 'selesai';
    public const STATUS_CANCELLED = 'dibatalkan';

    /**
     * Nama hari berbahasa Indonesia, diindeks dengan Carbon::dayOfWeek (0 = Minggu).
     */
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];

    /**
     * Nama bulan berbahasa Indonesia, diindeks dengan nomor bulan (1 = Januari).
     */
    public const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    protected $fillable = [
        'product_id', 'reason', 'qty', 'status', 'letter_number', 'letter_date',
        'regency_id', 'recipient', 'purpose', 'signer_name', 'signer_position',
        'death_location', 'death_cause', 'death_symptoms', 'death_action',
        'signed_file_path', 'signed_uploaded_at', 'approved_by', 'approved_at',
        'requested_by', 'completed_at',
        'first_name', 'first_position', 'first_address', 'first_nip',
        'second_name', 'second_position', 'second_address', 'second_nip',
        'knows_name', 'knows_position', 'knows_nip',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'signed_uploaded_at' => 'datetime',
        'approved_at' => 'datetime',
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

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transaction()
    {
        return $this->hasOne(StockTransaction::class);
    }

    public function photos()
    {
        return $this->hasMany(StockOutPhoto::class);
    }

    public function isDeath(): bool
    {
        return $this->reason === 'mati';
    }

    public function isWaiting(): bool
    {
        return $this->status === self::STATUS_WAITING;
    }

    public function isAwaitingApproval(): bool
    {
        return $this->status === self::STATUS_AWAITING_APPROVAL;
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canBeCancelled(): bool
    {
        return $this->isWaiting() || $this->isAwaitingApproval();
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
            self::STATUS_AWAITING_APPROVAL => 'Menunggu Persetujuan',
            self::STATUS_DONE => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'bg-[#EAB308] text-white',
            self::STATUS_AWAITING_APPROVAL => 'bg-[#FEF9C3] text-[#166534]',
            self::STATUS_DONE => 'bg-[#166534] text-white',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function dayName(): string
    {
        return self::HARI[$this->letter_date->dayOfWeek];
    }

    public function monthName(): string
    {
        return self::BULAN[$this->letter_date->month];
    }

    public function dayInWords(): string
    {
        return $this->numberInWords($this->letter_date->day);
    }

    public function yearInWords(): string
    {
        return $this->numberInWords($this->letter_date->year);
    }

    private function numberInWords(int $number): string
    {
        return str_replace('duapuluh', 'dua puluh', strtolower(IndonesianNumberToWords::convert($number)));
    }
}