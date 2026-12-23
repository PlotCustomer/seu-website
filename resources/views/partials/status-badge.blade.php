@php
    $statusClasses = [
        'draft' => 'badge badge-draft',
        'submitted' => 'badge badge-submitted',
        'approved' => 'badge badge-approved',
        'rejected' => 'badge badge-rejected',
    ];
@endphp
<span class="{{ $statusClasses[$status] ?? 'badge' }}">{{ \App\Support\ContentStatuses::label($status) }}</span>
