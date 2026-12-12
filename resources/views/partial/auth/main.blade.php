<!DOCTYPE html>
<html lang="id" class="itm">

<head>
    @include('partial.auth.header')
</head>

<body class="theme-light">
    <main class="itm-auth">
        <section class="itm-auth-form">
            <div class="itm-auth-inner">
                <div class="itm-auth-logo">
                    <img src="{{ asset('logo/IntiMandiri.png') }}" alt="Inti Mandiri">
                    <div class="itm-brand-text">
                        <span class="itm-brand-name">PT INTI MANDIRI UTAMA TRANS</span>
                        <span class="itm-brand-tag">Container Yard · Warehousing · Transportation</span>
                    </div>
                </div>

                <h1 class="itm-auth-title">Selamat datang 👋</h1>
                <p class="itm-auth-sub">Masuk dengan email dan kata sandi akun Anda.</p>

                @yield('content')

                <p class="text-muted mt-5 mb-0" style="font-size:.8rem">&copy; {{ date('Y') }} PT Inti Mandiri Utama Trans</p>
            </div>
        </section>

        <section class="itm-auth-art" aria-hidden="true">
            <h2>Depo &amp; CFS Information System</h2>
            <p>Pantau container, manifest LCL/FCL, dokumen Beacukai, gate in/out, dan invoice dalam satu tempat.</p>
            <div class="itm-auth-chips">
                <span>Container Yard</span>
                <span>Warehousing</span>
                <span>Transportation</span>
            </div>
        </section>
    </main>
</body>

</html>
