<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $alert->title }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F8FA; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F7F8FA; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:16px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#FD4F3F; padding:20px 32px;">
                            <span style="color:#ffffff; font-size:18px; font-weight:bold;">{{ config('app.name', 'Esbozo App') }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <h1 style="margin:0 0 12px; font-size:18px; color:#111827;">{{ $alert->title }}</h1>
                            <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#4B5563;">{{ $alert->body }}</p>

                            @if ($url)
                                <a href="{{ $url }}" style="display:inline-block; background-color:#FD4F3F; color:#ffffff; text-decoration:none; font-size:14px; font-weight:bold; padding:12px 24px; border-radius:9999px;">
                                    Ver en {{ config('app.name', 'Esbozo App') }}
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px; border-top:1px solid #F3F4F6;">
                            <p style="margin:0; font-size:12px; color:#9CA3AF;">
                                Puedes desactivar estas notificaciones por correo desde Configuración en {{ config('app.name', 'Esbozo App') }}.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
