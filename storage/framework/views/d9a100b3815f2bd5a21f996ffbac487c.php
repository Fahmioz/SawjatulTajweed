<?php $__env->startSection('title', 'Login'); ?>

<?php $__env->startSection('modal-content'); ?>
<h2 style="text-align: center; margin-bottom: 30px; color: var(--primary-green); font-family: 'Reem Kufi Fun', sans-serif; font-size: 2rem;">Login to TajTrainer</h2>

<form method="POST" action="<?php echo e(route('login')); ?>">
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

    <div class="form-group">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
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

    <div class="remember-group" style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px;">
        <input type="checkbox" name="remember" id="remember" <?php echo e(old('remember') ? 'checked' : ''); ?> style="width: 20px; height: 20px; cursor: pointer; accent-color: var(--primary-green);">
        <label for="remember" style="margin-bottom: 0; cursor: pointer;">Remember Me</label>
    </div>

    <button type="submit" class="submit-btn">Login</button>
</form>

<div class="form-footer">
    <?php if(Route::has('password.request')): ?>
        <p style="margin-bottom: 10px;"><a href="<?php echo e(route('password.request')); ?>">Forgot Your Password?</a></p>
    <?php endif; ?>
    <p>Don't have an account? <a href="<?php echo e(route('register')); ?>">Register here</a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/auth/login.blade.php ENDPATH**/ ?>