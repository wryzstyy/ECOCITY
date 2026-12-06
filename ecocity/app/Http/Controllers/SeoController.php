<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $events = Event::query()
            ->where('status', '!=', EventStatus::Draft->value)
            ->orderByDesc('updated_at')
            ->get(['id', 'updated_at']);

        $latestEventDate = $events->first()?->updated_at ?? now();

        $staticUrls = [
            ['loc' => url('/'), 'lastmod' => $latestEventDate->toAtomString()],
            ['loc' => url('/about'), 'lastmod' => $latestEventDate->toAtomString()],
            ['loc' => url('/events'), 'lastmod' => $latestEventDate->toAtomString()],
            ['loc' => url('/volunteer'), 'lastmod' => $latestEventDate->toAtomString()],
        ];

        $content = view('seo.sitemap', [
            'staticUrls' => $staticUrls,
            'events' => $events,
        ])->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Allow: /about',
            'Allow: /events',
            'Allow: /volunteer',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /profile',
            'Disallow: /teams',
            'Disallow: /invite/',
            'Disallow: /notifications',
            'Disallow: /users',
            'Disallow: /applications',
            'Disallow: /reports',
            'Disallow: /audit',
            'Disallow: /events/new',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
