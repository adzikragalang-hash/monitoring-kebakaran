<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#173b32">
    <title>Masuk | Monitoring Kebakaran</title>
    <?php echo $__env->make('components.favicon', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php echo $__env->make('components.page-transition-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>
        :root {
            color-scheme: light;
            font-family: 'Manrope', sans-serif;
            color: #1d2925;
            background: #f1f4f0;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }
        * { box-sizing: border-box; }
        body { min-width: 320px; min-height: 100vh; margin: 0; }
        .login-layout { display: grid; min-height: 100vh; grid-template-columns: minmax(0, 1.05fr) minmax(420px, .95fr); }
        .identity-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 44px clamp(28px, 7vw, 104px) 34px;
            color: #f4f7f2;
            background-color: #173b32;
            background-image:
                linear-gradient(90deg, rgba(12, 45, 37, .88) 0%, rgba(12, 45, 37, .76) 48%, rgba(12, 45, 37, .58) 100%),
                linear-gradient(0deg, rgba(10, 39, 34, .48), transparent 58%),
                url("<?php echo e(asset('images/login-fire.jpg')); ?>");
            background-position: center;
            background-size: cover;
            background-repeat: no-repeat;
        }
        .brand { position: relative; z-index: 2; display: flex; align-items: center; }
        .brand-logos {
            display: flex;
            align-items: center;
            gap: 10px;
            max-width: 100%;
            padding: 7px 10px;
            border: 1px solid rgba(255,255,255,.55);
            border-radius: 12px;
            background: rgba(235, 243, 231, .94);
            box-shadow: 0 8px 22px rgba(8,30,24,.18);
        }
        .brand-logo { display: block; width: min(360px, 72vw); max-height: 112px; height: auto; object-fit: contain; }
        .identity-copy { position: relative; z-index: 1; width: 100%; max-width: 570px; margin: auto 0; padding: 38px 0; animation: arrive .55s ease-out both; }
        .eyebrow { display: flex; align-items: center; gap: 9px; color: #e8c46f; font-size: 11px; font-weight: 700; letter-spacing: .16em; }
        .eyebrow::before { width: 22px; height: 2px; background: currentColor; content: ''; }
        h1 { max-width: 540px; margin: 22px 0 18px; font-family: 'Manrope', sans-serif; font-size: clamp(38px, 5vw, 68px); font-weight: 700; line-height: 1.04; letter-spacing: -.045em; }
        h1 span { color: #f0cc75; }
        .identity-copy p { max-width: 460px; margin: 0; color: rgba(244,247,242,.86); font-family: 'Manrope', sans-serif; font-size: 16px; font-weight: 500; letter-spacing: .005em; line-height: 1.8; }
        .panel-footer { position: relative; z-index: 2; display: flex; align-items: center; gap: 9px; color: rgba(244,247,242,.58); font-size: 10px; letter-spacing: .04em; }
        .footer-dot { width: 6px; height: 6px; border-radius: 50%; background: #e8c46f; box-shadow: 0 0 0 3px rgba(232,196,111,.12); }
        .form-panel { position: relative; display: grid; min-height: 100vh; place-items: center; padding: clamp(24px, 4vw, 48px); background: linear-gradient(145deg, #f8faf6 0%, #edf3ec 100%); }
        .login-form { display: flex; width: min(100%, 548px); flex-direction: column; align-items: center; justify-content: center; padding: clamp(30px, 5vw, 50px); border: 1px solid rgba(37, 77, 58, .12); border-radius: 22px; background: rgba(255,255,255,.82); box-shadow: 0 24px 70px rgba(28, 62, 46, .10); backdrop-filter: blur(16px); animation: arrive .55s .08s ease-out both; }
        .login-form > * { width: min(100%, 480px); }
        .form-heading { margin-bottom: 38px; }
        .form-heading .eyebrow { color: #547464; font-size: 10px; }
        h2 { margin: 16px 0 10px; font-family: 'Manrope', sans-serif; font-size: 38px; font-weight: 700; line-height: 1.16; letter-spacing: -.04em; }
        .form-heading p { margin: 0; color: #68756e; font-size: 14px; line-height: 1.6; }
        .field { margin-top: 24px; }
        label { display: block; margin-bottom: 8px; color: #35443c; font-size: 12px; font-weight: 700; }
        input[type="email"], input[type="password"] { width: 100%; height: 56px; padding: 0 16px; border: 1px solid #d5ddd6; border-radius: 9px; outline: none; background: rgba(255,255,255,.82); color: #1d2925; font: inherit; font-size: 15px; transition: border-color .18s, box-shadow .18s, background .18s; }
        input:focus { border-color: #326b55; box-shadow: 0 0 0 4px rgba(50,107,85,.11); background: #fefffd; }
        input::placeholder { color: #9aa69f; }
        .form-error { margin: 8px 0 0; color: #a53d2d; font-size: 12px; }
        .form-error[role="alert"] { margin: 18px 0 0; padding: 11px 12px; border-left: 3px solid #b74e39; background: #fbefec; }
        .form-options { display: flex; align-items: center; justify-content: space-between; margin: 22px 0 28px; }
        .remember-option { display: inline-flex; align-items: center; gap: 8px; color: #58665e; font-size: 12px; cursor: pointer; }
        .remember-option input { width: 15px; height: 15px; margin: 0; accent-color: #285b47; }
        .submit-button { display: inline-flex; width: min(100%, 480px); min-height: 56px; align-items: center; justify-content: center; gap: 9px; border: 0; border-radius: 9px; background: linear-gradient(105deg, #214d3e, #28624d); color: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; box-shadow: 0 7px 16px rgba(33,77,62,.17); transition: background .18s, transform .18s, box-shadow .18s; }
        .submit-button:hover { transform: translateY(-1px); background: linear-gradient(105deg, #173b32, #214d3e); box-shadow: 0 10px 20px rgba(33,77,62,.22); }
        .submit-button:focus-visible { outline: 3px solid #e3bd5d; outline-offset: 3px; }
        .submit-button svg { width: 16px; height: 16px; }
        @keyframes arrive { from { opacity: 0; transform: translateY(9px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 860px) {
            .login-layout { grid-template-columns: 1fr; }
            .identity-panel { min-height: auto; padding: 24px clamp(22px, 6vw, 64px) 22px; }
            .identity-copy { max-width: 620px; padding: 32px 0 28px; }
            .identity-copy h1 { max-width: 480px; margin: 15px 0 9px; font-size: clamp(36px, 7vw, 52px); }
            .identity-copy p { font-size: 14px; }
            .panel-footer { margin-top: 2px; }
            .form-panel { min-height: auto; padding: 28px clamp(18px, 5vw, 40px); }
            .login-form { padding: 38px clamp(24px, 8vw, 48px); }
            .form-heading { margin-bottom: 30px; }
        }
        @media (max-width: 480px) {
            .identity-panel { padding: 20px 21px 18px; }
            .brand-logos { padding: 6px 8px; border-radius: 10px; }
            .brand-logo { width: min(290px, 82vw); }
            .identity-copy { padding: 26px 0 22px; }
            .identity-copy h1 { margin-top: 13px; font-size: clamp(35px, 10vw, 46px); }
            .identity-copy p { max-width: 36ch; font-size: 13px; line-height: 1.7; }


            .login-form { padding: 30px 22px 36px; border-radius: 18px; }
            .form-heading { margin-bottom: 26px; }
            .field { margin-top: 20px; }
            .form-options { margin-top: 18px; margin-bottom: 22px; }
            h2 { font-size: 32px; }
        }
        @media (max-width: 860px) and (max-height: 680px) {
            .identity-panel { padding-top: 16px; padding-bottom: 14px; }
            .identity-copy { padding-top: 24px; padding-bottom: 18px; }
            .identity-copy h1 { margin-top: 10px; margin-bottom: 7px; }

            .login-form { padding-top: 22px; padding-bottom: 24px; }
            .form-heading { margin-bottom: 18px; }
            .field { margin-top: 14px; }
            input[type="email"], input[type="password"] { height: 48px; }
            .form-options { margin-top: 12px; margin-bottom: 18px; }
            .submit-button { min-height: 48px; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
    <main class="login-layout">
        <section class="identity-panel" aria-label="Monitoring Kebakaran">
            <div class="brand">
                <div class="brand-logos" aria-label="PAKAWAN bersama Perhutani">
                    <img class="brand-logo" src="<?php echo e(asset('images/pakawan-perhutani-logo.png')); ?>" alt="PAKAWAN dan Perhutani, Pemantauan Kebakaran Wilayah Perhutani">
                </div>
            </div>
            <div class="identity-copy">
                <div class="eyebrow">PUSAT PEMANTAUAN WILAYAH</div>
                <h1>Jawa Barat<br><span>&amp; Banten</span></h1>
                <p>Pemantauan kebakaran secara terpadu di wilayah kerja Perhutani Regional Jawa Barat dan Banten.</p>
            </div>
            <div class="panel-footer"><span class="footer-dot" aria-hidden="true"></span> Akses terbatas untuk petugas terdaftar</div>
        </section>

        <section class="form-panel" aria-labelledby="login-heading">
            <form class="login-form" method="POST" action="<?php echo e(rtrim(request()->getBaseUrl(), '/')); ?>/login">
                <?php echo csrf_field(); ?>
                <div class="form-heading">
                    <div class="eyebrow">AKSES SISTEM</div>
                    <h2 id="login-heading">Masuk</h2>
                    <p>Gunakan akun yang telah disediakan.</p>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="<?php echo e(old('email')); ?>" autocomplete="username" placeholder="nama@instansi.go.id" required>
                    <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="form-error" role="alert"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required>
                    <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="form-error" role="alert"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-options">
                    <label class="remember-option" for="remember">
                        <input id="remember" name="remember" type="checkbox" value="1" checked>
                        Ingat saya
                    </label>
                </div>

                <button class="submit-button" type="submit">
                    <span>Masuk ke sistem</span>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </form>
        </section>
    </main>
</body>
</html><?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views\auth\login.blade.php ENDPATH**/ ?>