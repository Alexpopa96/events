<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A card saved for renewals. Simulated for now: the only ones that exist are the test cards below. */
class PaymentCard extends Model
{
    public const TEST_CARDS = [
        'visa' => ['brand' => 'Visa', 'last4' => '4242', 'declines' => false],
        'mastercard' => ['brand' => 'Mastercard', 'last4' => '4444', 'declines' => false],
        'declined' => ['brand' => 'Visa', 'last4' => '0002', 'declines' => true],
    ];

    protected $fillable = ['provider_profile_id', 'token', 'brand', 'last4', 'exp_month', 'exp_year', 'auto_renew'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return ['auto_renew' => 'boolean', 'exp_month' => 'integer', 'exp_year' => 'integer'];
    }

    /** Whether a simulated charge on this card fails. */
    public function declines(): bool
    {
        return self::TEST_CARDS[str_replace('test_', '', $this->token)]['declines'] ?? true;
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function summary(): array
    {
        return [
            'brand' => $this->brand,
            'last4' => $this->last4,
            'expires' => sprintf('%02d/%02d', $this->exp_month, $this->exp_year % 100),
            'auto_renew' => $this->auto_renew,
        ];
    }
}
