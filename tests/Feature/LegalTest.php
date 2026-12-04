<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas legales: Términos y condiciones, y Política de privacidad, en los tres idiomas.
 */
class LegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_paginas_legales_cargan_en_espanol(): void
    {
        $this->get('/terminos-y-condiciones')
            ->assertOk()
            ->assertSee('Términos y condiciones')
            ->assertSee('Explora RD no organiza las excursiones')
            ->assertSee('30 días gratis')
            ->assertSee(config('explora.correo'));

        $this->get('/politica-de-privacidad')
            ->assertOk()
            ->assertSee('Política de privacidad')
            ->assertSee('No vendemos tus datos')
            ->assertSee('Ley 172-13');
    }

    public function test_el_texto_cambia_con_el_idioma(): void
    {
        $this->get('/idioma/en');
        $this->get('/terminos-y-condiciones')->assertSee('Terms and conditions')->assertSee('does not run the excursions');
        $this->get('/politica-de-privacidad')->assertSee('Privacy policy')->assertSee('We do not sell your data');

        $this->get('/idioma/fr');
        $this->get('/terminos-y-condiciones')->assertSee('Conditions générales')->assertSee("n'organise pas les excursions", false);
        $this->get('/politica-de-privacidad')->assertSee('Politique de confidentialité')->assertSee('Nous ne vendons pas vos données');
    }

    public function test_hay_enlaces_en_el_pie_el_registro_y_el_mapa_del_sitio(): void
    {
        $this->get('/')
            ->assertSee(route('legal.terminos'), false)
            ->assertSee(route('legal.privacidad'), false);

        $this->get('/registro')
            ->assertSee('Al crear tu cuenta aceptas los', false)
            ->assertSee(route('legal.terminos'), false);

        $this->get('/sitemap.xml')
            ->assertSee(route('legal.terminos'), false)
            ->assertSee(route('legal.privacidad'), false);
    }
}
