<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activa tu cuenta de Partner en ScoreBox</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            padding: 32px 30px;
            text-align: center;
            border-bottom: 3px solid #0288D1;
        }
        .logo-text {
            color: #ffffff;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.025em;
            margin: 0;
        }
        .logo-sub {
            color: #38bdf8;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-top: 4px;
        }
        .content {
            padding: 36px 32px;
        }
        h2 {
            color: #0f172a;
            font-size: 20px;
            margin: 0 0 14px 0;
            font-weight: 700;
        }
        p {
            font-size: 15px;
            color: #475569;
            line-height: 1.6;
            margin: 0 0 18px 0;
        }
        .cta-box {
            text-align: center;
            margin: 30px 0;
            padding: 24px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
        }
        .btn-verify {
            display: inline-block;
            padding: 16px 36px;
            background: #0288D1;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 999px;
            font-weight: 700;
            font-size: 16px;
            box-shadow: 0 4px 12px rgba(2, 136, 209, 0.35);
        }
        .credentials-card {
            background-color: #0f172a;
            color: #ffffff;
            padding: 22px;
            border-radius: 10px;
            margin: 24px 0;
            font-size: 14px;
        }
        .credentials-card h4 {
            margin: 0 0 12px 0;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #38bdf8;
        }
        .cred-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .cred-label {
            color: #94a3b8;
        }
        .cred-value {
            font-family: monospace;
            font-weight: 700;
            color: #f8fafc;
        }
        .footer {
            background-color: #f8fafc;
            padding: 24px 30px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 class="logo-text">ScoreBox</h1>
            <div class="logo-sub">Programa Oficial de Partners</div>
        </div>
        <div class="content">
            <h2>¡Hola, {{ $user->name }}!</h2>
            <p>
                Gracias por solicitar el alta de <strong>{{ $partner->name }}</strong> en el Programa de Partners de ScoreBox.
            </p>
            <p>
                Para proteger la seguridad de tu cuenta y <strong>activar inmediatamente tu código promocional</strong> para tus clientes y alumnos, por favor confirma tu dirección de correo electrónico pulsando en el botón a continuación:
            </p>

            <div class="cta-box">
                <a href="{{ $verificationUrl }}" class="btn-verify">Validar correo y activar cuenta &rarr;</a>
                <p style="font-size: 12px; color: #64748b; margin-top: 14px; margin-bottom: 0;">
                    Este enlace de activación es seguro y personal para tu cuenta.
                </p>
            </div>

            <div class="credentials-card">
                <h4>Tus Credenciales Asignadas</h4>
                <div class="cred-item">
                    <span class="cred-label">Usuario / Login:</span>
                    <span class="cred-value">{{ $user->email }}</span>
                </div>
                <div class="cred-item">
                    <span class="cred-label">Contraseña Temporal:</span>
                    <span class="cred-value">{{ $plainPassword }}</span>
                </div>
                <div class="cred-item" style="border-bottom: none;">
                    <span class="cred-label">Código Promocional:</span>
                    <span class="cred-value" style="color: #38bdf8;">{{ $promoCode->code }}</span>
                </div>
            </div>

            <p style="font-size: 13px; color: #64748b; margin-top: 20px;">
                <em>Nota importante:</em> Una vez valides tu correo, tu cuenta quedará activada y podrás iniciar sesión directamente en tu panel administrativo en <a href="{{ $loginUrl }}" style="color: #0288D1;">{{ $loginUrl }}</a>.
            </p>

            <p style="font-size: 12px; color: #94a3b8; margin-top: 20px; word-break: break-all;">
                Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
                <a href="{{ $verificationUrl }}" style="color: #64748b;">{{ $verificationUrl }}</a>
            </p>
        </div>
        <div class="footer">
            &copy; 2026 ScoreBox · Red Oficial de Partners.<br>
            Si tú no has solicitado este registro, puedes desestimar este mensaje de forma segura.
        </div>
    </div>
</body>
</html>
