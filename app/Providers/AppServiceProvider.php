<?php

namespace App\Providers;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Cuando una parte de la página pide «el asistente turístico», recibe el que usa Claude.
        // (En las pruebas automáticas se cambia por uno falso que no gasta dinero.)
        $this->app->bind(\App\Contracts\AsistenteTuristico::class, \App\Support\Asistente\AsistenteClaude::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Los botones de página (1, 2, 3...) usan el estilo de Bootstrap 5
        Paginator::useBootstrapFive();

        // Fechas en español (ej.: «jueves 20 de diciembre de 2026»)
        Carbon::setLocale(config('app.locale'));

        // En Vercel las visitas llegan por https a través de un intermediario (proxy):
        // confiar en él para que Laravel sepa que es https y arme los enlaces con candado
        if (config('explora.confiar_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at('*');
        }

        // Búsqueda de texto que funciona igual en MySQL, SQLite y PostgreSQL:
        // ->whereTexto('titulo', 'samana') encuentra «Samaná» (sin importar mayúsculas ni acentos).
        // En MySQL «like» ya ignora mayúsculas y acentos; en PostgreSQL se quitan con lower() y translate().
        QueryBuilder::macro('whereTexto', function (string $columna, string $texto, string $boolean = 'and') {
            /** @var QueryBuilder $this */
            if ($this->getConnection()->getDriverName() === 'pgsql') {
                $quitarAcentos = fn (string $sql) => "translate(lower({$sql}), 'áéíóúüñ', 'aeiouun')";
                $columnaSql = $quitarAcentos($this->getGrammar()->wrap($columna).'::text');

                return $this->whereRaw("{$columnaSql} like {$quitarAcentos('?')}", ['%'.$texto.'%'], $boolean);
            }

            return $this->where($columna, 'like', '%'.$texto.'%', $boolean);
        });
        QueryBuilder::macro('orWhereTexto', function (string $columna, string $texto) {
            /** @var QueryBuilder $this */
            return $this->whereTexto($columna, $texto, 'or');
        });
    }
}
