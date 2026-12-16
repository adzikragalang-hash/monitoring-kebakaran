<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: A4 landscape; margin: 18px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #1f2937; font-size: 9px; }
        h1 { margin: 0 0 5px; color: #1f3b4d; font-size: 17px; }
        .meta { margin-bottom: 14px; color: #475569; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dbe5ef; padding: 5px 4px; text-align: left; vertical-align: top; }
        th { background: #1f3b4d; color: #fff; font-size: 8px; }
        tr:nth-child(even) td { background: #f3f7fa; }
        .empty { padding: 16px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <h1>Laporan Monitoring Hotspot Kebakaran</h1>
    <div class="meta">
        Periode: <?php echo e($periodeLabel); ?><br>
        Dibuat: <?php echo e($generatedAt); ?><br>
        Jumlah data: <?php echo e(count($rows)); ?>

    </div>
    <table>
        <thead>
            <tr>
                <?php $__currentLoopData = $headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th><?php echo e($header); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <td><?php echo e($value); ?></td>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td class="empty" colspan="<?php echo e(count($headers)); ?>">Tidak ada data hotspot untuk periode yang dipilih.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/reports/hotspots-pdf.blade.php ENDPATH**/ ?>