<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'school_id',
    'user_id',
    'username',
    'internal_email',
    'status',
    'must_change_password',
    'activated_at',
    'deactivated_at',
    'last_login_at',
    'created_by',
])]
class InternalStaffAccount extends Model
{
    protected $attributes = [
        'status' => 'active',
        'must_change_password' => true,
    ];

    protected function casts(): array
    {
        return [
            'school_id' => 'integer',
            'user_id' => 'integer',
            'created_by' => 'integer',
            'must_change_password' => 'boolean',
            'activated_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(SchoolSetting::class, 'school_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
