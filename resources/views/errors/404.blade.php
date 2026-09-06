<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Page Not Found | SecureOps</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #0f1117; color: #e2e8f0; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .error-code { font-size: 8rem; font-weight: 900; line-height: 1; color: #0d6efd; opacity: .12; position: absolute; top: 50%; left: 50%; transform: translate(-50%,-50%); user-select: none; }
        .error-card { position: relative; z-index: 1; }
    </style>
</head>
<body>
    <div class="container text-center py-5">
        <div class="position-relative d-inline-block">
            <div class="error-code">404</div>
            <div class="error-card">
                <i class="bi bi-file-earmark-x-fill text-primary" style="font-size:4rem"></i>
                <h1 class="mt-3 fw-bold text-white">Page Not Found</h1>
                <p class="text-secondary lead mb-4">
                    The resource you requested could not be located.<br>
                    <small>It may have been moved, deleted, or the URL might be incorrect.</small>
                </p>
                <div class="d-flex gap-3 justify-content-center">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary px-4">
                            <i class="bi bi-house-fill me-2"></i>Back to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary px-4">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                        </a>
                    @endauth
                    <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-arrow-left me-2"></i>Go Back
                    </a>
                </div>
                <p class="text-secondary mt-4" style="font-size:.8rem">
                    <i class="bi bi-clock me-1"></i>{{ now()->format('Y-m-d H:i:s T') }}
                    &middot; HTTP 404 Not Found
                </p>
            </div>
        </div>
    </div>
</body>
</html>
