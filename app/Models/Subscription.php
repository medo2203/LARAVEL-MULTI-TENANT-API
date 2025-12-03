<?php

namespace App\Models;

use App\Enums\SubscriptionPeriod;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Subscription extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'plan_id',
        'start_date',
        'next_billing_date',
        'renewed_at',
        'canceled_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'next_billing_date' => 'datetime',
            'renewed_at' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    /**
     * Get the tenant that uses this subscription.
     */
    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    /**
     * Get the plan for this subscription.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Check if subscription is active
     */
    public function isActive(): bool
    {
        return $this->canceled_at === null &&
            ($this->next_billing_date === null || $this->next_billing_date->isFuture());
    }

    /**
     * Check if subscription is canceled
     */
    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    /**
     * Check if subscription is expired
     */
    public function isExpired(): bool
    {
        return $this->next_billing_date !== null &&
            $this->next_billing_date->isPast() &&
            !$this->isCanceled();
    }

    /**
     * Scope a query to only include active subscriptions.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('canceled_at')
            ->where(function ($q) {
                $q->whereNull('next_billing_date')
                    ->orWhere('next_billing_date', '>', now());
            });
    }

    /**
     * Scope a query to only include expired subscriptions.
     */
    public function scopeExpired($query)
    {
        return $query->whereNull('canceled_at')
            ->where('next_billing_date', '<=', now());
    }

    /**
     * Scope a query to only include canceled subscriptions.
     */
    public function scopeCanceled($query)
    {
        return $query->whereNotNull('canceled_at');
    }

    /**
     * Cancel the subscription
     */
    public function cancel(): bool
    {
        $this->canceled_at = now();
        return $this->save();
    }

    /**
     * Renew the subscription
     */
    public function renew(): bool
    {
        $this->renewed_at = now();

        if ($this->plan->period === SubscriptionPeriod::MONTHLY) {
            $this->next_billing_date = now()->addMonth();
        } elseif ($this->plan->period === SubscriptionPeriod::YEARLY) {
            $this->next_billing_date = now()->addYear();
        }

        return $this->save();
    }
}