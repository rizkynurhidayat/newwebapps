<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Qc = 'qc';
    case Staff = 'staff'; // Alias kompatibel untuk QC
    case Employee = 'employee'; // Alias transisi

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin (Administrator)',
            self::Qc, self::Staff => 'Quality Control (QC) Inspector',
            self::Employee => 'Staff / Operator',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Admin => 'bg-purple-100 text-purple-950 border border-purple-300 font-bold dark:bg-purple-950 dark:text-purple-100 dark:border-purple-700',
            self::Qc, self::Staff => 'bg-emerald-100 text-emerald-950 border border-emerald-300 font-bold dark:bg-emerald-950 dark:text-emerald-100 dark:border-emerald-700',
            self::Employee => 'bg-slate-100 text-slate-800 border border-slate-300 font-bold dark:bg-slate-900 dark:text-slate-100 dark:border-slate-700',
        };
    }

    /**
     * @return array<UserRole>
     */
    public static function activeRoles(): array
    {
        return [
            self::Admin,
            self::Qc,
        ];
    }
}
