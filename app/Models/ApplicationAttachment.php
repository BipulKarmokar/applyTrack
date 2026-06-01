<?php

namespace App\Models;

use Database\Factories\ApplicationAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationAttachment extends Model
{
    /** @use HasFactory<ApplicationAttachmentFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'job_application_id',
        'category',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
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
