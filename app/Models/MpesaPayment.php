<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaPayment extends Model
{
    protected $fillable = [
        'ticket_id',
        'phone',
        'amount',
        'status',
        'checkout_request_id',
        'mpesa_receipt',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }
}
