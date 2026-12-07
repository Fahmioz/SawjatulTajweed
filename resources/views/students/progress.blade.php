@extends('layouts.student')

@section('title', 'My Progress')
@section('user-role', 'Learning analytics')

@section('content')
@php
    $accuracy = (float) ($overallProgress['accuracy'] ?? 0);
    $totalAttempts = (int) ($overallProgress['total_attempts'] ?? 0);
    $errorCount = (int) ($overallProgress['error_count'] ?? 0);
    $correctCount = (int) ($overallProgress['correct_count'] ?? 0);

    $isImproving = $improvementTrends['is_improving'] ?? false;
    $hasTrendData = $improvementTrends['has_data'] ?? false;
    $trendDirection = $improvementTrends['trend_direction'] ?? ($isImproving ? 'improving' : 'stable');
    $trendValue = abs($improvementTrends['accuracy_change'] ?? 0);
    $trend = $hasTrendData ? $trendDirection : 'stable';
    $trendClass = $trend === 'improving' ? 'trend-improving' : ($trend === 'declining' ? 'trend-declining' : 'trend-stable');
    $trendArrow = $trend === 'improving' ? '↗' : ($trend === 'declining' ? '↘' : '→');

    $recurringErrors = $recurringErrors ?? [];
    $topWeaknesses = $topWeaknesses ?? [];
@endphp

<div class="student-page progress-rebuild">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">LEARNING ANALYTICS</span>
            <h2>Progress</h2>
            <p>See where your recitation is improving and what to revisit next.</p>
        </div>
    </header>

    <section class="progress-summary" aria-label="Progress summary">
        <div class="progress-ring-card">
            <div class="progress-ring" aria-label="Overall accuracy {{ number_format($accuracy, 0) }} percent">
                <svg width="200" height="200" viewBox="0 0 200 200" aria-hidden="true">
                    <circle class="ring-track" cx="100" cy="100" r="90"></circle>
                    <circle id="overall-ring" class="ring-value" cx="100" cy="100" r="90"></circle>
                </svg>
                <div class="ring-center">
                    <strong>{{ number_format($accuracy, 0) }}%</strong>
                    <span>Accuracy</span>
                </div>
            </div>
            <div class="progress-summary-copy">
                <span class="student-page-eyebrow">LAST 30 DAYS</span>
                <h3>{{ $accuracy >= 80 ? 'Strong consistency' : ($accuracy > 0 ? 'Keep building' : 'Start your first session') }}</h3>
                <p>{{ $totalAttempts > 0 ? 'Your score combines recitation recognition, Tajweed analysis, and recent practice.' : 'Record a practice session to begin tracking your progress.' }}</p>
            </div>
        </div>
    </section>

    <section class="stats-grid progress-stats" aria-label="Progress totals">
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-chart-line"></i></span>
            <div class="stat-value">{{ number_format($accuracy, 1) }}%</div>
            <div class="stat-label">Overall accuracy</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-microphone"></i></span>
            <div class="stat-value">{{ $totalAttempts }}</div>
            <div class="stat-label">Total attempts</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-triangle-exclamation"></i></span>
            <div class="stat-value">{{ $errorCount }}</div>
            <div class="stat-label">Errors logged</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-circle-check"></i></span>
            <div class="stat-value">{{ $correctCount }}</div>
            <div class="stat-label">Correct rules</div>
        </div>
    </section>

    <section class="progress-panels">
        <div class="modern-card progress-panel">
            <div class="section-header">
                <div class="icon-badge"><i class="fas fa-arrow-trend-up"></i></div>
                <div><h3 class="section-title">Trend</h3><p>Week-on-week movement</p></div>
            </div>

            <div class="trend-panel {{ $trendClass }}">
                <span class="trend-arrow" aria-hidden="true">{{ $trendArrow }}</span>
                <div>
                    <strong class="trend-value">{{ number_format($trendValue, 1) }}%</strong>
                    <div class="trend-label">{{ $hasTrendData ? ucfirst($trend) . ' this week' : 'Not enough data yet' }}</div>
                </div>
            </div>

            <div class="current-week">
                <span>Current week</span>
                <strong>{{ number_format($improvementTrends['current_week_accuracy'] ?? 0, 1) }}%</strong>
            </div>

            @if(count($recurringErrors) > 0)
                <div class="subsection">
                    <h4><i class="fas fa-rotate"></i> Recurring errors</h4>
                    <div class="error-list">
                        @foreach($recurringErrors as $error)
                            <article class="error-card">
                                <div class="error-card-head">
                                    <b>{{ $error->rule_name ?? 'Unknown rule' }}</b>
                                    <span>{{ $error->occurrences ?? 0 }}×</span>
                                </div>
                                <p>{{ $error->issue_description ?? 'Practice this rule more.' }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="modern-card progress-panel focus-panel">
            <div class="section-header">
                <div class="icon-badge"><i class="fas fa-bullseye"></i></div>
                <div><h3 class="section-title">Focus areas</h3><p>Rules that need more practice</p></div>
            </div>

            @if(count($topWeaknesses) > 0)
                <div class="focus-list">
                    @foreach($topWeaknesses as $weakness)
                        @php
                            $attempts = (int) ($weakness->total_attempts ?? 0);
                            $failRate = (float) ($weakness->fail_rate ?? 0);
                            $score = $attempts > 0 ? round(100 - $failRate, 1) : 0;
                            $focusTone = $score >= 70 ? 'focus-high' : ($score >= 50 ? 'focus-mid' : 'focus-low');
                            $barWidth = max(0, min(100, $score));
                        @endphp
                        <article class="focus-item {{ $focusTone }}">
                            <div class="focus-item-head">
                                <span class="weakness-name">{{ $weakness->rule_name ?? 'Rule' }}</span>
                                <strong>{{ $score }}%</strong>
                            </div>
                            <div class="focus-type">{{ ucfirst($weakness->error_type ?? 'Practice') }}</div>
                            <div class="focus-meter"><span style="width: {{ $barWidth }}%"></span></div>
                            <div class="focus-meta">
                                <span><i class="fas fa-tasks"></i> {{ $attempts }} attempts</span>
                                <span><i class="fas fa-circle-xmark"></i> {{ round($failRate, 1) }}% errors</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-face-smile empty-state-icon"></i>
                    <h3>No significant weaknesses</h3>
                    <p>Keep up the excellent work!</p>
                </div>
            @endif
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var overallRing = document.getElementById('overall-ring');
    if (!overallRing) return;
    var progressValue = {{ number_format($accuracy, 0) }};
    var circumference = 2 * Math.PI * 90;
    var offset = circumference - (progressValue / 100) * circumference;
    window.setTimeout(function () { overallRing.style.strokeDashoffset = offset; }, 500);
});
</script>
@endsection
