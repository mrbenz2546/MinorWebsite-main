<?php // partial: render planned work cards — expects $plannedRows ?>
<?php foreach ($plannedRows as $row): ?>
<?php
    $pClass2  = ($row['priority'] ?? '') === 'critical' ? 'priority-critical' : (($row['priority'] ?? '') === 'high' ? 'priority-high' : '');
    $headerBg = ($row['priority'] ?? '') === 'critical' ? 'bg-danger text-white' : 'bg-warning text-dark';
?>
<div class="work-card card <?= $pClass2 ?>">
    <div class="card-header <?= $headerBg ?> d-flex justify-content-between align-items-center">
        <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['place_name']) ?></span>
        <div class="d-flex gap-2 align-items-center">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <span class="badge bg-dark">รอเริ่ม</span>
        </div>
    </div>
    <div class="card-body">
        <div class="info-tags">
            <?= priorityBadge($row['priority'] ?? 'normal') ?>
            <?php if (!empty($row['category'])): ?><?= categoryBadge($row['category']) ?><?php endif; ?>
        </div>
        <?php if ($row['start_time']): ?>
        <div class="mb-2">
            <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>กำหนดเวลา</small>
            <div><strong><?= date('d/m/Y H:i', strtotime($row['start_time'])) ?></strong></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['job_detail'])): ?>
        <div class="mb-2">
            <strong><i class="fas fa-clipboard-list me-1"></i>รายละเอียด:</strong>
            <div class="bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($row['job_detail'])) ?></div>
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
            <strong><i class="fas fa-toolbox me-1"></i>อุปกรณ์ที่เตรียมไป:</strong>
            <div class="mt-1">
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
                <a href="tel:<?= htmlspecialchars($row['contact_phone']) ?>" class="btn btn-sm btn-outline-primary mt-1">
                    <i class="fas fa-phone"></i> <?= htmlspecialchars($row['contact_phone']) ?>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($row['map_link'])): ?>
        <a href="<?= htmlspecialchars($row['map_link']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary mb-2">
            <i class="fas fa-map"></i> ดูแผนที่
        </a>
        <?php endif; ?>
        <div class="mt-2">
            <button class="btn btn-success w-100" onclick="openCheckinModal(<?= $row['work_id'] ?>, '<?= htmlspecialchars(addslashes($row['place_name'])) ?>')">
                <i class="fas fa-camera me-1"></i> เช็คอิน - เริ่มงาน
            </button>
        </div>
    </div>
</div>
<?php endforeach; ?>
