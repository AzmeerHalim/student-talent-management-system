<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'lampiran_h_category_id',
    ];

    public function displayName(): string
    {
        return self::displayNameFor($this->official_code, $this->name);
    }

    public static function displayNameFor(?int $officialCode, string $storedName): string
    {
        if ($officialCode === null || ! app()->isLocale('en')) {
            return $storedName;
        }

        $key = 'lampiran_h.'.$officialCode;
        $translation = __($key);

        return $translation === $key ? $storedName : $translation;
    }

    public function scopeOfficial(Builder $query): Builder
    {
        return $query->whereNotNull('official_code')->orderBy('official_code');
    }

    public function scopeSelectable(Builder $query, ?int $currentId = null): Builder
    {
        return $query->where(function (Builder $available) use ($currentId) {
            $available->whereNotNull('official_code')->orWhereNotNull('lampiran_h_category_id');

            if ($currentId !== null) {
                $available->orWhere('id', $currentId);
            }
        });
    }

    public static function selectionRule(?int $currentId = null): Exists
    {
        return Rule::exists('categories', 'id')->where(
            fn ($query) => $query->whereIn('id', self::selectable($currentId)->select('id'))
        );
    }

    public function lampiranHCategory(): BelongsTo
    {
        return $this->belongsTo(self::class, 'lampiran_h_category_id');
    }

    public function reportingCoreArea(): ?self
    {
        return $this->official_code !== null ? $this : $this->lampiranHCategory;
    }

    public function achievements()
    {
        return $this->hasMany(Achievement::class);
    }
}
