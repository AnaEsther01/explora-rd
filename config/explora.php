<?php

/*
| Datos de contacto generales de Explora RD.
| Se cambian en el archivo .env sin tocar el código.
*/

// Supabase Storage solo se usa si están sus dos llaves (SUPABASE_S3_KEY y SUPABASE_S3_SECRET).
// Sin ellas, el programa de S3 pasaría segundos buscando una llave y la página fallaría:
// mientras falten, los archivos se guardan en el servidor, como antes.
$hayLlavesS3 = filled(env('SUPABASE_S3_KEY')) && filled(env('SUPABASE_S3_SECRET'));
$disco = fn (string $elegido, string $siNoHayLlaves) => str_starts_with($elegido, 'supabase') && ! $hayLlavesS3 ? $siNoHayLlaves : $elegido;

return [
    // Número de WhatsApp con código de país, sin espacios ni signos (ej.: 18095550000)
    'whatsapp' => env('EXPLORA_WHATSAPP', '18095550000'),
    'correo' => env('EXPLORA_CORREO', 'info@explorard.test'),
    'telefono' => env('EXPLORA_TELEFONO', '809-555-0000'),
    'direccion' => env('EXPLORA_DIRECCION', 'Santo Domingo, República Dominicana'),

    // Dónde se guardan los archivos que suben las personas.
    // En la computadora y en InfinityFree: «public» y «local» (carpetas del servidor).
    // En Vercel: «supabase» y «supabase_privado» (Supabase Storage), porque ahí los archivos
    // guardados dentro del contenedor se borran solos.
    'disco_fotos' => $disco(env('EXPLORA_DISCO_FOTOS', 'public'), 'public'),      // logos y fotos (públicos)
    'disco_privado' => $disco(env('EXPLORA_DISCO_PRIVADO', 'local'), 'local'),    // comprobantes, tasas y reporte (privados)

    // Solo en Vercel (o un hosting detrás de un «proxy»): confiar en el intermediario que
    // avisa que la visita llegó por https. En InfinityFree y en la computadora queda en false.
    'confiar_proxies' => (bool) env('EXPLORA_CONFIAR_PROXIES', false),

    // Correo de la DUEÑA de Explora RD: su cuenta no se puede borrar, suspender ni dejar de ser
    // administradora, y solo ella la puede editar. Va en .env (no en el código) porque es un dato privado.
    'duena' => env('EXPLORA_CORREO_DUENA'),

    // Monedas para mostrar los precios a los turistas. Las agencias SIEMPRE cobran en pesos (RD$);
    // dólares y euros son una guía aproximada. «tasa» = cuántos pesos vale 1 unidad.
    // Estas son las tasas de inicio: el administrador las cambia en «Pagos y planes».
    'monedas' => [
        'DOP' => ['simbolo' => 'RD$', 'nombre' => 'Pesos dominicanos', 'tasa' => 1],
        'USD' => ['simbolo' => 'US$', 'nombre' => 'Dólares', 'tasa' => (float) env('EXPLORA_TASA_USD', 63)],
        'EUR' => ['simbolo' => '€', 'nombre' => 'Euros', 'tasa' => (float) env('EXPLORA_TASA_EUR', 72)],
    ],

    // Cuenta donde las agencias transfieren el pago de su plan (sale en «Mi plan»).
    // Son datos de EJEMPLO: cámbialos en .env por la cuenta de verdad.
    'banco' => [
        'nombre' => env('EXPLORA_BANCO', 'Banco Popular Dominicano'),
        'tipo' => env('EXPLORA_BANCO_TIPO', 'Cuenta corriente'),
        'numero' => env('EXPLORA_BANCO_CUENTA', '000-000000-0'),
        'titular' => env('EXPLORA_BANCO_TITULAR', 'Explora RD'),
    ],

    // Programa de Python para el reporte de estadísticas (python/reporte.py).
    // En Windows suele ser «python»; en algunos servidores, «python3».
    'python' => env('EXPLORA_PYTHON', 'python'),

    // Asistente con IA para las preguntas abiertas de los turistas (Claude, de Anthropic).
    // Necesita el paquete «anthropic-ai/sdk» y una clave de console.anthropic.com.
    'asistente' => [
        'activo' => env('EXPLORA_IA_ACTIVO', true),
        'clave' => env('ANTHROPIC_API_KEY'),
        'modelo' => env('EXPLORA_IA_MODELO', 'claude-opus-5-5'),
        // Mensajes que se envían como máximo (los más recientes de la conversación)
        'max_mensajes' => 12,
    ],
];
