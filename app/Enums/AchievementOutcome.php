<?php

namespace App\Enums;

enum AchievementOutcome: string
{
    case Participation = 'participation';
    case Bronze = 'bronze';
    case Silver = 'silver';
    case Gold = 'gold';

    public function label(): string
    {
        return __(match ($this) {
            self::Participation => 'Participation',
            self::Bronze => 'Bronze',
            self::Silver => 'Silver',
            self::Gold => 'Gold',
        });
    }

    public static function pointsFor(?string $level, ?self $outcome): int
    {
        $base = config('achievements.scores')[$level] ?? null;

        return $base === null
            ? (int) config('achievements.default_score')
            : (int) $base + (int) config('achievements.outcome_bonuses.'.($outcome ?? self::Participation)->value);
    }
}
