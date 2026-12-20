<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StockOutPhoto extends Model
{
    protected $fillable = ['stock_out_id', 'file_path', 'original_name'];

    public function stockOut()
    {
        return $this->belongsTo(StockOut::class);
    }

    public function existsOnDisk(): bool
    {
        return $this->file_path && Storage::disk('local')->exists($this->file_path);
    }
}
