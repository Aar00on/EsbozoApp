<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de finanzas</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1f2937;
            font-size: 12px;
            margin: 0;
            padding: 32px;
        }
        .header {
            width: 100%;
            display: table;
            margin-bottom: 28px;
        }
        .header .brand {
            display: table-cell;
            vertical-align: middle;
        }
        .header .brand .box {
            display: inline-block;
            width: 34px;
            height: 34px;
            vertical-align: middle;
        }
        .header .brand .wordmark {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-left: 10px;
            vertical-align: middle;
        }
        .header .meta {
            display: table-cell;
            text-align: right;
            vertical-align: middle;
        }
        .header .meta .code {
            font-size: 16px;
            font-weight: bold;
        }
        .cards {
            width: 100%;
            display: table;
            margin-bottom: 24px;
        }
        .cards .card {
            display: table-cell;
            width: 50%;
            padding: 12px 16px;
            background: #F7F8FA;
            border-radius: 8px;
        }
        .cards .card + .card {
            padding-left: 24px;
        }
        .cards .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9ca3af;
        }
        .cards .value {
            font-size: 22px;
            font-weight: bold;
            color: #FD4F3F;
            margin-top: 4px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9ca3af;
            margin-bottom: 6px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.items thead th {
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9ca3af;
            border-bottom: 1px solid #e5e7eb;
            padding: 8px 6px;
        }
        table.items tbody td {
            padding: 8px 6px;
            border-bottom: 1px solid #f3f4f6;
        }
        table.items td.num, table.items th.num {
            text-align: right;
        }
        .footer {
            margin-top: 40px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">
            <img class="box" src="{{ public_path('images/logo-icon.svg') }}" alt="Esbozo">
            <span class="wordmark">ESBOZO</span>
        </div>
        <div class="meta">
            <div class="code">Reporte de finanzas</div>
            <div>{{ now()->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</div>
        </div>
    </div>

    <div class="cards">
        <div class="card">
            <div class="label">Ingresos totales</div>
            <div class="value">${{ number_format($ingresosTotales, 2) }}</div>
        </div>
        <div class="card">
            <div class="label">Ingresos del mes</div>
            <div class="value">${{ number_format($ingresosDelMes, 2) }}</div>
        </div>
    </div>

    <p class="section-title">Facturas</p>
    <table class="items">
        <thead>
            <tr>
                <th>Código</th>
                <th>Cliente</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th class="num">Monto</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoices as $invoice)
                <tr>
                    <td>#{{ $invoice->code }}</td>
                    <td>{{ $invoice->client_name }}</td>
                    <td>{{ $invoice->issue_date->format('d/m/Y') }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</td>
                    <td class="num">${{ number_format((float) $invoice->total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Esbozo — Agencia de diseño &middot; Documento generado automáticamente, no requiere firma.
    </div>
</body>
</html>
