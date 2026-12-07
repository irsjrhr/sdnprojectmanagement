@php
    $appName = 'SDN - Project Management';
    $currentModule = $currentModule ?? 'workspace';
    $currentPage = $currentPage ?? 'dashboard';
    $fullTitle = isset($pageTitle) && $pageTitle !== '' ? $appName . ' | ' . $pageTitle : $appName;
    $hideSidebar = isset($hideSidebar) ? (bool) $hideSidebar : false;
    $hideNavbar = isset($hideNavbar) ? (bool) $hideNavbar : false;
    $includeTracker = isset($includeTracker) ? (bool) $includeTracker : true;
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('assets/img/sdnicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/sdnicon.png') }}">

    <title>{{ $fullTitle }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom Unified Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">

    @stack('styles')
</head>

<body class="bg-main">
    @include('layouts.partials.splash_screen', ['appName' => $appName])

    <div class="app-container d-flex">
        @if (!$hideSidebar)
            @include('layouts.partials.sidebar', [
                'currentModule' => $currentModule,
                'currentPage' => $currentPage,
            ])
        @endif

        <!-- Main Content Area -->
        <main class="main-content flex-grow-1 d-flex flex-column min-vh-100">
            @if (!$hideNavbar)
                @include('layouts.partials.navbar', [
                    'currentModule' => $currentModule,
                    'pageTitle' => $pageTitle ?? '',
                    'breadcrumbs' => $breadcrumbs ?? null,
                ])
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Core Libraries: jQuery & Bootstrap 5 Bundle JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Application Core Script -->
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <!-- Splash Screen Curtain Animation Controller -->
    <script src="{{ asset('assets/js/splash_screen.js') }}"></script>

    @if ($includeTracker)
        <!-- Centralized Documentation Tracker & Versioning Script -->
        <script src="{{ asset('assets/js/doc-tracker.js') }}"></script>
    @endif

    @stack('scripts')
</body>

</html>
