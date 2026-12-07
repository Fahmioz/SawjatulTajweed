<?php $__env->startSection('title', 'View Submission'); ?>
<?php $__env->startSection('user-role', 'Student • View Submission'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    .back-button {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #1a1a1a;
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
        padding: 12px 24px;
        border-radius: 50px;
        background: #d4af37;
        border: 3px solid #b8860b;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        white-space: nowrap;
    }
    
    .back-button:hover {
        background: #ffcc33;
        transform: translateY(-2px);
    }
    
    .assignment-header {
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        border: 3px solid #2a2a2a;
        box-shadow: 0 10px 30px rgba(10, 92, 54, 0.2);
        display: flex;
        justify-content: space-between;
        align-items: start;
        position: relative;
        overflow: visible;
    }
    
    .header-content {
        flex: 1;
    }
    
    .header-content h1 {
        color: white;
        font-size: 2rem;
        margin-bottom: 10px;
    }
    
    .header-content p {
        opacity: 0.9;
        font-size: 1.05rem;
        margin: 0;
    }
    
    .status-badge {
        padding: 12px 24px;
        border-radius: 15px;
        font-weight: 700;
        font-size: 1.1rem;
        display: inline-block;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    .status-graded {
        background: #4caf50;
        color: white;
    }
    
    .status-pending {
        background: #ff9800;
        color: white;
    }
    
    .submitted-date {
        color: white;
        opacity: 0.8;
        font-size: 0.9rem;
        margin-top: 8px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .info-card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(10, 92, 54, 0.1);
        border: 3px solid #2a2a2a;
    }
    
    .info-label {
        color: #666;
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .info-value {
        color: #0a5c36;
        font-size: 1.1rem;
        font-weight: 700;
    }
    
    .info-value.score {
        color: #4caf50;
        font-size: 1.5rem;
    }
    
    .content-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        margin-bottom: 25px;
        box-shadow: 0 5px 15px rgba(10, 92, 54, 0.1);
        border: 3px solid #2a2a2a;
    }
    
    .card-title {
        color: #0a5c36;
        font-size: 1.3rem;
        font-weight: 700;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .text-content {
        color: #333;
        line-height: 1.8;
        white-space: pre-wrap;
    }
    
    .audio-player {
        width: 100%;
        margin-top: 15px;
        outline: none;
        border-radius: 10px;
    }
    
    .audio-info {
        display: flex;
        gap: 15px;
        align-items: center;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid rgba(10, 92, 54, 0.1);
    }
    
    .audio-filename {
        font-size: 0.85rem;
        color: #666;
        flex: 1;
    }
    
    .download-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #d4af37;
        color: #0a5c36;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .download-btn:hover {
        background: #c19b2e;
    }
    
    .transcription-box {
        background: rgba(10, 92, 54, 0.05);
        padding: 20px;
        border-radius: 10px;
        border: 2px solid #0a5c36;
        margin-top: 20px;
    }
    
    .transcription-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 15px;
    }
    
    .transcription-title {
        color: #0a5c36;
        font-weight: 700;
        font-size: 1rem;
    }
    
    .ai-badge {
        background: rgba(212, 175, 55, 0.2);
        color: #d4af37;
        padding: 4px 12px;
        border-radius: 10px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .transcription-text {
        color: #333;
        line-height: 1.8;
        direction: rtl;
        text-align: right;
    }
    
    .analysis-section {
        background: white;
        padding: 25px;
        border-radius: 15px;
        border: 3px solid #2a2a2a;
        margin-bottom: 25px;
        box-shadow: 0 5px 15px rgba(10, 92, 54, 0.1);
    }
    
    .analysis-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid rgba(10, 92, 54, 0.1);
    }
    
    .score-badge {
        font-size: 3rem;
        font-weight: 700;
        color: #0a5c36;
    }
    
    .score-details h3 {
        color: #d4af37;
        font-size: 1.5rem;
        margin-bottom: 5px;
    }
    
    .score-feedback {
        color: #666;
        line-height: 1.6;
    }
    
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    
    .metric-card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        border: 2px solid rgba(10, 92, 54, 0.2);
        text-align: center;
    }
    
    .metric-icon {
        font-size: 1.5rem;
        margin-bottom: 10px;
    }
    
    .metric-title {
        color: #0a5c36;
        font-weight: 600;
        font-size: 0.9rem;
        margin-bottom: 8px;
    }
    
    .metric-value {
        font-size: 2rem;
        font-weight: 700;
        color: #4caf50;
    }
    
    .metric-subtitle {
        color: #666;
        font-size: 0.8rem;
        margin-top: 5px;
    }
    
    .feedback-card {
        background: white;
        padding: 25px;
        border-radius: 15px;
        border: 2px solid rgba(26, 188, 156, 0.3);
        margin-bottom: 25px;
    }
    
    .feedback-title {
        color: #1abc9c;
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .feedback-text {
        color: #333;
        line-height: 1.8;
    }
    
    .material-card {
        background: rgba(26, 188, 156, 0.05);
        padding: 20px;
        border-radius: 12px;
        border: 2px solid #1abc9c;
    }
    
    .material-title {
        color: #1abc9c;
        font-weight: 600;
        margin-bottom: 15px;
    }
    
    .material-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #1abc9c;
        color: white;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .material-link:hover {
        background: #16a085;
    }
</style>

<!-- Assignment Header -->
<div class="assignment-header">
    <a href="<?php echo e(route('classroom.show', $assignment->class_id)); ?>" class="back-button" style="position: absolute; top: 20px; right: 30px; z-index: 10;">
        <i class="fas fa-arrow-left"></i> Back to Classroom
    </a>
    
    <div class="header-content">
        <h1>
            <?php if($assignment->surah): ?>
                📖 <?php echo e($assignment->surah); ?> (<?php echo e($assignment->start_verse); ?><?php if($assignment->end_verse): ?>-<?php echo e($assignment->end_verse); ?><?php endif; ?>)
            <?php else: ?>
                <?php echo e($assignment->material ? $assignment->material->title : 'Assignment'); ?>

            <?php endif; ?>
        </h1>
        <p><?php echo e($assignment->classroom->class_name); ?></p>
    </div>
    <div style="text-align: right; margin-top: 50px;">
        <?php
            $score = \App\Models\Score::where('assignment_id', $assignment->assignment_id)
                                     ->where('user_id', Auth::id())
                                     ->first();
        ?>
        <?php if($score): ?>
            <div class="status-badge status-graded">
                🏆 Your Score: <?php echo e($score->score); ?>/<?php echo e($assignment->total_marks); ?>

            </div>
        <?php else: ?>
            <div class="status-badge status-pending">
                ⏳ Awaiting Grading
            </div>
        <?php endif; ?>
        <div class="submitted-date">
            Submitted: <?php echo e($submission->submitted_at->format('M d, Y h:i A')); ?>

        </div>
    </div>
</div>

<!-- Info Grid -->
<div class="info-grid">
    <div class="info-card">
        <div class="info-label"><i class="fas fa-calendar"></i> Due Date</div>
        <div class="info-value"><?php echo e($assignment->due_date->format('M d, Y h:i A')); ?></div>
    </div>
    <div class="info-card">
        <div class="info-label"><i class="fas fa-trophy"></i> Total Marks</div>
        <div class="info-value"><?php echo e($assignment->total_marks); ?> points</div>
    </div>
</div>

<!-- Text Submission -->
<?php if($submission->text_submission): ?>
<div class="content-card">
    <h3 class="card-title">📄 Your Written Response</h3>
    <p class="text-content"><?php echo e($submission->text_submission); ?></p>
</div>
<?php endif; ?>

<!-- Audio Submission -->
<?php if($submission->audio_file_path): ?>
<div class="content-card">
    <h3 class="card-title">🎤 Audio Recording</h3>
    <?php
        $audioUrl = \Storage::url($submission->audio_file_path);
        $audioExt = pathinfo($submission->audio_file_path, PATHINFO_EXTENSION);
        $mimeTypes = [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'webm' => 'audio/webm',
            'm4a' => 'audio/mp4',
            'ogg' => 'audio/ogg',
        ];
        $detectedMime = $mimeTypes[strtolower($audioExt)] ?? 'audio/mpeg';
    ?>
    <audio controls preload="auto" class="audio-player" src="<?php echo e($audioUrl); ?>">
        <source src="<?php echo e($audioUrl); ?>" type="<?php echo e($detectedMime); ?>">
        Your browser does not support the audio element.
    </audio>
    <div class="audio-info">
        <div class="audio-filename">
            📁 <?php echo e(basename($submission->audio_file_path)); ?>

        </div>
        <a href="<?php echo e($audioUrl); ?>" download="<?php echo e(basename($submission->audio_file_path)); ?>" class="download-btn">
            <i class="fas fa-download"></i> Download
        </a>
    </div>
    
    <?php if($submission->transcription): ?>
    <?php
        $analysisForTranscription = is_string($submission->tajweed_analysis)
            ? json_decode($submission->tajweed_analysis, true)
            : ($submission->tajweed_analysis ?? []);

        // Restore diacritics for display only by aligning to the expected text.
        $transcriptionDisplay = $submission->transcription;
        $expectedRestore = $analysisForTranscription['expected_text'] ?? '';
        if ($expectedRestore === '') {
            $expectedRestore = preg_replace('/<[^>]+>/u', ' ', (string) ($submission->assignment->expected_recitation ?? ''));
        }
        $expectedRestore = html_entity_decode($expectedRestore, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $expectedRestore = preg_replace('/[\x{0660}-\x{0669}0-9]/u', '', $expectedRestore);
        $expectedRestore = preg_replace('/\s+/u', ' ', trim($expectedRestore));

        if ($expectedRestore !== '') {
            $normRestore = static function ($s) {
                $s = html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $s);
                $s = str_replace('ـ', '', $s);
                $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
                $s = str_replace(['ى'], 'ي', $s);
                $s = str_replace('ة', 'ه', $s);
                return preg_replace('/[^\p{Arabic}]/u', '', $s);
            };
            $diacByNorm = [];
            foreach (preg_split('/\s+/u', trim($expectedRestore)) as $ew) {
                if ($ew === '') {
                    continue;
                }
                $n = $normRestore($ew);
                if ($n !== '' && !isset($diacByNorm[$n])) {
                    $diacByNorm[$n] = $ew;
                }
            }
            $restoredTokens = [];
            foreach (preg_split('/\s+/u', trim($transcriptionDisplay)) as $tok) {
                if ($tok === '') {
                    continue;
                }
                if ($tok === '۝' || str_contains($tok, '۝')) {
                    $restoredTokens[] = $tok;
                    continue;
                }
                $n = $normRestore($tok);
                if (isset($diacByNorm[$n])) {
                    $restoredTokens[] = $diacByNorm[$n];
                    continue;
                }
                $best = '';
                $bestScore = 0;
                foreach ($diacByNorm as $en => $ew) {
                    similar_text($n, $en, $p);
                    if ($p > $bestScore && $p >= 60) {
                        $bestScore = $p;
                        $best = $ew;
                    }
                }
                $restoredTokens[] = $best !== '' ? $best : $tok;
            }
            $transcriptionDisplay = implode(' ', $restoredTokens);
        }

        $pauseMarkerCount = $analysisForTranscription['pause_markers']['count'] ?? 0;
    ?>
    <div class="transcription-box">
        <div class="transcription-header">
            <span class="transcription-title">📝 AI Transcription</span>
            <span class="ai-badge">Whisper (Tarteel AI model)</span>
        </div>
        <p class="transcription-text"><?php echo e($transcriptionDisplay); ?></p>
        <?php if($pauseMarkerCount > 0): ?>
            <div style="margin-top: 10px; font-size: 0.85rem; color: #0a5c36;">
                Note: The symbol ۝ marks a pause in your recitation and does not reduce word accuracy.
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Tajweed Analysis -->
<?php if($submission->tajweed_analysis): ?>
    <?php
        $analysis = is_string($submission->tajweed_analysis) 
            ? json_decode($submission->tajweed_analysis, true) 
            : $submission->tajweed_analysis;
    ?>
    
    <?php if(isset($analysis['overall_score'])): ?>
    <?php
        $overall = $analysis['overall_score'];
        $wordAccuracy = $overall['word_accuracy'] ?? ($analysis['text_accuracy'] ?? null);
        $referenceSimilarity = $overall['reference_similarity'] ?? null;
        $tajweedRulesScore = $overall['tajweed_rules_score'] ?? null;
    ?>
    <div class="analysis-section">
        <div class="analysis-header">
            <div class="score-badge"><?php echo e($analysis['overall_score']['score'] ?? 0); ?>%</div>
            <div class="score-details">
                <h3>✨ Tajweed Analysis Results</h3>
                <p class="score-feedback"><?php echo e($analysis['overall_score']['feedback'] ?? 'Analysis complete'); ?></p>
            </div>
        </div>
        
        <?php if($wordAccuracy !== null || $tajweedRulesScore !== null || $referenceSimilarity !== null || isset($analysis['madd_analysis']) || isset($analysis['idgham_bila_ghunnah_analysis']) || isset($analysis['idgham_bi_ghunnah_analysis'])): ?>
        <div class="metrics-grid">
            <?php if($tajweedRulesScore !== null): ?>
            <div class="metric-card">
                <div class="metric-icon">📘</div>
                <div class="metric-title">Tajweed Rules Score</div>
                <div class="metric-value"><?php echo e(number_format($tajweedRulesScore, 2)); ?>%</div>
                <div class="metric-subtitle">Main grading component (75%)</div>
            </div>
            <?php endif; ?>

            <?php if($wordAccuracy !== null): ?>
            <div class="metric-card">
                <div class="metric-icon">📖</div>
                <div class="metric-title">Word Accuracy</div>
                <div class="metric-value"><?php echo e(number_format($wordAccuracy, 2)); ?>%</div>
                <div class="metric-subtitle">Word-level precision (20%)</div>
            </div>
            <?php endif; ?>

            <?php if($referenceSimilarity !== null): ?>
            <div class="metric-card">
                <div class="metric-icon">🎵</div>
                <div class="metric-title">Reference Similarity</div>
                <div class="metric-value"><?php echo e(number_format($referenceSimilarity, 2)); ?>%</div>
                <div class="metric-subtitle">Rhythm/tone alignment (5%)</div>
            </div>
            <?php endif; ?>
            
            <?php
                $ruleCards = [
                    [
                        'key' => 'madd_analysis',
                        'icon' => '📏',
                        'title' => 'Madd (Elongation)',
                        'color' => '#d4af37',
                        'correct_key' => 'correct_elongations',
                        'total_key' => 'total_elongations',
                    ],
                    [
                        'key' => 'idgham_bila_ghunnah_analysis',
                        'icon' => '🔡',
                        'title' => 'Idgham Bila Ghunnah',
                        'color' => '#ff9800',
                        'correct_key' => 'correct_pronunciation',
                        'total_key' => 'total_occurrences',
                    ],
                    [
                        'key' => 'idgham_bi_ghunnah_analysis',
                        'icon' => '🌀',
                        'title' => 'Idgham Bi Ghunnah',
                        'color' => '#1abc9c',
                        'correct_key' => 'correct_pronunciation',
                        'total_key' => 'total_occurrences',
                    ],
                ];
            ?>

            <?php $__currentLoopData = $ruleCards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ruleCard): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(isset($analysis[$ruleCard['key']])): ?>
                    <?php
                        $ruleData = $analysis[$ruleCard['key']];
                        $isApplicable = $ruleData['rule_applicable'] ?? true;
                    ?>
                    <div class="metric-card">
                        <div class="metric-icon"><?php echo e($ruleCard['icon']); ?></div>
                        <div class="metric-title"><?php echo e($ruleCard['title']); ?></div>
                        <div class="metric-value" style="color: <?php echo e($ruleCard['color']); ?>;"><?php echo e($ruleData['percentage'] ?? 0); ?>%</div>
                        <div class="metric-subtitle">
                            <?php if($isApplicable): ?>
                                <?php echo e($ruleData[$ruleCard['correct_key']] ?? 0); ?>/<?php echo e($ruleData[$ruleCard['total_key']] ?? 0); ?> correct
                            <?php else: ?>
                                Not present in the verse
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>

<!-- Teacher Feedback -->
<?php if($submission->teacher_feedback || (isset($score) && $score && $score->feedback)): ?>
<div class="feedback-card">
    <h3 class="feedback-title">👨‍🏫 Teacher Feedback</h3>
    <p class="feedback-text"><?php echo e($submission->teacher_feedback ?? $score->feedback ?? 'No feedback yet.'); ?></p>
</div>
<?php endif; ?>

<!-- Assignment Material -->
<?php if($assignment->material): ?>
<div class="content-card">
    <div class="material-card">
        <h4 class="material-title">📚 Assignment Material: <?php echo e($assignment->material->title); ?></h4>
        <a href="<?php echo e(route('student.material.show', $assignment->material->material_id)); ?>" class="material-link">
            View Material <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\assignment\view.blade.php ENDPATH**/ ?>