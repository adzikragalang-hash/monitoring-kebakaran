<style>
    :root {
        --ui-ink: #1d3029;
        --ui-muted: #64756d;
        --ui-green: #1d5945;
        --ui-border: #e2ebe5;
        --ui-surface: #fff;
        --ui-shadow: 0 10px 30px rgba(24, 55, 41, .07);
    }

    body {
        color: var(--ui-ink);
        -webkit-font-smoothing: antialiased;
    }

    .header {
        border-bottom-color: rgba(255, 255, 255, .14);
        background: linear-gradient(115deg, #173b32 0%, #205844 58%, #28624d 100%);
        box-shadow: 0 8px 24px rgba(16, 48, 37, .16);
    }

    .header .nav {
        border-color: rgba(255, 255, 255, .15);
        border-radius: 12px;
        background: rgba(255, 255, 255, .1);
    }

    .header .nav a,
    .header .nav button,
    .header .nav .perhutani-upload-trigger {
        min-height: 40px;
        border-radius: 9px;
    }

    .header .nav a:focus-visible,
    .header .nav button:focus-visible,
    .header .nav .perhutani-upload-trigger:focus-visible {
        outline: 3px solid #e8c46f;
        outline-offset: 2px;
    }

    .card,
    .chart-card,
    .table-card,
    .settings-card {
        border-color: var(--ui-border);
        border-radius: 18px;
        background: var(--ui-surface);
        box-shadow: var(--ui-shadow);
    }

    .settings-tab,
    .province-picker summary,
    .province-option,
    .picker-action,
    .save-button,
    .report-download-button,
    .btn {
        min-height: 44px;
    }

    .table-wrapper {
        max-width: 100%;
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
    }

    @media (max-width: 768px) {
        .header .nav a,
        .header .nav button,
        .header .nav .perhutani-upload-trigger {
            min-height: 42px;
        }

        .settings-tab,
        .province-picker summary,
        .province-option,
        .picker-action,
        .save-button,
        .report-download-button,
        .btn {
            min-height: 46px;
        }
    }

    @media (max-width: 380px) {
        .header .nav a,
        .header .nav button,
        .header .nav .perhutani-upload-trigger {
            padding-right: 8px;
            padding-left: 8px;
            font-size: 11px;
        }
    }
</style>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/components/responsive-ui-styles.blade.php ENDPATH**/ ?>