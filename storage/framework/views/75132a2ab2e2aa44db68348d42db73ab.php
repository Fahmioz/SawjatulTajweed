<?php $__env->startSection('title', $classroom->class_name); ?>
<?php $__env->startSection('user-role', (auth()->user()->role_id == 3 ? 'Teacher' : 'Student') . ' • ' . $classroom->class_name); ?>

<?php $__env->startSection('navigation'); ?>
    <?php if(auth()->user()->role_id == 3): ?>
        <?php echo $__env->make('partials.teacher-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php else: ?>
        <?php echo $__env->make('partials.student-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <style>
    /* High Contrast Card Styles */
    .class-item-card {
        display: flex; align-items: center; gap: 15px; padding: 15px; 
        background: #f9f9f9; border-radius: 12px; border: 2px solid #2a2a2a; 
        margin-bottom: 12px; transition: all 0.3s ease; text-decoration: none; color: inherit;
    }
    .class-item-card:hover { background: #fff; transform: translateX(5px); box-shadow: 5px 5px 0 #2a2a2a; }

    .class-icon-card { 
        width: 50px; height: 50px; background: linear-gradient(135deg, #0a5c36, #1abc9c); 
        border-radius: 12px; display: flex; align-items: center; justify-content: center; 
        font-size: 1.5rem; color: white; border: 2px solid #2a2a2a;
    }

    .class-details-card { flex: 1; }
    .class-details-card h4 { color: #000 !important; font-weight: 800; margin-bottom: 5px; font-size: 1.2rem; }
    .class-details-card p { color: #222 !important; font-size: 1.05rem; font-weight: 600; margin: 0; }
    
    .section-card-title { font-size: 1.6rem; color: #000 !important; font-weight: 800; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .empty-state { text-align: center; padding: 40px; color: #000; font-weight: 700; font-size: 1.1rem; }
    .empty-state i { font-size: 3rem; margin-bottom: 15px; display: block; opacity: 0.5; }
    </style>
    <!-- Classroom Header Banner (Like Student Welcome Banner) -->
    <div style="background: linear-gradient(135deg, #0a5c36, #1abc9c); border-radius: 25px; padding: 40px; margin-bottom: 30px; color: white; position: relative; overflow: hidden; box-shadow: 0 15px 35px rgba(10, 92, 54, 0.25); border: 3px solid #2a2a2a;">
        <div style="content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(\"data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='%23ffffff' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E\"); opacity: 0.4;"></div>
        <div style="position: relative; z-index: 2;">
            <?php if(auth()->user()->role_id != 3): ?>
                
                <a href="<?php echo e(route('student.classes')); ?>" 
                    style="position: absolute; top: 0; right: 0; padding: 12px 25px; background: linear-gradient(135deg, #ffd700, #ffed4e); color: #1a1a1a; border: 2px solid rgba(255, 215, 0, 0.8); border-radius: 50px; text-decoration: none; font-weight: 700; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 1.05rem; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3); z-index: 10;"
                    onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 215, 0, 0.5)'"
                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 215, 0, 0.3)'">
                    <i class="fas fa-arrow-left"></i> Back to My Classes
                </a>
            <?php else: ?>
                
                <div style="position: absolute; top: 0; right: 0; display: flex; gap: 12px; flex-wrap: wrap; z-index: 10;">
                    <a href="<?php echo e(route('classroom.index')); ?>" 
                        style="padding: 10px 20px; background: linear-gradient(135deg, #ffd700, #ffed4e); color: #1a1a1a; border: 2px solid rgba(255, 215, 0, 0.8); border-radius: 50px; text-decoration: none; font-weight: 700; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);"
                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 215, 0, 0.5)'"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 215, 0, 0.3)'">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    
                    <a href="<?php echo e(route('classroom.edit', $classroom->id)); ?>" 
                        style="padding: 10px 20px; background: linear-gradient(135deg, #ffd700, #ffed4e); color: #1a1a1a; border: 2px solid rgba(255, 215, 0, 0.8); border-radius: 50px; text-decoration: none; font-weight: 700; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);"
                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 215, 0, 0.5)'"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 215, 0, 0.3)'">
                        <i class="fas fa-edit"></i> Edit
                    </a>                   
                    
                    <a href="<?php echo e(route('assignment.create', $classroom->id)); ?>" 
                        style="padding: 10px 20px; background: linear-gradient(135deg, #ffd700, #ffed4e); color: #1a1a1a; border: 2px solid rgba(255, 215, 0, 0.8); border-radius: 50px; text-decoration: none; font-weight: 700; font-family: 'Cairo', sans-serif; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);"
                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(255, 215, 0, 0.5)'"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(255, 215, 0, 0.3)'">
                        <i class="fas fa-plus"></i> New Assignment
                    </a>
                </div>
            <?php endif; ?>

            <h1 style="margin: 0 0 15px 0; font-family: 'El Messiri', serif; font-size: 2.5rem; font-weight: 700; color: white; text-shadow: 0 2px 5px rgba(0, 0, 0, 0.3); padding-right: 250px;">
                <i class="fas fa-chalkboard-teacher"></i> <?php echo e($classroom->class_name); ?>

            </h1>
            <p style="margin: 0 0 30px 0; font-size: 1.25rem; opacity: 0.95; font-weight: 500; font-family: 'Cairo', sans-serif; line-height: 1.6; color: white;">
                <?php echo e($classroom->description ?? 'Manage your classroom students and assignments'); ?>

            </p>
            
            <!-- Stats Grid (Like Student Stats) -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px;">
                <?php if(auth()->user()->role_id == 3): ?>
                <div style="background: rgba(255, 255, 255, 0.2); border-radius: 15px; padding: 20px; backdrop-filter: blur(10px); border: 2px solid rgba(255, 255, 255, 0.3); text-align: center;">
                    <div style="font-size: 2.5rem; font-weight: 700; line-height: 1;"><?php echo e($classroom->students->count()); ?></div>
                    <div style="font-size: 0.95rem; opacity: 0.9; margin-top: 8px;">Students</div>
                </div>
                <?php else: ?>
                <?php $classTeacher = $classroom->teacher; ?>
                <div style="background: rgba(255, 255, 255, 0.2); border-radius: 15px; padding: 18px 22px; backdrop-filter: blur(10px); border: 2px solid rgba(255, 255, 255, 0.3); display: flex; align-items: center; gap: 16px; min-height: 100%;">
                    <?php if($classTeacher && $classTeacher->user && $classTeacher->user->profile_picture_url): ?>
                        <img src="<?php echo e($classTeacher->user->profile_picture_url); ?>" alt="<?php echo e($classTeacher->name); ?>"
                             style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 3px solid #ffd700; flex-shrink: 0;">
                    <?php else: ?>
                        <div style="width: 64px; height: 64px; border-radius: 50%; background: linear-gradient(135deg, #ffd700, #1abc9c); border: 3px solid #ffd700; display: flex; align-items: center; justify-content: center; font-size: 1.7rem; font-weight: 800; color: #fff; flex-shrink: 0;">
                            <?php echo e(strtoupper(substr($classTeacher->name ?? 'T', 0, 1))); ?>

                        </div>
                    <?php endif; ?>
                    <div style="min-width: 0;">
                        <div style="font-size: 1.25rem; font-weight: 800; line-height: 1.3; color: #fff; text-shadow: 0 1px 3px rgba(0,0,0,0.3);"><?php echo e($classTeacher->name ?? '—'); ?></div>
                        <div style="font-size: 1rem; opacity: 0.9; margin-top: 4px; color: #fff;">Teacher</div>
                    </div>
                </div>
                <?php endif; ?>
                <div style="background: rgba(255, 255, 255, 0.2); border-radius: 15px; padding: 20px; backdrop-filter: blur(10px); border: 2px solid rgba(255, 255, 255, 0.3); text-align: center;">
                    <div style="font-size: 2.5rem; font-weight: 700; line-height: 1; color: #ffd700;"><?php echo e($assignments->count()); ?></div>
                    <div style="font-size: 0.95rem; opacity: 0.9; margin-top: 8px;">Assignments</div>
                </div>
                <?php if(auth()->user()->role_id == 3): ?>
                <div style="background: rgba(255, 255, 255, 0.2); border-radius: 15px; padding: 20px; backdrop-filter: blur(10px); border: 2px solid rgba(255, 255, 255, 0.3); text-align: center;">
                    <div style="font-size: 1.6rem; font-weight: 700; line-height: 1; letter-spacing: 3px; font-family: 'JetBrains Mono', monospace;"><?php echo e($classroom->access_code); ?></div>
                    <div style="font-size: 0.95rem; opacity: 0.9; margin-top: 8px;">Access Code</div>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Two Column Layout for Teacher, Single Column for Student -->
    <div style="display: grid; grid-template-columns: <?php echo e(auth()->user()->role_id == 3 ? '1fr 1fr' : '1fr'); ?>; gap: 30px; margin-bottom: 30px;">
        <!-- Students Section (Teachers Only) -->
        <?php if(auth()->user()->role_id == 3): ?>
                <div style="background: white; border-radius: 15px; padding: 25px; border: 3px solid #2a2a2a; box-shadow: 0 10px 25px rgba(0,0,0,0.05);">                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #e0e0e0;">
                    <h3 class="section-card-title" style="margin: 0; font-family: 'El Messiri', serif; color: #000;">
                        <i class="fas fa-users"></i> Students (<?php echo e($classroom->students->count()); ?>)
                    </h3>
                </div>
                
                <?php if($classroom->students->count() > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <?php $__currentLoopData = $classroom->students; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $student): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div style="background: rgba(10, 92, 54, 0.05); border-radius: 12px; padding: 15px 20px; border: 2px solid rgba(10, 92, 54, 0.3); transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(10, 92, 54, 0.1);"
                            onmouseover="this.style.background='rgba(10, 92, 54, 0.1)'; this.style.borderColor='#0a5c36'"
                            onmouseout="this.style.background='rgba(10, 92, 54, 0.05)'; this.style.borderColor='rgba(10, 92, 54, 0.1)'">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(135deg, #0a5c36, #1abc9c); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 1.25rem;">
                                        <?php echo e(strtoupper(substr($student->name, 0, 1))); ?>

                                    </div>
                                    <div>
                                        <div style="font-weight: 600; color: #1a1a1a; font-family: 'Cairo', sans-serif;"><?php echo e($student->name); ?></div>
                                        <div style="font-size: 0.85rem; color: #666;"><?php echo e($student->email); ?></div>
                                    </div>
                                </div>
                                <?php
                                    $submissionCount = \App\Models\AssignmentSubmission::where('student_id', $student->id)
                                        ->whereHas('assignment', function($query) use ($classroom) {
                                            $query->where('class_id', $classroom->id);
                                        })->count();
                                    $gradedCount = \App\Models\AssignmentSubmission::where('student_id', $student->id)
                                        ->where('status', 'graded')
                                        ->whereHas('assignment', function($query) use ($classroom) {
                                            $query->where('class_id', $classroom->id);
                                        })->count();
                                ?>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="padding: 6px 15px; background: rgba(76, 175, 80, 0.1); color: #4caf50; border-radius: 50px; font-size: 0.85rem; font-weight: 600;">
                                        <?php echo e($submissionCount); ?> submission<?php echo e($submissionCount != 1 ? 's' : ''); ?>

                                    </span>
                                </div>
                            </div>
                            <a href="<?php echo e(route('teacher.student.submissions', ['classroom' => $classroom->id, 'student' => $student->id])); ?>" 
                                style="display: block; width: 100%; padding: 10px; background: linear-gradient(135deg, #0a5c36, #1abc9c); color: white; border-radius: 8px; text-align: center; text-decoration: none; font-weight: 600; font-size: 1.05rem; transition: all 0.3s ease;"
                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 5px 15px rgba(10, 92, 54, 0.3)'"
                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                                <i class="fas fa-clipboard-check"></i> View Submissions & Grade
                            </a>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 20px; color: #999;">
                    <div style="font-size: 3rem; margin-bottom: 15px;">👥</div>
                    <p style="margin: 0; font-size: 1.25rem; color: #666;">No students enrolled yet</p>
                    <p style="margin: 5px 0 0 0; font-size: 1.05rem; color: #999;">Share the access code to invite students</p>
                </div>
            <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Assignments Section -->
            <div style="background: white; border-radius: 15px; padding: 25px; border: 3px solid #2a2a2a; box-shadow: 0 10px 25px rgba(0,0,0,0.05);">            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #e0e0e0;">
                <h3 class="section-card-title" style="margin: 0; font-family: 'El Messiri', serif; color: #000;">
                    <i class="fas fa-tasks"></i> Assignments (<?php echo e($assignments->count()); ?>)
                </h3>
            </div>
            
            <?php if($assignments->count() > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <?php $__currentLoopData = $assignments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $assignment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="class-item-card" style="border-left: 4px solid #0a5c36;">
                            <div class="class-icon-card">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="class-details-card">
                                <h4 style="margin: 0 0 8px 0;"><?php echo e($assignment->surah); ?> (<?php echo e($assignment->start_verse); ?><?php echo e($assignment->end_verse ? '-' . $assignment->end_verse : ''); ?>)</h4>
                                <p style="display: flex; align-items: center; gap: 15px; font-size: 1.05rem;">
                                    <span><i class="far fa-calendar"></i> Due: <?php echo e(\Carbon\Carbon::parse($assignment->due_date)->format('M d, Y')); ?></span>
                                    <?php if(auth()->user()->role_id == 3): ?>
                                        <?php
                                            $submissionCount = \App\Models\AssignmentSubmission::where('assignment_id', $assignment->assignment_id)->count();
                                        ?>
                                        <span><i class="fas fa-file-alt"></i> <?php echo e($submissionCount); ?> submission<?php echo e($submissionCount != 1 ? 's' : ''); ?></span>
                                    <?php else: ?>
                                        <?php
                                            $studentSubmitted = isset($submissions[$assignment->assignment_id]);
                                        ?>
                                        <span style="color: <?php echo e($studentSubmitted ? '#2e7d32' : '#a93226'); ?>; font-weight: 600;">
                                            <i class="fas <?php echo e($studentSubmitted ? 'fa-check-circle' : 'fa-hourglass-half'); ?>"></i>
                                            <?php echo e($studentSubmitted ? 'Submitted' : 'Not submitted'); ?>

                                        </span>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span style="padding: 8px 16px; background: rgba(212, 175, 55, 0.15); color: #8a6d1a; border-radius: 12px; font-size: 1.05rem; font-weight: 700; white-space: nowrap;">
                                <?php echo e($assignment->total_marks); ?> pts
                            </span>
                            <div style="display: flex; gap: 10px; margin-left: auto;">
                                <a href="<?php echo e(route('assignment.show', $assignment->assignment_id)); ?>" style="padding: 10px 20px; background: white; color: #0a5c36; border: 2px solid #0a5c36; border-radius: 8px; text-align: center; text-decoration: none; font-weight: 700; font-size: 1.05rem; transition: all 0.3s ease;"
                                    onmouseover="this.style.background='#0a5c36'; this.style.color='white'"
                                    onmouseout="this.style.background='white'; this.style.color='#0a5c36'">
                                    View
                                </a>
                                <?php if(auth()->user()->role_id == 3): ?>
                                <a href="<?php echo e(route('assignment.edit', $assignment->assignment_id)); ?>" style="padding: 10px 20px; background: white; color: #ff9800; border: 2px solid #ff9800; border-radius: 8px; text-align: center; text-decoration: none; font-weight: 700; font-size: 1.05rem; transition: all 0.3s ease;"
                                    onmouseover="this.style.background='#ff9800'; this.style.color='white'"
                                    onmouseout="this.style.background='white'; this.style.color='#ff9800'">
                                    Edit
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard"></i>
                    <p style="margin: 0; font-size: 1.1rem;">No assignments yet</p>
                    <p style="margin: 5px 0 0 0; font-size: 1.05rem; color: #666; font-weight: 600;">Create your first assignment to get started</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\classroom\show.blade.php ENDPATH**/ ?>