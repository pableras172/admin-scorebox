<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido a ScoreBox Partners</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f6f4f9;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1c1b1f;
            -webkit-text-size-adjust: 100%;
        }
        .container {
            max-width: 600px;
            margin: 24px auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #e7e0ec;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
        }
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            padding: 32px 24px;
            text-align: center;
            color: #ffffff;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .header p {
            margin: 8px 0 0;
            color: #93c5fd;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
        }
        .content {
            padding: 36px 32px;
            font-size: 16px;
            line-height: 1.65;
            color: #1c1b1f;
        }
        .content p {
            margin-top: 0;
            margin-bottom: 16px;
        }
        .credentials-box {
            background-color: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px 24px;
            margin: 24px 0;
        }
        .credential-row {
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .credential-row:last-child {
            border-bottom: none;
        }
        .credential-label {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .credential-value {
            font-family: monospace;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 4px 10px;
            border-radius: 6px;
        }
        .promo-highlight {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 2px dashed #2563eb;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }
        .promo-highlight .code-badge {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: 2px;
            color: #1d4ed8;
            font-family: monospace;
            margin: 8px 0;
        }
        .btn-panel {
            display: inline-block;
            background-color: #1d4ed8;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 16px;
            padding: 14px 28px;
            border-radius: 999px;
            text-decoration: none;
            text-align: center;
            margin: 20px 0 10px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 24px 32px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f6f4f9; padding: 24px 12px;">
        <tr>
            <td align="center">
                <div class="container">
                    <div class="header">
                        <h1>ScoreBox Partners</h1>
                        <p>Red Oficial de Colaboradores</p>
                    </div>

                    <div class="content">
                        <p>Hola <strong>{{ $user->name }}</strong>,</p>

                        <p>¡Te damos la bienvenida al <strong>Programa de Partners de ScoreBox</strong>! Hemos completado el registro de tu entidad <strong>{{ $partner->name }}</strong>.</p>

                        <div class="promo-highlight">
                            <div style="font-size: 13px; color: #1e40af; font-weight: 700; text-transform: uppercase;">Tu Código Promocional Oficial</div>
                            <div class="code-badge">{{ $promoCode->code }}</div>
                            <div style="font-size: 13px; color: #475569;">Tus clientes y alumnos pueden introducir este código en la app para activar su prueba de cortesía sin tarjeta.</div>
                        </div>

                        <p>A continuación tienes tus credenciales para acceder a tu panel de control privado:</p>

                        <div class="credentials-box">
                            <div class="credential-row">
                                <span class="credential-label">Usuario / Email</span>
                                <span class="credential-value">{{ $user->email }}</span>
                            </div>
                            <div class="credential-row">
                                <span class="credential-label">Contraseña Temporal</span>
                                <span class="credential-value">{{ $plainPassword }}</span>
                            </div>
                            <div class="credential-row">
                                <span class="credential-label">URL de Acceso al Panel</span>
                                <span class="credential-value" style="font-size: 12px;">{{ $loginUrl }}</span>
                            </div>
                        </div>

                        <div style="text-align: center;">
                            <a href="{{ $loginUrl }}" class="btn-panel" target="_blank" rel="noopener noreferrer">
                                Entrar a mi Panel de Control
                            </a>
                        </div>

                        <p style="margin-top: 24px; font-size: 14px; color: #475569;">
                            Desde tu panel podrás consultar en tiempo real los canjes de tu código, las conversiones a ScoreBox PRO, descargar la cartelería con código QR para tu mostrador o aula, y gestionar tus datos de cobro de comisiones.
                        </p>

                        <p style="font-size: 13px; color: #64748b; margin-top: 20px;">
                            Por seguridad, te recomendamos cambiar tu contraseña una vez inicies sesión en el apartado de Perfil.
                        </p>
                    </div>

                    <div class="footer">
                        <p>&copy; {{ date('Y') }} ScoreBox.pro · Todos los derechos reservados.</p>
                        <p>Soporte a Partners: <a href="mailto:partners@scorebox.pro" style="color:#2563eb;">partners@scorebox.pro</a></p>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
