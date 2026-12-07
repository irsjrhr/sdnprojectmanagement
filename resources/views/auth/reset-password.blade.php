@php
    $appName = config('app.name', 'SDN - Project Management');
    $pageTitle = $appName . ' | Reset Password';
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/img/sdnicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/sdnicon.png') }}">
    <title>{{ $pageTitle }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom Unified Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">
</head>

<body class="bg-dark">

    <!-- Main Auth Viewport Wrapper with 2-Column Split Curtain -->
    <div class="auth-split-wrapper" id="authWrapper">

        <!-- Behind-the-Curtains Portal Reveal -->
        <div class="auth-portal-reveal" id="authPortalReveal">
            <div class="portal-pulse-logo mb-3">
                <i class="fa-solid fa-circle-check text-success fs-2"></i>
            </div>
            <h3 class="fw-extrabold text-white text-uppercase tracking-wider mb-2" id="portalStatusTitle">
                PASSWORD UPDATED...
            </h3>
            <p class="text-white-50 fs-7 mb-3" id="portalStatusSub">
                Redirecting you to Sign In page...
            </p>
            <div class="spinner-border text-primary" role="status" style="width: 2rem; height: 2rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>

        <!-- 2-Column Split Card Container -->
        <div class="auth-split-card" id="authSplitCard">

            <!-- KOLOM KIRI: FORM RESET PASSWORD -->
            <div class="auth-curtain-left" id="authColLeft">
                <div class="auth-form-container">

                    <!-- Back Navigation Link -->
                    <a href="{{ route('login') }}" class="text-decoration-none text-muted fs-8 fw-bold mb-4 d-inline-flex align-items-center gap-2 hover-primary transition-all">
                        <i class="fa-solid fa-arrow-left fs-9"></i> Kembali ke Halaman Login
                    </a>

                    <!-- Brand Header -->
                    <div class="mb-4">
                        <div class="auth-brand-badge mb-3">
                            <i class="fa-solid fa-lock text-primary fs-5"></i>
                        </div>
                        <h1 class="h3 fw-extrabold text-dark mb-1">Set Password Baru</h1>
                        <p class="text-muted fs-7 mb-2">
                            Buat kata sandi baru yang kuat untuk akun:
                        </p>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 px-2.5 py-1.5 rounded-pill">
                            <i class="fa-solid fa-envelope me-1"></i> {{ $email }}
                        </span>
                    </div>

                    <!-- Alert Feedback Box -->
                    @if (session('error'))
                        <div id="resetAlert" class="alert alert-danger fs-7 py-2 px-3 rounded-3 mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                        </div>
                    @elseif ($errors->any())
                        <div id="resetAlert" class="alert alert-danger fs-7 py-2 px-3 rounded-3 mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> {{ $errors->first() }}
                        </div>
                    @else
                        <div id="resetAlert" class="alert alert-danger fs-7 py-2 px-3 rounded-3 d-none mb-3"></div>
                    @endif

                    <!-- Main Reset Password Form -->
                    <form id="resetPasswordForm" method="POST" action="{{ route('password.store') }}" novalidate>
                        @csrf
                        <input type="hidden" id="resetRedirectTarget" value="{{ route('login') }}">

                        <!-- New Password Input -->
                        <div class="mb-3">
                            <label for="inputNewPassword" class="form-label fs-7 fw-bold text-dark mb-1">Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted border-end-0"><i class="fa-solid fa-lock fs-7"></i></span>
                                <input type="password" class="form-control border-start-0 border-end-0 ps-0 fs-7" id="inputNewPassword" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" autofocus>
                                <button class="btn btn-outline-secondary border-start-0 text-muted toggle-pwd-btn" type="button" data-target="#inputNewPassword" title="Lihat password">
                                    <i class="fa-solid fa-eye fs-7"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm Password Input -->
                        <div class="mb-4">
                            <label for="inputConfirmPassword" class="form-label fs-7 fw-bold text-dark mb-1">Konfirmasi Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted border-end-0"><i class="fa-solid fa-shield-check fs-7"></i></span>
                                <input type="password" class="form-control border-start-0 border-end-0 ps-0 fs-7" id="inputConfirmPassword" name="password_confirmation" placeholder="Ulangi password baru" required autocomplete="new-password">
                                <button class="btn btn-outline-secondary border-start-0 text-muted toggle-pwd-btn" type="button" data-target="#inputConfirmPassword" title="Lihat password">
                                    <i class="fa-solid fa-eye fs-7"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary w-100 py-2.5 rounded-3 fw-bold fs-7 shadow-sm d-flex align-items-center justify-content-center gap-2" id="btnSubmitReset">
                            <span>Simpan Password Baru</span>
                            <i class="fa-solid fa-check fs-8"></i>
                        </button>
                    </form>

                </div>
            </div>

            <!-- KOLOM KANAN: SLIDESHOW SHOWCASE -->
            <div class="auth-curtain-right" id="authColRight">

                <div class="slide-glow-orb bg-primary" style="top: 10%; right: 10%;"></div>
                <div class="slide-glow-orb bg-info" style="bottom: 10%; left: 10%;"></div>

                <div class="auth-slideshow-container">

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-10 px-2.5 py-1.5 rounded-pill fs-8">
                                <i class="fa-solid fa-shield-halved text-info me-1"></i> Zero-Trust Security
                            </span>
                            <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-20 px-2.5 py-1.5 rounded-pill fs-8">
                                <span class="dot dot-complete me-1"></span> OTP Verified
                            </span>
                        </div>
                        <span class="text-white-50 fs-8 font-monospace">Step 3 of 3 &bull; TLS 1.3</span>
                    </div>

                    <div class="my-auto">
                        <div class="auth-slide-card mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="badge bg-primary text-white p-2 rounded-3">
                                        <i class="fa-solid fa-key fs-7"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-white fw-bold mb-0">Credential Hardening</h6>
                                        <small class="text-white-50 fs-9">Bcrypt Encrypted Storage</small>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success fs-8">Identity Verified</span>
                            </div>

                            <div class="p-3 rounded-3 bg-black bg-opacity-40 border border-white border-opacity-10 mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="badge bg-success rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-check fs-9"></i></div>
                                        <span class="text-white-50 fs-8">Input Email Terdaftar</span>
                                    </div>
                                    <span class="badge bg-success-subtle text-success fs-9">Selesai</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="badge bg-success rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;"><i class="fa-solid fa-check fs-9"></i></div>
                                        <span class="text-white-50 fs-8">Verifikasi 6-Digit OTP</span>
                                    </div>
                                    <span class="badge bg-success-subtle text-success fs-9">Selesai</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="badge bg-primary rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center;">3</div>
                                        <span class="text-white fs-8 fw-semibold">Set Kata Sandi Baru</span>
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary fs-9">Tahap 3</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between text-white fs-8">
                                <span><i class="fa-solid fa-circle-check text-success me-1"></i> Minimum 8 Characters</span>
                                <span><i class="fa-solid fa-lock text-info me-1"></i> Hash Protected</span>
                            </div>
                        </div>

                        <h4 class="text-white fw-extrabold mb-2">Pembaruan Kredensial Aman</h4>
                        <p class="text-white-50 fs-7 mb-0">
                            Setelah kata sandi diperbarui, Anda dapat langsung masuk kembali ke SDN Project Management dengan kredensial baru Anda.
                        </p>
                    </div>

                    <div class="pt-3 border-top border-white border-opacity-10 d-flex align-items-center justify-content-between text-white-50 fs-8">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-shield-check text-success"></i>
                            <span>SOC2 Type II &bull; ISO/IEC 27001 Certified</span>
                        </div>
                        <span>SLA 99.99% Guaranteed</span>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- Core Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/js/auth.js') }}"></script>
</body>

</html>
