@php
    $selectedType = old('type', $content->type ?? array_key_first($types));
    $isEdit = $content->exists;
@endphp

<form method="POST" action="{{ $isEdit ? route('contents.update', $content) : route('contents.store') }}" class="stack">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Content details</h2>
                <p class="muted" style="margin: 0;">All content types share a title, summary and body, with type-specific fields below.</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field full">
                <label for="title">Title</label>
                <input id="title" type="text" name="title" value="{{ old('title', $content->title) }}" required maxlength="255">
            </div>

            <div class="field">
                <label for="type">Content type</label>
                @if ($isEdit)
                    <input type="text" value="{{ $types[$content->type]['label'] ?? $content->type }}" disabled>
                    <span class="hint">The content type cannot be changed after creation.</span>
                @else
                    <select id="type" name="type" required>
                        @foreach ($types as $typeKey => $type)
                            <option value="{{ $typeKey }}" @selected($selectedType === $typeKey)>{{ $type['label'] }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="field">
                <label for="faculty">Faculty</label>
                <input id="faculty" type="text" name="faculty" value="{{ old('faculty', $content->faculty) }}" placeholder="e.g. Faculty of Science">
                <span class="hint">Used to match scoped roles and delegated authority.</span>
            </div>

            <div class="field">
                <label for="department">Department</label>
                <input id="department" type="text" name="department" value="{{ old('department', $content->department) }}" placeholder="e.g. Computer Science">
            </div>

            <div class="field full">
                <label for="summary">Summary</label>
                <textarea id="summary" name="summary" maxlength="2000" placeholder="A short description shown in listings.">{{ old('summary', $content->summary) }}</textarea>
            </div>

            <div class="field full">
                <label for="body">Body</label>
                <textarea id="body" name="body" rows="7" placeholder="Full content body.">{{ old('body', $content->body) }}</textarea>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Type-specific fields</h2>
                <p class="muted" style="margin: 0;">The fields adapt to the selected content type.</p>
            </div>
        </div>

        @foreach ($types as $typeKey => $type)
            <div class="form-grid field-group" data-type-group="{{ $typeKey }}" style="{{ $selectedType === $typeKey ? '' : 'display:none' }}">
                <div class="full">
                    <p class="muted" style="margin-bottom: 2px;">{{ $type['description'] }}</p>
                </div>
                @foreach ($type['fields'] as $key => $definition)
                    <div class="field {{ in_array($definition['type'], ['textarea'], true) ? 'full' : '' }}">
                        <label for="{{ $typeKey }}_{{ $key }}">{{ $definition['label'] }}</label>
                        @php
                            $value = old('fields.'.$key, $content->field($key));
                        @endphp
                        @if ($definition['type'] === 'textarea')
                            <textarea id="{{ $typeKey }}_{{ $key }}" name="fields[{{ $key }}]" rows="4">{{ $value }}</textarea>
                        @else
                            <input
                                id="{{ $typeKey }}_{{ $key }}"
                                type="{{ $definition['type'] }}"
                                name="fields[{{ $key }}]"
                                value="{{ $value }}"
                                @if ($definition['type'] === 'number') step="any" min="0" max="100" @endif
                            >
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="form-actions">
        <a href="{{ $isEdit ? route('contents.show', $content) : route('contents.index') }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Save draft' }}</button>
    </div>
</form>

@if (! $isEdit)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const typeSelect = document.getElementById('type');
        const groups = document.querySelectorAll('[data-type-group]');

        function updateGroups() {
            groups.forEach(function (group) {
                group.style.display = group.dataset.typeGroup === typeSelect.value ? '' : 'none';
            });
        }

        typeSelect.addEventListener('change', updateGroups);
        updateGroups();
    });
</script>
@endif
