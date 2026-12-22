<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura {{ $factura->numero_factura }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.5; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #0f172a; }
        .sub { font-size: 10px; color: #64748b; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #0f172a; color: #ffffff; font-size: 11px; }
        .right { text-align: right; }
        .total-row td { background: #eff6ff; font-weight: bold; font-size: 13px; color: #1d4ed8; }
        .footer { margin-top: 28px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">CALJIM — Comprobante Electrónico de Venta</div>
        <div class="sub">Paquisha, Zamora Chinchipe, Ecuador &bull; Factura N° {{ $factura->numero_factura }} &bull; Emisión: {{ $factura->fecha_emision?->format('d/m/Y H:i') }}</div>
    </div>

    <div class="box">
        <div><strong>Cliente / Razón Social:</strong> {{ $factura->pedido?->cliente?->nombre_completo }}</div>
        <div><strong>Cédula / RUC:</strong> {{ $factura->pedido?->cliente?->cedula_ruc }}</div>
        <div><strong>Dirección de entrega:</strong> {{ $factura->pedido?->direccion_entrega }}</div>
        <div><strong>Pedido vinculado:</strong> {{ $factura->pedido?->codigo_pedido }} &bull; <strong>Estado de pago:</strong> {{ strtoupper($factura->estado_pago) }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Concepto</th>
                <th class="right">Valor ($)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Subtotal materiales pétreos</td>
                <td class="right">${{ number_format((float) $factura->subtotal_materiales, 2) }}</td>
            </tr>
            <tr>
                <td>Subtotal alquiler de maquinaria</td>
                <td class="right">${{ number_format((float) $factura->subtotal_maquinaria, 2) }}</td>
            </tr>
            <tr>
                <td>Servicio de transporte / flete</td>
                <td class="right">${{ number_format((float) $factura->costo_flete, 2) }}</td>
            </tr>
            <tr>
                <td>IVA ({{ number_format((float) $factura->porcentaje_iva, 0) }}%)</td>
                <td class="right">${{ number_format((float) $factura->monto_iva, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>TOTAL A PAGAR</td>
                <td class="right">${{ number_format((float) $factura->total_pagar, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Documento generado automáticamente por el módulo de Facturación Electrónica de CALJIM (RF-11).
    </div>
</body>
</html>
