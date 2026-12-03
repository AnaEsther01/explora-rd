@extends('layouts.agencia')

@section('titulo', 'Mi plan — Panel de la agencia | Explora RD')
@section('seccion', 'plan')

@section('panel')
@php
    $vigente = $agencia->planVigente();
    $dias = $agencia->diasDePlan();
    $estados = ['pendiente' => 'pendiente', 'aprobado' => 'confirmada', 'rechazado' => 'cancelada'];
@endphp

{{-- Si el formulario de pago tuvo errores, se avisa arriba (el formulario está más abajo) --}}
@if ($errors->any())
    <div class="alert alerta alerta-error mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>No se pudo enviar el pago: {{ $errors->first() }} <a href="#pagar">Ir al formulario</a></span>
    </div>
@endif

{{-- ===== Estado del plan ===== --}}
<div class="caja-panel mb-4 estado-plan {{ $vigente ? ($dias <= 7 ? 'estado-plan-aviso' : 'estado-plan-bien') : 'estado-plan-vencido' }}">
    <div class="d-flex align-items-center gap-3">
        <span class="estado-plan-icono">
            <i class="bi {{ $vigente ? ($dias <= 7 ? 'bi-hourglass-split' : 'bi-patch-check-fill') : 'bi-exclamation-octagon-fill' }}"></i>
        </span>
        <div class="flex-grow-1">
            @if ($vigente)
                <h2 class="caja-lateral-titulo mb-1">
                    {{ $agencia->enPrueba() ? 'Prueba gratis' : 'Plan activo' }}:
                    te {{ $dias === 1 ? 'queda 1 día' : 'quedan '.$dias.' días' }}
                </h2>
                <p class="mb-0">Tus excursiones se ven en la página hasta el <strong>{{ $agencia->plan_vence->format('d/m/Y') }}</strong>.
                    @if ($dias <= 7) Renueva antes de esa fecha para que no se oculten. @endif
                </p>
            @else
                <h2 class="caja-lateral-titulo mb-1">Tu plan venció el {{ $agencia->plan_vence?->format('d/m/Y') ?? '—' }}</h2>
                <p class="mb-0"><strong>Tus excursiones no se ven en la página.</strong> Puedes seguir entrando a tu panel y atendiendo tus reservas.
                    Paga un plan y, cuando el administrador lo apruebe, vuelven a aparecer.</p>
            @endif
        </div>
    </div>
    @if ($pendiente)
        <p class="small mt-3 mb-0"><i class="bi bi-hourglass-split"></i> Tienes un pago <strong>esperando revisión</strong>. Cuando el administrador lo apruebe, tu plan se extenderá solo.</p>
    @endif
</div>

{{-- ===== Planes y precios ===== --}}
<div class="caja-panel mb-4">
    <h2 class="caja-lateral-titulo">Planes para publicar en Explora RD</h2>
    <p class="small text-muted">Con cualquier plan tus excursiones, circuitos y paquetes salen en la página, en el buscador y en el mapa, y los turistas pueden reservar y escribirte por WhatsApp.</p>

    <div class="row g-3">
        @foreach ($planes as $plan)
            <div class="col-md-6">
                <div class="tarjeta-plan {{ $plan->meses > 1 ? 'tarjeta-plan-destacada' : '' }}">
                    @if ($plan->ahorro() > 0)
                        <span class="tarjeta-plan-cinta">Ahorras RD$ {{ number_format($plan->ahorro()) }}</span>
                    @endif
                    <h3 class="tarjeta-plan-nombre">{{ $plan->nombre }}</h3>
                    <p class="tarjeta-plan-precio">RD$ {{ number_format($plan->precio) }}
                        <small>/ {{ $plan->meses === 1 ? 'mes' : $plan->meses.' meses' }}</small></p>
                    @if ($plan->meses > 1)
                        <p class="small mb-1">Sale a <strong>RD$ {{ number_format($plan->precioPorMes()) }}</strong> al mes.</p>
                    @endif
                    @if ($plan->descripcion)
                        <p class="small text-muted mb-0">{{ $plan->descripcion }}</p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ===== Cómo pagar ===== --}}
