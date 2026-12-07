/**
 * ==============================================================================
 * SYNCBOARD - UNIFIED AUTHENTICATION & MULTI-SCREEN CONTROLLER
 * Location: /assets/js/auth.js
 * ==============================================================================
 */

$(document).ready(function () {

    // =========================================================================
    // 1. HELPER: TRIGGER 2-COLUMN SPLIT CURTAIN ANIMATION
    // =========================================================================
    function triggerCurtainTransition(statusTitle, statusSub, targetUrl) {
        const $authWrapper = $('#authWrapper');
        const $colLeft = $('#authColLeft');
        const $colRight = $('#authColRight');
        const $portalTitle = $('#portalStatusTitle');
        const $portalSub = $('#portalStatusSub');

        $authWrapper.addClass('curtain-active');
        $colLeft.addClass('curtain-slide-left');
        $colRight.addClass('curtain-slide-right');

        setTimeout(function () {
            if (statusTitle) $portalTitle.html(statusTitle);
            if (statusSub) $portalSub.text(statusSub);

            setTimeout(function () {
                window.location.href = targetUrl;
            }, 600);
        }, 750);
    }

    function extractErrorMessage(xhr, fallback) {
        if (xhr.responseJSON) {
            if (xhr.responseJSON.errors) {
                const firstKey = Object.keys(xhr.responseJSON.errors)[0];
                if (firstKey && xhr.responseJSON.errors[firstKey].length) {
                    return xhr.responseJSON.errors[firstKey][0];
                }
            }
            if (xhr.responseJSON.message) {
                return xhr.responseJSON.message;
            }
        }
        return fallback;
    }

    // =========================================================================
    // 2. PASSWORD VISIBILITY TOGGLES
    // =========================================================================
    $('#togglePasswordBtn').on('click', function () {
        const $pwd = $('#inputPassword');
        const $icon = $(this).find('i');
        if ($pwd.attr('type') === 'password') {
            $pwd.attr('type', 'text');
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            $pwd.attr('type', 'password');
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    $('.toggle-pwd-btn').on('click', function () {
        const targetSelector = $(this).data('target');
        const $pwd = $(targetSelector);
        const $icon = $(this).find('i');
        if (!$pwd.length) return;
        if ($pwd.attr('type') === 'password') {
            $pwd.attr('type', 'text');
            $icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            $pwd.attr('type', 'password');
            $icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // =========================================================================
    // 3. LOGIN PAGE CONTROLLER
    // =========================================================================
    $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $submitBtn = $('#btnSubmitLogin');
        const idUser = $('#inputEmail').val().trim();
        const password = $('#inputPassword').val().trim();
        const remember = $('#rememberMe').is(':checked') ? 1 : 0;

        if (!idUser || !password) {
            $('#loginAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> Mohon isi username/email dan password.').removeClass('d-none');
            return;
        }

        $('#loginAlert').addClass('d-none');
        $submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Memproses...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: {
                id_user: idUser,
                password: password,
                remember: remember
            },
            success: function (res) {
                const targetUrl = (res && res.redirect) ? res.redirect : ($('#loginRedirectTarget').val() || '/workspace/kanban-project');
                triggerCurtainTransition(
                    '<i class="fa-solid fa-circle-check text-success me-2"></i> LOGIN BERHASIL',
                    'Membuka Dashboard Workspace & Live Telemetry...',
                    targetUrl
                );
            },
            error: function (xhr) {
                const msg = extractErrorMessage(xhr, 'Login gagal. Silakan periksa kembali kredensial Anda.');
                $('#loginAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> ' + msg).removeClass('d-none');
                $submitBtn.prop('disabled', false).html('<span>Masuk</span><i class="fa-solid fa-arrow-right fs-8"></i>');
            }
        });
    });

    // =========================================================================
    // 4. FORGOT PASSWORD CONTROLLER
    // =========================================================================
    $('#forgotPasswordForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $submitBtn = $('#btnSubmitForgot');
        const idUser = $('#inputResetEmail').val().trim();

        if (!idUser) {
            $('#forgotAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> Silakan masukkan email atau username terdaftar Anda.').removeClass('d-none');
            return;
        }

        $('#forgotAlert').addClass('d-none');
        $submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Mengirim Kode...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: { id_user: idUser },
            success: function (res) {
                const targetUrl = (res && res.redirect) ? res.redirect : ($('#forgotRedirectTarget').val() || '/forgot-password/otp');
                triggerCurtainTransition(
                    '<i class="fa-solid fa-paper-plane text-primary me-2"></i> KODE TERKIRIM',
                    'Kode verifikasi OTP 6-digit telah disiapkan. Membuka verifikasi...',
                    targetUrl
                );
            },
            error: function (xhr) {
                const msg = extractErrorMessage(xhr, 'Gagal mengirim kode OTP.');
                $('#forgotAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> ' + msg).removeClass('d-none');
                $submitBtn.prop('disabled', false).html('<span>Kirim Kode OTP</span><i class="fa-solid fa-paper-plane fs-8"></i>');
            }
        });
    });

    // =========================================================================
    // 5. OTP 6-BOX VERIFICATION CONTROLLER
    // =========================================================================
    const $otpBoxes = $('.otp-box');

    if ($otpBoxes.length) {
        $otpBoxes.each(function (index) {
            const $this = $(this);

            $this.on('input', function () {
                const val = $(this).val().replace(/[^0-9]/g, '');
                $(this).val(val);

                if (val.length >= 1) {
                    $(this).addClass('is-filled');
                    if (index < $otpBoxes.length - 1) {
                        $otpBoxes.eq(index + 1).focus();
                    }
                } else {
                    $(this).removeClass('is-filled');
                }
            });

            $this.on('keydown', function (e) {
                if (e.key === 'Backspace' && !$(this).val() && index > 0) {
                    $otpBoxes.eq(index - 1).focus().val('').removeClass('is-filled');
                }
            });

            $this.on('paste', function (e) {
                e.preventDefault();
                const pasteData = (e.originalEvent.clipboardData || window.clipboardData).getData('text').trim().replace(/[^0-9]/g, '');
                if (pasteData.length > 0) {
                    for (let i = 0; i < $otpBoxes.length && i < pasteData.length; i++) {
                        $otpBoxes.eq(i).val(pasteData[i]).addClass('is-filled');
                    }
                    const nextIndex = Math.min(pasteData.length, $otpBoxes.length - 1);
                    $otpBoxes.eq(nextIndex).focus();
                }
            });
        });

        let countdownInterval = null;
        function startOtpCountdown() {
            if (countdownInterval) clearInterval(countdownInterval);
            let countdownSeconds = 90;
            $('#otpCountdownTimer').text('01:30');
            countdownInterval = setInterval(function () {
                countdownSeconds--;
                const mins = String(Math.floor(countdownSeconds / 60)).padStart(2, '0');
                const secs = String(countdownSeconds % 60).padStart(2, '0');
                $('#otpCountdownTimer').text(`${mins}:${secs}`);

                if (countdownSeconds <= 0) {
                    clearInterval(countdownInterval);
                    $('#resendOtpCountdownText').addClass('d-none');
                    $('#btnResendOtp').removeClass('d-none');
                }
            }, 1000);
        }
        startOtpCountdown();

        $('#btnResendOtp').on('click', function () {
            const $btn = $(this);
            const resendUrl = $('#otpResendUrl').val();
            $btn.prop('disabled', true);

            $.ajax({
                url: resendUrl,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    $btn.addClass('d-none').prop('disabled', false);
                    $('#resendOtpCountdownText').removeClass('d-none');
                    startOtpCountdown();
                    const msg = (res && res.message) ? res.message : 'Kode OTP baru berhasil dikirim ulang!';
                    $('#resendToastMsg').html('<i class="fa-solid fa-circle-check text-success me-1"></i> ' + msg).fadeIn().delay(3000).fadeOut();
                },
                error: function (xhr) {
                    $btn.prop('disabled', false);
                    const msg = extractErrorMessage(xhr, 'Gagal mengirim ulang kode OTP.');
                    $('#otpAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> ' + msg).removeClass('d-none');
                }
            });
        });

        $('#otpForm').on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $submitBtn = $('#btnSubmitOtp');
            let enteredCode = '';

            $otpBoxes.each(function () {
                enteredCode += $(this).val().trim();
            });

            if (enteredCode.length < 6) {
                $('#otpAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> Mohon masukkan 6 digit kode OTP secara lengkap.').removeClass('d-none');
                $otpBoxes.each(function () {
                    if (!$(this).val()) $(this).addClass('is-invalid');
                });
                return;
            }

            $('#otpAlert').addClass('d-none');
            $otpBoxes.removeClass('is-invalid');
            $submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Memverifikasi...');

            $.ajax({
                url: $form.attr('action'),
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                data: { otp: enteredCode },
                success: function (res) {
                    const targetUrl = (res && res.redirect) ? res.redirect : ($('#otpRedirectTarget').val() || '/reset-password');
                    triggerCurtainTransition(
                        '<i class="fa-solid fa-circle-check text-success me-2"></i> VERIFIKASI BERHASIL',
                        'Otorisasi OTP terkonfirmasi. Membuka halaman reset password...',
                        targetUrl
                    );
                },
                error: function (xhr) {
                    const msg = extractErrorMessage(xhr, 'Kode OTP tidak valid atau kedaluwarsa.');
                    $('#otpAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> ' + msg).removeClass('d-none');
                    $submitBtn.prop('disabled', false).html('<span>Verifikasi &amp; Lanjutkan</span><i class="fa-solid fa-circle-check fs-8"></i>');
                }
            });
        });
    }

    // =========================================================================
    // 6. RESET PASSWORD CONTROLLER
    // =========================================================================
    $('#resetPasswordForm').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $submitBtn = $('#btnSubmitReset');
        const password = $('#inputNewPassword').val();
        const passwordConfirmation = $('#inputConfirmPassword').val();

        if (!password || password.length < 8) {
            $('#resetAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> Password minimal 8 karakter.').removeClass('d-none');
            return;
        }
        if (password !== passwordConfirmation) {
            $('#resetAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> Konfirmasi password tidak cocok.').removeClass('d-none');
            return;
        }

        $('#resetAlert').addClass('d-none');
        $submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin me-2"></i> Menyimpan...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: {
                password: password,
                password_confirmation: passwordConfirmation
            },
            success: function (res) {
                const targetUrl = (res && res.redirect) ? res.redirect : ($('#resetRedirectTarget').val() || '/login');
                triggerCurtainTransition(
                    '<i class="fa-solid fa-circle-check text-success me-2"></i> PASSWORD DIPERBARUI',
                    'Kata sandi baru tersimpan. Mengalihkan ke halaman login...',
                    targetUrl
                );
            },
            error: function (xhr) {
                const msg = extractErrorMessage(xhr, 'Gagal memperbarui password.');
                $('#resetAlert').html('<i class="fa-solid fa-circle-exclamation me-1"></i> ' + msg).removeClass('d-none');
                $submitBtn.prop('disabled', false).html('<span>Simpan Password Baru</span><i class="fa-solid fa-check fs-8"></i>');
            }
        });
    });
});
