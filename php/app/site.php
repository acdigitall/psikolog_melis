<?php
declare(strict_types=1);

/**
 * Site genelinde SEO / yerel SEO (İzmir) / GEO için tek kaynak.
 * NAP (isim–adres–telefon) Google İşletme Profili ile birebir aynı olmalı.
 */
const SITE_NAME = 'Uzm. Klinik Psikolog Melis Sağlam Güleç';
const PSYCHOLOGIST_NAME = 'Melis Sağlam Güleç';
const JOB_TITLE = 'Uzman Klinik Psikolog';
const CITY = 'İzmir';
const DISTRICT = 'Konak';
const NEIGHBORHOOD = 'Alsancak';
const DEFAULT_TITLE = 'İzmir Uzm. Klinik Psikolog Melis Sağlam Güleç | Alsancak & Online Terapi';
const DEFAULT_DESCRIPTION = "İzmir Alsancak'ta uzman klinik psikolog: kaygı, panik atak, depresyon, ilişki sorunları ve travmada BDT, Şema Terapi ve EMDR ile yüz yüze ve online psikoterapi.";
const DEFAULT_KEYWORDS = 'izmir psikolog, psikolog izmir, izmir klinik psikolog, alsancak psikolog, konak psikolog, karşıyaka psikolog, bornova psikolog, izmir çift terapisi, izmir emdr, izmir online terapi, izmir kaygı terapisi, izmir panik atak tedavisi, bilişsel davranışçı terapi izmir, şema terapi izmir';

const DEFAULT_ADDRESS = [
    'street' => 'Mimar Sinan Mah. Ali Çetinkaya Blv. No: 66 D:13 Kat:3 Havuz Apt.',
    'neighborhood' => NEIGHBORHOOD,
    'district' => DISTRICT,
    'city' => CITY,
    'postalCode' => '35220',
    'country' => 'TR',
];

/** Klinik konumu: Ali Çetinkaya Blv., Mimar Sinan Mah. (cadde düzeyinde). Binanın tam koordinatı alınınca güncelleyin. */
const GEO = ['lat' => 38.4331, 'lng' => 27.1488];

const IZMIR_DISTRICTS = ['Konak', 'Alsancak', 'Karşıyaka', 'Bornova', 'Bayraklı', 'Buca', 'Karabağlar', 'Balçova', 'Narlıdere', 'Gaziemir', 'Çiğli', 'Güzelbahçe', 'Urla'];

/** Paneldeki gün adları (küçük harf) → schema.org günleri. */
const TR_WEEKDAYS = [
    'pazartesi' => 'Monday', 'salı' => 'Tuesday', 'çarşamba' => 'Wednesday', 'perşembe' => 'Thursday',
    'cuma' => 'Friday', 'cumartesi' => 'Saturday', 'pazar' => 'Sunday',
];

const KNOWS_ABOUT = ['Psikoterapi', 'Bilişsel Davranışçı Terapi (BDT)', 'Şema Terapi', 'EMDR', 'Kaygı bozukluğu', 'Panik atak', 'Depresyon', 'Travma', 'Çift terapisi', 'Yas danışmanlığı', 'Online terapi'];

