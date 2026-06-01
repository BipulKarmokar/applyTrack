<?php

namespace App\Models;

use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory;

    public const STATUSES = [
        'saved',
        'applied',
        'screening',
        'interviewing',
        'offer',
        'rejected',
        'withdrawn',
    ];

    public const ACTIVE_STATUSES = [
        'saved',
        'applied',
        'screening',
        'interviewing',
        'offer',
    ];

    protected $fillable = [
        'user_id',
        'company_id',
        'title',
        'status',
        'sort_order',
        'source',
        'employment_type',
        'location',
        'salary_range',
        'posting_url',
        'priority',
        'applied_at',
        'deadline_at',
        'response_received_at',
        'archived_at',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'date',
            'deadline_at' => 'date',
            'response_received_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ApplicationTask::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ApplicationAttachment::class);
    }
}
