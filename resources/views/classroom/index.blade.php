@extends('layouts.student')

@section('title', 'My Classes')
@section('user-role', 'Student • My Classes')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<div class="student-page student-classes-page">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">YOUR CLASSROOMS</span>
            <h2>My Classes</h2>
            <p>Track your enrolled classes, assignments, teachers, and classmates in one place.</p>
        </div>
        <span class="stat-badge"><i class="fas fa-users"></i> <span id="classCountLabel">{{ $student->classrooms->count() }} Active</span></span>
    </header>

    <div class="classes-layout">
        <section class="modern-card classes-panel">
            <div class="classes-toolbar">
                <div>
                    <h3>Enrolled classes</h3>
                    <p>Search by class name or teacher, then sort your newest or oldest classes.</p>
                </div>
                <div class="classes-toolbar-filters">
                    <input type="text" id="classSearch" placeholder="Search classes..." aria-label="Search classes" onkeyup="filterClasses()">
                    <select id="classSort" aria-label="Sort classes" onchange="sortClasses()">
                        <option value="newest">Newest first</option>
                        <option value="oldest">Oldest first</option>
                    </select>
                </div>
            </div>

            @if($student->classrooms->isEmpty())
                <div class="empty-state">
                    <i class="fas fa-chalkboard-teacher empty-state-icon"></i>
                    <h3>No classes yet</h3>
                    <p>Use the access code from your teacher to enroll in your first class.</p>
                </div>
            @else
                <div class="class-list" id="classesContainer">
                    @foreach($student->classrooms as $classroom)
                        <article
                            class="class-card"
                            data-classroom-name="{{ strtolower($classroom->class_name) }}"
                            data-teacher-name="{{ strtolower($classroom->teacher->name ?? '') }}"
                            data-enrolled-date="{{ $classroom->pivot->date_joined ?? $classroom->pivot->created_at ?? $classroom->created_at ?? '' }}"
                        >
                            <div class="class-card-top">
                                <div>
                                    <h3>{{ $classroom->class_name }}</h3>
                                    <p>{{ $classroom->description ?? 'No description available' }}</p>
                                </div>
                                <div class="class-card-actions">
                                    <a href="{{ route('classroom.show', $classroom->id) }}" class="btn-view-class">
                                        View class <i class="fas fa-arrow-right"></i>
                                    </a>
                                    <form
                                        class="class-leave-form"
                                        method="POST"
                                        action="{{ route('classroom.leave', $classroom->id) }}"
                                        data-page-loader
                                        onsubmit="return confirm('Are you sure you want to leave this class? You will need a new access code to rejoin.');"
                                    >
                                        @csrf
                                        <button type="submit" class="btn-leave-class"><i class="fas fa-sign-out-alt"></i> Leave</button>
                                    </form>
                                </div>
                            </div>

                            <div class="class-meta">
                                <span class="stat-badge"><i class="fas fa-chalkboard-teacher"></i> {{ $classroom->teacher->name ?? 'Unknown' }}</span>
                                <span class="stat-badge"><i class="fas fa-users"></i> {{ $classroom->students->count() }} Students</span>
                                <span class="stat-badge"><i class="fas fa-tasks"></i> {{ $classroom->assignments->count() }} Assignments</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="modern-card enroll-panel">
            <span class="enroll-kicker">JOIN A CLASS</span>
            <h2>Enroll in class</h2>
            <p>Enter your teacher's access code and start learning immediately.</p>

            <form class="enroll-form" method="POST" action="{{ route('student.enroll') }}" data-page-loader>
                @csrf
                <label for="access_code">Access code <span style="color:#b42318">*</span></label>
                <input
                    type="text"
                    id="access_code"
                    name="access_code"
                    value="{{ old('access_code') }}"
                    placeholder="XXXXXX"
                    required
                    maxlength="6"
                >
                <button type="submit" class="btn-enroll"><i class="fas fa-graduation-cap"></i> Join class</button>
            </form>

            <div class="enroll-note">
                <i class="fas fa-info-circle"></i> Ask your teacher for the unique 6-digit access code.
            </div>

            <div class="info-box">
                <b>How to enroll</b>
                <ol style="margin:10px 0 0 18px; padding:0;">
                    <li>Get the access code</li>
                    <li>Enter it above</li>
                    <li>Join your class</li>
                    <li>Open assignments</li>
                </ol>
            </div>
        </aside>
    </div>
</div>

<script>
function filterClasses() {
    const value = document.getElementById('classSearch').value.toLowerCase().trim();
    const container = document.getElementById('classesContainer');
    if (!container) return;

    const cards = Array.from(container.querySelectorAll('.class-card'));
    let visibleCount = 0;

    cards.forEach(card => {
        const className = card.getAttribute('data-classroom-name') || '';
        const teacherName = card.getAttribute('data-teacher-name') || '';
        const match = className.includes(value) || teacherName.includes(value);
        card.style.display = match ? '' : 'none';
        if (match) visibleCount++;
    });

    const countLabel = document.getElementById('classCountLabel');
    if (countLabel) {
        countLabel.textContent = value === ''
            ? `${cards.length} Active`
            : `${visibleCount} of ${cards.length}`;
    }
}

function sortClasses() {
    const sortValue = document.getElementById('classSort').value;
    const container = document.getElementById('classesContainer');
    if (!container) return;

    const cards = Array.from(container.querySelectorAll('.class-card'));
    cards.sort((a, b) => {
        const dateA = new Date(a.getAttribute('data-enrolled-date') || 0);
        const dateB = new Date(b.getAttribute('data-enrolled-date') || 0);
        return sortValue === 'newest' ? dateB - dateA : dateA - dateB;
    });

    cards.forEach(card => container.appendChild(card));
}

document.addEventListener('DOMContentLoaded', function() {
    const savedSort = localStorage.getItem('classSort');
    if (savedSort && document.getElementById('classSort')) {
        document.getElementById('classSort').value = savedSort;
        sortClasses();
    }
});
</script>
@endsection
