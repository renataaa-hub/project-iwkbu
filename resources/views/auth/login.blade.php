<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | IWKBU Jasa Raharja</title>

    {{-- Google Fonts: Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    {{-- AdminLTE 3 + Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    
    {{-- Font Awesome --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            height: 100vh;
            margin: 0;
            display: flex;
            background-color: #f4f6f9;
            overflow: hidden;
        }
        
        /* Area Kiri (Gambar Nanti) */
        .login-left {
            flex: 1;
            background-color: #000000;
            background-image: url('{{ asset('images/login-bg.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        /* Area Kanan (Form Login) */
        .login-right {
            width: 450px;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 40px;
            box-shadow: -5px 0 25px rgba(0, 0, 0, 0.5);
            z-index: 10;
        }

        .login-box {
            width: 100%;
        }

        .card {
            border: 0;
            box-shadow: none;
            background: transparent;
        }

        .login-logo {
            font-size: 24px;
            font-weight: 700;
            color: #1e3a5f;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .login-logo img {
            width: 60px;
            height: 60px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .btn-primary {
            background-color: #1e3a5f;
            border-color: #1e3a5f;
            padding: 10px 15px;
            border-radius: 6px;
        }
        .btn-primary:hover {
            background-color: #2c5282;
            border-color: #2c5282;
        }
        .input-group-text {
            background-color: #f8f9fa;
            border-radius: 6px 0 0 6px !important;
        }
        .form-control {
            border-radius: 0 6px 6px 0 !important;
            padding: 10px 15px;
            height: auto;
        }
    </style>
</head>
<body class="hold-transition">

    <!-- KIRI: Area Gambar (Placeholder) -->
    <div class="login-left">
    </div>

    <!-- KANAN: Form Login -->
    <div class="login-right">
        <div class="login-box">
            <div class="login-logo">
                <img src="{{ asset('images/logo-jr.png') }}" alt="Logo Jasa Raharja"><br>
                IWKBU Monitoring
            </div>
            
            <div class="card">
                <div class="card-body login-card-body p-0">
                    <p class="login-box-msg text-muted mb-4 px-0">Silakan login untuk memulai sesi Anda</p>

                    @if (session('status'))
                        <div class="alert alert-success fs-sm py-2">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="input-group mb-4">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <span class="fas fa-envelope"></span>
                                </div>
                            </div>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="Email" value="{{ old('email') }}" required autofocus autocomplete="username">
                            @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="input-group mb-4">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <span class="fas fa-lock"></span>
                                </div>
                            </div>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Password" required autocomplete="current-password">
                            @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="row align-items-center mt-2">
                            <div class="col-12 mb-3">
                                <div class="icheck-primary">
                                    <input type="checkbox" id="remember" name="remember">
                                    <label for="remember" class="fs-sm text-muted fw-normal ml-1" style="font-size: 14px;">
                                        Ingat Saya
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary btn-block w-100 fw-semibold shadow-sm">Log In</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="text-center mt-5 text-muted" style="font-size: 13px;">
                &copy; {{ date('Y') }} PT Jasa Raharja
            </div>
        </div>
    </div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
