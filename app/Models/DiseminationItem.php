<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiseminationItem extends Model
{
    protected $fillable = [
        'disemination_id', 'product_id', 'product_name', 'qty', 'unit', 'kelompok_tani',
    ];

    public function disemination()
    {
        return $this->belongsTo(Disemination::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
