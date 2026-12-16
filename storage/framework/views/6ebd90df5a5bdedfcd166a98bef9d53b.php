<style>
    .header .nav .perhutani-upload-trigger {
        border: 0;
        border-radius: 7px;
        padding: 6px 13px;
        background: transparent;
        color: #ecf0f1;
        font: inherit;
        font-weight: 700;
        font-size: 12px;
        cursor: pointer;
    }
    .header .nav .perhutani-upload-trigger:hover { background: rgba(255,255,255,.15); }
    .perhutani-upload-dialog {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        margin: 0;
        width: min(560px, calc(100% - 32px));
        max-width: none;
        max-height: calc(100dvh - 32px);
        padding: 0;
        border: 1px solid #d8e3e7;
        border-radius: 18px;
        background: #fff;
        color: #1f2937;
        box-shadow: 0 28px 80px rgba(15, 23, 42, .34);
    }
    .perhutani-upload-dialog::backdrop {
        background: rgba(8, 24, 34, .68);
        backdrop-filter: blur(3px);
    }
    .perhutani-upload-dialog-content {
        max-height: calc(100dvh - 32px);
        overflow-y: auto;
        padding: clamp(20px, 4vw, 30px);
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .perhutani-upload-heading { padding-right: 36px; }
    .perhutani-upload-eyebrow {
        display: block;
        margin-bottom: 7px;
        color: #15803d;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .1em;
        text-transform: uppercase;
    }
    .perhutani-upload-dialog h2 {
        margin: 0 0 7px;
        color: #172b3a;
        font-size: clamp(20px, 4vw, 24px);
        line-height: 1.2;
    }
    .perhutani-upload-dialog p { color: #526579; line-height: 1.55; }
    .perhutani-upload-intro { margin: 0; font-size: 14px; }
    .perhutani-upload-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 10px;
        background: #f1f5f9;
        color: #334155;
        font-size: 22px;
        cursor: pointer;
        transition: background .18s, transform .18s;
    }
    .perhutani-upload-close:hover { background: #e2e8f0; transform: rotate(4deg); }
    .perhutani-upload-close:focus-visible,
    .perhutani-upload-submit:focus-visible,
    .perhutani-upload-dialog input:focus-visible,
    .perhutani-upload-dialog select:focus-visible,
    .perhutani-action-toggle:focus-visible,
    .perhutani-kph-option:focus-within {
        outline: 3px solid rgba(22, 101, 52, .3);
        outline-offset: 2px;
    }
    .perhutani-action-list { display: grid; gap: 10px; margin-top: 20px; }
    .perhutani-action {
        overflow: hidden;
        border: 1px solid #dbe5e9;
        border-radius: 12px;
        background: #fff;
    }
    .perhutani-action-toggle {
        display: flex;
        width: 100%;
        min-height: 54px;
        align-items: center;
        justify-content: space-between;
        border: 0;
        padding: 14px 16px;
        background: #f7fafb;
        color: #263746;
        font: inherit;
        font-size: 14px;
        font-weight: 750;
        text-align: left;
        cursor: pointer;
    }
    .perhutani-action-toggle:hover,
    .perhutani-action-toggle[aria-expanded="true"] { background: #edf7f0; color: #14532d; }
    .perhutani-action-toggle::after {
        content: '+';
        color: #15803d;
        font-size: 21px;
        line-height: 1;
    }
    .perhutani-action-toggle[aria-expanded="true"]::after { content: '−'; }
    .perhutani-action-panel { padding: 16px; border-top: 1px solid #e2e8f0; }
    .perhutani-action-panel[hidden] { display: none; }
    .perhutani-action-panel .perhutani-upload-file-field { margin-top: 0; }
    .perhutani-action-panel .perhutani-upload-file-field + .perhutani-upload-file-field { margin-top: 16px; }
    .perhutani-upload-dialog select {
        display: block;
        width: 100%;
        min-height: 44px;
        padding: 9px;
        border: 1px solid #d1dde2;
        border-radius: 11px;
        background: #f7fafb;
        color: #334155;
        font: inherit;
    }
    .perhutani-upload-dialog .perhutani-file-label,
    .perhutani-delete-heading {
        display: block;
        margin: 0 0 9px;
        color: #263746;
        font-size: 14px;
        font-weight: 750;
    }
    .perhutani-kph-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr));
        gap: 7px;
        max-height: clamp(120px, 24vh, 190px);
        overflow-y: auto;
        padding: 9px;
        border: 1px solid #dbe5e9;
        border-radius: 12px;
        background: #f7fafb;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .perhutani-upload-dialog .perhutani-kph-option {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 10px 11px;
        border: 1px solid transparent;
        border-radius: 9px;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: border-color .16s, background .16s, color .16s;
    }
    .perhutani-kph-option:hover { border-color: #d7e8dc; background: #edf7f0; }
    .perhutani-upload-dialog .perhutani-kph-option:has(input:checked) {
        border-color: #86c99b;
        background: #eaf6ed;
        color: #14532d;
    }
    .perhutani-kph-option input { width: 16px; height: 16px; flex: 0 0 16px; accent-color: #15803d; }
    .perhutani-kph-help { margin: 8px 0 0; font-size: 12px; }
    .perhutani-upload-file-field { margin-top: 22px; }
    .perhutani-delete-heading { margin-bottom: 5px; }
    .perhutani-delete-intro { margin: 0 0 12px; font-size: 12px; }
    .perhutani-delete-submit {
        background: linear-gradient(135deg, #dc2626, #b91c1c);
        box-shadow: 0 5px 12px rgba(185, 28, 28, .18);
    }
    .perhutani-upload-dialog input[type=file],
    .perhutani-upload-dialog input[type=text] {
        display: block;
        width: 100%;
        padding: 9px;
        border: 1px solid #d1dde2;
        border-radius: 11px;
        background: #f7fafb;
        color: #475569;
        font: inherit;
    }
    .perhutani-upload-dialog input[type=text] { min-height: 44px; }
    .perhutani-upload-dialog input[type=file]::file-selector-button {
        margin-right: 10px;
        padding: 8px 11px;
        border: 0;
        border-radius: 7px;
        background: #e2e8f0;
        color: #263746;
        font: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .perhutani-upload-dialog input[type=file]::file-selector-button:hover { background: #cbd5e1; }
    .perhutani-upload-help { margin: 8px 0 0; font-size: 12px; }
    .perhutani-upload-submit {
        display: inline-flex;
        min-height: 46px;
        align-items: center;
        justify-content: center;
        gap: 9px;
        margin-top: 22px;
        border: 0;
        border-radius: 10px;
        padding: 11px 18px;
        background: linear-gradient(135deg, #15803d, #166534);
        color: white;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 5px 12px rgba(22, 101, 52, .18);
        transition: box-shadow .18s, transform .18s, filter .18s;
    }
    .perhutani-upload-submit:hover:not(:disabled) {
        filter: brightness(1.05);
        transform: translateY(-1px);
        box-shadow: 0 8px 16px rgba(22, 101, 52, .24);
    }
    .perhutani-upload-submit:disabled { cursor: wait; opacity: .65; box-shadow: none; }
    .perhutani-upload-message {
        margin-top: 18px;
        padding: 12px 14px;
        border: 1px solid transparent;
        border-radius: 10px;
        line-height: 1.5;
        font-size: 13px;
    }
    .perhutani-upload-message[hidden] { display: none; }
    .perhutani-upload-message.success { border-color: #bbf7d0; background: #f0fdf4; color: #166534; }
    .perhutani-upload-message.error { border-color: #fecaca; background: #fef2f2; color: #991b1b; }
    @media (max-width: 600px) {
        .header .nav .perhutani-upload-trigger { padding: 6px 10px; font-size: 11.5px; }
        .perhutani-upload-dialog {
            width: calc(100% - 24px);
            max-height: calc(100dvh - 24px);
            border-radius: 15px;
        }
        .perhutani-upload-dialog-content {
            max-height: calc(100dvh - 24px);
            padding: 22px 18px;
        }
        .perhutani-upload-close { top: 14px; right: 14px; }
        .perhutani-upload-submit { width: 100%; }
    }
</style>

<dialog class="perhutani-upload-dialog" id="perhutaniUploadDialog" aria-labelledby="perhutaniUploadTitle">
    <div class="perhutani-upload-dialog-content">
        <button type="button" class="perhutani-upload-close" data-close-perhutani-upload aria-label="Tutup">&times;</button>
        <div class="perhutani-upload-heading">
            <span class="perhutani-upload-eyebrow">Data kawasan</span>
            <h2 id="perhutaniUploadTitle">Kelola Kawasan Perhutani</h2>
        </div>

        <div class="perhutani-action-list">
            <section class="perhutani-action">
                <button class="perhutani-action-toggle" type="button" aria-expanded="false" aria-controls="perhutaniAddPanel">Tambah KPH</button>
                <div class="perhutani-action-panel" id="perhutaniAddPanel" hidden>
                    <form class="perhutani-kph-upload-form" method="POST" action="<?php echo e(route('perhutani.upload.store')); ?>" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="mode" value="add">
                        <div class="perhutani-upload-file-field">
                            <label class="perhutani-file-label" for="perhutaniAddKph">Nama KPH baru</label>
                            <input id="perhutaniAddKph" name="kph" type="text" maxlength="120" placeholder="Contoh: BANDUNG UTARA" autocomplete="organization" required>
                        </div>
                        <div class="perhutani-upload-file-field">
                            <label class="perhutani-file-label" for="perhutaniAddFile">Pilih file kawasan (.kmz)</label>
                            <input id="perhutaniAddFile" name="file" type="file" accept=".kmz,application/vnd.google-earth.kmz" required>
                            <p class="perhutani-upload-help">Semua petak pada file akan ditambahkan ke KPH baru ini.</p>
                        </div>
                        <div class="perhutani-upload-message" role="status" aria-live="polite" hidden></div>
                        <button class="perhutani-upload-submit" type="submit">Tambah KPH</button>
                    </form>
                </div>
            </section>

            <section class="perhutani-action">
                <button class="perhutani-action-toggle" type="button" aria-expanded="false" aria-controls="perhutaniUpdatePanel">Update KPH</button>
                <div class="perhutani-action-panel" id="perhutaniUpdatePanel" hidden>
                    <form class="perhutani-kph-upload-form" method="POST" action="<?php echo e(route('perhutani.upload.store')); ?>" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="mode" value="update">
                        <div class="perhutani-upload-file-field">
                            <label class="perhutani-file-label" for="perhutaniUpdateKph">Pilih KPH yang akan di-update</label>
                            <select id="perhutaniUpdateKph" name="kph" required <?php if($kphOptions->isEmpty()): echo 'disabled'; endif; ?>>
                                <option value="">Pilih KPH</option>
                                <?php $__currentLoopData = $kphOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kph): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($kph); ?>"><?php echo e($kph); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="perhutani-upload-file-field">
                            <label class="perhutani-file-label" for="perhutaniUpdateFile">Pilih file kawasan baru (.kmz)</label>
                            <input id="perhutaniUpdateFile" name="file" type="file" accept=".kmz,application/vnd.google-earth.kmz" required>
                            <p class="perhutani-upload-help">Seluruh petak lama KPH terpilih akan diganti dengan isi file ini.</p>
                        </div>
                        <div class="perhutani-upload-message" role="status" aria-live="polite" hidden></div>
                        <button class="perhutani-upload-submit" type="submit" <?php if($kphOptions->isEmpty()): echo 'disabled'; endif; ?>>Update KPH</button>
                    </form>
                </div>
            </section>

            <section class="perhutani-action">
                <button class="perhutani-action-toggle" type="button" aria-expanded="false" aria-controls="perhutaniDeletePanel">Hapus KPH</button>
                <div class="perhutani-action-panel" id="perhutaniDeletePanel" hidden>
                    <form id="perhutaniDeleteForm" method="POST" action="<?php echo e(route('perhutani.destroy')); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <fieldset class="perhutani-kph-fieldset">
                            <legend class="perhutani-delete-heading">Pilih KPH yang akan dihapus</legend>
                            <p class="perhutani-delete-intro">Semua petak dalam KPH tersebut akan dihapus.</p>
                            <div class="perhutani-kph-list">
                                <?php $__empty_1 = true; $__currentLoopData = $kphOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kph): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <label class="perhutani-kph-option">
                                        <input type="radio" name="kph" value="<?php echo e($kph); ?>" required>
                                        <span><?php echo e($kph); ?></span>
                                    </label>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <p>Belum ada KPH yang dapat dihapus.</p>
                                <?php endif; ?>
                            </div>
                        </fieldset>
                        <div class="perhutani-upload-message" id="perhutaniDeleteMessage" role="status" aria-live="polite" hidden></div>
                        <button class="perhutani-upload-submit perhutani-delete-submit" type="submit" <?php if($kphOptions->isEmpty()): echo 'disabled'; endif; ?>>Hapus KPH</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</dialog>

<script>
    (() => {
        const dialog = document.getElementById('perhutaniUploadDialog');
        const deleteForm = document.getElementById('perhutaniDeleteForm');
        const deleteMessage = document.getElementById('perhutaniDeleteMessage');
        const deleteButton = deleteForm.querySelector('[type="submit"]');
        let reloadTimer;

        document.querySelector('[data-open-perhutani-upload]')?.addEventListener('click', () => {
            dialog.showModal();
        });
        document.querySelector('[data-close-perhutani-upload]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });

        document.querySelectorAll('.perhutani-action-toggle').forEach(button => {
            button.addEventListener('click', () => {
                const panel = document.getElementById(button.getAttribute('aria-controls'));
                const willOpen = button.getAttribute('aria-expanded') !== 'true';

                document.querySelectorAll('.perhutani-action-toggle').forEach(otherButton => {
                    const otherPanel = document.getElementById(otherButton.getAttribute('aria-controls'));
                    const isOpen = otherButton === button && willOpen;
                    otherButton.setAttribute('aria-expanded', String(isOpen));
                    otherPanel.hidden = !isOpen;
                });
            });
        });

        document.querySelectorAll('.perhutani-kph-upload-form').forEach(form => {
            const submitButton = form.querySelector('[type="submit"]');
            const message = form.querySelector('.perhutani-upload-message');
            form.addEventListener('submit', async event => {
                event.preventDefault();
                message.hidden = true;
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan data KPH...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        body: new FormData(form),
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        const validationMessages = Object.values(result.errors || {}).flat();
                        throw new Error(validationMessages.join(' ') || result.message || 'File KMZ gagal diunggah.');
                    }

                    message.className = 'perhutani-upload-message success';
                    message.textContent = result.message || 'Data KPH berhasil disimpan.';
                    form.reset();
                    reloadTimer = window.setTimeout(() => window.location.reload(), 1200);
                } catch (error) {
                    message.className = 'perhutani-upload-message error';
                    message.textContent = error instanceof Error ? error.message : 'Terjadi kesalahan saat mengunggah file.';
                } finally {
                    message.hidden = false;
                    submitButton.disabled = false;
                    submitButton.textContent = form.elements.mode.value === 'update' ? 'Update KPH' : 'Tambah KPH';
                }
            });
        });

        deleteForm.addEventListener('submit', async event => {
            event.preventDefault();
            deleteMessage.hidden = true;
            const selectedKph = deleteForm.querySelector('input[name="kph"]:checked');
            if (!selectedKph) {
                deleteMessage.className = 'perhutani-upload-message error';
                deleteMessage.textContent = 'Pilih KPH yang akan dihapus.';
                deleteMessage.hidden = false;
                return;
            }
            if (!window.confirm(`Hapus KPH ${selectedKph.value} beserta seluruh petaknya? Tindakan ini tidak dapat dibatalkan.`)) return;

            deleteButton.disabled = true;
            deleteButton.textContent = 'Menghapus KPH...';
            try {
                const response = await fetch(deleteForm.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(deleteForm),
                });
                const result = await response.json();
                if (!response.ok) {
                    const validationMessages = Object.values(result.errors || {}).flat();
                    throw new Error(validationMessages.join(' ') || result.message || 'KPH gagal dihapus.');
                }

                deleteMessage.className = 'perhutani-upload-message success';
                deleteMessage.textContent = result.message || 'KPH berhasil dihapus.';
                reloadTimer = window.setTimeout(() => window.location.reload(), 1200);
            } catch (error) {
                deleteMessage.className = 'perhutani-upload-message error';
                deleteMessage.textContent = error instanceof Error ? error.message : 'Terjadi kesalahan saat menghapus KPH.';
            } finally {
                deleteMessage.hidden = false;
                deleteButton.disabled = false;
                deleteButton.textContent = 'Hapus KPH';
            }
        });
    })();
</script>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/components/perhutani-upload-modal.blade.php ENDPATH**/ ?>