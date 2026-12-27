<?php

namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Coordinator = 'coordinator';
    case Lecturer = 'lecturer';
    case ItcAdmin = 'itc_admin';

    public function label(): string
    {
        return __(match ($this) {
            self::Student => 'Student',
            self::Coordinator => 'Talent Unit Coordinator',
            self::Lecturer => 'Accompanying Lecturer',
            self::ItcAdmin => 'ITC Admin',
        });
    }

    public function portal(): string
    {
        return __(match ($this) {
            self::Student => 'Student Portal',
            self::Coordinator => 'Coordinator Portal',
            self::Lecturer => 'Lecturer Portal',
            self::ItcAdmin => 'ITC Admin Portal',
        });
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Student => 'student.dashboard',
            self::Coordinator => 'coordinator.dashboard',
            self::Lecturer => 'lecturer.dashboard',
            self::ItcAdmin => 'itc.dashboard',
        };
    }

    /**
     * Route name prefix of the role's in-app notifications, or null for roles that receive none.
     */
    public function notificationRoutePrefix(): ?string
    {
        return match ($this) {
            self::Student => 'student.notifications',
            self::Coordinator => 'coordinator.notifications',
            self::Lecturer => 'lecturer.notifications',
            self::ItcAdmin => null,
        };
    }

    public function homeRoute(): string
    {
        return $this === self::Student ? 'dashboard' : $this->dashboardRoute();
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
