<?php $__env->startSection('title', 'Set New Password'); ?>

<?php $__env->startSection('modal-content'); ?>
<h2 style="text-align: center; margin-bottom: 18px; color: var(--primary-green); font-family: 'Reem Kufi Fun', sans-serif; font-size: 2rem;">Set New Password</h2>

<p style="text-align: center; margin-bottom: 20px; color: #555; font-family: 'El Messiri', sans-serif;">Create a new password for your TajTrainer account.</p>

<form method="POST" action="<?php echo e(route('password.update')); ?>">
    <?php echo csrf_field(); ?>

    <input type="hidden" name="token" value="<?php echo e($token); ?>">

    <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" value="<?php echo e($email ?? old('email')); ?>" required autocomplete="email" autofocus>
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

    <div class="form-group">
        <label for="password">New Password</label>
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
        <label for="password-confirm">Confirm New Password</label>
        <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>

    <button type="submit" class="submit-btn">Reset Password</button>
</form>

<div class="form-footer">
    <p>Need to request another link? <a href="<?php echo e(route('password.request')); ?>">Back to Forgot Password</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\auth\passwords\reset.blade.php ENDPATH**/ ?>