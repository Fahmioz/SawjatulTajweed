@extends('layouts.teacher')

@section('title', 'My Classrooms')
@section('user-role', 'Teacher · Classroom Management')

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/classes-page.css') }}?v=1">
@endsection

@section('content')
@php
    $totalClasses     = $classrooms->count();
    $totalStudents    = (int) $classrooms->sum('students_count');
    $totalAssignments = (int) $classrooms->sum('assignments_count');
    $totalPending     = (int) $classrooms->sum('pending_assignments_count');
@endphp

<div class="classes-page">

    {{-- Page header --}}
    <header class="cls-header">
        <div>
            <span class="cls-eyebrow">Classroom management</span>
            <h1 class="cls-title">My Classrooms</h1>
            <p class="cls-subtitle">Create, organize, and track your Tajweed classes from one place.</p>
        </div>
        <a href="{{ route('classroom.create') }}" class="cls-btn cls-btn--primary">
            <i class="fas fa-plus"></i> New classroom
        </a>
    </header>

    {{-- Overview metrics --}}
    <section class="cls-metrics" aria-label="Classroom overview">
        <article class="cls-metric">
            <span class="cls-metric-icon"><i class="fas fa-chalkboard"></i></span>
            <div class="cls-metric-body">
                <span class="cls-metric-value">{{ $totalClasses }}</span>
                <span class="cls-metric-label">Total classes</span>
            </div>
        </article>
        <article class="cls-metric">
            <span class="cls-metric-icon"><i class="fas fa-users"></i></span>
            <div class="cls-metric-body">
                <span class="cls-metric-value">{{ $totalStudents }}</span>
                <span class="cls-metric-label">Students enrolled</span>
            </div>
        </article>
        <article class="cls-metric">
            <span class="cls-metric-icon"><i class="fas fa-list-check"></i></span>
            <div class="cls-metric-body">
                <span class="cls-metric-value">{{ $totalAssignments }}</span>
                <span class="cls-metric-label">Assignments</span>
            </div>
        </article>
        <article class="cls-metric">
            <span class="cls-metric-icon"><i class="fas fa-hourglass-half"></i></span>
            <div class="cls-metric-body">
                <span class="cls-metric-value">{{ $totalPending }}</span>
                <span class="cls-metric-label">Pending reviews</span>
            </div>
        </article>
    </section>

    @if($totalClasses > 0)
        {{-- Toolbar --}}
        <div class="cls-toolbar">
            <div class="cls-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" id="classroomSearch" class="cls-input"
                       placeholder="Search classrooms..." oninput="clsFilter()" autocomplete="off">
            </div>
            <div class="cls-toolbar-right">
                <span class="cls-count"><strong id="classCount">{{ $totalClasses }}</strong> classrooms</span>
                <div class="cls-sort">
                    <i class="fas fa-arrow-down-wide-short cls-sort-icon"></i>
                    <select id="classroomSort" class="cls-select" onchange="clsSort()">
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                        <option value="students">Most students</option>
                        <option value="assignments">Most assignments</option>
                    </select>
                    <i class="fas fa-chevron-down cls-sort-chevron"></i>
                </div>
            </div>
        </div>

        {{-- Classroom cards --}}
        <div class="cls-grid" id="classroomsContainer">
            @foreach($classrooms as $classroom)
                <article class="cls-card"
                         data-name="{{ strtolower($classroom->class_name) }}"
                         data-description="{{ strtolower($classroom->description ?? '') }}"
                         data-created="{{ $classroom->created_at }}"
                         data-students="{{ (int) ($classroom->students_count ?? 0) }}"
                         data-assignments="{{ (int) ($classroom->assignments_count ?? 0) }}">

                    <div class="cls-card-head">
                        <span class="cls-card-icon"><i class="fas fa-book-open"></i></span>
                        <div class="cls-card-heading">
                            <h2 class="cls-card-title">{{ $classroom->class_name }}</h2>
                            <p class="cls-card-desc">{{ $classroom->description ?: 'No description provided yet.' }}</p>
                        </div>
                    </div>

                    <div class="cls-code">
                        <span class="cls-code-label"><i class="fas fa-key"></i> Access code</span>
                        <div class="cls-code-row">
                            <span class="cls-code-value" id="code-{{ $classroom->id }}">••••••</span>
                            <span hidden id="real-code-{{ $classroom->id }}">{{ $classroom->access_code }}</span>
                            <button type="button" class="cls-code-toggle"
                                    aria-label="Toggle access code"
                                    onclick="clsToggleCode({{ $classroom->id }})">
                                <i class="fas fa-eye" id="icon-{{ $classroom->id }}"></i>
                            </button>
                        </div>
                    </div>

                    <div class="cls-stats">
                        <div class="cls-stat">
                            <span class="cls-stat-label">Students</span>
                            <span class="cls-stat-value cls-stat-value--gold">{{ $classroom->students_count ?? 0 }}</span>
                        </div>
                        <div class="cls-stat">
                            <span class="cls-stat-label">Assignments</span>
                            <span class="cls-stat-value">{{ $classroom->assignments_count ?? 0 }}</span>
                        </div>
                        <div class="cls-stat">
                            <span class="cls-stat-label">Pending</span>
                            <span class="cls-stat-value cls-stat-value--warn">{{ $classroom->pending_assignments_count ?? 0 }}</span>
                        </div>
                        <div class="cls-stat">
                            <span class="cls-stat-label">Completed</span>
                            <span class="cls-stat-value cls-stat-value--mint">{{ $classroom->completed_assignments_count ?? 0 }}</span>
                        </div>
                    </div>

                    <div class="cls-actions">
                        <a href="{{ route('classroom.show', $classroom->id) }}" class="cls-btn cls-btn--primary">
                            <i class="fas fa-arrow-up-right-from-square"></i> Open
                        </a>
                        <a href="{{ route('classroom.edit', $classroom->id) }}" class="cls-btn cls-btn--ghost">
                            <i class="fas fa-pen"></i> Edit
                        </a>
                        <form action="{{ route('classroom.destroy', $classroom->id) }}" method="POST"
                              onsubmit="return confirm('Delete this classroom? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cls-btn cls-btn--danger" aria-label="Delete classroom">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="cls-noresults" id="clsNoResults" hidden>
            <i class="fas fa-magnifying-glass"></i>
            No classrooms match your search.
        </div>
    @else
        {{-- Empty state --}}
        <div class="cls-empty">
            <span class="cls-empty-icon"><i class="fas fa-chalkboard"></i></span>
            <h2 class="cls-empty-title">No classrooms yet</h2>
            <p class="cls-empty-text">Create your first classroom to start inviting students and assigning Tajweed lessons.</p>
            <a href="{{ route('classroom.create') }}" class="cls-btn cls-btn--primary">
                <i class="fas fa-plus"></i> Create your first classroom
            </a>
        </div>
    @endif
