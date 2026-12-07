<?php $__env->startSection('title', 'Create Teacher Profile'); ?>
<?php $__env->startSection('user-role', 'Admin • Teacher Management'); ?>

<?php $__env->startSection('navigation'); ?>
    <?php echo $__env->make('partials.teacher-nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="content-card">
        <div class="card-header">
            <h3 class="card-title">➕ Create Teacher Profile</h3>
        </div>

        <div class="card-body">
            <?php if($errors->any()): ?>
                <div style="background: rgba(231, 76, 60, 0.1); border: 2px solid #e74c3c; color: #e74c3c; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>Please fix the following errors:</strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="<?php echo e(route('teachers.store')); ?>" method="POST">
                <?php echo csrf_field(); ?>

                <!-- Account Information -->
                <div style="background: rgba(227, 216, 136, 0.05); padding: 20px; border-radius: 12px; border: 2px solid var(--primary-green); margin-bottom: 20px;">
                    <h4 style="color: var(--gold); margin: 0 0 15px 0; font-size: 1.1rem;">👤 Account Information</h4>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Full Name *</label>
                        <input type="text" name="name" value="<?php echo e(old('name')); ?>" required
                            style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Email *</label>
                        <input type="email" name="email" value="<?php echo e(old('email')); ?>" required
                            style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Phone Number</label>
                        <input type="text" name="phone" value="<?php echo e(old('phone')); ?>"
                            style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div>
                            <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Password *</label>
                            <input type="password" name="password" required
                                style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                        </div>
                        <div>
                            <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Confirm Password *</label>
                            <input type="password" name="password_confirmation" required
                                style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                        </div>
                    </div>
                </div>

                <!-- Professional Information -->
                <div style="background: rgba(227, 216, 136, 0.05); padding: 20px; border-radius: 12px; border: 2px solid var(--primary-green); margin-bottom: 20px;">
                    <h4 style="color: var(--gold); margin: 0 0 15px 0; font-size: 1.1rem;">📚 Professional Information</h4>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Title</label>
                        <input type="text" name="title" value="<?php echo e(old('title')); ?>" placeholder="e.g., Ustadh, Ustadzah, Sheikh"
                            style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem;">
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label style="display: block; color: var(--gold); font-weight: 600; margin-bottom: 8px;">Biodata / About</label>
                        <textarea name="biodata" rows="4"
                            style="width: 100%; padding: 12px; background: rgba(31, 39, 27, 0.5); color: var(--color-light); border: 2px solid var(--primary-green); border-radius: 8px; font-family: 'Cairo', sans-serif; font-size: 1rem; resize: vertical;"><?php echo e(old('biodata')); ?></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div style="display: flex; gap: 15px; justify-content: flex-end;">
                    <a href="<?php echo e(route('teachers.index')); ?>" class="btn-secondary">Cancel</a>
                    <button type="submit" class="btn-primary">Create Teacher Profile</button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\TajTrainer\resources\views\teachers\create.blade.php ENDPATH**/ ?>