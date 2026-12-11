{{--
    Precios de los planes para las agencias (portada, página de agencias y registro).
    Se lee la tabla «planes», así que si el administrador cambia un precio, aquí cambia solo.
    El precio grande sale en la moneda que eligió el visitante (RD$, US$ o €) y debajo sale
    en la otra: en pesos si eligió dólares o euros, y en dólares si está en pesos.
    Uso: @include('partials.precios-agencias')  ·  versión corta: @include('partials.precios-agencias', ['corto' => true])
--}}
@use('App\Models\Plan')
@use('App\Support\Monedas')
@php
    $planes = Plan::orderBy('meses')->get();
    $moneda = Monedas::actual();
    $otra = $moneda === 'DOP' ? 'USD' : 'DOP';
    // El precio en la otra moneda: «≈ US$ 24» (aproximado) o «RD$ 1,500» (lo que se paga de verdad)
    $enLaOtra = fn (float $pesos) => ($otra === 'DOP' ? '' : '≈ ').Monedas::formatear($pesos, $otra);
    $periodo = fn (Plan $plan) => $plan->meses === 1 ? __('mes') : ($plan->meses === 12 ? __('año') : __(':n meses', ['n' => $plan->meses]));
    $corto ??= false;
@endphp

@if ($planes->isNotEmpty())
    @if ($corto)
        {{-- Versión corta para el formulario de registro --}}
        <div class="precios-agencias-corto">
            <p class="mb-1"><i class="bi bi-gift"></i> <strong>{{ __('Los primeros :dias días son gratis.', ['dias' => Plan::DIAS_DE_PRUEBA]) }}</strong></p>
            <p class="mb-0">{{ __('Después eliges un plan:') }}
                @foreach ($planes as $plan)
                    <span class="d-inline-block">
                        <strong>{{ Monedas::formatear((float) $plan->precio) }}</strong> / {{ $periodo($plan) }}
                        <span class="precio-otra-moneda">({{ $enLaOtra((float) $plan->precio) }})</span>{{ $loop->last ? '.' : ' ·' }}
                    </span>
                @endforeach
            </p>
        </div>
    @else
        <div class="precios-agencias">
            <div class="row g-3">
                @foreach ($planes as $plan)
                    <div class="col-sm-6">
                        <div class="tarjeta-plan {{ $plan->meses > 1 ? 'tarjeta-plan-destacada' : '' }}">
                            @if ($plan->ahorro() > 0)
                                <span class="tarjeta-plan-cinta">{{ __('Ahorras :monto', ['monto' => Monedas::formatear($plan->ahorro())]) }}</span>
                            @endif
                            <h3 class="tarjeta-plan-nombre">{{ $plan->meses === 1 ? __('Plan mensual') : ($plan->meses === 12 ? __('Plan anual') : __('Plan de :n meses', ['n' => $plan->meses])) }}</h3>
                            <p class="tarjeta-plan-precio mb-0">{{ Monedas::formatear((float) $plan->precio) }}
                                <small>/ {{ $periodo($plan) }}</small></p>
                            <p class="precio-otra-moneda mb-2">{{ $enLaOtra((float) $plan->precio) }}</p>
                            @if ($plan->meses > 1)
                                <p class="small mb-0">{{ __('Sale a :monto al mes.', ['monto' => Monedas::formatear($plan->precioPorMes())]) }}</p>
                            @else
                                <p class="small mb-0">{{ __('Pagas mes por mes, sin contrato.') }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="precios-agencias-nota">
                <i class="bi bi-gift"></i> {{ __('Los primeros :dias días son gratis.', ['dias' => Plan::DIAS_DE_PRUEBA]) }}
                {{ __('Se paga por transferencia en pesos dominicanos.') }}
                @if ($moneda !== 'DOP')
                    {{ __('El precio en :moneda es aproximado.', ['moneda' => Monedas::todas()[$moneda]['simbolo']]) }}
                @endif
            </p>
        </div>
    @endif
@endif