</div>

<script>
(function () {
    window.clsToggleCode = function (id) {
        const value = document.getElementById('code-' + id);
        const real  = document.getElementById('real-code-' + id);
        const icon  = document.getElementById('icon-' + id);
        if (!value || !real || !icon) return;

        if (value.textContent === '••••••') {
            value.textContent = real.textContent;
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            value.textContent = '••••••';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    };

    window.clsFilter = function () {
        const term  = (document.getElementById('classroomSearch')?.value || '').toLowerCase().trim();
        const cards = Array.from(document.querySelectorAll('.cls-card'));
        let shown = 0;

        cards.forEach(function (card) {
            const match = card.dataset.name.includes(term) || card.dataset.description.includes(term);
            card.hidden = !match;
            if (match) shown++;
        });

        const counter = document.getElementById('classCount');
        if (counter) counter.textContent = shown;

        const noResults = document.getElementById('clsNoResults');
        if (noResults) noResults.hidden = shown !== 0;
    };

    window.clsSort = function () {
        const mode = document.getElementById('classroomSort').value;
        const container = document.getElementById('classroomsContainer');
        if (!container) return;

        const cards = Array.from(container.querySelectorAll('.cls-card'));
        cards.sort(function (a, b) {
            switch (mode) {
                case 'oldest':      return new Date(a.dataset.created) - new Date(b.dataset.created);
                case 'students':    return Number(b.dataset.students) - Number(a.dataset.students);
                case 'assignments': return Number(b.dataset.assignments) - Number(a.dataset.assignments);
                default:            return new Date(b.dataset.created) - new Date(a.dataset.created);
            }
        });
        cards.forEach(function (card) { container.appendChild(card); });
    };
})();
</script>
@endsection
