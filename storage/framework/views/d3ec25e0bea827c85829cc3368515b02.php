<style>
    @view-transition {
        navigation: auto;
    }

    ::view-transition-group(root) {
        animation-duration: 480ms;
        animation-timing-function: cubic-bezier(.22, 1, .36, 1);
    }

    ::view-transition-old(root) {
        animation: page-exit 220ms ease-in both;
    }

    ::view-transition-new(root) {
        animation: page-enter 480ms cubic-bezier(.22, 1, .36, 1) both;
        transform-origin: center top;
        will-change: filter, opacity, transform;
    }

    @keyframes page-exit {
        to {
            opacity: 0;
            filter: blur(5px);
            transform: translateY(-10px) scale(.99);
        }
    }

    @keyframes page-enter {
        from {
            opacity: 0;
            filter: blur(8px);
            transform: translateY(20px) scale(.985);
        }
        72% {
            opacity: 1;
            filter: blur(0);
            transform: translateY(-2px) scale(1.002);
        }
        to {
            opacity: 1;
            filter: blur(0);
            transform: translateY(0) scale(1);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        ::view-transition-group(root) {
            animation-duration: .01ms !important;
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation-duration: .01ms !important;
        }
    }
</style>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views\components\page-transition-styles.blade.php ENDPATH**/ ?>