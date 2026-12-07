<?php $__env->startSection('title', 'Register'); ?>

<?php $__env->startSection('modal-content'); ?>
<h2 style="text-align: center; margin-bottom: 30px; color: var(--primary-green); font-family: 'Reem Kufi Fun', sans-serif; font-size: 2rem;">Join TajTrainer</h2>

<form method="POST" action="<?php echo e(route('register')); ?>">
    <?php echo csrf_field(); ?>

    <!-- Role Selection - At Top -->
    <div class="form-group">
        <label for="user_type">I am a *</label>
        <select id="user_type" name="role_id" required onchange="toggleRoleFields()">
            <option value="">Select your role</option>
            <option value="2" <?php echo e(old('role_id') == '2' ? 'selected' : ''); ?>>Student</option>
            <option value="3" <?php echo e(old('role_id') == '3' ? 'selected' : ''); ?>>Teacher</option>
        </select>
        <?php $__errorArgs = ['role_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="form-group">
        <label for="name">Full Name *</label>
        <input id="name" type="text" name="name" value="<?php echo e(old('name')); ?>" required autocomplete="name" autofocus>
        <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="form-group">
        <label for="email">Email Address *</label>
        <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" required autocomplete="email">
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>


    <!-- Student-specific field -->
    <div class="form-group" id="student_level_field" style="display: none;">
        <label for="current_level">Current Level *</label>
        <select id="current_level" name="current_level">
            <option value="">Select your level</option>
            <option value="Beginner" <?php echo e(old('current_level') == 'Beginner' ? 'selected' : ''); ?>>Beginner</option>
            <option value="Intermediate" <?php echo e(old('current_level') == 'Intermediate' ? 'selected' : ''); ?>>Intermediate</option>
            <option value="Advanced" <?php echo e(old('current_level') == 'Advanced' ? 'selected' : ''); ?>>Advanced</option>
            <option value="Expert" <?php echo e(old('current_level') == 'Expert' ? 'selected' : ''); ?>>Expert</option>
        </select>
        <?php $__errorArgs = ['current_level'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div style="height:8px"></div>
        <label for="phone_student">Phone Number *</label>
        <input id="phone_student" type="tel" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="+60123456789">
        <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <!-- Teacher-specific field -->
    <div class="form-group" id="teacher_title_field" style="display: none;">
        <label for="title">Title *</label>
        <select id="title" name="title">
            <option value="">Select your title</option>
            <option value="Ustaz" <?php echo e(old('title') == 'Ustaz' ? 'selected' : ''); ?>>Ustaz</option>
            <option value="Sheikh" <?php echo e(old('title') == 'Sheikh' ? 'selected' : ''); ?>>Sheikh</option>
            <option value="Ustazah" <?php echo e(old('title') == 'Ustazah' ? 'selected' : ''); ?>>Ustazah</option>
        </select>
        <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div style="height:8px"></div>
        <label for="phone_teacher">Phone Number *</label>
        <input id="phone_teacher" type="tel" name="phone" value="<?php echo e(old('phone')); ?>" placeholder="+60123456789">
        <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="form-group">
        <label for="password">Password *</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="error-message"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    </div>

    <div class="form-group">
        <label for="password-confirm">Confirm Password *</label>
        <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>

    <button type="submit" class="submit-btn">Create Account</button>
</form>

<div class="form-footer">
    <p>Already have an account? <a href="<?php echo e(route('login')); ?>">Login here</a></p>
</div>

<script>
function toggleRoleFields() {
    const roleSelect = document.getElementById('user_type');
    const selectedRole = roleSelect.value;
    
    const studentLevelField = document.getElementById('student_level_field');
    const teacherTitleField = document.getElementById('teacher_title_field');
    const currentLevelSelect = document.getElementById('current_level');
    const titleSelect = document.getElementById('title');
    const phoneStudent = document.getElementById('phone_student');
    const phoneTeacher = document.getElementById('phone_teacher');
    
    // Hide both fields initially
    studentLevelField.style.display = 'none';
    teacherTitleField.style.display = 'none';
    
    // Remove required attribute from both
    currentLevelSelect.removeAttribute('required');
    titleSelect.removeAttribute('required');
    if (phoneStudent) phoneStudent.removeAttribute('required');
    if (phoneTeacher) phoneTeacher.removeAttribute('required');
    if (phoneStudent) phoneStudent.disabled = true;
    if (phoneTeacher) phoneTeacher.disabled = true;
    
    // Show and make required based on role
    if (selectedRole === '2') { // Student
        studentLevelField.style.display = 'block';
        currentLevelSelect.setAttribute('required', 'required');
        if (phoneStudent) phoneStudent.setAttribute('required', 'required');
        if (phoneStudent) phoneStudent.disabled = false;
    } else if (selectedRole === '3') { // Teacher
        teacherTitleField.style.display = 'block';
        titleSelect.setAttribute('required', 'required');
        if (phoneTeacher) phoneTeacher.setAttribute('required', 'required');
        if (phoneTeacher) phoneTeacher.disabled = false;
    }
}

// Run on page load to handle old values
document.addEventListener('DOMContentLoaded', function() {
    toggleRoleFields();
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/auth/register.blade.php ENDPATH**/ ?>