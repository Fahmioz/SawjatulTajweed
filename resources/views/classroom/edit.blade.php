@extends('layouts.teacher')

@section('title', 'Edit Classroom')
@section('user-role', 'Teacher · Edit Classroom')

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/classroom-form.css') }}?v=1">
@endsection

@section('content')
<div class="classroom-form">

    {{-- Success alert --}}
    @if(session('success'))
        <div class="ce-alert">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Banner --}}
    <section class="ce-banner">
        <div class="ce-banner-inner">
            <div>
                <span class="ce-eyebrow"><i class="fas fa-pen"></i> Classroom settings</span>
                <h1 class="ce-title">Edit Classroom</h1>
                <p class="ce-desc">Update your classroom information and manage access settings.</p>
            </div>
            <a href="{{ route('classroom.index') }}" class="ce-btn ce-btn--ghost">
                <i class="fas fa-arrow-left"></i> Back to Classes
            </a>
        </div>
    </section>

    {{-- Form --}}
    <section class="ce-card">
        <div class="ce-card-head">
            <span class="ce-card-icon"><i class="fas fa-chalkboard"></i></span>
            <div>
                <h2 class="ce-card-title">Classroom details</h2>
                <p class="ce-card-subtitle">Changes to the class name and description are visible to enrolled students.</p>
            </div>
        </div>

        <form action="{{ route('classroom.update', $classroom->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="ce-grid">
                <div class="ce-field">
                    <label class="ce-label" for="class_name">
                        <i class="fas fa-chalkboard"></i> Class Name <span class="ce-required">*</span>
                    </label>
                    <input type="text" id="class_name" name="class_name" class="ce-input"
                           value="{{ old('class_name', $classroom->class_name) }}" required
                           placeholder="e.g., Tajweed Level 1">
                    @error('class_name')
                        <span class="ce-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</span>
                    @enderror
                </div>

                <div class="ce-code-widget">
                    <div class="ce-code-head"><i class="fas fa-key"></i> Access Code</div>
                    <div class="ce-code-row">
                        <span class="ce-code-display" id="accessCodeDisplay">••••••</span>
                        <span id="accessCodeHidden" hidden>{{ $classroom->access_code }}</span>
                        <button type="button" class="ce-btn ce-btn--icon" onclick="toggleAccessCodeEdit()" aria-label="Show access code">
                            <i class="fas fa-eye" id="ceToggleIcon"></i>
                        </button>
                        <button type="button" class="ce-btn ce-btn--warn" onclick="confirmRegenerate()" aria-label="Regenerate access code">
                            <i class="fas fa-rotate"></i> Regenerate
                        </button>
                    </div>
                    <p class="ce-code-hint">Share this code with students so they can join your classroom.</p>
                </div>
            </div>

            <div class="ce-field">
                <label class="ce-label" for="description">
                    <i class="fas fa-align-left"></i> Description
                </label>
                <textarea id="description" name="description" class="ce-input" rows="4"
                          placeholder="Describe the classroom objectives and content...">{{ old('description', $classroom->description) }}</textarea>
                @error('description')
                    <span class="ce-error"><i class="fas fa-circle-exclamation"></i> {{ $message }}</span>
                @enderror
            </div>

            <div class="ce-actions">
                <a href="{{ route('classroom.index') }}" class="ce-btn ce-btn--ghost">
                    <i class="fas fa-arrow-left"></i> Back to Classes
                </a>
                <button type="submit" class="ce-btn ce-btn--primary">
                    <i class="fas fa-check"></i> Update Classroom
                </button>
            </div>
        </form>
    </section>
</div>

<script>
    function toggleAccessCodeEdit() {
        const codeElement = document.getElementById('accessCodeDisplay');
        const hiddenCode = document.getElementById('accessCodeHidden').textContent.trim();
        const icon = document.getElementById('ceToggleIcon');

        if (codeElement.textContent.includes('•')) {
            codeElement.textContent = hiddenCode;
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            codeElement.textContent = '••••••';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    function confirmRegenerate() {
        const ok = confirm('Generating a new access code will invalidate the current one. Students using the old code will no longer be able to join. Continue?');
        if (!ok) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("classroom.regenerate", $classroom->id) }}';

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = '{{ csrf_token() }}';

        const method = document.createElement('input');
        method.type = 'hidden';
        method.name = '_method';
        method.value = 'PATCH';

        form.appendChild(token);
        form.appendChild(method);
        document.body.appendChild(form);
        form.submit();
    }
</script>
@endsection