function site_url(): string
{
    $configured = env('SITE_URL') ?: env('NEXT_PUBLIC_SITE_URL');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }
    return (is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function abs_url(string $path = '/'): string
{
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    return site_url() . (str_starts_with($path, '/') ? '' : '/') . $path;
}

function org_id(): string
{
    return site_url() . '/#klinik';
}

function person_id(): string
{
    return site_url() . '/#psikolog';
}

/** Sayfa metadatası: canonical, Open Graph ve Twitter alanları layout'ta bundan üretilir. */
function page_meta(array $o): array
{
    return [
        'title' => $o['title'],
        'description' => $o['description'],
        'path' => $o['path'],
        'image' => ($o['image'] ?? null) ?: '/opengraph-image.jpg',
        'keywords' => ($o['keywords'] ?? null) ?: DEFAULT_KEYWORDS,
        'type' => $o['type'] ?? 'website',
        'publishedTime' => $o['publishedTime'] ?? null,
        'absoluteTitle' => $o['absoluteTitle'] ?? false,
    ];
}

/** Paneldeki adres tek satır halinde; girilmemişse boş. */
function contact_address(): string
{
    return trim((string) preg_replace('/\s+/u', ' ', (string) (contact_settings()['address'] ?? '')));
}

function postal_address(): array
{
    // İlçe/il ayrı alanlarda verildiği için sondaki "Konak/İzmir (Alsancak)" kısmı çıkarılır.
    $street = trim((string) preg_replace('#[\s,]*(?:\d{5}\s+)?Konak\s*/\s*İzmir.*$#u', '', contact_address()));
    return [
        '@type' => 'PostalAddress',
        'streetAddress' => $street !== '' ? $street : DEFAULT_ADDRESS['street'],
        'addressLocality' => DEFAULT_ADDRESS['district'],
        'addressRegion' => DEFAULT_ADDRESS['city'],
        'postalCode' => DEFAULT_ADDRESS['postalCode'],
        'addressCountry' => DEFAULT_ADDRESS['country'],
    ];
}

function social_urls(?array $settings): array
{
    $urls = array_map(fn ($l) => $l['url'] ?? null, parse_list($settings['socialLinks'] ?? null));
    return array_values(array_filter($urls, fn ($u) => is_string($u) && preg_match('#^https?://[^/]+/[^/\s]+#', $u)));
}

/** Tüm sayfalarda yer alan varlık grafiği: web sitesi + klinik (yerel işletme) + psikolog. */
function site_graph(?array $settings): array
{
    $sameAs = social_urls($settings);
    $extraSameAs = $sameAs ? ['sameAs' => $sameAs] : [];
    $url = site_url();
    return [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $url . '/#website',
                'url' => $url,
                'name' => SITE_NAME . ' · ' . CITY,
                'inLanguage' => 'tr-TR',
                'publisher' => ['@id' => org_id()],
            ],
            [
                '@type' => ['MedicalBusiness', 'ProfessionalService'],
                '@id' => org_id(),
                'name' => SITE_NAME . ' · ' . CITY . ' Psikoterapi',
                'description' => DEFAULT_DESCRIPTION,
                'url' => $url,
                'image' => abs_url('/opengraph-image.jpg'),
                'logo' => !empty($settings['logo']) ? abs_url($settings['logo']) : abs_url('/apple-icon.png'),
                ...(!empty($settings['phone1']) ? ['telephone' => $settings['phone1']] : []),
                ...(!empty($settings['email']) ? ['email' => $settings['email']] : []),
                'address' => postal_address(),
                'geo' => ['@type' => 'GeoCoordinates', 'latitude' => GEO['lat'], 'longitude' => GEO['lng']],
                'hasMap' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(contact_address() ?: DEFAULT_ADDRESS['street'] . ' ' . DISTRICT . '/' . CITY),
                ...(($hours = opening_hours_schema($settings)) ? ['openingHoursSpecification' => $hours] : []),
                'medicalSpecialty' => 'Psychiatric',
                'areaServed' => [
                    ['@type' => 'City', 'name' => CITY],
                    ...array_map(fn ($d) => ['@type' => 'Place', 'name' => $d . ', ' . CITY], IZMIR_DISTRICTS),
                    ['@type' => 'Country', 'name' => 'Türkiye'],
                ],
                'availableLanguage' => ['tr'],
                'knowsAbout' => KNOWS_ABOUT,
                'founder' => ['@id' => person_id()],
                'employee' => ['@id' => person_id()],
                ...$extraSameAs,
            ],
            [
                '@type' => 'Person',
                '@id' => person_id(),
                'name' => PSYCHOLOGIST_NAME,
                'jobTitle' => JOB_TITLE,
                'url' => abs_url('/about'),
                'worksFor' => ['@id' => org_id()],
                'workLocation' => ['@id' => org_id()],
                'knowsAbout' => KNOWS_ABOUT,
                'knowsLanguage' => 'tr',
                ...$extraSameAs,
            ],
        ],
    ];
}

