<?php

return [
    'roles' => [
        'Vice Chancellor' => ['scope' => 'institution', 'label' => 'Vice Chancellor'],
        'Dean' => ['scope' => 'faculty', 'label' => 'Dean'],
        'Department Head' => ['scope' => 'department', 'label' => 'Department Head'],
        'Head Of Department' => ['scope' => 'department', 'label' => 'Head Of Department'],
        'Examination Registrar' => ['scope' => 'institution', 'label' => 'Examination Registrar'],
        'Faculty Registrar' => ['scope' => 'faculty', 'label' => 'Faculty Registrar'],
        'Lecturer In Charge' => ['scope' => 'department', 'label' => 'Lecturer In Charge'],
        'Lecturer' => ['scope' => 'department', 'label' => 'Lecturer'],
    ],

    'content_types' => [
        'mark_sheet' => [
            'label' => 'Mark Sheet',
            'description' => 'Academic results submitted for departmental and examination verification.',
            'approval_chain' => ['Head Of Department', 'Examination Registrar', 'Dean'],
            'fields' => [
                'course_code' => ['label' => 'Course Code', 'type' => 'text', 'rules' => ['required', 'string', 'max:40']],
                'course_name' => ['label' => 'Course Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:160']],
                'student_name' => ['label' => 'Student Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:160']],
                'student_id' => ['label' => 'Student ID', 'type' => 'text', 'rules' => ['required', 'string', 'max:60']],
                'semester' => ['label' => 'Semester', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:60']],
                'score' => ['label' => 'Score', 'type' => 'number', 'rules' => ['nullable', 'numeric', 'min:0', 'max:100']],
                'grade' => ['label' => 'Grade', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:10']],
            ],
        ],
        'press_release' => [
            'label' => 'Press Release',
            'description' => 'Official announcements published on the SEU website.',
            'approval_chain' => ['Department Head', 'Dean', 'Vice Chancellor'],
            'fields' => [
                'department' => ['label' => 'Issuing Department', 'type' => 'text', 'rules' => ['required', 'string', 'max:160']],
                'publish_date' => ['label' => 'Intended Publish Date', 'type' => 'date', 'rules' => ['nullable', 'date']],
                'contact_email' => ['label' => 'Media Contact Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:160']],
            ],
        ],
        'profile' => [
            'label' => 'Profile',
            'description' => 'Profiles of SEU people, departments and programmes.',
            'approval_chain' => ['Faculty Registrar', 'Dean', 'Vice Chancellor'],
            'fields' => [
                'person_name' => ['label' => 'Person / Programme Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:160']],
                'position' => ['label' => 'Position / Category', 'type' => 'text', 'rules' => ['required', 'string', 'max:160']],
                'department' => ['label' => 'Department', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:160']],
                'email' => ['label' => 'Contact Email', 'type' => 'email', 'rules' => ['nullable', 'email', 'max:160']],
                'bio' => ['label' => 'Biography', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:5000']],
            ],
        ],
    ],
];
