<?php if(auth()->user()?->isSuperAdmin()): ?>
    <a href="<?php echo e(route('monitoring.settings')); ?>"
       class="settings-nav-link<?php echo e(request()->routeIs('monitoring.settings*') ? ' active' : ''); ?>"
       aria-label="Pengaturan" title="Pengaturan"
       <?php if(request()->routeIs('monitoring.settings*')): ?> aria-current="page" <?php endif; ?>>
        <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"/>
            <path d="m19.4 15 .1.1 1.4 1.1-1.6 2.8-1.7-.7a7.8 7.8 0 0 1-1.8 1l-.3 1.8h-3.2l-.3-1.8a7.8 7.8 0 0 1-1.8-1l-1.7.7-1.6-2.8L6.3 15a7.7 7.7 0 0 1 0-2l-1.4-1.1 1.6-2.8 1.7.7a7.8 7.8 0 0 1 1.8-1l.3-1.8h3.2l.3 1.8a7.8 7.8 0 0 1 1.8 1l1.7-.7 1.6 2.8-1.4 1.1a7.7 7.7 0 0 1 0 2Z"/>
        </svg>
        <span>Pengaturan</span>
    </a>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views\components\settings-nav-link.blade.php ENDPATH**/ ?>