<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationStatusChange extends Model
{
    // History rows are never updated: the table has created_at only.
    const UPDATED_AT = null;

    protected $fillable = [
        'from_status',
        'to_status',
        'note',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * Array shape (not array<string, string>) so Larastan can resolve the cast map
     * without parsing the method body.
     *
     * @return array{from_status: 'App\Enums\ApplicationStatus', to_status: 'App\Enums\ApplicationStatus', notified_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'from_status' => ApplicationStatus::class,
            'to_status' => ApplicationStatus::class,
            'notified_at' => 'datetime',
        ];
    }

    /**
     * Typed for Larastan: without it, $change->jobApplication is a plain Model, with no user or role_title.
     *
     * @return BelongsTo<JobApplication, $this>
     */
    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }
}
