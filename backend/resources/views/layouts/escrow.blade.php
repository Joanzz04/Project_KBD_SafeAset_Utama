<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Escrow — SafeAset')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; min-height: 100vh; display: flex; flex-direction: column; }
        .navbar-brand { font-weight: 700; letter-spacing: 0.5px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .card-header { border-radius: 12px 12px 0 0 !important; font-weight: 600; }
        .status-badge { font-size: 0.85rem; padding: 0.5em 1em; font-weight: 500; }
        .step-indicator { display: flex; gap: 0.5rem; margin-bottom: 2rem; flex-wrap: wrap; }
        .step-item { flex: 1; min-width: 140px; text-align: center; padding: 0.75rem; border-radius: 10px; background: #fff; border: 2px solid #e9ecef; font-size: 0.85rem; color: #6c757d; }
        .step-item.active { border-color: #0d6efd; background: #e7f1ff; color: #0d6efd; font-weight: 600; }
        .step-item.done { border-color: #198754; background: #d1e7dd; color: #198754; }
        .step-item .step-num { display: block; font-size: 1.25rem; font-weight: 700; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: #6c757d; }
        .empty-state i { font-size: 3rem; opacity: 0.3; margin-bottom: 1rem; display: block; }
        footer { background: #fff; border-top: 1px solid #e9ecef; margin-top: auto; }
    </style>
</head>
<body>

{{-- Navbar --}}
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="/">
            <i class="bi bi-shield-check"></i> SafeAset
        </a>
        @auth
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-white-50 small">
                    <i class="bi bi-person-circle"></i> {{ auth()->user()->name ?? 'User' }}
                </span>
                @if(isset(auth()->user()->role))
                    <span class="badge bg-white text-primary">{{ auth()->user()->role }}</span>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="d-inline m-0">
                    @csrf
                    <button class="btn btn-sm btn-outline-light">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </button>
                </form>
            </div>
        @endauth
    </div>
</nav>

<div class="container py-4" style="max-width: 1100px;">

    {{-- Breadcrumb --}}
    @hasSection('breadcrumb')
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                @yield('breadcrumb')
            </ol>
        </nav>
    @endif

    {{-- Header --}}
    @hasSection('heading')
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-1">@yield('heading')</h3>
                @hasSection('subheading')
                    <p class="text-muted mb-0 small">@yield('subheading')</p>
                @endif
            </div>
            @hasSection('header_action')
                @yield('header_action')
            @endif
        </div>
    @endif

    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Ada kesalahan:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Content --}}
    @yield('content')

</div>

<footer class="text-center text-muted py-3">
    <small>&copy; {{ date('Y') }} SafeAset — Sistem Escrow Properti Aman</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>