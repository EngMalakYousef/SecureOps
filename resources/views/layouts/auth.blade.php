<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Authentication') - SecureOps</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #080d1a;
            --primary-accent: #2563eb;
            --accent-hover: #1d4ed8;
            --bg-canvas: #080d1a;
            --border-subtle: #e2e8f0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #080d1a;
            background-image: 
                radial-gradient(ellipse 80% 50% at 50% -20%, rgba(37, 99, 235, 0.16), transparent 70%),
                radial-gradient(ellipse 60% 40% at 50% 120%, rgba(15, 23, 42, 0.7), transparent 70%),
                radial-gradient(circle at 1px 1px, rgba(255, 255, 255, 0.04) 1px, transparent 0);
            background-size: 100% 100%, 100% 100%, 30px 30px;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            margin: 0;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        .auth-card {
            background: #ffffff;
            border-radius: 1.125rem;
            box-shadow: 
                0 0 0 1px rgba(255, 255, 255, 0.1),
                0 20px 25px -5px rgba(0, 0, 0, 0.35),
                0 25px 50px -12px rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(226, 232, 240, 0.9);
            overflow: hidden;
            max-width: 480px;
            width: 100%;
        }
        .auth-header {
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
            padding: 2.25rem 2rem 1.35rem;
            text-align: center;
        }
        .auth-logo-badge {
            width: 52px;
            height: 52px;
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 50%, #3b82f6 100%);
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.5rem;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.28), inset 0 1px 0 rgba(255, 255, 255, 0.3);
            margin-bottom: 0.85rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .auth-brand {
            font-size: 1.625rem;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.03em;
            line-height: 1.2;
            margin-bottom: 0.25rem;
        }
        .auth-subtitle {
            color: #64748b;
            font-size: 0.8125rem;
            font-weight: 500;
            letter-spacing: 0.01em;
            margin-bottom: 0.85rem;
        }
        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.75rem;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.02em;
        }
        .security-status-dot {
            width: 6px;
            height: 6px;
            background-color: #22c55e;
            border-radius: 50%;
            display: inline-block;
        }
        .auth-body {
            padding: 1.75rem 2rem 1.85rem;
        }
        .form-label {
            font-size: 0.8125rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }
        .input-group {
            border-radius: 0.55rem;
            transition: all 0.15s ease;
        }
        .input-group-text {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #64748b;
            padding: 0.65rem 0.85rem;
            font-size: 0.95rem;
        }
        .input-group .form-control {
            border-left: 0;
            border-color: #cbd5e1;
            font-size: 0.875rem;
            color: #0f172a;
            padding: 0.65rem 0.85rem;
        }
        .input-group .form-control:focus {
            border-color: #cbd5e1;
            box-shadow: none;
        }
        .input-group:focus-within {
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
            border-radius: 0.55rem;
        }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control,
        .input-group:focus-within .btn-toggle-pwd {
            border-color: #2563eb;
        }
        .btn-toggle-pwd {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 0;
            color: #64748b;
            padding: 0.65rem 0.85rem;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .btn-toggle-pwd:hover {
            color: #0f172a;
            background-color: #f1f5f9;
        }
        .form-control, .form-select {
            border-radius: 0.55rem;
            padding: 0.65rem 0.85rem;
            border: 1px solid #cbd5e1;
            font-size: 0.875rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3.5px rgba(37, 99, 235, 0.14);
        }
        .form-check-input {
            width: 1.05rem;
            height: 1.05rem;
            border-color: #cbd5e1;
            border-radius: 0.25rem;
            cursor: pointer;
            margin-top: 0.1rem;
        }
        .form-check-input:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }
        .form-check-label {
            font-size: 0.8125rem;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }
        .btn-primary {
            background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
            border: 1px solid #1d4ed8;
            font-weight: 600;
            font-size: 0.925rem;
            padding: 0.725rem 1.25rem;
            border-radius: 0.55rem;
            letter-spacing: -0.01em;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05), 0 4px 12px rgba(37, 99, 235, 0.25);
            transition: all 0.18s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(180deg, #1d4ed8 0%, #1e40af 100%);
            border-color: #1e40af;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35);
            transform: translateY(-1px);
        }
        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);
        }
        .auth-demo-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1.15rem 1.75rem;
        }
        .demo-roles-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
        }
        .btn-demo-role {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.55rem 0.25rem;
            font-size: 0.775rem;
            font-weight: 600;
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            transition: all 0.15s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            text-decoration: none;
            width: 100%;
        }
        .btn-demo-role:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #0f172a;
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.06);
        }
        .btn-demo-role:active {
            transform: translateY(0);
            box-shadow: none;
        }
        .auth-footer-trust {
            text-align: center;
            margin-top: 1.25rem;
            font-size: 0.75rem;
            color: #64748b;
        }
        .auth-footer-trust span {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        @media (max-width: 576px) {
            .auth-header {
                padding: 1.75rem 1.25rem 1.15rem;
            }
            .auth-body {
                padding: 1.35rem 1.25rem 1.5rem;
            }
            .auth-demo-footer {
                padding: 1rem 1.25rem;
            }
            .demo-roles-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        @yield('content')
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
