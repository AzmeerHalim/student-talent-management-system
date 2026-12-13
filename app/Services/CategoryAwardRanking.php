<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class CategoryAwardRanking
{
    public const LEVELS = [
        'international' => 'International',
        'national' => 'National',
        'university' => 'University',
        'faculty' => 'Faculty',
    ];

    public const MEDALS = [
        'gold' => 'Gold',
        'silver' => 'Silver',
        'bronze' => 'Bronze',
    ];

    public function leaders(int $categoryId, string $startDate, string $endDate): array
    {
        $results = $this->eligibleAchievements($categoryId)
            ->where('date_achieved', '>=', $startDate)
            ->where('date_achieved', '<', CarbonImmutable::parse($endDate)->addDay()->toDateString())
            ->toBase()
            ->selectRaw('student_id, level, outcome, SUM(score) as points, COUNT(*) as total')
            ->groupBy('student_id', 'level', 'outcome')
            ->get();

        $emptyMedals = array_fill_keys(array_keys(self::LEVELS), array_fill_keys(array_keys(self::MEDALS), 0));
        $leaders = $results->groupBy('student_id')->map(function ($results, $studentId) use ($emptyMedals) {
            $medals = $emptyMedals;
            foreach ($results as $result) {
                if (isset($medals[$result->level][$result->outcome])) {
                    $medals[$result->level][$result->outcome] = (int) $result->total;
                }
            }

            return [
                'student_id' => (int) $studentId,
                'points' => (int) $results->sum('points'),
                'medals' => $medals,
            ];
        });

        $highestPoints = $leaders->max('points');

        return $leaders->where('points', '>', 0)
            ->where('points', $highestPoints)
            ->sort(fn (array $left, array $right) => ($right['medals'] <=> $left['medals'])
                ?: ($left['student_id'] <=> $right['student_id']))
            ->values()
            ->all();
    }

    public function winners(array $leaders): array
    {
        return array_values(array_filter($leaders, fn (array $leader) => $leader['medals'] === $leaders[0]['medals']));
    }

    public function tieBreaker(array $leaders, int $winnerCount): ?array
    {
        $next = $leaders[$winnerCount] ?? null;
        if ($next === null) {
            return null;
        }

        foreach ($leaders[0]['medals'] as $level => $medals) {
            foreach ($medals as $medal => $count) {
                if ($count !== $next['medals'][$level][$medal]) {
                    return ['level' => self::LEVELS[$level], 'medal' => self::MEDALS[$medal]];
                }
            }
        }

        return null;
    }

    public function undatedCount(int $categoryId): int
    {
        return $this->eligibleAchievements($categoryId)->whereNull('date_achieved')->count();
    }

    private function eligibleAchievements(int $categoryId): Builder
    {
        return Achievement::query()
            ->where('category_id', $categoryId)
            ->where('status', 'approved')
            ->whereIn('student_id', StudentProfile::activeStudent()->select('id'));
    }
}
