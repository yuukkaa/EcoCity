<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $events = Event::query()
            ->where('status', '!=', EventStatus::Draft->value)
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $urls = [
            ['loc' => url('/'), 'lastmod' => now()->startOfDay()->toAtomString()],
            ['loc' => url('/about'), 'lastmod' => now()->startOfDay()->toAtomString()],
            ['loc' => url('/events'), 'lastmod' => now()->startOfDay()->toAtomString()],
            ['loc' => url('/volunteer'), 'lastmod' => now()->startOfDay()->toAtomString()],
        ];

        foreach ($events as $event) {
            $urls[] = [
                'loc' => url('/events/'.$event->id),
                'lastmod' => $event->updated_at->toAtomString(),
            ];
        }

        $xml = view('public.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /profile',
            'Disallow: /teams',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            'Disallow: /notifications',
            'Disallow: /invite',
            'Disallow: /login',
            'Disallow: /register',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
