<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HotelSalePayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'hotel_sale_payments';

    protected $guarded = ['id'];

    protected $casts = [
        'payment_date'  => 'date',
        'amount'        => 'float',
        'exchange_rate' => 'float',
        'amount_sar'    => 'float',
    ];

    public function hotelClient()
    {
        return $this->belongsTo(HotelClient::class, 'hotel_client_id');
    }

    public function hotelSale()
    {
        return $this->belongsTo(HotelSale::class, 'hotel_sale_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateVoucherNo(): string
    {
        $year = date('Y');
        $prefix = "HSP-{$year}-";
        $last = self::withTrashed()
            ->where('voucher_no', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($last && preg_match('/-(\d+)$/', $last->voucher_no, $matches)) {
            $nextSeq = intval($matches[1]) + 1;
        }

        return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
