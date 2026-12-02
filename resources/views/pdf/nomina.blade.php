<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Rol de Pago CALJIM #{{ $liquidacion->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; }
        .header { border-bottom: 2px solid #3154ce; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 20px; font-weight: bold; color: #101a2b; }
        .sub { font-size: 10px; color: #64748b; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #101a2b; color: #ffffff; font-size: 11px; }
        .total-row td { background: #ecfdf5; font-weight: bold; font-size: 13px; color: #065f46; }
        .footer { margin-top: 32px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">CALJIM — Comprobante de Liquidación de Nómina</div>
        <div class="sub">Paquisha, Zamora Chinchipe, Ecuador &bull; Fecha de emisión: {{ $liquidacion->fecha_pago?->format('d/m/Y') ?? date('d/m/Y') }}</div>
    </div>

    <div class="box">
        <div><strong>Trabajador / Operario:</strong> {{ $liquidacion->operario?->nombre_completo }}</div>
        <div><strong>Cédula / RUC:</strong> {{ $liquidacion->operario?->cedula_ruc }}</div>
        <div><strong>Periodo liquidado:</strong> {{ $liquidacion->periodo_inicio?->format('d/m/Y') }} al {{ $liquidacion->periodo_fin?->format('d/m/Y') }}</div>
        <div><strong>Tarifa base por hora:</strong> ${{ number_format((float) ($liquidacion->operario?->tarifa_hora ?? 8.50), 2) }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Concepto</th>
                <th>Cantidad</th>
                <th>Valor ($)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Horas normales laboradas</td>
                <td>{{ number_format((float) $liquidacion->total_horas_normales, 2) }} h</td>
                <td>${{ number_format((float) $liquidacion->monto_horas_normales, 2) }}</td>
            </tr>
            <tr>
                <td>Horas extra (recargo 1.5x)</td>
                <td>{{ number_format((float) $liquidacion->total_horas_extra, 2) }} h</td>
                <td>${{ number_format((float) $liquidacion->monto_horas_extra, 2) }}</td>
            </tr>
            <tr>
                <td>Deducciones</td>
                <td>—</td>
                <td>-${{ number_format((float) $liquidacion->deducciones, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="2">NETO A PAGAR</td>
                <td>${{ number_format((float) $liquidacion->neto_pagar, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Documento generado automáticamente por el módulo de Talento Humano y Nómina de CALJIM (RF-09).
    </div>
</body>
</html>
