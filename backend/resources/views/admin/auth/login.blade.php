<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Huvy Cup CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F8FAFC;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 36px 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
        }
        .brand-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: #F97316;
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .btn-hc {
            background-color: #F97316;
            border-color: #F97316;
            color: #fff;
            border-radius: 10px;
            font-weight: 600;
            padding: 10px;
        }
        .btn-hc:hover {
            background-color: #EA580C;
            border-color: #EA580C;
            color: #fff;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="text-center mb-4">
        <div class="brand-icon mb-3"><i class="bi bi-cup-hot-fill"></i></div>
        <h4 class="fw-bold mb-1">Huvy Cup CMS</h4>
        <p class="text-muted small mb-0">Đăng nhập hềEthống quản trềEđềEuống</p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger small rounded-3 py-2">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success small rounded-3 py-2">{{ session('success') }}</div>
    @endif

    <form action="{{ route('admin.login.submit') }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-medium small">Email</label>
            <input type="email" name="email" class="form-control rounded-3" value="{{ old('email') }}" placeholder="admin@huvycup.com" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label fw-medium small">Mật khẩu</label>
            <input type="password" name="password" class="form-control rounded-3" placeholder="••••••••" required>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small text-muted" for="remember">Ghi nhềEđăng nhập</label>
        </div>
        <button type="submit" class="btn btn-hc w-100">Đăng nhập</button>
    </form>
</div>
</body>
</html>
