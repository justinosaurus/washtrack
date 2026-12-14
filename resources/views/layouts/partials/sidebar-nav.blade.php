<div class="wt-brand d-flex align-items-center justify-content-between">
    <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white">
        <span class="wt-brand-icon">
            <i class="bi bi-droplet-half"></i>
        </span>
        <div>
            <div class="fw-bold lh-1">{{ config('app.name', 'WashTrack') }}</div>
            <small class="text-secondary" style="font-size: 0.72rem;">Laundry &amp; Claim Stubs</small>
        </div>
    </a>
</div>

<nav class="py-2 flex-grow-1">
    <div class="wt-nav-section">Operations</div>
    <a href="{{ route('dashboard') }}" class="wt-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <a href="{{ route('orders.create') }}" class="wt-nav-link {{ request()->routeIs('orders.create') ? 'active' : '' }}">
        <i class="bi bi-plus-circle"></i>
        <span>Create Order</span>
    </a>
    <a href="{{ route('queue.index') }}" class="wt-nav-link {{ request()->routeIs('queue.*') ? 'active' : '' }}">
        <i class="bi bi-kanban"></i>
        <span>Queue Management</span>
    </a>
    <a href="{{ route('pickup.index') }}" class="wt-nav-link {{ request()->routeIs('pickup.*') || request()->routeIs('orders.payment-release') ? 'active' : '' }}">
        <i class="bi bi-bag-check"></i>
        <span>Ready for Pickup</span>
    </a>

    <div class="wt-nav-section">Records &amp; Audit</div>
    <a href="{{ route('orders.index') }}" class="wt-nav-link {{ request()->routeIs('orders.index') || request()->routeIs('orders.show') ? 'active' : '' }}">
        <i class="bi bi-receipt"></i>
        <span>Order Management</span>
    </a>
    <a href="{{ route('history.index') }}" class="wt-nav-link {{ request()->routeIs('history.*') ? 'active' : '' }}">
        <i class="bi bi-clock-history"></i>
        <span>Order History</span>
    </a>
    <a href="{{ route('reports.index') }}" class="wt-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
        <i class="bi bi-bar-chart-line"></i>
        <span>Reports</span>
    </a>

    @if(auth()->user()->isAdministrator())
        <div class="wt-nav-section">Administration</div>
        <a href="{{ route('categories.index') }}" class="wt-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
            <i class="bi bi-tags"></i>
            <span>Categories &amp; Pricing</span>
        </a>
        <a href="{{ route('users.index') }}" class="wt-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i>
            <span>User Management</span>
        </a>
    @endif

    <div class="wt-nav-section">Account</div>
    <a href="{{ route('profile.edit') }}" class="wt-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
        <i class="bi bi-person-gear"></i>
        <span>Profile &amp; Password</span>
    </a>
</nav>

<div class="p-3 border-top border-secondary border-opacity-25 mt-auto">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="text-truncate pe-2">
            <div class="small fw-semibold text-white text-truncate">{{ auth()->user()->name }}</div>
            <div class="text-secondary" style="font-size: 0.75rem;">
                {{ auth()->user()->role->label() }} &middot; {{ auth()->user()->username }}
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-light btn-sm w-100">
            <i class="bi bi-box-arrow-right me-1"></i> Sign Out
        </button>
    </form>
</div>
