<!-- Modal เช็คอิน -->
<div class="modal fade" id="checkinModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px; overflow:hidden;">
            <div class="modal-header" style="background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff;">
                <h6 class="modal-title mb-0"><i class="fas fa-camera me-2"></i>เช็คอิน - ถ่ายรูปยืนยัน</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="checkinWorkId">
                <div class="text-center mb-3">
                    <div id="checkinPlaceName" class="fw-bold" style="font-size:1.1rem;"></div>
                    <small class="text-muted">ถ่ายรูปเพื่อยืนยันว่าถึงสถานที่แล้ว</small>
                </div>
                <div class="text-center mb-3">
                    <label for="checkinPhoto" class="d-block" id="photoLabel" style="cursor:pointer;">
                        <div id="photoPlaceholder" style="width:100%; max-width:320px; height:220px; margin:0 auto; border:3px dashed #ccc; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; background:#f8f9fa;">
                            <i class="fas fa-camera fa-3x text-muted mb-2"></i>
                            <span class="text-muted fw-bold">กดเพื่อถ่ายรูป</span>
                            <small class="text-muted">หรือเลือกจากแกลเลอรี</small>
                        </div>
                        <img id="photoPreview" src="" alt="" style="display:none; width:100%; max-width:320px; max-height:300px; object-fit:cover; border-radius:12px; margin:0 auto; border:3px solid #22c55e;">
                    </label>
                    <input type="file" id="checkinPhoto" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
                </div>
                <div id="checkinError" class="alert alert-warning small" style="display:none;">
                    <i class="fas fa-exclamation-triangle me-1"></i> กรุณาถ่ายรูปก่อนเช็คอิน
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-success px-4" id="btnConfirmCheckin" onclick="submitCheckin()">
                    <i class="fas fa-check-circle me-1"></i> ยืนยันเช็คอิน
                </button>
            </div>
        </div>
    </div>
</div>
