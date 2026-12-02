<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/Scraper.php';

define('KOMIK_SCRAPER_DEV', false);

use Phpfastcache\Helper\Psr16Adapter;
use Scraper\Scraper;
use Symfony\Component\HttpFoundation\Request;

header('Content-Type: application/json');
$request = Request::createFromGlobals();
$allowedOrigins = [
    'https://sektedoujin.cc',
];
$origin = $request->headers->get('Origin');

if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Accept, Content-Type, X-Requested-With, Authorization');
}

if ($request->getMethod() === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$psr16Adapter = new Psr16Adapter('Files');
$cacheExp = 12 * 60 * 60;

if (KOMIK_SCRAPER_DEV) {
    $psr16Adapter->clear();
}

$maps = [
    [
        'hosts' => [
            'komiktap.info',
            'www.komiktap.info',
        ],
        'args' => function (Scraper $scraper) {
            $crawler = $scraper->getCrawler();
            $getText = function ($selector) use ($crawler) {
                $elements = $crawler->filter($selector);

                return $elements->count() ? trim($elements->first()->text()) : null;
            };

            $details = [
                'status' => null,
                'type' => null,
                'released' => null,
                'author' => null,
                'artist' => null,
                'serialization' => null,
            ];

            $crawler->filter('tr')->each(function ($row) use (&$details) {
                $cells = $row->filter('td');

                if ($cells->count() < 2) {
                    return;
                }

                $label = strtolower(rtrim(trim($cells->first()->text()), ':'));
                if (array_key_exists($label, $details)) {
                    $details[$label] = trim($cells->eq(1)->text());
                }
            });

            if ($details['type'] === 'Manga') {
                $details['type'] = 'Doujinshi';
            }

            $genres = $crawler->filter('.seriestugenre a')->each(function ($genre) {
                return trim($genre->text());
            });
            $chapterLinks = $crawler->filter('#chapterlist .eph-num a')->each(function ($chapter) {
                return trim($chapter->attr('href'));
            });
            $chapterLinks = array_reverse(array_values(array_unique(array_filter($chapterLinks))));
            $chapterScraper = new Scraper();
            $chapters = [];

            foreach ($chapterLinks as $chapterLink) {
                $chapterHost = parse_url($chapterLink, PHP_URL_HOST);
                if (!in_array($chapterHost, ['komiktap.info', 'www.komiktap.info'], true)) {
                    continue;
                }

                $chapterData = [
                    'link' => $chapterLink,
                    'title' => null,
                    'chapter' => null,
                    'imager' => [],
                ];

                try {
                    $chapterScraper->get($chapterLink);
                    $chapterCrawler = $chapterScraper->getCrawler();
                    $chapterTitle = $chapterCrawler->filter('h1.entry-title');

                    if ($chapterTitle->count()) {
                        $chapterData['title'] = trim($chapterTitle->first()->text());

                        if (preg_match('/\bchapter\s*([0-9]+(?:\.[0-9]+)?)/i', $chapterData['title'], $chapterMatch)) {
                            $chapterData['chapter'] = $chapterMatch[1];
                        }
                    }

                    $chapterCrawler->filter('script')->each(function ($script) use (&$chapterData) {
                        if (!preg_match('~ts_reader\.run\((\{.*?\})\)\s*;~s', $script->text(), $scriptMatch)) {
                            return;
                        }

                        $readerData = json_decode($scriptMatch[1], true);
                        if (isset($readerData['sources'][0]['images']) && is_array($readerData['sources'][0]['images'])) {
                            $chapterData['imager'] = $readerData['sources'][0]['images'];
                        }
                    });
                } catch (\Throwable $exception) {
                    // Keep the chapter entry even if its page cannot be fetched.
                }

                $chapters[] = $chapterData;
            }

            return array_merge([
                'title' => $getText('h1.entry-title'),
                'alttitle' => $getText('.seriestualt'),
                'image' => $crawler->filter('meta[property="og:image:secure_url"]')->count()
                    ? $crawler->filter('meta[property="og:image:secure_url"]')->first()->attr('content')
                    : null,
            ], $details, [
                'genres' => implode(',', array_values(array_filter($genres, function ($genre) {
                    return $genre !== '';
                }))),
                'sinopsis' => $getText('.entry-content.entry-content-single[itemprop="description"]'),
                'chapter_link' => $chapters,
            ]);
        }
    ]
];

$result = [
    'message' => 'Unknown reason.',
];

if (!$request->query->get('url')) {
    $result['message'] = 'URL parameter required.';
} else {
    try {
        $host = parse_url($request->query->get('url'), PHP_URL_HOST);
        $path = parse_url($request->query->get('url'), PHP_URL_PATH);
        $cacheVersion = in_array($host, ['komiktap.info', 'www.komiktap.info']) ? '|metadata-v5' : '';
        $key = md5($host . $path . $cacheVersion);
        $args = null;

        foreach ($maps as $map) {
            if (in_array($host, $map['hosts'])) {
                $args = $map['args'];
                break;
            }
        }

        if (is_null($args)) {
            $result['message'] = 'URL is not supported.';
        } else {
            if (!$psr16Adapter->has($key)) {
                $scraper = new Scraper;
                $scraper->get($request->query->get('url'));

                if (is_array($args)) {
                    $download = null;
                    $titleElement = $scraper->getCrawler()->filter($args['title'])->first();

                    preg_match($args['pattern'], trim($titleElement->text()), $titleMatches);

                    $title = $titleMatches['title'] . ' Chapter ' . $titleMatches['chapter'];
                    $chapter = trim($titleMatches['chapter']);
                    $images = $scraper->getCrawler()->filter($args['images'])->each(function ($image) {
                        return trim(($image->attr('data-lazy-src') ?: $image->attr('data-src')) ?: $image->attr('src'));
                    });
                    $images = array_values(array_unique($images));

                    if (isset($args['download'])) {
                        try {
                            $download = $scraper->getCrawler()->filter($args['download'])->first()->attr('href');
                        } catch (Exception $exception) {
                            //
                        }
                    }

                    $result = compact(['title', 'chapter', 'images', 'download']);
                } else if (is_callable($args)) {
                    $result = $args($scraper);
                }

                $psr16Adapter->set($key, $result, $cacheExp);
            } else {
                $result = $psr16Adapter->get($key);
            }
        }
    } catch (Exception $exception) {
        $result['message'] = 'Invalid URL or Not Found.';
    }
}

exit(json_encode($result));
