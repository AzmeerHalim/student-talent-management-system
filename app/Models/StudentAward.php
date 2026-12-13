<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAward extends Model
{
    use HasFactory;

    public const CATEGORY_TITLE = 'Category Excellence Award';

    public const CATEGORY_NOTIFICATION = 'You received a Category Excellence Award. Open My Awards for details.';

    protected $fillable = [
        'student_id',
        'award_name',
        'award_category',
        'award_date',
        'description',
        'recommended_by',
    ];

    protected function casts(): array
    {
        return [
            'award_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function recommender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    public function categoryAwardDecision(): BelongsTo
    {
        return $this->belongsTo(CategoryAwardDecision::class);
    }

    public function displayTitle(): string
    {
        return $this->category_award_decision_id ? __(self::CATEGORY_TITLE) : $this->award_name;
    }

    public function displayCategory(): ?string
    {
        return $this->category_award_decision_id && $this->award_category !== null
            ? Category::displayNameFor($this->categoryAwardDecision->official_code, $this->award_category)
            : $this->award_category;
    }
}