<div class="caja-panel mb-4" id="pagar">
    <h2 class="caja-lateral-titulo">¿Cómo pago?</h2>
    <ol class="pasos-pago">
        <li>Transfiere el precio del plan que elegiste a esta cuenta:
            <div class="datos-banco">
                <span><i class="bi bi-bank"></i> {{ $banco['nombre'] }}</span>
                <span><i class="bi bi-credit-card"></i> {{ $banco['tipo'] }} <strong>{{ $banco['numero'] }}</strong></span>
                <span><i class="bi bi-person"></i> A nombre de <strong>{{ $banco['titular'] }}</strong></span>
            </div>
        </li>
        <li>Toma una foto o captura del comprobante de la transferencia.</li>
        <li>Envíalo con este formulario. El administrador lo revisa y extiende tu plan.</li>
    </ol>

    @if ($pendiente)
        <div class="aviso-vacio py-3"><i class="bi bi-hourglass-split"></i><p class="mb-0">Ya enviaste un pago y está esperando revisión. Podrás enviar otro cuando el administrador lo revise.</p></div>
    @else
        <form method="POST" action="{{ route('agencia.plan.pagar') }}" enctype="multipart/form-data" class="row g-3" novalidate>
            @csrf
            <div class="col-md-6">
                <label for="plan_id" class="form-label">Plan que pagaste</label>
                <select id="plan_id" name="plan_id" class="form-select @error('plan_id') is-invalid @enderror">
                    @foreach ($planes as $plan)
                        <option value="{{ $plan->id }}" @selected((string) old('plan_id', $planes->firstWhere('meses', '>', 1)?->id) === (string) $plan->id)>
                            {{ $plan->nombre }} — RD$ {{ number_format($plan->precio) }}
                        </option>
                    @endforeach
                </select>
                @error('plan_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label for="referencia" class="form-label">Número de la transferencia <span class="text-muted fw-normal">(opcional)</span></label>
                <input type="text" id="referencia" name="referencia" maxlength="60" value="{{ old('referencia') }}"
                       class="form-control @error('referencia') is-invalid @enderror" placeholder="Ej.: 123456789">
                @error('referencia') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label for="comprobante" class="form-label">Comprobante</label>
                <input type="file" id="comprobante" name="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf"
                       class="form-control @error('comprobante') is-invalid @enderror">
                @error('comprobante') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <small class="text-muted">Foto (JPG, PNG o WEBP) o PDF. Máximo 4 MB. Solo lo ve el administrador.</small>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-turquesa"><i class="bi bi-send"></i> Enviar pago</button>
            </div>
        </form>
    @endif
</div>

{{-- ===== Historial ===== --}}
<div class="caja-panel">
    <h2 class="caja-lateral-titulo">Mis pagos</h2>
    @forelse ($pagos as $pago)
        <div class="fila-reserva">
            <span class="icono-solicitud"><i class="bi bi-receipt"></i></span>
            <div class="flex-grow-1">
                <span class="fila-reserva-titulo">{{ $pago->plan->nombre }} · RD$ {{ number_format($pago->monto) }}</span>
                <p class="fila-reserva-datos">
                    <span><i class="bi bi-clock"></i> Enviado el {{ $pago->created_at->format('d/m/Y') }}</span>
                    @if ($pago->referencia) <span><i class="bi bi-hash"></i> {{ $pago->referencia }}</span> @endif
                    @if ($pago->estado === 'aprobado')
                        <span><i class="bi bi-calendar-check"></i> Del {{ $pago->vigente_desde->format('d/m/Y') }} al {{ $pago->vigente_hasta->format('d/m/Y') }}</span>
                    @endif
                </p>
                @if ($pago->nota)
                    <p class="small mt-1 mb-0"><i class="bi bi-chat-left-text"></i> Administrador: «{{ $pago->nota }}»</p>
                @endif
            </div>
            <span class="estado estado-{{ $estados[$pago->estado] }}">{{ ucfirst($pago->estado) }}</span>
        </div>
    @empty
        <div class="aviso-vacio"><i class="bi bi-receipt"></i><p>Todavía no has enviado pagos.</p></div>
    @endforelse
</div>
@endsection
