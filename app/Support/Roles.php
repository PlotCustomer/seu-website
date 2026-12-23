<?php

namespace App\Support;

final class Roles
{
    public const DEAN = 'Dean';

    public const DEPARTMENT_HEAD = 'Department Head';

    public const EXAMINATION_REGISTRAR = 'Examination Registrar';

    public const FACULTY_REGISTRAR = 'Faculty Registrar';

    public const HEAD_OF_DEPARTMENT = 'Head Of Department';

    public const LECTURER = 'Lecturer';

    public const LECTURER_IN_CHARGE = 'Lecturer In Charge';

    public const VICE_CHANCELLOR = 'Vice Chancellor';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::VICE_CHANCELLOR,
            self::DEAN,
            self::DEPARTMENT_HEAD,
            self::HEAD_OF_DEPARTMENT,
            self::FACULTY_REGISTRAR,
            self::EXAMINATION_REGISTRAR,
            self::LECTURER_IN_CHARGE,
            self::LECTURER,
        ];
    }

    /**
     * The multi-level approval chain required for content approval.
     *
     * @return array<int, array{sequence: int, role: string, label: string}>
     */
    public static function approvalChain(): array
    {
        return [
            [
                'sequence' => 1,
                'role' => self::DEPARTMENT_HEAD,
                'label' => 'Level 1 — Department Head review',
            ],
            [
                'sequence' => 2,
                'role' => self::DEAN,
                'label' => 'Level 2 — Dean approval',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function demoEmails(): array
    {
        return [
            self::VICE_CHANCELLOR => 'vc@seu.edu',
            self::DEAN => 'dean@seu.edu',
            self::DEPARTMENT_HEAD => 'department.head@seu.edu',
            self::HEAD_OF_DEPARTMENT => 'hod@seu.edu',
            self::FACULTY_REGISTRAR => 'faculty.registrar@seu.edu',
            self::EXAMINATION_REGISTRAR => 'examination.registrar@seu.edu',
            self::LECTURER_IN_CHARGE => 'lecturer.incharge@seu.edu',
            self::LECTURER => 'lecturer@seu.edu',
        ];
    }
}
