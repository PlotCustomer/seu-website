<?php

namespace Database\Seeders;

use App\Models\Content;
use App\Models\User;
use App\Services\ContentApprovalService;
use App\Services\ContentManagementService;
use App\Support\ContentTypes;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            Roles::VICE_CHANCELLOR => 'Prof. Daniel Mwangi',
            Roles::DEAN => 'Prof. Grace Wanjiku',
            Roles::DEPARTMENT_HEAD => 'Dr. Peter Otieno',
            Roles::HEAD_OF_DEPARTMENT => 'Dr. Sarah Njeri',
            Roles::FACULTY_REGISTRAR => 'Mr. James Kariuki',
            Roles::EXAMINATION_REGISTRAR => 'Ms. Faith Mutua',
            Roles::LECTURER_IN_CHARGE => 'Dr. Brian Ochieng',
            Roles::LECTURER => 'Ms. Lucy Achieng',
        ];

        $users = [];
        foreach (Roles::demoEmails() as $role => $email) {
            $users[$role] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $names[$role],
                    'password' => Hash::make('password'),
                    'role' => $role,
                    'email_verified_at' => now(),
                ]
            );
        }

        if (Content::count() > 0) {
            return;
        }

        $contents = app(ContentManagementService::class);
        $approvals = app(ContentApprovalService::class);
        $lecturer = $users[Roles::LECTURER];
        $departmentHead = $users[Roles::DEPARTMENT_HEAD];
        $dean = $users[Roles::DEAN];

        // 1. An approved Press Release published on the public website.
        $pressRelease = $contents->create($lecturer, [
            'title' => 'SEU 2026 Research Symposium',
            'type' => ContentTypes::PRESS_RELEASE,
            'summary' => 'SEU announces its annual research symposium.',
            'headline' => 'SEU Announces 2026 Annual Research Symposium',
            'body' => "SEU will host its annual Research Symposium on 14 August 2026 at the Main Campus Auditorium. Researchers from all faculties will present work on sustainable development, health innovation and digital transformation.\n\nThe event is open to students, staff and invited partners.",
            'release_date' => '2026-08-14',
            'location' => 'Main Campus Auditorium',
            'contact_name' => 'Dr. Peter Otieno',
            'contact_email' => 'department.head@seu.edu',
        ]);
        $contents->submit($pressRelease, $lecturer);
        $approvals->approve($pressRelease, $departmentHead, 'Reviewed and verified for publication.');
        $approvals->approve($pressRelease, $dean, 'Approved for the SEU website.');

        // 2. An approved Profile published on the public website.
        $profile = $contents->create($lecturer, [
            'title' => 'Profile: Dr. Amina Hassan',
            'type' => ContentTypes::PROFILE,
            'summary' => 'Profile of Dr. Amina Hassan, Senior Lecturer in Computer Science.',
            'full_name' => 'Dr. Amina Hassan',
            'position' => 'Senior Lecturer, Computer Science',
            'department' => 'School of Computing and Informatics',
            'biography' => 'Dr. Amina Hassan teaches software engineering and distributed systems at SEU. Her research focuses on public-sector digital services and secure records management.',
            'email' => 'amina.hassan@seu.edu',
            'phone' => '+254 700 123 456',
        ]);
        $contents->submit($profile, $lecturer);
        $approvals->approve($profile, $departmentHead, 'Profile details confirmed.');
        $approvals->approve($profile, $dean, 'Approved for publication.');

        // 3. A Mark Sheet awaiting level 1 approval from the Department Head.
        $markSheet = $contents->create($lecturer, [
            'title' => 'CS201 Mark Sheet — Semester 1 2026',
            'type' => ContentTypes::MARK_SHEET,
            'summary' => 'Provisional mark sheet for CS201, Semester 1 2026.',
            'student_name' => 'John Kamau',
            'student_number' => 'SEU/CS/2024/0142',
            'programme' => 'BSc Computer Science',
            'course' => 'Data Structures and Algorithms',
            'unit_code' => 'CS201',
            'unit_title' => 'Data Structures and Algorithms',
            'marks' => 78.5,
            'grade' => 'A',
            'semester' => 'Semester 1',
            'academic_year' => '2026/2027',
            'remarks' => 'Provisional result pending moderation.',
        ]);
        $contents->submit($markSheet, $lecturer);
    }
}
