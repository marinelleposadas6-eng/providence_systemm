<?php
/**
 * TOTP verification modal for protected data exports (Excel/PDF).
 *
 * Include once per page that has export buttons. Renders nothing when the
 * signed-in account has 2FA disabled, so export links stay plain links.
 * Export links must carry the class "js-export-totp"; the server-side guard
 * tfa_require_export() enforces verification even without JavaScript.
 *
 * The code entry uses the six-box .otp-input widget (js/otp-input.js), which
 * keeps the hidden "code" field in sync with auth/2fa_export_verify.php.
 */
require_once __DIR__ . '/../app/2fa/bootstrap.php';
require_once __DIR__ . '/../app/2fa/Csrf.php';

use App\TwoFactor\Csrf;

$tfa_modal_identity = tfa_current_identity();
$tfa_modal_needed = $tfa_modal_identity !== null
    && tfa_configured()
    && tfa_service()->isEnabled($tfa_modal_identity['user_type'], (int)$tfa_modal_identity['user_id']);
if (!$tfa_modal_needed) {
    return;
}
?>
<link rel="stylesheet" href="../styles/otp-input.css?v=1">
<div id="tfaExportModal" class="modal-backdrop" hidden>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="tfaExportModalTitle" style="max-width:420px;">
        <div class="modal-head">
            <h3 id="tfaExportModalTitle">Verify to Export</h3>
            <button type="button" class="modal-close" id="tfaExportClose" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p style="margin:0 0 14px;color:#475569;font-size:14px;">
                This export is protected. Enter the 6-digit code from your authenticator app to continue.
            </p>
            <div id="tfaExportError" class="alert-error" style="display:none;margin-bottom:14px;"></div>
            <form id="tfaExportForm" action="../auth/2fa_export_verify.php" method="post">
                <?php echo Csrf::field(); ?>
                <div style="margin-bottom:14px;">
                    <label for="tfaExportOtp1" style="display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:8px;">Authentication Code</label>
                    <div class="otp-input" id="tfaExportOtp">
                        <input type="hidden" name="code" value="">
                        <input type="text" id="tfaExportOtp1" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Authentication code, digit 1 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 2 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 3 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 4 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 5 of 6" required>
                        <input type="text" inputmode="numeric" maxlength="1" autocomplete="off" aria-label="Authentication code, digit 6 of 6" required>
                    </div>
                </div>
                <button type="submit" id="tfaExportSubmit" class="btn btn-primary" style="width:100%;">Verify &amp; Download</button>
            </form>
        </div>
    </div>
</div>
<script src="../js/otp-input.js?v=1"></script>
<script>
(function () {
    var modal = document.getElementById('tfaExportModal');
    if (!modal) return;
    var form = document.getElementById('tfaExportForm');
    var otpBox = document.getElementById('tfaExportOtp');
    var errorBox = document.getElementById('tfaExportError');
    var submitBtn = document.getElementById('tfaExportSubmit');
    var pendingUrl = '';

    function openModal(url) {
        pendingUrl = url;
        errorBox.style.display = 'none';
        errorBox.textContent = '';
        if (otpBox && otpBox.otpInput) {
            otpBox.otpInput.clear();
            otpBox.otpInput.focus();
        }
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
        pendingUrl = '';
    }

    function showError(msg) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
        if (otpBox && otpBox.otpInput) {
            otpBox.otpInput.clear();
            otpBox.otpInput.focus();
        }
    }

    var links = document.querySelectorAll('a.js-export-totp');
    for (var i = 0; i < links.length; i++) {
        (function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                openModal(link.getAttribute('href'));
            });
        })(links[i]);
    }

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.getElementById('tfaExportClose').addEventListener('click', closeModal);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });

    function verifyNow() {
        if (!pendingUrl || submitBtn.disabled) return;
        submitBtn.disabled = true;
        errorBox.style.display = 'none';
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (resp) { return resp.json(); })
            .then(function (result) {
                if (result && result.ok) {
                    var url = pendingUrl;
                    closeModal();
                    window.location.href = url;
                } else {
                    showError((result && result.message) || 'Verification failed. Please try again.');
                }
            })
            .catch(function () {
                showError('Network error. Please try again.');
            })
            .finally(function () {
                submitBtn.disabled = false;
            });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        verifyNow();
    });
    // Auto-verify as soon as the sixth digit is entered.
    if (otpBox) {
        otpBox.addEventListener('otp:complete', verifyNow);
    }
})();
</script>