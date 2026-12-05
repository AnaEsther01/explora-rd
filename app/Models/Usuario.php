<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Un usuario de Explora RD. Según su «rol» puede ser turista, agencia o administrador.
 * Tabla: usuarios
 */
#[Fillable([
    'nombre', 'correo', 'contrasena', 'telefono', 'rol',
    'nombre_comercial', 'logo', 'descripcion', 'whatsapp', 'direccion', 'fotos', 'videos', 'activo', 'plan_vence',
])]
#[Hidden(['contrasena', 'remember_token'])]
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    /** Laravel busca la contraseña en «password»; aquí le decimos que se llama «contrasena». */
    protected $authPasswordName = 'contrasena';

    protected function casts(): array
    {
        return [
            'contrasena' => 'hashed', // se cifra sola al guardarla
            'fotos' => 'array',       // lista de fotos de la agencia
            'videos' => 'array',      // lista de enlaces de videos
            'activo' => 'boolean',    // false = cuenta suspendida por el administrador
            'plan_vence' => 'date',   // agencias: último día que pueden publicar
        ];
    }

    /** Cada agencia nueva recibe sus días de prueba gratis (Plan::DIAS_DE_PRUEBA). */
    protected static function booted(): void
    {
        static::saving(function (Usuario $usuario) {
            if ($usuario->rol === 'agencia' && ! $usuario->plan_vence) {
                $usuario->plan_vence = now()->addDays(Plan::DIAS_DE_PRUEBA)->startOfDay();
            }

            // Candado de la dueña: su cuenta siempre es administradora y está activa
            if ($usuario->exists && static::esCorreoDeLaDuena($usuario->getOriginal('correo'))
                && ($usuario->rol !== 'administrador' || ! $usuario->activo)) {
                return false; // no se guarda el cambio
            }
        });

        // Candado de la dueña: su cuenta no se puede borrar desde ninguna parte del código
        static::deleting(fn (Usuario $usuario) => $usuario->esDuena() ? false : null);
    }

    /** ¿Es la cuenta de la dueña de Explora RD? (su correo está en .env: EXPLORA_CORREO_DUENA) */
    public function esDuena(): bool
    {
        return static::esCorreoDeLaDuena($this->getOriginal('correo') ?? $this->correo);
    }

    private static function esCorreoDeLaDuena(?string $correo): bool
    {
        $duena = trim((string) config('explora.duena'));

        return $duena !== '' && $correo !== null && strcasecmp($duena, trim($correo)) === 0;
    }

    /** Solo las agencias que se pueden mostrar al público (rol agencia y no suspendidas). */
    public function scopeAgenciasPublicas($consulta)
    {
        return $consulta->where('rol', 'agencia')->where('activo', true);
    }

    /** Agencias con el plan al día (las únicas cuyas excursiones ve el público). */
    public function scopeConPlanVigente($consulta)
    {
        return $consulta->whereDate('plan_vence', '>=', today());
    }

    // ---------- Plan de la agencia (suscripción) ----------

    /** ¿El plan de la agencia está al día? (los demás roles no pagan: siempre true) */
    public function planVigente(): bool
    {
        if (! $this->esAgencia()) {
            return true;
        }

        return $this->plan_vence !== null && $this->plan_vence->gte(today());
    }

    /** Días que le quedan al plan (0 si ya venció). */
    public function diasDePlan(): int
    {
        return $this->planVigente() && $this->plan_vence ? (int) today()->diffInDays($this->plan_vence) + 1 : 0;
    }

    /** ¿Está en el periodo de prueba gratis? (todavía no tiene ningún pago aprobado) */
    public function enPrueba(): bool
    {
        return ! $this->pagos()->where('estado', 'aprobado')->exists();
    }

    /** Una agencia envía muchos pagos (1:N). */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'agencia_id');
    }

    // ---------- Ayudas para el perfil de la agencia ----------

    /** Iniciales para cuando la agencia no tiene logo (ej.: «Brisa Tropical» → «BT»). */
    public function iniciales(): string
    {
        return collect(explode(' ', $this->nombreVisible()))
            ->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }

    /** ¿Tiene un logo guardado que exista de verdad? */
    public function tieneLogo(): bool
    {
        return $this->logo && \App\Support\Fotos::existe($this->logo);
    }

    /** Fotos de la agencia que existen de verdad en el disco. */
    public function fotosExistentes(): array
    {
        return array_values(array_filter($this->fotos ?? [], fn ($f) => \App\Support\Fotos::existe($f)));
    }

    /**
     * Convierte los enlaces de videos en enlaces para mostrar dentro de la página.
     * Acepta YouTube (youtube.com/watch?v=..., youtu.be/...) y Vimeo (vimeo.com/123).
     */
    public function videosParaMostrar(): array
    {
        return collect($this->videos ?? [])->map(function (string $url) {
            if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $url, $m)) {
                return 'https://www.youtube-nocookie.com/embed/'.$m[1];
            }
            if (preg_match('~vimeo\.com/(\d+)~', $url, $m)) {
                return 'https://player.vimeo.com/video/'.$m[1];
            }

            return null;
        })->filter()->values()->all();
    }

    /** Enlace de WhatsApp con un mensaje para la agencia. */
    public function enlaceWhatsapp(?string $mensaje = null): string
    {
        $mensaje ??= __('¡Hola! Vi su perfil en Explora RD y quisiera información.');

        return 'https://wa.me/'.($this->whatsapp ?: config('explora.whatsapp')).'?text='.rawurlencode($mensaje);
    }

    // ---------- Relaciones ----------

    /** Una agencia publica muchas excursiones (1:N). */
    public function excursiones(): HasMany
    {
        return $this->hasMany(Excursion::class, 'agencia_id');
    }

    /** Un turista hace muchas reservas (1:N). */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'usuario_id');
    }

    /**
     * Excursiones que el turista guardó con el corazón ♥ (muchos a muchos, tabla «favoritos»).
     * Las más recientes primero.
     */
    public function favoritas(): BelongsToMany
    {
        return $this->belongsToMany(Excursion::class, 'favoritos', 'usuario_id', 'excursion_id')
            ->withTimestamps()
            ->orderByPivot('created_at', 'desc');
    }

    /** Lista de ids de sus excursiones favoritas (se guarda en memoria para no consultar en cada tarjeta). */
    public function idsFavoritas(): array
    {
        return $this->idsFavoritasEnMemoria ??= $this->esTurista()
            ? $this->favoritas()->pluck('excursiones.id')->all()
            : [];
    }

    /** Se borra la memoria cuando cambia la lista de favoritos. */
    public function olvidarFavoritas(): void
    {
        $this->idsFavoritasEnMemoria = null;
    }

    private ?array $idsFavoritasEnMemoria = null;

    /** Un turista escribe muchas reseñas (1:N), una por cada excursión que hizo. */
    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class, 'usuario_id');
    }

    /** Un turista hace muchas solicitudes de asesoría o de renta de vehículo (1:N). */
    public function solicitudes(): HasMany
    {
        return $this->hasMany(Solicitud::class, 'usuario_id');
    }

    // ---------- Ayudas para revisar el rol ----------

    public function esTurista(): bool
    {
        return $this->rol === 'turista';
    }

    public function esAgencia(): bool
    {
        return $this->rol === 'agencia';
    }

    public function esAdministrador(): bool
    {
        return $this->rol === 'administrador';
    }

    /** Nombre de la ruta del panel que le corresponde según su rol. */
    public function rutaPanel(): string
    {
        return match ($this->rol) {
            'agencia' => 'agencia.panel',
            'administrador' => 'admin.panel',
            default => 'turista.panel',
        };
    }

    /** Nombre que se muestra: el comercial si es agencia; si no, el nombre de la persona. */
    public function nombreVisible(): string
    {
        return $this->esAgencia() && $this->nombre_comercial ? $this->nombre_comercial : $this->nombre;
    }

    // ---------- El correo se llama «correo», no «email» ----------

    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail(): string
    {
        return $this->correo;
    }
}
