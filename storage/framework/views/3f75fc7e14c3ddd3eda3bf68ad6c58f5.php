<?php $__env->startSection('title', 'Assignment Details'); ?>
<?php $__env->startSection('user-role', (auth()->user()->role_id == 3 ? 'Teacher' : 'Student') . ' • Assignment Details'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php if(auth()->user()->role_id == 3): ?>
        <?php echo $__env->make('partials.teacher-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php else: ?>
        <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<style>
    html {
        font-size: 18px;
    }

    .page-header {
        background: linear-gradient(135deg, #0a5c36, #1abc9c);
        border-radius: 20px;
        padding: 30px;
        margin-bottom: 30px;
        color: white;
        border: 3px solid #2a2a2a;
        box-shadow: 0 10px 30px rgba(10, 92, 54, 0.2);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .page-header h1 {
        color: white;
        font-size: 2rem;
        margin: 0;
    }
    
    .header-actions {
        display: flex;
        gap: 12px;
        align-items: center;
    }
    
    .btn {
        height: 45px;
        padding: 0 20px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 3px solid #000000;
        white-space: nowrap;
    }

    .btn-back {
        background: rgba(255, 255, 255, 0.95); /* Slight transparency */
        color: #0a5c36;
        border: 3px solid #000000;
    }

    .btn-edit {
        background: #d4af37;
        color: #0a5c36;
        border: 3px solid #000000;
    }

    .btn-delete {
        background: #e74c3c;
        color: white;
        border: 3px solid #000000;
        /* Matches button height for form submission */
        font-family: inherit;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        opacity: 0.9;
    }    .detail-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        margin-bottom: 25px;
        box-shadow: 0 10px 25px rgba(10, 92, 54, 0.1);
        border: 3px solid #2a2a2a;
    }
    
    .detail-section {
        margin-bottom: 30px;
        padding: 25px;
        background: rgba(10, 92, 54, 0.05);
        border-radius: 12px;
        border: 2px solid #0a5c36;
    }
    
    .detail-section.gold {
        background: rgba(212, 175, 55, 0.1);
        border-color: #d4af37;
    }
    
    .section-title {
        color: #0a5c36;
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .section-title.gold {
        color: #8a6d1a;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }
    
    .info-item {
        display: flex;
        flex-direction: column;
    }
    
    .info-label {
        color: #555;
        font-size: 1rem;
        margin-bottom: 5px;
    }
    
    .info-value {
        color: #0a5c36;
        font-size: 1.25rem;
        font-weight: 600;
    }
    
    .rules-container {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .rule-badge {
        display: inline-block;
        background: rgba(212, 175, 55, 0.18);
        color: #8a6d1a;
        padding: 7px 16px;
        border-radius: 15px;
        font-size: 1rem;
        font-weight: 600;
        border: 2px solid #8a6d1a;
    }
    
    .material-info {
        padding: 20px;
        background: rgba(26, 188, 156, 0.1);
        border-radius: 10px;
        border: 2px solid #1abc9c;
    }
    
    .material-title {
        color: #1abc9c;
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 15px;
    }
    
    .material-links {
        display: flex;
        gap: 10px;
    }
    
    .material-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: #0a5c36;
        color: #d4af37;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .material-link:hover {
        background: #064e32;
    }
    
    .instructions-box {
        background: rgba(10, 92, 54, 0.1);
        padding: 20px;
        border-radius: 10px;
        border: 2px solid #0a5c36;
    }
    
    .instructions-text {
        color: #333;
        line-height: 1.6;
        white-space: pre-wrap;
    }

    .quran-verse-display {
        background: rgba(0, 0, 0, 0.05);
        padding: 24px;
        border-radius: 10px;
        direction: rtl;
        text-align: center;
        font-family: 'Amiri', serif;
        font-size: 2.3rem;
        font-weight: bold;
        color: #000000;
        line-height: 2.8;
    }

    .quran-verse-display tajweed {
        display: inline;
        font-weight: 700;
    }

    .quran-verse-display tajweed.ham_wasl { color: #2e7d32; }
    .quran-verse-display tajweed.laam_shamsiyah { color: #ef6c00; }
    .quran-verse-display tajweed.ikhafa { color: #1565c0; }
    .quran-verse-display tajweed.idgham_ghunnah { color: #7b1fa2; }
    .quran-verse-display tajweed.idgham_shafawi { color: #00897b; }
    .quran-verse-display tajweed.gunnah { color: #2e7d32; }
    .quran-verse-display tajweed.madda_obligatory,
    .quran-verse-display tajweed.madda_normal,
    .quran-verse-display tajweed.madda_permissible { color: #c62828; }
    .quran-verse-display tajweed.slnt { color: #6d4c41; }
    .quran-verse-display tajweed.end { color: #555555; }
    .quran-verse-display span.end {
        display: none;
    }
    
    .submission-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: rgba(212, 175, 55, 0.15);
        border: 2px solid #8a6d1a;
        border-radius: 20px;
        color: #8a6d1a;
        font-weight: 700;
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <h1>📝 Assignment Details</h1>
    <div class="header-actions">
        <?php if(auth()->user()->role_id == 2): ?>
            
            <?php if(isset($submission)): ?>
                <span class="btn" style="background: #00d4ff; color: #000000; border: 3px solid #000000; cursor: default; font-weight: 700;">
                    <i class="fas fa-check-circle" style="color: #006b00;"></i> Completed
                </span>
            <?php else: ?>
                <span class="btn" style="background: #ffaa00; color: #000000; border: 3px solid #000000; cursor: default; font-weight: 700;">
                    <i class="fas fa-clock" style="color: #8b4500;"></i> Pending
                </span>
            <?php endif; ?>
        <?php else: ?>
            
            <?php if($notSubmittedStudents->isEmpty()): ?>
                <span class="btn" style="background: #00d4ff; color: #000000; border: 3px solid #000000; cursor: default; font-weight: 700;">
                    <i class="fas fa-check-double" style="color: #006b00;"></i> All Submitted
                </span>
            <?php else: ?>
                <span class="btn" style="background: #ffaa00; color: #000000; border: 3px solid #000000; cursor: default; font-weight: 700;">
                    <i class="fas fa-tasks" style="color: #8b4500;"></i> In Progress
                </span>
            <?php endif; ?>
        <?php endif; ?>

        <a href="<?php echo e(route('classroom.show', $classroom->id)); ?>" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        
        <?php if(auth()->user()->role_id == 3): ?>
            <a href="<?php echo e(route('assignment.edit', $assignment->assignment_id)); ?>" class="btn btn-edit">
                <i class="fas fa-edit"></i> Edit
            </a>
            <form action="<?php echo e(route('assignment.destroy', $assignment->assignment_id)); ?>" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this assignment?')">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit" class="btn btn-delete">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Assignment Details Card -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
    
    <!-- LEFT COLUMN: Assignment Details -->
    <div class="detail-card">
    <!-- Quran Verse Section -->
    <div class="detail-section gold">
        <h4 class="section-title gold" style="font-size: 1.5rem;">
            <span>📖</span> Assigned Quran Verse
        </h4>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label" style="font-size: 1rem;">Surah</div>
                <div class="info-value" style="font-size: 1.3rem;"><?php echo e($assignment->surah); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label" style="font-size: 1rem;">Ayat From</div>
                <div class="info-value" style="font-size: 1.3rem;"><?php echo e($assignment->start_verse); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label" style="font-size: 1rem;">Ayat To</div>
                <div class="info-value" style="font-size: 1.3rem;"><?php echo e($assignment->end_verse ?? 'N/A'); ?></div>
            </div>
        </div>
        
        <?php if($assignment->tajweed_rules && count($assignment->tajweed_rules) > 0): ?>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid rgba(0, 0, 0, 0.2);">
                <div class="info-label" style="margin-bottom: 10px; font-size: 1rem;">✨ Focus on Tajweed Rules:</div>
                <div class="rules-container">
                    <?php $__currentLoopData = $assignment->tajweed_rules; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rule): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <span class="rule-badge" style="font-size: 1rem;"><?php echo e($rule); ?></span>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if($assignment->expected_recitation): ?>
            <?php
                $expectedRecitation = $assignment->expected_recitation;
                $hasTajweedMarkup = str_contains($expectedRecitation, '<tajweed') || str_contains($expectedRecitation, '<span class=end');
            ?>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid rgba(0, 0, 0, 0.2);">
                <div class="info-label" style="margin-bottom: 10px; font-size: 1rem;">📝 Expected Arabic Text:</div>
                <div class="quran-verse-display">
                    <?php if($hasTajweedMarkup): ?>
                        <?php echo $expectedRecitation; ?>

                    <?php else: ?>
                        <?php echo nl2br(e($expectedRecitation)); ?>

                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if($assignment->reference_audio_url): ?>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid rgba(212, 175, 55, 0.2);">
                <div class="info-label" style="margin-bottom: 10px; font-size: 1rem;">🎧 Reference Audio (Sheikh Alafasy):</div>
                <div style="margin-bottom: 15px;">
                    <?php if($assignment->start_verse != $assignment->end_verse): ?>
                        <p style="font-size: 0.9rem; color: #000000; margin-bottom: 5px; font-weight: 600;">
                            Verses <?php echo e($assignment->start_verse); ?> - <?php echo e($assignment->end_verse); ?> (Continuous Recitation)
                        </p>
                    <?php endif; ?>
                    <?php if(auth()->user()->role_id != 3): ?>
                        
                        <div oncontextmenu="return false;" style="user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none;">
                            <audio 
                                controls 
                                controlsList="nodownload noremoteplayback" 
                                oncontextmenu="return false;"
                                style="width: 100%; border-radius: 10px; pointer-events: auto;">
                                <?php if(str_starts_with($assignment->reference_audio_url, 'references/')): ?>
                                    <source src="<?php echo e(Storage::url($assignment->reference_audio_url)); ?>" type="audio/mpeg">
                                <?php else: ?>
                                    <source src="<?php echo e($assignment->reference_audio_url); ?>" type="audio/mpeg">
                                <?php endif; ?>
                                Your browser does not support the audio element.
                            </audio>
                        </div>
                        <p style="font-size: 0.85rem; color: #ff6b6b; margin-top: 8px; font-weight: 600;">
                            <i class="fas fa-info-circle"></i> Audio download is restricted for students
                        </p>
                    <?php else: ?>
                        
                        <audio controls style="width: 100%; border-radius: 10px;">
                            <?php if(str_starts_with($assignment->reference_audio_url, 'references/')): ?>
                                <source src="<?php echo e(Storage::url($assignment->reference_audio_url)); ?>" type="audio/mpeg">
                            <?php else: ?>
                                <source src="<?php echo e($assignment->reference_audio_url); ?>" type="audio/mpeg">
                            <?php endif; ?>
                            Your browser does not support the audio element.
                        </audio>
                    <?php endif; ?>
                </div>
                <p style="font-size: 0.9rem; color: #000000; margin-top: 10px; opacity: 0.7;">
                    Listen to the correct pronunciation before recording your own recitation.
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Reference Materials -->
    <?php if($assignment->material): ?>
        <div class="detail-section">
            <h4 class="section-title" style="font-size: 1.5rem;">
                <span>📚</span> Reference Materials
            </h4>
            <div class="material-info">
                <p class="material-title" style="font-size: 1.2rem;"><?php echo e($assignment->material->title); ?></p>

                <?php if($assignment->material->items && $assignment->material->items->count() > 0): ?>
                    <div style="display:flex; flex-direction:column; gap:10px; margin-top:12px;">
                        <?php $__currentLoopData = $assignment->material->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if($item->type === 'youtube' && $item->path): ?>
                                <?php
                                    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                    $videoId = $ytMatch[1] ?? null;
                                ?>
                                <?php if($videoId): ?>
                                <div style="border-radius:10px; overflow:hidden; border:2px solid #1abc9c; margin-bottom:4px;">
                                    <?php if($item->title): ?>
                                        <div style="padding:7px 12px; background:#f8f9fa; font-weight:600; font-size:0.9rem; color:#0a5c36;">
                                            <i class="fab fa-youtube" style="color:#e74c3c;"></i> <?php echo e($item->title); ?>

                                        </div>
                                    <?php endif; ?>
                                    <iframe width="100%" height="200"
                                        src="https://www.youtube.com/embed/<?php echo e($videoId); ?>"
                                        frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen style="display:block;"></iframe>
                                </div>
                                <?php endif; ?>
                            <?php elseif(in_array($item->type, ['file','image']) && $item->path): ?>
                                <a href="<?php echo e(asset('storage/' . $item->path)); ?>" target="_blank" class="material-link" style="font-size:1rem; display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-file-pdf" style="color:#e74c3c;"></i>
                                    <?php echo e($item->title ?: basename($item->path)); ?>

                                    <i class="fas fa-external-link-alt" style="font-size:0.8rem; margin-left:auto;"></i>
                                </a>
                            <?php elseif($item->type === 'url' && $item->path): ?>
                                <a href="<?php echo e($item->path); ?>" target="_blank" class="material-link" style="font-size:1rem; display:flex; align-items:center; gap:8px;">
                                    <i class="fas fa-link" style="color:#1abc9c;"></i>
                                    <?php echo e($item->title ?: $item->path); ?>

                                    <i class="fas fa-external-link-alt" style="font-size:0.8rem; margin-left:auto;"></i>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php else: ?>
                    <p style="color:#888; font-size:0.9rem; margin-top:8px;">No items attached to this material.</p>
                <?php endif; ?>

                <div class="material-links" style="margin-top:14px;">
                    <a href="<?php echo e(route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id])); ?>" class="material-link" style="font-size:1rem;">
                        📖 View Full Material
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Assignment Info -->
    <div class="info-grid" style="margin-top: 30px;">
        <div class="info-item">
            <div class="info-label" style="font-size: 1rem;">📅 Due Date</div>
            <div class="info-value" style="font-size: 1.2rem;"><?php echo e($assignment->due_date->format('F d, Y h:i A')); ?></div>
        </div>
        <div class="info-item">
            <div class="info-label" style="font-size: 1rem;">🎯 Total Marks</div>
            <div class="info-value" style="font-size: 1.2rem;"><?php echo e($assignment->total_marks); ?> points</div>
        </div>
        <div class="info-item">
            <div class="info-label" style="font-size: 1rem;">🎤 Submission Type</div>
            <div class="info-value" style="font-size: 1.2rem;">
                <span class="submission-badge" style="font-size: 1rem;">
                    <?php if($assignment->is_voice_submission): ?>
                        🎤 Voice Recording
                    <?php else: ?>
                        📝 Text Submission
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>
    </div> <!-- End LEFT COLUMN -->
    
    <!-- RIGHT COLUMN: Instructions + Your Submission -->
    <div style="display: flex; flex-direction: column; gap: 30px;">
    
    <!-- Instructions -->
    <div class="detail-card">
        <div class="detail-section">
            <h4 class="section-title" style="font-size: 1.5rem;">
                <span>📋</span> Instructions
            </h4>
            <div class="instructions-box">
                <p class="instructions-text" style="font-size: 1.1rem; line-height: 1.9;"><?php echo e($assignment->instructions); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Your Submission -->
    <div class="detail-card">
    <?php if(auth()->user()->role_id == 3): ?>
        <!-- Teacher View: Student Submission List -->
        <div class="detail-section">
            <h4 class="section-title" style="font-size: 1.5rem; margin-bottom: 20px;">
                <span>📋</span> Student Submissions Overview
            </h4>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div style="background: rgba(46, 204, 113, 0.1); border: 2px solid #27ae60; border-radius: 12px; padding: 20px;">
                    <h5 style="color: #27ae60; font-size: 1.2rem; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-check-circle"></i> Submitted (<?php echo e($submissions->count()); ?>)
                    </h5>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php if($submissions->isEmpty()): ?>
                            <p style="color: #999; font-size: 1rem; text-align: center; padding: 20px;">No submissions yet</p>
                        <?php else: ?>
                            <ul style="list-style: none; padding: 0; margin: 0;">
                                <?php $__currentLoopData = $submissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $submission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li style="padding: 12px 15px; margin-bottom: 8px; background: white; border-radius: 8px; border: 1px solid #27ae60; display: flex; align-items: center; gap: 10px;">
                                        <i class="fas fa-user-check" style="color: #27ae60; font-size: 1.1rem;"></i>
                                        <span style="flex: 1; color: #333; font-size: 1.05rem;"><?php echo e($submission->student->name ?? 'Unknown'); ?></span>
                                        <?php if($submission->score): ?>
                                            <span style="color: #8a6d1a; font-weight: 700; font-size: 1.05rem;"><?php echo e($submission->score->score); ?>/<?php echo e($assignment->total_marks); ?></span>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 0.9rem; font-style: italic;">Not graded</span>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="background: rgba(231, 76, 60, 0.1); border: 2px solid #e74c3c; border-radius: 12px; padding: 20px;">
                    <h5 style="color: #e74c3c; font-size: 1.2rem; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-exclamation-circle"></i> Due (<?php echo e($notSubmittedStudents->count()); ?>)
                    </h5>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php if($notSubmittedStudents->isEmpty()): ?>
                            <p style="color: #999; font-size: 1rem; text-align: center; padding: 20px;">All students submitted</p>
                        <?php else: ?>
                            <ul style="list-style: none; padding: 0; margin: 0;">
                                <?php $__currentLoopData = $notSubmittedStudents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $student): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <li style="padding: 12px 15px; margin-bottom: 8px; background: white; border-radius: 8px; border: 1px solid #e74c3c; display: flex; align-items: center; gap: 10px;">
                                        <i class="fas fa-user-times" style="color: #e74c3c; font-size: 1.1rem;"></i>
                                        <span style="flex: 1; color: #333; font-size: 1.05rem;"><?php echo e($student->name ?? 'Unknown'); ?></span>
                                        <span style="color: #e74c3c; font-size: 0.9rem; font-weight: 600;">Pending</span>
                                    </li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    <?php elseif(auth()->user()->role_id == 2 && isset($submission)): ?>
        <!-- Student View: Their Own Submission -->
        <div class="detail-section" style="background: rgba(46, 204, 113, 0.1); border-color: #27ae60;">
            <h4 class="section-title" style="color: #27ae60; font-size: 1.5rem;">
                <span>✅</span> Your Submission
            </h4>
            
            <div class="info-grid" style="margin-bottom: 25px;">
                <div class="info-item">
                    <div class="info-label" style="font-size: 1rem;">📅 Submitted At</div>
                    <div class="info-value" style="color: #27ae60; font-size: 1.2rem;"><?php echo e($submission->submitted_at ? $submission->submitted_at->format('F d, Y h:i A') : 'Processing...'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label" style="font-size: 1rem;">📊 Status</div>
                    <div class="info-value" style="color: #27ae60; font-size: 1.2rem;">
                        <span class="submission-badge" style="background: rgba(46, 204, 113, 0.2); border-color: #27ae60; color: #27ae60; font-size: 1rem;">
                            <?php echo e(ucfirst($submission->status ?? 'pending')); ?>

                        </span>
                    </div>
                </div>
                <?php if($submission->score): ?>
                    <div class="info-item">
                        <div class="info-label" style="font-size: 1rem;">🎯 Score</div>
                        <div class="info-value" style="color: #8a6d1a; font-size: 1.3rem;"><?php echo e($submission->score->score ?? 'Not graded'); ?> / <?php echo e($assignment->total_marks); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <?php if($submission->audio_file_path): ?>
                <div style="margin-bottom: 25px;">
                    <div class="info-label" style="margin-bottom: 12px; font-size: 1rem;">🎤 Your Recording</div>
                    <audio controls style="width: 100%; border-radius: 10px;">
                        <source src="<?php echo e(Storage::url($submission->audio_file_path)); ?>" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                </div>
            <?php endif; ?>

            <?php if($submission->transcription): ?>
                <div style="margin-bottom: 25px;">
                    <div class="info-label" style="margin-bottom: 12px; font-size: 1rem;">📝 Transcription</div>
                    <div class="instructions-box">
                        <p class="instructions-text" style="font-size: 1.25rem; font-family: 'Amiri', serif; direction: rtl; text-align: right;"><?php echo e($submission->transcription); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($submission->score && !empty($submission->score->feedback)): ?>
                <div style="margin-bottom: 25px;">
                    <div class="info-label" style="margin-bottom: 12px; font-size: 1rem;">💬 Teacher Feedback</div>
                    <div class="instructions-box" style="background: rgba(212, 175, 55, 0.12); border-color: #8a6d1a;">
                        <p class="instructions-text" style="font-size: 1.1rem; line-height: 1.9;"><?php echo e($submission->score->feedback); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if($submission->tajweed_analysis && is_array($submission->tajweed_analysis)): ?>
                <div>
                    <div class="info-label" style="margin-bottom: 12px; font-size: 1rem;">🎯 Tajweed Analysis</div>
                    <div style="background: white; padding: 25px; border-radius: 10px; border: 2px solid #27ae60;">
                        <?php $__currentLoopData = $submission->tajweed_analysis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div style="margin-bottom: 15px;">
                                <strong style="color: #0a5c36; font-size: 1rem;"><?php echo e(ucfirst(str_replace('_', ' ', $key))); ?>:</strong>
                                <span style="font-size: 1rem;"><?php echo e(is_array($value) ? json_encode($value) : $value); ?></span>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- No Submission Yet - Placeholder -->
        <div class="detail-section" style="background: rgba(149, 165, 166, 0.1); border-color: #95a5a6; text-align: center; padding: 60px 30px;">
            <div style="font-size: 5rem; margin-bottom: 20px; opacity: 0.4;">📝</div>
            <h4 style="color: #7f8c8d; font-size: 1.3rem; margin-bottom: 15px;">No Submission Yet</h4>
            <p style="color: #95a5a6; font-size: 1rem; line-height: 1.6; margin-bottom: 25px;">
                <?php if(auth()->user()->role_id == 2): ?>
                    Start recording your recitation to submit this assignment.
                <?php else: ?>
                    Waiting for student submission.
                <?php endif; ?>
            </p>
            <?php if(auth()->user()->role_id == 2): ?>
                <a href="<?php echo e(route('student.assignment.submit', $assignment->assignment_id)); ?>" 
                   style="display: inline-block; padding: 14px 30px; background: linear-gradient(135deg, #0a5c36, #1abc9c); color: white; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 1.25rem; transition: all 0.3s ease; box-shadow: 0 6px 20px rgba(10, 92, 54, 0.3);">
                    🎤 Start Recording
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </div>
    
</div> 

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\assignment\show.blade.php ENDPATH**/ ?>