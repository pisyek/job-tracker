<?php

namespace App\Models;

use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    // user_id is not fillable: a tag is always created through $user->tags().
    protected $fillable = [
        'name',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobApplications(): BelongsToMany
    {
        return $this->belongsToMany(JobApplication::class)->withTimestamps();
    }

    /**
     * Split what someone typed ("Laravel, remote ,laravel") into clean tag names:
     * trimmed, lowercased, no empty ones, no duplicates.
     *
     * @return list<string>
     */
    public static function namesFrom(?string $input): array
    {
        $names = array_map(
            fn (string $name) => mb_strtolower(trim($name)),
            explode(',', (string) $input),
        );

        return array_values(array_unique(array_filter($names, fn (string $name) => $name !== '')));
    }
}
