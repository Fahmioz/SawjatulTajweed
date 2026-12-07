<?php $__env->startSection('title', 'Forgot Password'); ?>

<?php $__env->startSection('modal-content'); ?>
<h2 style="text-align: center; margin-bottom: 18px; color: var(--primary-green); font-family: 'Reem Kufi Fun', sans-serif; font-size: 2rem;">Reset Password</h2>

<p style="text-align: center; margin-bottom: 20px; color: #555; font-family: 'El Messiri', sans-serif;">Enter your registered email address and we will send you a password reset link.</p>

<?php if(session('status')): ?>
    <div style="background: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; border-radius: 10px; padding: 10px 12px; margin-bottom: 18px; font-family: 'El Messiri', sans-serif;">
        <?php echo e(session('status')); ?>

    </div>
<?php endif; ?>

<form method="POST" action="<?php echo e(route('password.email')); ?>">
    <?php echo csrf_field(); ?>

    <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" required autocomplete="email" autofocus>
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

    <button type="submit" class="submit-btn">Send Password Reset Link</button>
</form>

<div class="form-footer">
    <p>Remembered your password? <a href="<?php echo e(route('login')); ?>">Back to Login</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\auth\passwords\email.blade.php ENDPATH**/ ?>