/**
 * Paneldeki "Çalışma saatleri" satırlarından klinik saatlerini üretir.
 * "Hafta içi", "Hafta sonu", gün adları ve "Pazartesi–Cuma" gibi aralıklar anlaşılır;
 * "Kapalı", "Online" ya da çözülemeyen satırlar atlanır (yanlış saat yazmaktansa hiç yazmamak daha iyi).
 */
function opening_hours_schema(?array $settings): array
{
    $out = [];
    foreach (contact_hours($settings) as $row) {
        $days = parse_tr_days((string) ($row['label'] ?? ''));
        $ok = preg_match('/(\d{1,2})[:.](\d{2})\s*[-–—]\s*(\d{1,2})[:.](\d{2})/u', (string) ($row['value'] ?? ''), $m);
        if (!$days || !$ok) {
            continue;
        }
        $out[] = [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => $days,
            'opens' => sprintf('%02d:%02d', $m[1], $m[2]),
            'closes' => sprintf('%02d:%02d', $m[3], $m[4]),
        ];
    }
    return $out;
}

/** "Hafta içi" → Pazartesi–Cuma; "Cumartesi" → Saturday; "Pazartesi - Perşembe" → aradaki tüm günler. */
function parse_tr_days(string $label): array
{
    $text = mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], trim($label)));
    $all = array_values(TR_WEEKDAYS);
    if (str_contains($text, 'hafta içi')) {
        return array_slice($all, 0, 5);
    }
    if (str_contains($text, 'hafta sonu')) {
        return array_slice($all, 5, 2);
    }
    $words = preg_split('/[^\p{L}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $found = array_values(array_filter(array_map(fn ($w) => TR_WEEKDAYS[$w] ?? null, $words)));
    if (count($found) === 2 && preg_match('/[-–—]/u', $text)) {
        $from = array_search($found[0], $all, true);
        $to = array_search($found[1], $all, true);
        return $from <= $to ? array_slice($all, $from, $to - $from + 1) : $found;
    }
    return array_values(array_unique($found));
}

function breadcrumb_schema(array $items): array
{
    $all = [['name' => 'Anasayfa', 'path' => '/'], ...$items];
    $list = [];
    foreach ($all as $i => $c) {
        $list[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $c['name'],
            ...(!empty($c['path']) ? ['item' => abs_url($c['path'])] : []),
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

function faq_schema(array $items): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type' => 'Question',
            'name' => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $items),
    ];
}

function service_schema(array $s): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        '@id' => abs_url('/services/' . $s['slug'] . '#hizmet'),
        'name' => $s['title'] . ' · ' . CITY,
        'serviceType' => $s['title'],
        'description' => $s['desc'],
        'url' => abs_url('/services/' . $s['slug']),
        ...(!empty($s['img']) ? ['image' => abs_url($s['img'])] : []),
        'provider' => ['@id' => org_id()],
        'areaServed' => [['@type' => 'City', 'name' => CITY], ['@type' => 'Country', 'name' => 'Türkiye']],
        'availableChannel' => [
            ['@type' => 'ServiceChannel', 'name' => 'Yüz yüze seans', 'serviceLocation' => ['@type' => 'Place', 'address' => postal_address()]],
            ['@type' => 'ServiceChannel', 'name' => 'Online görüntülü seans', 'serviceUrl' => abs_url('/services/online-terapi')],
        ],
    ];
}

function article_schema(array $p): array
{
    return [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        '@id' => abs_url('/blog/' . $p['slug'] . '#yazi'),
        'mainEntityOfPage' => abs_url('/blog/' . $p['slug']),
        'headline' => $p['title'],
        'description' => $p['excerpt'],
        ...(!empty($p['image']) ? ['image' => [abs_url($p['image'])]] : []),
        'datePublished' => iso_date($p['createdAt']),
        'dateModified' => iso_date(modified_at($p)),
        'inLanguage' => 'tr-TR',
        ...(!empty($p['category']) ? ['articleSection' => $p['category']] : []),
        'author' => ['@id' => person_id()],
        'publisher' => ['@id' => org_id()],
    ];
}
