@extends('layouts.admin')

@section('titulo', 'Pagos y planes — Panel del administrador | Explora RD')
@section('seccion', 'pagos')

@section('panel')
@php $estados = ['pendiente' => 'pendiente', 'aprobado' => 'confirmada', 'rechazado' => 'cancelada']; @endphp

{{-- ===== Resumen ===== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="tarjeta-total"><i class="bi bi-patch-check"></i><span>Agencias al día</span><strong>{{ $resumen['al_dia'] }}</strong></div>
    </div>
    <div class="col-6 col-md-4">
        <div class="tarjeta-total total-alerta"><i class="bi bi-exclamation-octagon"></i><span>Con el plan vencido</span><strong>{{ $resumen['vencidas'] }}</strong></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="tarjeta-total"><i class="bi bi-cash-coin"></i><span>Aprobado este mes</span><strong>RD$ {{ number_format($resumen['ingresos_mes']) }}</strong></div>
    </div>
</div>

{{-- ===== Precios de los planes ===== --}}
<div class="caja-panel mb-4">
    <h2 class="caja-lateral-titulo">Precios de los planes</h2>
    <p class="small text-muted">Las agencias nuevas tienen {{ \App\Models\Plan::DIAS_DE_PRUEBA }} días gratis. Si cambias un precio, los pagos que ya se enviaron conservan el precio anterior.</p>
    @foreach ($planes as $plan)
        <form method="POST" action="{{ route('admin.planes.update', $plan) }}" class="row g-2 align-items-end mb-3">
            @csrf
            @method('PATCH')
            <div class="col-sm-3">
                <span class="fw-semibold d-block">{{ $plan->nombre }}</span>
                <small class="text-muted">{{ $plan->meses === 1 ? '1 mes' : $plan->meses.' meses' }}</small>
            </div>
            <div class="col-sm-3">
                <label class="form-label small mb-1" for="precio{{ $plan->id }}">Precio (RD$)</label>
                <input type="number" id="precio{{ $plan->id }}" name="precio" min="0" step="1" required
                       value="{{ (int) $plan->precio }}" class="form-control form-control-sm precio-plan-admin">
            </div>
            <div class="col-sm-4">
                <label class="form-label small mb-1" for="descripcion{{ $plan->id }}">Descripción</label>
                <input type="text" id="descripcion{{ $plan->id }}" name="descripcion" maxlength="255"
                       value="{{ $plan->descripcion }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-2">
                <button type="submit" class="btn btn-turquesa btn-sm w-100"><i class="bi bi-check2"></i> Guardar</button>
            </div>
        </form>
    @endforeach
</div>

{{-- ===== Tasas de cambio para los turistas ===== --}}
@php $monedas = \App\Support\Monedas::todas(); @endphp
<div class="caja-panel mb-4">
    <h2 class="caja-lateral-titulo">Tasas de cambio para los turistas</h2>
    <p class="small text-muted">Los turistas pueden ver los precios en dólares o euros (botón RD$ / US$ / € del menú). Es solo una guía:
        las agencias cobran siempre en pesos. Revisa la tasa del día en tu banco y escríbela aquí.
        @if (\App\Support\Monedas::actualizado())
            Última actualización: {{ \Illuminate\Support\Carbon::parse(\App\Support\Monedas::actualizado())->format('d/m/Y H:i') }}.
        @else
            <strong>Todavía usa las tasas de ejemplo: actualízalas.</strong>
        @endif
    </p>
    <form method="POST" action="{{ route('admin.tasas.update') }}" class="row g-2 align-items-end">
        @csrf
        @method('PATCH')
        <div class="col-sm-4">
            <label class="form-label small mb-1" for="tasaUSD">1 dólar (US$) = RD$</label>
            <input type="number" id="tasaUSD" name="USD" min="1" max="10000" step="0.01" required
                   value="{{ old('USD', $monedas['USD']['tasa']) }}" class="form-control form-control-sm @error('USD') is-invalid @enderror">
            @error('USD') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-sm-4">
            <label class="form-label small mb-1" for="tasaEUR">1 euro (€) = RD$</label>
            <input type="number" id="tasaEUR" name="EUR" min="1" max="10000" step="0.01" required
                   value="{{ old('EUR', $monedas['EUR']['tasa']) }}" class="form-control form-control-sm @error('EUR') is-invalid @enderror">
            @error('EUR') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-sm-4">
            <button type="submit" class="btn btn-turquesa btn-sm w-100"><i class="bi bi-check2"></i> Guardar tasas</button>
        </div>
    </form>
</div>

{{-- ===== Pagos ===== --}}
<div class="caja-panel">
    <h2 class="caja-lateral-titulo">Pagos de las agencias</h2>
    <p class="small text-muted">Abre el comprobante, revisa en el banco que la transferencia llegó y apruébalo: el plan de la agencia se alarga solo. Si lo rechazas, escribe el motivo; la agencia lo verá en «Mi plan».</p>

    <form method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-sm-6">
            <label for="estado" class="form-label">Estado</label>
            <select id="estado" name="estado" class="form-select" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach (\App\Models\Pago::ESTADOS as $e)
                    <option value="{{ $e }}" @selected($estado === $e)>{{ ucfirst($e) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <a href="{{ route('admin.pagos.index') }}" class="btn btn-contorno w-100">Quitar filtros</a>
        </div>
    </form>

    @forelse ($pagos as $pago)
        @php $agencia = $pago->agencia; @endphp
        <div class="fila-reserva {{ $pago->estado === 'rechazado' ? 'fila-reserva-apagada' : '' }}">
            <span class="icono-solicitud"><i class="bi bi-receipt"></i></span>
            <div class="flex-grow-1">
                <span class="fila-reserva-titulo">#{{ $pago->id }} · {{ $agencia->nombreVisible() }} · {{ $pago->plan->nombre }} · RD$ {{ number_format($pago->monto) }}</span>
                <p class="fila-reserva-datos">
                    <span><i class="bi bi-clock"></i> Enviado el {{ $pago->created_at->format('d/m/Y H:i') }}</span>
                    @if ($pago->referencia) <span><i class="bi bi-hash"></i> Transferencia {{ $pago->referencia }}</span> @endif
                    <span class="text-break"><i class="bi bi-envelope"></i> {{ $agencia->correo }}</span>
                    <span><i class="bi bi-calendar-event"></i>
                        Plan {{ $agencia->planVigente() ? 'vence' : 'venció' }} el {{ $agencia->plan_vence?->format('d/m/Y') ?? '—' }}</span>
                </p>
                @if ($pago->estado === 'aprobado')
                    <p class="small mb-0"><i class="bi bi-calendar-check"></i> Cubre del {{ $pago->vigente_desde->format('d/m/Y') }} al {{ $pago->vigente_hasta->format('d/m/Y') }}</p>
                @endif
                @if ($pago->nota)
                    <p class="small mb-0"><i class="bi bi-chat-left-text"></i> «{{ $pago->nota }}»</p>
                @endif

                <div class="d-flex flex-wrap gap-2 mt-2">
                    @if ($pago->tieneComprobante())
                        <a href="{{ route('admin.pagos.comprobante', $pago) }}" target="_blank" rel="noopener" class="btn btn-contorno btn-sm">
                            <i class="bi bi-file-earmark-image"></i> Ver comprobante
                        </a>
                    @else
                        <span class="small text-muted align-self-center"><i class="bi bi-file-earmark-x"></i> Sin comprobante</span>
                    @endif
                </div>

                @if ($pago->estado === 'pendiente')
                    <div class="row g-2 mt-1">
                        <form method="POST" action="{{ route('admin.pagos.aprobar', $pago) }}" class="col-md-6 d-flex gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="nota" maxlength="255" class="form-control form-control-sm" placeholder="Nota (opcional)" aria-label="Nota al aprobar">
                            <button type="submit" class="btn btn-turquesa btn-sm text-nowrap"><i class="bi bi-check2-circle"></i> Aprobar</button>
                        </form>
                        <form method="POST" action="{{ route('admin.pagos.rechazar', $pago) }}" class="col-md-6 d-flex gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="text" name="nota" maxlength="255" required class="form-control form-control-sm @error('nota') is-invalid @enderror"
                                   placeholder="Motivo del rechazo" aria-label="Motivo del rechazo">
                            <button type="submit" class="btn btn-contorno-peligro btn-sm text-nowrap"><i class="bi bi-x-circle"></i> Rechazar</button>
                        </form>
                    </div>
                @endif
            </div>
            <span class="estado estado-{{ $estados[$pago->estado] }}">{{ ucfirst($pago->estado) }}</span>
        </div>
    @empty
        <div class="aviso-vacio"><i class="bi bi-cash-coin"></i><p>No hay pagos con esos filtros.</p></div>
    @endforelse

    <div class="mt-4 d-flex justify-content-center">{{ $pagos->links() }}</div>
</div>
@endsection
