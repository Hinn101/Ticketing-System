<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'quantity',
        'amount',
        'ticket_type',
        'mpesa_receipt',
        'payment_status',
        'ticket_code',
        'qr_code_path',
        'is_used',
        'validation_count',
        'max_validations',
        'used_at',
        'is_paid',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_paid' => 'boolean',
        'is_used' => 'boolean',
        'validation_count' => 'integer',
        'max_validations' => 'integer',
        'used_at' => 'datetime',
    ];

    public function payment()
    {
        return $this->hasOne(MpesaPayment::class);
    }

    public function validationLimit(): int
    {
        $maxValidations = (int) $this->max_validations;
        if ($maxValidations > 0) {
            return $maxValidations;
        }

        return $this->ticket_type === 'corporate' ? 8 : 1;
    }

    public function validationsUsed(): int
    {
        $count = (int) $this->validation_count;
        if ($count > 0) {
            return $count;
        }

        return $this->is_used ? min($this->validationLimit(), 1) : 0;
    }

    public function remainingValidations(): int
    {
        return max($this->validationLimit() - $this->validationsUsed(), 0);
    }
}
