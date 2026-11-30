<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva alta de Partner en ScoreBox</title>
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
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .header {
            background-color: #0f172a;
            padding: 24px 30px;
            text-align: left;
            border-bottom: 3px solid #0288D1;
        }
        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }
        .header p {
            color: #94a3b8;
            margin: 4px 0 0 0;
            font-size: 13px;
        }
        .content {
            padding: 30px;
        }
        .status-badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 16px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px;
        }
        .data-table th, .data-table td {
            padding: 10px 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .data-table th {
            width: 35%;
            color: #64748b;
            font-weight: 600;
            background-color: #f8fafc;
        }
        .data-table td {
            color: #0f172a;
            font-weight: 500;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background-color: #0288D1;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            margin-top: 15px;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px 30px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Notificación para Administrador</h1>
            <p>ScoreBox Admin · Red Oficial de Partners</p>
        </div>
        <div class="content">
            <span class="status-badge">Nueva Solicitud de Partner</span>
            <h2 style="font-size: 18px; margin: 0 0 12px 0; color: #0f172a;">Se ha registrado un nuevo colaborador</h2>
            <p style="font-size: 14px; color: #475569; line-height: 1.5; margin: 0 0 20px 0;">
                Un nuevo establecimiento o entidad ha completado el formulario de alta en <strong>scorebox.pro/partners.html</strong>. Se le ha enviado un correo de validación para verificar su identidad antes de activar su cuenta y código.
            </p>

            <table class="data-table">
                <tr>
                    <th>Entidad / Negocio</th>
                    <td><strong>{{ $partner->name }}</strong></td>
                </tr>
                <tr>
                    <th>Persona de Contacto</th>
                    <td>{{ $user->name }}</td>
                </tr>
                <tr>
                    <th>Correo Electrónico</th>
                    <td><a href="mailto:{{ $user->email }}" style="color: #0288D1;">{{ $user->email }}</a></td>
                </tr>
                <tr>
                    <th>Teléfono</th>
                    <td>{{ $partner->phone ?? 'No indicado' }}</td>
                </tr>
                <tr>
                    <th>Código Deseado</th>
                    <td><span style="font-family: monospace; font-weight: 700; background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px;">{{ $promoCode->code }}</span></td>
                </tr>
                <tr>
                    <th>Ubicación</th>
                    <td>{{ $partner->city ?? 'No especificada' }}, {{ $partner->country ?? 'España' }}</td>
                </tr>
                <tr>
                    <th>Tipo / Notas</th>
                    <td>{{ $partner->notes ?? 'Sin notas' }}</td>
                </tr>
                <tr>
                    <th>Estado Actual</th>
                    <td><span style="color: #d97706; font-weight: 700;">Pendiente de validación de email por el usuario</span></td>
                </tr>
            </table>

            <div style="text-align: center; margin-top: 25px;">
                <a href="{{ $adminPartnersUrl }}" class="btn">Ver en Panel de Administración &rarr;</a>
            </div>
        </div>
        <div class="footer">
            Mensaje generado automáticamente por el sistema de ScoreBox Partners (admin.scorebox.pro).
        </div>
    </div>
</body>
</html>
