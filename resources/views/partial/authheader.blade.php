@php
    $__user = Auth::user();
    $__initials = $__user ? collect(explode(' ', trim($__user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') : '?';
@endphp
<nav class="navbar navbar-expand navbar-light navbar-top itm-topbar">
    <div class="container-fluid px-0">
        <a href="#" class="burger-btn d-flex" aria-label="Buka/tutup menu"><i class="bi bi-justify fs-4"></i></a>
        <span class="itm-topbar-title d-none d-md-inline">{{ $title ?? '' }}</span>

        <div class="ms-auto d-flex align-items-center">
            <span class="itm-date-chip"><i class="bi bi-calendar3"></i><span id="itm-today">{{ now()->format('d M Y') }}</span></span>

            @if ($__user)
            <div class="dropdown">
                <a href="#" class="itm-user" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="itm-user-text text-end">
                        <div class="itm-user-name">{{ $__user->name }}</div>
                        <div class="itm-user-mail">{{ $__user->email }}</div>
                    </div>
                    <span class="itm-avatar">
                        @if ($__user->profile)
                            <img src="{{ asset('storage/profil/' . $__user->profile) }}" alt="{{ $__user->name }}">
                        @else
                            {{ $__initials }}
                        @endif
                    </span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" style="min-width: 13rem;">
                    <li><h6 class="dropdown-header">Halo, {{ \Illuminate\Support\Str::words($__user->name, 2, '') }}</h6></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('user.profile.index') }}"><i class="bi bi-person me-2"></i> Profil Saya</a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="bi bi-box-arrow-left me-2"></i> {{ __('Logout') }}
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                            @csrf
                        </form>
                    </li>
                </ul>
            </div>
            @endif
        </div>
    </div>
</nav>
