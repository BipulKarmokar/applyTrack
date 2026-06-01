<?php

namespace App\Models;

use Database\Factories\ApplicationNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationNote extends Model
{
    /** @use HasFactory<ApplicationNoteFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'job_application_id',
        'kind',
        'body',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }
}
