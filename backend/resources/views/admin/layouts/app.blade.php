<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Huvy Cup CMS')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --hc-orange: #F97316;
            --hc-orange-soft: #FFF7ED;
            --hc-bg: #F8FAFC;
            --hc-border: #E2E8F0;
            --hc-text: #1E293B;
            --hc-muted: #64748B;
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--hc-bg);
            color: var(--hc-text);
            margin: 0;
        }
        .cms-wrapper {
            display: flex;
            min-height: 100vh;
        }
        .cms-sidebar {
            width: 250px;
            background: #FFFFFF;
            border-right: 1px solid var(--hc-border);
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
        }
        .cms-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 12px 24px;
            font-size: 20px;
            font-weight: 700;
            color: var(--hc-text);
            text-decoration: none;
        }
        .cms-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: var(--hc-orange);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .cms-nav-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--hc-muted);
            padding: 12px 12px 6px;
        }
        .cms-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: 10px;
            color: var(--hc-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 4px;
            transition: all 0.15s ease;
        }
        .cms-nav-link:hover {
            background: var(--hc-orange-soft);
            color: var(--hc-orange);
        }
        .cms-nav-link.active {
            background: var(--hc-orange);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.25);
        }
        .cms-main {
            flex: 1;
            margin-left: 250px;
            display: flex;
            flex-direction: column;
        }
        .cms-topbar {
            background: #FFFFFF;
            border-bottom: 1px solid var(--hc-border);
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 90;
        }
        .cms-search {
            position: relative;
            width: 320px;
        }
        .cms-search input {
            padding-left: 38px;
            border-radius: 10px;
            border: 1px solid var(--hc-border);
            background: var(--hc-bg);
            font-size: 14px;
        }
        .cms-search i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--hc-muted);
        }
        .cms-content {
            padding: 28px;
            flex: 1;
        }
        .hc-card {
            background: #FFFFFF;
            border: 1px solid var(--hc-border);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        }
        .btn-hc {
            background-color: var(--hc-orange);
            border-color: var(--hc-orange);
            color: #fff;
            border-radius: 10px;
            font-weight: 500;
        }
        .btn-hc:hover {
            background-color: #EA580C;
            border-color: #EA580C;
            color: #fff;
        }
        .table thead th {
            background: var(--hc-orange-soft);
            color: var(--hc-text);
            font-weight: 600;
            font-size: 13px;
            border-bottom: none;
            padding: 12px 16px;
        }
        .table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
            font-size: 14px;
            border-color: var(--hc-border);
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="cms-wrapper">
    <!-- Sidebar -->
    @php $currentRole = auth()->user()->role->name ?? ''; @endphp
    <aside class="cms-sidebar">
        <a href="{{ $currentRole === 'admin' ? route('admin.dashboard') : route('admin.orders.index') }}" class="cms-brand">
            <span class="cms-brand-icon"><i class="bi bi-cup-hot-fill"></i></span>
            <span>Huvy Cup</span>
        </a>

        <div class="flex-grow-1 overflow-auto">
            @if($currentRole === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="cms-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
            @endif

            <div class="cms-nav-label">Bán hàng</div>
            <a href="{{ route('admin.orders.index') }}" class="cms-nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i>
                @if($currentRole === 'barista')
                    Đơn pha chế
                @elseif($currentRole === 'delivery_staff')
                    Đơn giao hàng
                @else
                    Đơn hàng
                @endif
            </a>

            @if($currentRole === 'admin')
                <div class="cms-nav-label">Thực đơn (Menu)</div>
                <a href="{{ route('admin.categories.index') }}" class="cms-nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i> Danh mục
                </a>
                <a href="{{ route('admin.products.index') }}" class="cms-nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                    <i class="bi bi-cup-straw"></i> Đồ uống
                </a>
                <a href="{{ route('admin.sizes.index') }}" class="cms-nav-link {{ request()->routeIs('admin.sizes.*') ? 'active' : '' }}">
                    <i class="bi bi-rulers"></i> Size ly
                </a>
                <a href="{{ route('admin.toppings.index') }}" class="cms-nav-link {{ request()->routeIs('admin.toppings.*') ? 'active' : '' }}">
                    <i class="bi bi-plus-circle"></i> Topping
                </a>
                <a href="{{ route('admin.topping-conflicts.index') }}" class="cms-nav-link {{ request()->routeIs('admin.topping-conflicts.*') ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle"></i> Xung đột Topping
                </a>

                <div class="cms-nav-label">Hệ thống</div>
                <a href="{{ route('admin.users.index') }}" class="cms-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Người dùng
                </a>
            @endif
        </div>
    </aside>

    <!-- Main -->
    <div class="cms-main">
        <header class="cms-topbar">
            <div class="cms-search">
                <i class="bi bi-search"></i>
                <input type="text" class="form-control" placeholder="Tìm kiếm nhanh...">
            </div>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light rounded-circle border" style="width:38px;height:38px;">
                    <i class="bi bi-bell"></i>
                </button>
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                         style="width:38px;height:38px;background:var(--hc-orange);">
                        {{ strtoupper(substr(auth()->user()->name ?? 'HA', 0, 2)) }}
                    </div>
                    <div class="lh-sm">
                        <div class="fw-semibold" style="font-size:14px;">{{ auth()->user()->name ?? 'Huvy Admin' }}</div>
                        <div class="text-muted" style="font-size:12px;">{{ auth()->user()->role->name ?? 'admin' }}</div>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="ms-2">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Đăng xuất">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </header>

        <main class="cms-content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger rounded-3">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
