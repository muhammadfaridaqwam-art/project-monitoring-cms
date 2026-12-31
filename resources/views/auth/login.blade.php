<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PROJECT MONITORING CMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600&family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/project-monitoring.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-visual">
            <a href="{{ route('login') }}" class="login-brand">
                <span class="login-brand-mark"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                <span>PROJECT MONITORING</span>
            </a>
            <div class="login-visual-copy">
                <p class="login-eyebrow">PROJECT WORKSPACE</p>
                <h1>Semua progres,<br><span>dalam kendali.</span></h1>
                <p>Pantau perkembangan project dan koordinasi tim dengan lebih mudah.</p>
            </div>
            <span class="login-visual-footer">PROJECT MONITORING CMS</span>
        </section>

        <section class="login-card">
            <div class="login-card-inner">
            <div class="login-card-heading">
                <span class="login-card-icon"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i></span>
                <p class="login-kicker">Selamat datang kembali</p>
                <h2>Masuk ke akun Anda</h2>
                <p>Gunakan username dan password untuk melanjutkan.</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger login-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="login-form">
                @csrf
                <div class="login-field">
                    <label for="login-name">Username</label>
                    <div class="login-input-wrap">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                        <input id="login-name" type="text" name="name" class="form-control" value="{{ old('name') }}" autocomplete="username" placeholder="Masukkan username" required autofocus>
                    </div>
                </div>

                <div class="login-field">
                    <label for="login-password">Password</label>
                    <div class="login-input-wrap">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <input id="login-password" type="password" name="password" class="form-control" autocomplete="current-password" placeholder="Masukkan password" required>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <span>Masuk</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>
            <p class="login-security-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Akses khusus untuk pengguna terdaftar</p>
            </div>
        </section>
    </main>
</body>
</html>