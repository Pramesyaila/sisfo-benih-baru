<?php

namespace App\Models;

use App\Services\IndonesianNumberToWords;
use Illuminate\Database\Eloquent\Model;

class Disemination extends Model
{
    public const STATUS_WAITING_SIGNED = 'menunggu_ttd';
    public const STATUS_AWAITING_APPROVAL = 'menunggu_persetujuan';
    public const STATUS_DONE = 'selesai';
    public const STATUS_CANCELLED = 'dibatalkan';

    public const DEFAULT_HAL = 'Persetujuan Permohonan Benih Padi';

    /**
     * Nama hari berbahasa Indonesia, diindeks dengan Carbon::dayOfWeek (0 = Minggu).
     */
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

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

    public const DEFAULT_CONTACT = 'Sdri. Riri Rizki Chairiyah (HP/WA: 0811-1179-351)';

    public const SIGNED = ['persetujuan' => 'signed_persetujuan_path', 'bast' => 'signed_file_path', 'formulir' => 'signed_formulir_path'];

    public const FORMS = [
        'bast' => [
            'first_name' => 'Nama Pihak Pertama', 'first_position' => 'Jabatan Pihak Pertama',
            'first_address' => 'Alamat Pihak Pertama', 'first_nip' => 'NIP Pihak Pertama',
            'second_name' => 'Nama Pihak Kedua', 'second_position' => 'Jabatan Pihak Kedua',
            'second_address' => 'Alamat Pihak Kedua', 'second_nip' => 'NIP Pihak Kedua',
            'knows_name' => 'Nama yang mengetahui', 'knows_position' => 'Jabatan yang mengetahui', 'knows_nip' => 'NIP yang mengetahui',
        ],
        'formulir' => [
            'requester_name' => 'Nama Pemohon', 'division' => 'Divisi',
            'pj_name' => 'Penanggung Jawab Kegiatan', 'pj_nip' => 'NIP Penanggung Jawab',
            'manager_name' => 'Manajer Gudang dan Pemasaran', 'manager_nip' => 'NIP Manajer',
            'warehouse_officer_name' => 'Petugas Gudang Benih', 'warehouse_officer_nip' => 'NIP Petugas',
        ],
    ];

    protected $fillable = [
        'letter_number', 'sifat', 'hal', 'event_date', 'province_id', 'regency_id', 'status',
        'signed_file_path', 'signed_uploaded_at', 'approved_by', 'approved_at',
        'first_name', 'first_position', 'first_address', 'first_nip',
        'second_name', 'second_position', 'second_address', 'second_nip',
        'knows_name', 'knows_position', 'knows_nip',
        'request_number', 'requester_name', 'division',
        'pj_name', 'pj_nip', 'manager_name', 'manager_nip',
        'warehouse_officer_name', 'warehouse_officer_nip',
        'created_by', 'request_file_path', 'kepada', 'contact_person',
        'signed_persetujuan_path', 'signed_formulir_path',
    ];

    protected $casts = [
        'event_date' => 'date',
        'signed_uploaded_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(DiseminationItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function regency()
    {
        return $this->belongsTo(Regency::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isWaitingSigned(): bool
    {
        return $this->status === self::STATUS_WAITING_SIGNED;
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
        return $this->isWaitingSigned() || $this->isAwaitingApproval();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING_SIGNED => 'Menunggu Surat TTD',
            self::STATUS_AWAITING_APPROVAL => 'Menunggu Persetujuan',
            self::STATUS_DONE => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => (string) $this->status,
        };
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING_SIGNED => 'bg-[#EAB308] text-white',
            self::STATUS_AWAITING_APPROVAL => 'bg-[#FEF9C3] text-[#166534]',
            self::STATUS_DONE => 'bg-[#166534] text-white',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function dayName(): string
    {
        return self::HARI[$this->event_date->dayOfWeek];
    }

    public function monthName(): string
    {
        return self::BULAN[$this->event_date->month];
    }

    public function dayInWords(): string
    {
        return $this->numberInWords($this->event_date->day);
    }

    public function yearInWords(): string
    {
        return $this->numberInWords($this->event_date->year);
    }

    /**
     * Tanggal ringkas berbahasa Indonesia, mis. "19 Juni 2026".
     */
    public function pickupDateLabel(): string
    {
        return $this->event_date->day . ' ' . $this->monthName() . ' ' . $this->event_date->year;
    }

    public function resolvedPjName(): ?string
    {
        return $this->pj_name ?: $this->first_name;
    }

    public function resolvedHal(): string
    {
        return $this->hal ?: self::DEFAULT_HAL;
    }

    public function resolvedPjNip(): ?string
    {
        return $this->pj_nip ?: $this->first_nip;
    }

    public function resolvedRequesterName(): ?string
    {
        return $this->requester_name ?: $this->second_name;
    }

    public function resolvedOfficerName(): ?string
    {
        return $this->warehouse_officer_name ?: $this->creator?->name;
    }
    public function isFullySigned(): bool
{
    $usesFormulir = collect(array_keys(self::FORMS['formulir']))
        ->contains(fn ($field) => filled($this->$field));

    return $this->signed_persetujuan_path
        && $this->signed_file_path
        && (! $usesFormulir || $this->signed_formulir_path);
}

    private function numberInWords(int $number): string
    {
        return str_replace('duapuluh', 'dua puluh', strtolower(IndonesianNumberToWords::convert($number)));
    }
}