@php
    $moduleLabel = ucfirst($currentModule ?? 'Workspace');
    if (!isset($breadcrumbs) || !is_array($breadcrumbs)) {
        $breadcrumbs = [
            ['title' => $moduleLabel, 'url' => '#'],
        ];
        if (!empty($pageTitle)) {
            $breadcrumbs[] = ['title' => $pageTitle, 'url' => ''];
        }
    }
@endphp

<header class="top-navbar bg-white border-bottom px-4 d-flex align-items-center justify-content-between">
    <div class="navbar-left d-flex align-items-center gap-3">
        <button class="btn btn-light d-md-none" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
        </button>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 fs-7">
                @foreach ($breadcrumbs as $index => $bc)
                    @if ($index === count($breadcrumbs) - 1 || empty($bc['url']))
                        <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $bc['title'] }}</li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ $bc['url'] }}" class="text-muted text-decoration-none">{{ $bc['title'] }}</a></li>
                    @endif
                @endforeach
            </ol>
        </nav>
    </div>

    <div class="navbar-right d-flex align-items-center gap-3">
        <button class="btn btn-light btn-nav-icon rounded-circle position-relative" title="Notifications">
            <i class="fa-regular fa-bell"></i>
            <span class="notification-dot position-absolute top-0 start-100 translate-middle badge rounded-circle bg-danger p-1"></span>
        </button>
        <a href="{{ route('workspace.messages') }}" class="btn btn-light btn-nav-icon rounded-circle d-flex align-items-center justify-content-center" title="Messages">
            <i class="fa-regular fa-comment-dots"></i>
        </a>

        <div class="dropdown">
            <div class="user-profile-menu d-flex align-items-center gap-2 p-1 rounded-pill cursor-pointer" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="{{ asset('assets/img/user.jpg') }}" alt="{{ auth()->user()?->name ?? 'User' }}" class="avatar-md rounded-circle">
                <div class="user-meta d-flex flex-column d-none d-sm-flex">
                    <span class="user-name fw-bold fs-7 lh-1">{{ auth()->user()?->name ?? 'User' }}</span>
                    <span class="user-email text-muted fs-8">{{ auth()->user()?->email ?? '' }}</span>
                </div>
                <i class="fa-solid fa-chevron-down text-muted fs-8 ms-1"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 fs-7 py-1">
                <li><a class="dropdown-item py-2" href="{{ route('setting.account') }}"><i class="fa-regular fa-user me-2 text-primary"></i> Profile</a></li>
                <li><a class="dropdown-item py-2" href="{{ route('setting.general') }}"><i class="fa-solid fa-gear me-2 text-secondary"></i> Master Settings</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 text-danger">
                            <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
