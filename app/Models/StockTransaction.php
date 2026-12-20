<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StockTransaction extends Model
{
    protected $fillable = [
        'product_id', 'type', 'qty', 'stock_before', 'stock_after', 'note', 'order_id', 'user_id', 'reason', 'attachment_path', 'stock_out_id', 'disemination_id',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
    public function stockOut()
{
    return $this->belongsTo(StockOut::class);
}

    public function disemination()
    {
        return $this->belongsTo(Disemination::class);
    }

/**
 * URL bukti: lampiran stok (masuk / surat TTD) atau faktur penyelesaian pesanan.
 */
public function attachmentUrl(): ?string
{
    if ($this->attachment_path) {
        return route('admin.stock.attachment', $this);
    }

    $path = $this->order?->completionReceipt?->file_path;

return $path ? asset('storage/' . $path) : null;
}
}
