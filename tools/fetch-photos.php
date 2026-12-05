#!/usr/bin/env php
<?php

/*
| Downloads one free-licence photo for every town and place of the demo data
| (database/seeders/data/serbia.php) from Wikimedia Commons.
|
|   php tools/fetch-photos.php              fetch what is missing
|   php tools/fetch-photos.php --force      fetch everything again
|   php tools/fetch-photos.php "Niš Fortress" "Zlatibor"   only these names
|
| Only pictures with a licence that allows reuse are taken (CC BY, CC BY-SA,
| CC0, public domain). The author, the licence and a link to the original are
| written to resources/data/photo-credits.json and shown on the /credits page –
| that is what these licences ask for. The pictures are cropped and made
| smaller; this is noted on the credits page as well.
|
| No API key is needed. The script identifies itself only with a generic name,
| so it works slowly on purpose (Wikimedia limits anonymous clients): it asks
| for many pictures in one request, pauses between requests and waits when the
| server says "too many requests". A full run takes about ten minutes.
*/

use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

const USER_AGENT = 'demo-image-fetcher/1.0 (student hackathon demo)';
const CREDITS = __DIR__.'/../resources/data/photo-credits.json';
const SIZES = ['city' => [1600, 900], 'place' => [960, 640]];
const PAUSE = 2.5;   // seconds between two requests

$args = array_slice($argv, 1);
$force = in_array('--force', $args, true);
$only = array_values(array_filter($args, fn ($a) => ! str_starts_with($a, '--')));

$credits = is_file(CREDITS) ? json_decode(file_get_contents(CREDITS), true) : [];

// ── 1. What is needed ────────────────────────────────────────────────────
$jobs = [];
foreach (require __DIR__.'/../database/seeders/data/serbia.php' as $cities) {
    foreach ($cities as [$city, , , $cityPhoto, $places]) {
        $jobs[] = ['kind' => 'city', 'name' => $city, 'source' => $cityPhoto, 'path' => 'images/destinations/'.Str::slug($city).'.jpg'];
        foreach ($places as [$place, , , , , $placePhoto]) {
            $jobs[] = ['kind' => 'place', 'name' => $place, 'source' => $placePhoto, 'path' => 'images/places/'.Str::slug($place).'.jpg'];
        }
    }
}
$jobs = array_filter($jobs, fn ($job) => $job['source'] !== 'none');   // "none": no free picture exists, the town's photo is used
$jobs = array_values(array_filter($jobs, fn ($job) => $only !== []
    ? in_array($job['name'], $only, true)
    : $force || ! is_file(__DIR__.'/../public/'.$job['path']) || ! isset($credits[$job['path']])));

echo count($jobs)." pictures to fetch.\n";

// ── 2. "wiki:Title" → the main picture of the article (many titles per request) ──
$mainPicture = [];
$articles = array_values(array_unique(array_map(fn ($job) => substr($job['source'], 5), array_filter($jobs, fn ($job) => str_starts_with($job['source'], 'wiki:')))));
foreach (array_chunk($articles, 40) as $chunk) {
    $query = api('en.wikipedia.org', ['prop' => 'pageimages', 'piprop' => 'name', 'pilicense' => 'free', 'redirects' => 1, 'pilimit' => 50, 'titles' => implode('|', $chunk)])['query'] ?? [];
    $byTitle = array_column($query['pages'] ?? [], 'pageimage', 'title');
    $moved = array_column($query['normalized'] ?? [], 'to', 'from');
    $redirect = array_column($query['redirects'] ?? [], 'to', 'from');
    foreach ($chunk as $article) {
        $title = $moved[$article] ?? $article;
        $title = $redirect[$title] ?? $title;
        if (isset($byTitle[$title])) {
            $mainPicture[$article] = 'File:'.str_replace('_', ' ', $byTitle[$title]);
        }
    }
}
echo count($mainPicture).' of '.count($articles)." articles have a free main picture.\n";

// ── 3. Details of those files (again many per request) ───────────────────
$details = [];
$files = array_values(array_unique(array_merge(
    array_values($mainPicture),
    array_map(fn ($job) => 'File:'.substr($job['source'], 5), array_filter($jobs, fn ($job) => str_starts_with($job['source'], 'file:'))),
)));
foreach (array_chunk($files, 40) as $chunk) {
    $query = api('commons.wikimedia.org', imageInfo() + ['titles' => implode('|', $chunk)])['query'] ?? [];
    foreach ($query['pages'] ?? [] as $page) {
        $details[$page['title']] = usable($page);
    }
    foreach ($query['normalized'] ?? [] as $pair) {
        $details[$pair['from']] = $details[$pair['to']] ?? null;
    }
}

