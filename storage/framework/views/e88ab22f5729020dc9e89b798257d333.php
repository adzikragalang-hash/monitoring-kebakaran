<style>
    .hide-header-times .header .brand .update-info {
        display: none !important;
    }
</style>
<script>
    (() => {
        try {
            if (localStorage.getItem('monitoring-kebakaran.header-times-visible') === 'false') {
                document.documentElement.classList.add('hide-header-times');
            }
        } catch (error) {
            console.error('Preferensi tampilan waktu tidak dapat dibaca.', error);
        }
    })();
</script>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/components/header-time-visibility.blade.php ENDPATH**/ ?>