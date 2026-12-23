@php
    $selectedType = old('type', $content->type ?: \App\Support\ContentTypes::PRESS_RELEASE);
    $isEdit = $content->exists;
@endphp

<section class="card">
    <h2>{{ $isEdit ? 'Edit content' : 'Create content' }}</h2>
    <form method="POST" action="{{ $action }}" class="form-stack" id="content-form">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="form-grid">
            <label class="field field-wide">
                <span>Title</span>
                <input type="text" name="title" value="{{ old('title', $content->title) }}" required maxlength="255">
                <small class="muted">Internal title used throughout Content Management.</small>
            </label>

            <label class="field">
                <span>Content type</span>
                @if ($isEdit)
                    <input type="hidden" name="type" value="{{ $content->type }}">
                    <input type="text" value="{{ $types[$content->type] ?? $content->type }}" disabled>
                    <small class="muted">The content type cannot change after creation.</small>
                @else
                    <select name="type" id="content-type" required>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="muted">Mark Sheet, Press Release and Profile are specialisations of Content.</small>
                @endif
            </label>

            <label class="field field-wide">
                <span>Summary</span>
                <textarea name="summary" rows="2" maxlength="2000">{{ old('summary', $content->summary) }}</textarea>
            </label>
        </div>

        <div class="type-section" data-type="mark_sheet">
            <h3>Mark Sheet details</h3>
            <div class="form-grid">
                <label class="field"><span>Student name</span><input name="student_name" value="{{ old('student_name', optional($content->markSheet)->student_name) }}"></label>
                <label class="field"><span>Student number</span><input name="student_number" value="{{ old('student_number', optional($content->markSheet)->student_number) }}"></label>
                <label class="field"><span>Programme</span><input name="programme" value="{{ old('programme', optional($content->markSheet)->programme) }}"></label>
                <label class="field"><span>Course</span><input name="course" value="{{ old('course', optional($content->markSheet)->course) }}"></label>
                <label class="field"><span>Unit code</span><input name="unit_code" value="{{ old('unit_code', optional($content->markSheet)->unit_code) }}"></label>
                <label class="field"><span>Unit title</span><input name="unit_title" value="{{ old('unit_title', optional($content->markSheet)->unit_title) }}"></label>
                <label class="field"><span>Marks (0–100)</span><input type="number" step="0.01" min="0" max="100" name="marks" value="{{ old('marks', optional($content->markSheet)->marks) }}"></label>
                <label class="field"><span>Grade</span><input name="grade" value="{{ old('grade', optional($content->markSheet)->grade) }}"></label>
                <label class="field"><span>Semester</span><input name="semester" value="{{ old('semester', optional($content->markSheet)->semester) }}"></label>
                <label class="field"><span>Academic year</span><input name="academic_year" value="{{ old('academic_year', optional($content->markSheet)->academic_year) }}" placeholder="2026/2027"></label>
                <label class="field field-wide"><span>Remarks</span><textarea name="remarks" rows="2">{{ old('remarks', optional($content->markSheet)->remarks) }}</textarea></label>
            </div>
        </div>

        <div class="type-section" data-type="press_release">
            <h3>Press Release details</h3>
            <div class="form-grid">
                <label class="field field-wide"><span>Headline</span><input name="headline" value="{{ old('headline', optional($content->pressRelease)->headline) }}"></label>
                <label class="field field-wide"><span>Body</span><textarea name="body" rows="7">{{ old('body', optional($content->pressRelease)->body) }}</textarea></label>
                <label class="field"><span>Release date</span><input type="date" name="release_date" value="{{ old('release_date', optional(optional($content->pressRelease)->release_date)->format('Y-m-d')) }}"></label>
                <label class="field"><span>Location</span><input name="location" value="{{ old('location', optional($content->pressRelease)->location) }}"></label>
                <label class="field"><span>Contact name</span><input name="contact_name" value="{{ old('contact_name', optional($content->pressRelease)->contact_name) }}"></label>
                <label class="field"><span>Contact email</span><input type="email" name="contact_email" value="{{ old('contact_email', optional($content->pressRelease)->contact_email) }}"></label>
            </div>
        </div>

        <div class="type-section" data-type="profile">
            <h3>Profile details</h3>
            <div class="form-grid">
                <label class="field"><span>Full name</span><input name="full_name" value="{{ old('full_name', optional($content->profile)->full_name) }}"></label>
                <label class="field"><span>Position</span><input name="position" value="{{ old('position', optional($content->profile)->position) }}"></label>
                <label class="field"><span>Department</span><input name="department" value="{{ old('department', optional($content->profile)->department) }}"></label>
                <label class="field"><span>Email</span><input type="email" name="email" value="{{ old('email', optional($content->profile)->email) }}"></label>
                <label class="field"><span>Phone</span><input name="phone" value="{{ old('phone', optional($content->profile)->phone) }}"></label>
                <label class="field field-wide"><span>Biography</span><textarea name="biography" rows="5">{{ old('biography', optional($content->profile)->biography) }}</textarea></label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Create draft' }}</button>
            <a href="{{ $isEdit ? route('content.show', $content) : route('content.index') }}" class="btn btn-ghost">Cancel</a>
        </div>
    </form>
</section>