// ── 4. Pick, download, save ──────────────────────────────────────────────
$missing = [];
foreach ($jobs as $job) {
    [$type, $value] = explode(':', $job['source'], 2);
    $picked = match ($type) {
        'wiki' => $details[$mainPicture[$value] ?? ''] ?? null,
        'file' => $details['File:'.$value] ?? null,
        default => null,
    };
    // No article picture (or a "search:" source): the first fitting result of a Commons search.
    $picked ??= search($value);

    $bytes = $picked ? download($picked['thumb']) : null;
    if ($bytes === null || ! save($bytes, __DIR__.'/../public/'.$job['path'], ...SIZES[$job['kind']])) {
        $missing[] = "{$job['name']}  ({$job['source']})";
        echo "  ✗ {$job['name']}: ".($picked ? 'download failed' : "nothing usable for \"{$job['source']}\"")."\n";

        continue;
    }

    $credits[$job['path']] = [
        'name' => $job['name'], 'author' => $picked['author'], 'license' => $picked['license'],
        'license_url' => $picked['license_url'], 'source' => $picked['page'], 'file' => $picked['title'],
    ];
    ksort($credits);
    file_put_contents(CREDITS, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    echo "  ✓ {$job['name']}: {$picked['title']} · {$picked['license']} · {$picked['author']}\n";
}

echo "\n".count($credits).' pictures in the credits file. '.count($missing)." missing.\n";
foreach ($missing as $line) {
    echo "  - {$line}\n";
}

// ─────────────────────────────────────────────────────────────────────────

function imageInfo(): array
{
    return ['prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1920, 'iiextmetadatafilter' => 'Artist|LicenseShortName|LicenseUrl|NonFree'];
}

/** The best photo on Wikimedia Commons that matches the words (one request). */
function search(string $words): ?array
{
    $pages = api('commons.wikimedia.org', imageInfo() + [
        'generator' => 'search', 'gsrsearch' => $words.' filetype:bitmap', 'gsrnamespace' => 6, 'gsrlimit' => 15,
    ])['query']['pages'] ?? [];
    usort($pages, fn ($a, $b) => ($a['index'] ?? 99) <=> ($b['index'] ?? 99));   // best match first

    foreach ($pages as $page) {
        if ($picked = usable($page)) {
            return $picked;
        }
    }

    return null;
}

/** Details of one file – or null when it is not a landscape JPEG photo with a licence we may use. */
function usable(array $page): ?array
{
    $image = $page['imageinfo'][0] ?? null;
    if ($image === null) {
        return null;
    }

    $meta = array_map(fn ($entry) => $entry['value'] ?? '', $image['extmetadata'] ?? []);
    $license = trim(strip_tags($meta['LicenseShortName'] ?? ''));
    $ratio = $image['width'] / max(1, $image['height']);

    $isPhoto = $image['mime'] === 'image/jpeg' && $image['width'] >= 1000 && $ratio >= 1.15 && $ratio <= 3.6
        && ! preg_match('/\b(map|karta|mapa|logo|grb|coat|flag|zastava|plan|locator|diagram|stamp|poster|razglednica|postcard|18\d\d|19[0-6]\d)\b/iu', str_replace('_', ' ', $page['title']));
    $isFree = empty($meta['NonFree']) && preg_match('/^(CC BY(-SA)?\b|CC0|Public domain|PD\b|No restrictions)/i', $license);
    if (! $isPhoto || ! $isFree) {
        return null;
    }

    $author = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($meta['Artist'] ?? ''), ENT_QUOTES | ENT_HTML5)));
    $author = preg_replace('/^(.{4,}?)\1$/u', '$1', $author);   // Commons sometimes repeats "Unknown author"

    return [
        'title' => preg_replace('/^File:/', '', $page['title']),
        'thumb' => $image['thumburl'] ?? $image['url'],
        'page' => $image['descriptionurl'],
        'author' => $author !== '' ? Str::limit($author, 90) : 'Unknown author (see the source page)',
        'license' => $license,
        'license_url' => $meta['LicenseUrl'] ?? '',
    ];
}

function api(string $host, array $params): array
{
    return json_decode((string) http("https://{$host}/w/api.php?".http_build_query($params + ['action' => 'query', 'format' => 'json'])), true) ?: [];
}

function download(string $url): ?string
{
    $bytes = http($url);

    return $bytes !== null && strlen($bytes) > 5000 ? $bytes : null;
}

/** One polite request: pause first, and wait as long as the server asks when it says "too many requests". */
function http(string $url): ?string
{
    for ($try = 1; $try <= 6; $try++) {
        usleep((int) (PAUSE * 1_000_000));

        $headers = [];
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => USER_AGENT,
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$headers) {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $headers[strtolower(trim($key))] = trim($value);
                }

                return strlen($line);
            },
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($status === 200 && is_string($body)) {
            return $body;
        }
        if ($status !== 429 && $status < 500) {
            return null;   // not found, forbidden…: trying again will not help
        }

        $wait = min(120, (int) ($headers['retry-after'] ?? 15) + 5 * $try);
        fwrite(STDERR, "    (server busy, waiting {$wait} s)\n");
        sleep($wait);
    }

    return null;
}

/** Crop from the middle to the wanted shape, make it smaller and save it as a JPEG. */
function save(string $bytes, string $target, int $width, int $height): bool
{
    $source = @imagecreatefromstring($bytes);
    if ($source === false) {
        return false;
    }

    [$w, $h] = [imagesx($source), imagesy($source)];
    $scale = max($width / $w, $height / $h);
    [$cropW, $cropH] = [(int) round($width / $scale), (int) round($height / $scale)];

    $image = imagecreatetruecolor($width, $height);
    imagecopyresampled($image, $source, 0, 0, intdiv($w - $cropW, 2), intdiv($h - $cropH, 2), $width, $height, $cropW, $cropH);

    @mkdir(dirname($target), 0775, true);

    return imagejpeg($image, $target, 78);
}
