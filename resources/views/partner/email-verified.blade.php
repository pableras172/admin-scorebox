<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta Activada | ScoreBox Partners</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .verified-card {
            background: rgba(30, 41, 59, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            padding: 44px 36px;
            max-width: 540px;
            width: 100%;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(16px);
        }
        .icon-circle {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.15);
            border: 2px solid rgba(16, 185, 129, 0.4);
            color: #34d399;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon-circle svg {
            width: 36px;
            height: 36px;
        }
        h1 {
            font-size: 1.75rem;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }
        p {
            font-size: 0.95rem;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .info-box {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 20px;
            text-align: left;
            margin-bottom: 28px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.9rem;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #94a3b8;
        }
        .info-value {
            font-weight: 700;
            color: #f1f5f9;
            font-family: monospace;
        }
        .btn-login {
            display: inline-block;
            width: 100%;
            background: #0288D1;
            color: #ffffff;
            font-weight: 700;
            font-size: 1rem;
            padding: 16px 28px;
            border-radius: 999px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(2, 136, 209, 0.4);
        }
        .btn-login:hover {
            background: #0277bd;
            transform: translateY(-1px);
        }
        .footer-note {
            margin-top: 20px;
            font-size: 0.8rem;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="verified-card">
        <div class="icon-circle">
            <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
            </svg>
        </div>

        <h1>¡Cuenta activada con éxito!</h1>
        <p>
            Tu dirección de correo <strong>{{ $user->email }}</strong> ha sido verificada. Tu cuenta de colaborador y tu código de prueba de cortesía para ScoreBox PRO ya están 100% activos.
        </p>

        <div class="info-box">
            <div class="info-row">
                <span class="info-label">Entidad:</span>
                <span class="info-value" style="font-family: inherit;">{{ $partner->name ?? 'ScoreBox Partner' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Usuario de acceso:</span>
                <span class="info-value">{{ $user->email }}</span>
            </div>
            @if ($promoCode)
            <div class="info-row">
                <span class="info-label">Código Activo:</span>
                <span class="info-value" style="color: #38bdf8;">{{ $promoCode->code }}</span>
            </div>
            @endif
            <div class="info-row">
                <span class="info-label">Estado de la cuenta:</span>
                <span class="info-value" style="color: #34d399; font-weight: 800;">ACTIVA</span>
            </div>
        </div>

        <a href="{{ $loginUrl }}" class="btn-login">
            Acceder a mi Panel de Control &rarr;
        </a>

        <div class="footer-note">
            ScoreBox Partners · Red Oficial de Colaboradores
        </div>
    </div>
</body>
</html>
