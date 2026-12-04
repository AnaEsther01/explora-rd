<?php

namespace App\Http\Controllers;

/**
 * Páginas legales: Términos y condiciones, y Política de privacidad.
 * El texto está escrito en los tres idiomas (resources/views/legal/textos/es|en|fr):
 * se muestra el del idioma que eligió el visitante.
 */
class LegalController extends Controller
{
    /** Fecha en que se escribieron o cambiaron por última vez los textos legales. */
    public const ACTUALIZADO = '2026-12-04';

    public function terminos()
    {
        return $this->mostrar('terminos', __('Términos y condiciones'), 'bi-file-earmark-text');
    }

    public function privacidad()
    {
        return $this->mostrar('privacidad', __('Política de privacidad'), 'bi-shield-lock');
    }

    private function mostrar(string $pagina, string $titulo, string $icono)
    {
        $idioma = in_array(app()->getLocale(), ['es', 'en', 'fr'], true) ? app()->getLocale() : 'es';

        return view('legal.pagina', [
            'pagina' => $pagina,
            'titulo' => $titulo,
            'icono' => $icono,
            'texto' => "legal.textos.$idioma.$pagina",
            'actualizado' => \Illuminate\Support\Carbon::parse(self::ACTUALIZADO)->locale($idioma)->isoFormat('LL'),
        ]);
    }
}
