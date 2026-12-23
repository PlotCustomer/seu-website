<?php

namespace Database\Seeders;

use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [];
        foreach (config('cms.roles') as $name => $definition) {
            $roles[$name] = Role::firstOrCreate(
                ['name' => $name],
                ['description' => $definition['label'].' role in the Content Management function.']
            );
        }

        $demo = [
            ['name' => 'Dr. Naledi Mokoena', 'email' => 'vc@seu.edu', 'role' => 'Vice Chancellor', 'scope_type' => 'institution', 'scope_value' => null],
            ['name' => 'Prof. Sipho Dlamini', 'email' => 'dean@seu.edu', 'role' => 'Dean', 'scope_type' => 'faculty', 'scope_value' => 'Faculty of Science'],
            ['name' => 'Dr. Anele Khumalo', 'email' => 'hod@seu.edu', 'role' => 'Head Of Department', 'scope_type' => 'department', 'scope_value' => 'Computer Science'],
            ['name' => 'Dr. Thabo Ndlovu', 'email' => 'depthead@seu.edu', 'role' => 'Department Head', 'scope_type' => 'department', 'scope_value' => 'Computer Science'],
            ['name' => 'Ms. Lerato Mahlangu', 'email' => 'exam@seu.edu', 'role' => 'Examination Registrar', 'scope_type' => 'institution', 'scope_value' => null],
            ['name' => 'Mr. Kagiso Molefe', 'email' => 'registrar@seu.edu', 'role' => 'Faculty Registrar', 'scope_type' => 'faculty', 'scope_value' => 'Faculty of Science'],
            ['name' => 'Dr. Zanele Mthembu', 'email' => 'lic@seu.edu', 'role' => 'Lecturer In Charge', 'scope_type' => 'department', 'scope_value' => 'Computer Science'],
            ['name' => 'Mr. Sizwe Moyo', 'email' => 'lecturer@seu.edu', 'role' => 'Lecturer', 'scope_type' => 'department', 'scope_value' => 'Computer Science'],
            ['name' => 'Ms. Nomsa Dube', 'email' => 'delegatee@seu.edu', 'role' => 'Lecturer', 'scope_type' => 'department', 'scope_value' => 'Computer Science'],
        ];

        $users = [];
        foreach ($demo as $person) {
            $user = User::firstOrCreate(
                ['email' => $person['email']],
                ['name' => $person['name'], 'password' => 'password']
            );

            if (! Hash::check('password', $user->password)) {
                $user->password = 'password';
                $user->save();
            }

            $user->roles()->syncWithoutDetaching([
                $roles[$person['role']]->id => [
                    'scope_type' => $person['scope_type'],
                    'scope_value' => $person['scope_value'],
                ],
            ]);

            $users[$person['email']] = $user;
        }

        $this->seedContent($users, $roles);
    }

    private function seedContent(array $users, array $roles): void
    {
        $lecturer = $users['lecturer@seu.edu'];
        $lic = $users['lic@seu.edu'];
        $hod = $users['hod@seu.edu'];
        $deptHead = $users['depthead@seu.edu'];
        $exam = $users['exam@seu.edu'];
        $registrar = $users['registrar@seu.edu'];
        $dean = $users['dean@seu.edu'];
        $vc = $users['vc@seu.edu'];

        $release = Content::firstOrCreate(
            ['title' => 'SEU launches 2026 Digital Research Commons'],
            [
                'type' => 'press_release',
                'status' => 'approved',
                'summary' => 'A new shared platform gives SEU researchers and students secure access to datasets, publications and collaborative workspaces.',
                'body' => "Stellenbosch Education University today launched the 2026 Digital Research Commons, a shared platform for open research collaboration.\n\nThe Commons brings together faculty repositories, student projects and interdisciplinary datasets under one governed service. All published material follows the university's multi-level approval process and is preserved in the institutional record.",
                'fields' => [
                    'department' => 'Computer Science',
                    'publish_date' => now()->subDays(3)->toDateString(),
                    'contact_email' => 'media@seu.edu',
                ],
                'faculty' => 'Faculty of Science',
                'department' => 'Computer Science',
                'author_id' => $lecturer->id,
                'current_level' => 3,
                'current_round' => 1,
                'submitted_at' => now()->subDays(5),
                'approved_at' => now()->subDays(3),
                'published_at' => now()->subDays(3),
            ]
        );

        if ($release->wasRecentlyCreated) {
            $this->seedApprovals($release, $roles, ['Department Head', 'Dean', 'Vice Chancellor'], [
                [$deptHead, now()->subDays(4), 'Departmental review complete.'],
                [$dean, now()->subDays(3)->subHours(8), 'Faculty review complete.'],
                [$vc, now()->subDays(3), 'Approved for publication.'],
            ]);
            $this->seedStandardAudit($release, $lecturer, $deptHead, $dean, $vc);
        }

        $profile = Content::firstOrCreate(
            ['title' => 'Dr. Zanele Mthembu — Lecturer in Computer Science'],
            [
                'type' => 'profile',
                'status' => 'approved',
                'summary' => 'Dr. Zanele Mthembu leads applied algorithms teaching and mentors the SEU programming clinic.',
                'body' => 'Dr. Zanele Mthembu is a Lecturer in Charge in the Department of Computer Science. Her teaching focuses on algorithms, data structures and responsible software practice, and she coordinates the departmental programming clinic for first-year students.',
                'fields' => [
                    'person_name' => 'Dr. Zanele Mthembu',
                    'position' => 'Lecturer in Charge',
                    'department' => 'Computer Science',
                    'email' => 'z.mthembu@seu.edu',
                    'bio' => 'Researcher in applied algorithms and computing education.',
                ],
                'faculty' => 'Faculty of Science',
                'department' => 'Computer Science',
                'author_id' => $registrar->id,
                'current_level' => 3,
                'current_round' => 1,
                'submitted_at' => now()->subDays(8),
                'approved_at' => now()->subDays(6),
                'published_at' => now()->subDays(6),
            ]
        );

        if ($profile->wasRecentlyCreated) {
            $this->seedApprovals($profile, $roles, ['Faculty Registrar', 'Dean', 'Vice Chancellor'], [
                [$registrar, now()->subDays(7), 'Profile details verified.'],
                [$dean, now()->subDays(6)->subHours(6), 'Faculty approval recorded.'],
                [$vc, now()->subDays(6), 'Approved for publication.'],
            ]);
            $this->seedStandardAudit($profile, $registrar, $registrar, $dean, $vc);
        }

        $markSheet = Content::firstOrCreate(
            ['title' => 'CS301 Semester 1 Mark Sheet 2026'],
            [
                'type' => 'mark_sheet',
                'status' => 'in_review',
                'summary' => 'Final moderated marks for CS301 Algorithms and Complexity, Semester 1 2026.',
                'body' => 'Provisional mark sheet submitted for examination verification after departmental moderation.',
                'fields' => [
                    'course_code' => 'CS301',
                    'course_name' => 'Algorithms and Complexity',
                    'student_name' => 'Lerato Sithole',
                    'student_id' => 'SEU20230141',
                    'semester' => 'Semester 1, 2026',
                    'score' => 78,
                    'grade' => 'A-',
                ],
                'faculty' => 'Faculty of Science',
                'department' => 'Computer Science',
                'author_id' => $lecturer->id,
                'current_level' => 2,
                'current_round' => 1,
                'submitted_at' => now()->subDays(1),
            ]
        );

        if ($markSheet->wasRecentlyCreated) {
            $approvals = $this->seedApprovals($markSheet, $roles, ['Head Of Department', 'Examination Registrar', 'Dean'], [
                [$hod, now()->subHours(8), 'Departmental moderation confirmed.'],
                [null, null, null],
                [null, null, null],
            ]);
            $this->seedStandardAudit($markSheet, $lecturer, $hod, null, null, false);
        }

        $draftRelease = Content::firstOrCreate(
            ['title' => 'Draft: SEU Open Day 2027'],
            [
                'type' => 'press_release',
                'status' => 'draft',
                'summary' => 'Early draft announcement for the SEU Open Day in March 2027.',
                'body' => 'SEU will welcome prospective students and families to its annual Open Day. Further details will be confirmed after faculty planning.',
                'fields' => [
                    'department' => 'Computer Science',
                    'publish_date' => now()->addMonths(2)->toDateString(),
                    'contact_email' => 'outreach@seu.edu',
                ],
                'faculty' => 'Faculty of Science',
                'department' => 'Computer Science',
                'author_id' => $lecturer->id,
                'current_level' => 0,
                'current_round' => 1,
            ]
        );

        if ($draftRelease->wasRecentlyCreated) {
            DB::table('audit_logs')->insert([
                'user_id' => $lecturer->id,
                'action' => 'content.created',
                'auditable_type' => Content::class,
                'auditable_id' => $draftRelease->id,
                'content_id' => $draftRelease->id,
                'metadata' => json_encode(['title' => $draftRelease->title, 'type' => $draftRelease->type]),
                'ip_address' => '127.0.0.1',
                'created_at' => now()->subHours(5),
            ]);
        }

        $returnedProfile = Content::firstOrCreate(
            ['title' => 'Profile: New Head of Data Science Programme'],
            [
                'type' => 'profile',
                'status' => 'rejected',
                'summary' => 'Proposed profile for the incoming Data Science programme lead.',
                'body' => 'Draft biography awaiting confirmation of the appointment date and department details.',
                'fields' => [
                    'person_name' => 'Dr. Kabelo Maseko',
                    'position' => 'Programme Lead',
                    'department' => 'Data Science',
                    'email' => 'k.maseko@seu.edu',
                    'bio' => 'Biography pending final confirmation.',
                ],
                'faculty' => 'Faculty of Science',
                'department' => 'Data Science',
                'author_id' => $lecturer->id,
                'current_level' => 1,
                'current_round' => 1,
                'submitted_at' => now()->subDays(2),
                'rejected_at' => now()->subDay(),
            ]
        );

        if ($returnedProfile->wasRecentlyCreated) {
            $this->seedApprovals($returnedProfile, $roles, ['Faculty Registrar', 'Dean', 'Vice Chancellor'], [
                [$registrar, now()->subDay(), 'Please confirm the appointment date before resubmitting.'],
                [null, null, null],
                [null, null, null],
            ], ['approved', 'cancelled', 'cancelled'], 1, 'rejected');
            $this->seedStandardAudit($returnedProfile, $lecturer, $registrar, null, null, false);
        }
    }

    private function seedApprovals(
        Content $content,
        array $roles,
        array $roleNames,
        array $decisions,
        array $statuses = ['approved', 'pending', 'waiting'],
        int $round = 1,
        ?string $contentStatusOverride = null
    ): array {
        $approvals = [];

        foreach ($roleNames as $index => $roleName) {
            $approval = ContentApproval::create([
                'content_id' => $content->id,
                'round' => $round,
                'level' => $index + 1,
                'role_id' => $roles[$roleName]->id,
                'status' => $statuses[$index] ?? 'waiting',
                'approver_id' => $decisions[$index][0]?->id,
                'comment' => $decisions[$index][2],
                'decided_at' => $decisions[$index][1],
            ]);
            $approvals[] = $approval;
        }

        return $approvals;
    }

    private function seedStandardAudit(
        Content $content,
        User $author,
        ?User $approver1 = null,
        ?User $approver2 = null,
        ?User $approver3 = null,
        bool $submitted = true
    ): void {
        $rows = [[
            'action' => 'content.created',
            'user_id' => $author->id,
            'metadata' => ['title' => $content->title, 'type' => $content->type],
            'created_at' => $content->created_at ?? now()->subDays(6),
        ]];

        if ($submitted) {
            $rows[] = [
                'action' => 'content.submitted',
                'user_id' => $author->id,
                'metadata' => ['level' => 1, 'round' => 1],
                'created_at' => $content->submitted_at ?? now()->subDays(5),
            ];
        }

        foreach ([$approver1, $approver2, $approver3] as $index => $approver) {
            if (! $approver) {
                continue;
            }
            $rows[] = [
                'action' => $content->status === 'rejected' && $index === 0 ? 'content.rejected' : 'content.approved',
                'user_id' => $approver->id,
                'metadata' => ['level' => $index + 1],
                'created_at' => ($content->approved_at ?? $content->rejected_at ?? now())->copy()->subMinutes(3 - $index),
            ];
        }

        foreach ($rows as $row) {
            DB::table('audit_logs')->insert([
                'user_id' => $row['user_id'],
                'action' => $row['action'],
                'auditable_type' => Content::class,
                'auditable_id' => $content->id,
                'content_id' => $content->id,
                'metadata' => json_encode($row['metadata']),
                'ip_address' => '127.0.0.1',
                'created_at' => $row['created_at'],
            ]);
        }
    }
}
