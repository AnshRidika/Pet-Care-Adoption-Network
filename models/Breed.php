<?php
declare(strict_types=1);


class Breed
{
    private const DOG_API_URL = 'https://dog.ceo/api/breeds/list/all';
    private const CAT_API_URL = 'https://api.thecatapi.com/v1/breeds';
    private const CACHE_TTL   = 604800; 

    public const FALLBACK_DOGS = [
        'Beagle', 'German Shepherd', 'Golden Retriever', 'Labrador', 'Local Mixed', 'Pomeranian', 'Pug', 'Rottweiler',
    ];
    public const FALLBACK_CATS = [
        'Bengal', 'British Shorthair', 'Local Mixed', 'Maine Coon', 'Persian', 'Ragdoll', 'Siamese',
    ];

    private string $cacheDir;
    /** @var callable|null */
    private $fetcher;

    public function __construct(?string $cacheDir = null, ?callable $fetcher = null)
    {
        $this->cacheDir = $cacheDir ?? (STORAGE_ROOT . '/cache');
        $this->fetcher = $fetcher;
    }

    public function getDogBreeds(): array
    {
        return $this->loadCached(
            'breeds-dog.json',
            self::DOG_API_URL,
            static function (mixed $decoded): array {
                if (!is_array($decoded) || !isset($decoded['message']) || !is_array($decoded['message'])) {
                    return [];
                }
                $names = [];
                foreach ($decoded['message'] as $main => $subs) {
                    if (!is_string($main)) {
                        continue;
                    }
                    $mainTitle = ucwords(trim($main));
                    if (is_array($subs) && count($subs) > 0) {
                        foreach ($subs as $sub) {
                            if (is_string($sub) && trim($sub) !== '') {
                                $names[] = ucwords(trim($sub)) . ' ' . $mainTitle;
                            }
                        }
                    } else {
                        $names[] = $mainTitle;
                    }
                }
                return $names;
            },
            self::FALLBACK_DOGS
        );
    }

    public function getCatBreeds(): array
    {
        return $this->loadCached(
            'breeds-cat.json',
            self::CAT_API_URL,
            static function (mixed $decoded): array {
                if (!is_array($decoded)) {
                    return [];
                }
                $names = [];
                foreach ($decoded as $item) {
                    if (is_array($item) && isset($item['name']) && is_string($item['name'])) {
                        $names[] = trim($item['name']);
                    }
                }
                return $names;
            },
            self::FALLBACK_CATS
        );
    }

    /**
     * @param callable(mixed):array $normalizer
     */
    private function loadCached(string $cacheFile, string $url, callable $normalizer, array $fallback): array
    {
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
        $path = $this->cacheDir . '/' . $cacheFile;

        if (is_file($path) && (time() - (int)filemtime($path)) < self::CACHE_TTL) {
            $cached = json_decode((string)@file_get_contents($path), true);
            if (is_array($cached) && count($cached) > 0) {
                return $this->sanitizeList($cached);
            }
        }

        $raw = $this->httpGet($url);
        if ($raw !== null) {
            $decoded = json_decode($raw, true);
            $list = $this->sanitizeList($normalizer($decoded));
            if (count($list) > 1) {
                @file_put_contents($path, json_encode($list, JSON_UNESCAPED_UNICODE));
                return $list;
            }
        }

        
        if (is_file($path)) {
            $stale = json_decode((string)@file_get_contents($path), true);
            if (is_array($stale) && count($stale) > 0) {
                return $this->sanitizeList($stale);
            }
        }

        return $this->sanitizeList($fallback);
    }

    private function httpGet(string $url): ?string
    {
        if ($this->fetcher !== null) {
            $result = ($this->fetcher)($url);
            return is_string($result) ? $result : null;
        }
        if (!function_exists('curl_init')) {
            return null;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_USERAGENT      => 'PetCareAdoptionNetwork/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_errno($ch);
        curl_close($ch);

        if ($err !== 0 || $code < 200 || $code >= 300 || !is_string($body) || $body === '') {
            return null;
        }
        return $body;
    }

    private function sanitizeList(array $items): array
    {
        $clean = [];
        foreach ($items as $item) {
            if (!is_string($item)) {
                continue;
            }
            $s = trim(preg_replace('/\s+/', ' ', $item) ?? '');
            if ($s === '') {
                continue;
            }
            $s = mb_substr($s, 0, 60);
            $clean[strtolower($s)] = $s;
        }
        $clean['local mixed'] = 'Local Mixed';
        $values = array_values($clean);
        sort($values, SORT_NATURAL | SORT_FLAG_CASE);
        return $values;
    }
}
