<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case CenterAdmin = 'center_admin';
    case BranchAdmin = 'branch_admin';
    case Teacher = 'teacher';
    case Parent = 'parent';
    case Finance = 'finance';
    case Registrar = 'registrar';

    public function isPlatformStaff(): bool
    {
        return $this === self::SuperAdmin;
    }

    public function isSchoolStaff(): bool
    {
        return in_array($this, [
            self::CenterAdmin,
            self::BranchAdmin,
            self::Teacher,
            self::Finance,
            self::Registrar,
        ], true);
    }
}
