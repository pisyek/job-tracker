<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\JobApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    /** @use HasFactory<JobApplicationFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'role_title',
        'status',
        'salary_min',
        'salary_max',
        'applied_on',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * Array shape (not array<string, string>) so Larastan can resolve the cast
     * map without parsing the method body: Laravel 11+ models declare casts()
     * instead of the $casts property, and Larastan only merges constant array
     * types from the return docblock.
     *
     * @return array{status: 'App\Enums\ApplicationStatus', applied_on: 'date'}
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'applied_on' => 'date',
        ];
    }

    /**
     * The user this application belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Typed for Larastan: without it, $application->company->name is a property of a plain Model.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps()->orderBy('name');
    }

    /**
     * Every move through the pipeline, newest first. The id breaks ties between moves in the same second.
     * Typed for Larastan: without it, statusChanges()->create() returns a plain Model.
     *
     * @return HasMany<ApplicationStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
