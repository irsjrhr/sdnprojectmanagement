@php
$rawMessage = $message ?? (isset($exception) ? $exception->getMessage() : '') ?: 'Anda tidak memiliki hak akses untuk tindakan ini.';
$isProjectScope = ($authScope ?? null) === 'project' || str_contains($rawMessage, '[Autorisasi Project]');
$scopeLabel = $isProjectScope ? 'Autorisasi Level Project (Per-Project RBAC)' : 'Autorisasi Level Aplikasi (Global RBAC)';
$badgeClass = $isProjectScope ? 'bg-warning-subtle text-warning-emphasis border-warning-subtle' : 'bg-danger-subtle text-danger border-danger-subtle';
$iconBg = $isProjectScope ? 'linear-gradient(135deg, #f59e0b, #d97706)' : 'linear-gradient(135deg, #ef4444, #dc2626)';
$ringColor = $isProjectScope ? 'rgba(245, 158, 11, 0.25)' : 'rgba(239, 68, 68, 0.25)';
$cleanMessage = trim(str_replace(['[Autorisasi Aplikasi]', '[Autorisasi Project]'], '', $rawMessage));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak - Syncboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            display: flex;
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 50%, #f1f5f9 100%);
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
            position: relative;
        }

        .bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(70px);
            opacity: 0.45;
            z-index: 0;
            pointer-events: none;
            animation: floatOrb 9s ease-in-out infinite alternate;
        }

        .bg-orb-1 {
            width: 340px;
            height: 340px;
            background: #c7d2fe;
            top: -90px;
            right: -70px;
        }

        .bg-orb-2 {
            width: 280px;
            height: 280px;

            background: {
                    {
                    $isProjectScope ? '#fde68a': '#fecaca'
                }
            }

            ;
            bottom: -80px;
            left: -60px;
            animation-delay: -4s;
        }

        .error-card {
            position: relative;
            z-index: 1;
            max-width: 540px;
            width: 100%;
            border: 1px solid rgba(226, 232, 240, 0.9) !important;
            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.12) !important;
            animation: cardSlideUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        .shield-wrapper {
            position: relative;
            width: 84px;
            height: 84px;
            margin: 0 auto 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .shield-ring {
            position: absolute;
            inset: 0;
            border-radius: 22px;

            background: {
                    {
                    $ringColor
                }
            }

            ;
            animation: pulseRing 2.4s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        .shield-badge {
            position: relative;
            z-index: 1;
            width: 68px;
            height: 68px;
            border-radius: 18px;

            background: {
                    {
                    $iconBg
                }
            }

            ;
            animation: shieldFloat 3.2s ease-in-out infinite;
        }

        .fade-item {
            opacity: 0;
            transform: translateY(10px);
            animation: fadeSlideIn 0.45s ease forwards;
        }

        .fade-item-1 {
            animation-delay: 0.12s;
        }

        .fade-item-2 {
            animation-delay: 0.2s;
        }

        .fade-item-3 {
            animation-delay: 0.28s;
        }

        .fade-item-4 {
            animation-delay: 0.36s;
        }

        .btn-syncboard {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-syncboard:hover {
            transform: translateY(-2px);
        }

        @keyframes cardSlideUp {
            from {
                opacity: 0;
                transform: translateY(24px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes fadeSlideIn {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulseRing {

            0%,
            100% {
                transform: scale(0.95);
                opacity: 0.7;
            }

            50% {
                transform: scale(1.12);
                opacity: 0.25;
            }
        }

        @keyframes shieldFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-4px);
            }
        }

        @keyframes floatOrb {
            from {
                transform: translate(0, 0) scale(1);
            }

            to {
                transform: translate(24px, -20px) scale(1.08);
            }
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center p-4">
    <div class="bg-orb bg-orb-1"></div>
    <div class="bg-orb bg-orb-2"></div>

    <div class="card error-card rounded-4 bg-white p-4 p-md-5 text-center">
        <div class="shield-wrapper">
            <div class="shield-ring"></div>
            <div class="shield-badge d-flex align-items-center justify-content-center text-white shadow">
                <i class="fa-solid fa-shield-halved fs-2"></i>
            </div>
        </div>

        <div class="mb-2 fade-item fade-item-1">
            <span class="badge border rounded-pill px-3 py-1.5 fw-semibold {{ $badgeClass }}" style="font-size: 0.78rem;">
                <i class="fa-solid {{ $isProjectScope ? 'fa-folder-lock' : 'fa-lock' }} me-1"></i>
                {{ $scopeLabel }}
            </span>
        </div>

        <h1 class="h3 fw-extrabold text-dark mb-2 fade-item fade-item-2">403 &mdash; Akses Ditolak</h1>
        <p class="text-secondary mb-4 fade-item fade-item-2" style="font-size: 0.95rem;">
            {{ $cleanMessage }}
        </p>

        <div class="p-3 rounded-4 bg-light border text-start mb-4 fade-item fade-item-3" style="font-size: 0.82rem;">
            <div class="fw-bold text-dark mb-1">
                <i class="fa-solid fa-circle-info text-primary me-1"></i> Informasi Hak Akses
            </div>
            <div class="text-muted">
                @if ($isProjectScope)
                Hak akses ini diatur per proyek pada <strong>Role &amp; Permission Project</strong>. Hubungi <em>Project Lead</em> atau admin proyek Anda.
                @else
                Hak akses ini diatur secara global oleh <strong>Autorisasi Aplikasi (RBAC)</strong>. Hubungi Administrator sistem jika Anda memerlukan izin ke halaman ini.
                @if (! empty($requiredPermissions))
                <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center gap-1">
                    <span class="fw-semibold text-dark me-1">Izin yang dibutuhkan:</span>
                    @foreach ($requiredPermissions as $perm)
                    <code class="px-2 py-1 rounded bg-white border text-danger fw-semibold">{{ $perm }}</code>
                    @endforeach
                </div>
                @endif
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 fade-item fade-item-4">
            <button type="button" onclick="window.history.back()" class="btn btn-light border px-3 py-2 rounded-3 fw-semibold btn-syncboard">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </button>
            <a href="{{ url('/') }}" class="btn btn-primary px-4 py-2 rounded-3 fw-semibold shadow-sm btn-syncboard">
                <i class="fa-solid fa-house me-1"></i> Beranda
            </a>
        </div>
    </div>
</body>

</html>