<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;

/** Mapa del sitio para buscadores (Google, Bing): solo las páginas públicas indexables. */
class SitemapController extends Controller
{
    public function __invoke()
    {
        $xml = Cache::remember('sitemap', now()->addDay(), function () {
            $paginas = [
                [route('home'), 'daily', '1.0'],
                [route('reservas.create'), 'weekly', '0.9'],
                [route('bases'), 'monthly', '0.6'],
                [route('reclamos.create'), 'yearly', '0.3'],
                [route('privacidad'), 'yearly', '0.3'],
            ];

            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach ($paginas as [$url, $frecuencia, $prioridad]) {
                $xml .= "  <url><loc>".e($url)."</loc><changefreq>{$frecuencia}</changefreq><priority>{$prioridad}</priority></url>\n";
            }

            return $xml.'</urlset>'."\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** robots.txt con la dirección completa del sitemap (depende del dominio en APP_URL). */
    public function robots()
    {
        $texto = "User-agent: *\nDisallow: /admin\nDisallow: /reservas/\n\nSitemap: ".route('sitemap')."\n";

        return response($texto, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
