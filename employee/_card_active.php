<?php // partial: render active work cards — expects $activeRows ?>
<?php foreach ($activeRows as $row): ?>
<?php $pClass = ($row['priority'] ?? '') === 'critical' ? 'priority-critical' : (($row['priority'] ?? '') === 'high' ? 'priority-high' : ''); ?>
<div class="work-card card border-primary <?= $pClass ?>">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <div class="d-flex gap-2 align-items-center">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <span class="badge bg-light text-primary">Active</span>
        </div>
    </div>
    <div class="card-body">
        <div class="info-tags">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <?php if (!empty($row['category'])): ?><?= categoryBadge($row['category']) ?><?php endif; ?>
        </div>
        <div class="mb-2">
            <small class="text-muted">เช็คอินเมื่อ</small>
            <div class="time-display"><?= date('H:i', strtotime($row['start_time'])) ?></div>
            <small class="text-muted"><?= date('d/m/Y', strtotime($row['start_time'])) ?></small>
        </div>
        <?php if (!empty($row['job_detail'])): ?>
        <div class="mb-2">
            <strong><i class="fas fa-clipboard-list me-1"></i>รายละเอียดงาน:</strong>
            <div class="bg-light p-2 rounded"><?= nl2br(htmlspecialchars($row['job_detail'])) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['note'])): ?>
        <div class="admin-note">
            <div class="note-label"><i class="fas fa-sticky-note me-1"></i>หมายเหตุจากแอดมิน</div>
            <?= nl2br(htmlspecialchars($row['note'])) ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['devices'])): ?>
        <div class="mb-2">
            <strong>อุปกรณ์:</strong>
            <div>
            <?php foreach ($row['devices'] as $d): ?>
                <span class="device-badge device-<?= htmlspecialchars($d['action']) ?>">
                    <?= ucfirst(htmlspecialchars($d['action'])) ?>: <?= htmlspecialchars($d['device_type']) ?>
                    <?= $d['device_name'] ? '('.$d['device_name'].')' : '' ?> x<?= $d['qty'] ?>
                </span>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['contact_name']) || !empty($row['contact_phone'])): ?>
        <div class="contact-box mb-2">
            <small class="text-muted"><i class="fas fa-address-book"></i> ติดต่อสาขา</small>
            <?php if ($row['contact_name']): ?><div class="fw-bold"><?= htmlspecialchars($row['contact_name']) ?></div><?php endif; ?>
            <?php if ($row['contact_phone']): ?>
                <a href="tel:<?= htmlspecialchars($row['contact_phone']) ?>" class="btn btn-sm btn-primary mt-1">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($row['contact_phone']) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['map_link'])): ?>
        <a href="<?= htmlspecialchars($row['map_link']) ?>" target="_blank" class="btn btn-sm btn-outline-primary mb-2">
            <i class="fas fa-map"></i> เปิด Google Maps
        </a>
        <?php endif; ?>
        <div class="mt-3">
            <a href="end_work.php?work_id=<?= $row['work_id'] ?>" class="btn btn-danger w-100">
                <i class="fas fa-stop-circle"></i> ปิดงาน / จบ Service
            </a>
        </div>
    </div>
</div>
<?php endforeach; ?>
