<?php
declare(strict_types=1);

/**
 * Sayfaların okuduğu veriler. Kayıt yoksa varsayılan içerik oluşturulur.
 * Bir sorguda hata olursa sayfa boş bölümle açılır, hata günlüğe yazılır.
 */

function contact_settings(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    return $cache = safe(function () {
        $row = db_one('SELECT * FROM `ContactSettings` LIMIT 1');
        if ($row) {
            return migrate_contact_extras($row);
        }
        $id = db_insert('ContactSettings', [
            'address' => 'Mimar Sinan Mah. Ali Çetinkaya Blv. No: 66 D:13 Kat:3 Havuz Apt. Konak/İzmir (Alsancak)',
            'phone1' => '+90 (555) 000 00 00',
            'phone2' => '+90 (555) 000 00 01',
            'email' => 'bilgi@psikolog.com',
            'phones' => json_encode([['label' => 'Randevu', 'value' => '+90 (555) 000 00 00'], ['label' => 'WhatsApp', 'value' => '+90 (555) 000 00 01']], JSON_UNESCAPED_UNICODE),
            'emails' => json_encode([['label' => 'Randevu & Danışma', 'value' => 'bilgi@psikolog.com']], JSON_UNESCAPED_UNICODE),
            'socialLinks' => json_encode([['name' => 'Instagram', 'url' => 'https://instagram.com'], ['name' => 'LinkedIn', 'url' => 'https://linkedin.com']]),
            'mapIframe' => '',
            'logo' => '',
            'logoFooter' => '',
            'updatedAt' => now_sql(),
        ]);
        return migrate_contact_extras(db_one('SELECT * FROM `ContactSettings` WHERE id = ?', [$id]));
    });
}

/**
 * Çalışma saatleri ve ulaşım eskiden koddaydı: sütunları ekler ve o metinleri bir kez aktarır.
 * Yalnızca NULL olan alan doldurulur; panelde boşaltılan alan boş kalır.
 */
function migrate_contact_extras(array $row): array
{
    if (!array_key_exists('hours', $row)) {
        db()->exec('ALTER TABLE `ContactSettings` ADD COLUMN `hours` TEXT NULL');
    }
    if (!array_key_exists('transport', $row)) {
        db()->exec('ALTER TABLE `ContactSettings` ADD COLUMN `transport` TEXT NULL');
    }
    if (($row['hours'] ?? null) === null || ($row['transport'] ?? null) === null) {
        db_run(
            'UPDATE `ContactSettings` SET `hours` = COALESCE(`hours`, ?), `transport` = COALESCE(`transport`, ?) WHERE id = ?',
            [json_encode(DEFAULT_HOURS, JSON_UNESCAPED_UNICODE), DEFAULT_TRANSPORT, $row['id']]
        );
        $row = db_one('SELECT * FROM `ContactSettings` WHERE id = ?', [$row['id']]);
    }
    return $row;
}

/** Panelde girilen çalışma saatleri; boş satırlar atlanır. */
function contact_hours(?array $settings): array
{
    return array_values(array_filter(
        parse_list($settings['hours'] ?? null),
        fn ($h) => is_array($h) && trim(($h['label'] ?? '') . ($h['value'] ?? '')) !== ''
    ));
}

function page_header(string $identifier): ?array
{
    return safe(fn () => db_one('SELECT * FROM `PageHeader` WHERE pageIdentifier = ?', [$identifier]));
}

/** Eski veritabanlarında PageHeader.image sütunu yoksa ekler. */
function ensure_page_header_image(): void
{
    $have = array_column(db_all('SHOW COLUMNS FROM `PageHeader`'), 'Field');
    if (!in_array('image', $have, true)) {
        db()->exec('ALTER TABLE `PageHeader` ADD COLUMN `image` VARCHAR(191) NULL');
    }
}

function services(): array
{
    static $cache = null;
    return $cache ??= safe(fn () => with_updated_at('Service', db_all('SELECT * FROM `Service` ORDER BY id ASC')), []);
}

function service_by_slug(string $slug): ?array
{
    return safe(fn () => db_one('SELECT * FROM `Service` WHERE slug = ?', [$slug]));
}

function published_posts(): array
{
    static $cache = null;
    return $cache ??= safe(fn () => with_updated_at('BlogPost', db_all("SELECT * FROM `BlogPost` WHERE status = 'Yayında' ORDER BY createdAt DESC")), []);
}

/** Taslaklar yalnızca yöneticiye görünür; her görüntülemede sayaç artar. */
function post_by_slug(string $slug): ?array
{
    return safe(function () use ($slug) {
        $post = db_one('SELECT * FROM `BlogPost` WHERE slug = ?', [$slug]);
        if (!$post || ($post['status'] !== 'Yayında' && !admin_session())) {
            return null;
        }
        db_run('UPDATE `BlogPost` SET views = views + 1 WHERE id = ?', [$post['id']]);
        return $post;
    });
}

function gallery_items(): array
{
    return safe(fn () => with_updated_at('GalleryItem', db_all('SELECT * FROM `GalleryItem` ORDER BY createdAt DESC')), []);
}

/**
 * Blog, hizmet ve galeri tablolarına sonradan eklenen `updatedAt` sütunu (sitemap ve şemadaki güncelleme tarihi için).
 * Sütun yoksa bir kez eklenir; eski kayıtlarda boş kalır ve yerine yayın tarihi kullanılır.
 */
function ensure_updated_at(string $table): void
{
    static $done = [];
    if (isset($done[$table])) {
        return;
    }
    $done[$table] = true;
    if (!db_all("SHOW COLUMNS FROM `$table` LIKE 'updatedAt'")) {
        db()->exec("ALTER TABLE `$table` ADD COLUMN `updatedAt` DATETIME(3) NULL");
    }
}

function with_updated_at(string $table, array $rows): array
{
    if ($rows && !array_key_exists('updatedAt', $rows[0])) {
        ensure_updated_at($table);
    }
    return $rows;
}

/** Kaydın son değiştiği an: güncelleme tarihi yoksa oluşturulma tarihi. */
function modified_at(?array $row): ?string
{
    return $row ? (($row['updatedAt'] ?? null) ?: ($row['createdAt'] ?? null)) : null;
}

/** Randevu formu ve blog kategorileri hizmet başlıklarından gelir (ayrı kategori listesi tutulmaz). */
function service_titles(): array
{
    return array_column(services(), 'title');
}

/** Galeride kullanılmış mekân/kategori adları (ör. Seans Odası, Bekleme Alanı). */
function gallery_categories(): array
{
    return safe(fn () => array_column(db_all("SELECT DISTINCT category FROM `GalleryItem` WHERE category <> '' ORDER BY category ASC"), 'category'), []);
}

function home_page(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    return $cache = safe(function () {
        $row = db_one('SELECT * FROM `HomePage` LIMIT 1');
        if (!$row) {
            $id = db_insert('HomePage', [...DEFAULT_HOME, 'updatedAt' => now_sql()]);
            $row = db_one('SELECT * FROM `HomePage` WHERE id = ?', [$id]);
        }
        if (!array_key_exists('bandTitle', $row)) {
            migrate_home_hero((int) $row['id'], !array_key_exists('heroTitle', $row));
            $row = db_one('SELECT * FROM `HomePage` WHERE id = ?', [$row['id']]);
        }
        return $row;
    });
}

/**
 * Açılış bölümü eskiden "Açılış Slaytları"ndaki ilk slayttan okunuyordu.
 * Alanları Ana Sayfa ayarlarına ekler ve ilk slaytın içeriğini bir kez aktarır (Slide tablosuna dokunmaz).
 * Sonradan eklenen ön görüşme kutusu (band*) sütunları da burada eklenir.
 */
function migrate_home_hero(int $homeId, bool $copySlide): void
{
    $have = array_column(db_all('SHOW COLUMNS FROM `HomePage`'), 'Field');
    $columns = [
        'heroSubtitle' => 'VARCHAR(191) NULL',
        'heroTitle' => 'VARCHAR(191) NULL',
        'heroDesc' => 'TEXT NULL',
        'heroImg' => 'VARCHAR(191) NULL',
        'heroImgAlt' => 'VARCHAR(191) NULL',
        'heroBtn1Text' => 'VARCHAR(191) NULL',
        'heroBtn1Link' => 'VARCHAR(191) NULL',
        'heroBtn2Text' => 'VARCHAR(191) NULL',
        'heroBtn2Link' => 'VARCHAR(191) NULL',
        'heroNoteLinkText' => 'VARCHAR(191) NULL',
        'heroNoteLink' => 'VARCHAR(191) NULL',
        'heroNote' => 'VARCHAR(191) NULL',
        'bandTitle' => 'VARCHAR(191) NULL',
        'bandDesc' => 'TEXT NULL',
        'bandBtnText' => 'VARCHAR(191) NULL',
        'bandBtnLink' => 'VARCHAR(191) NULL',
    ];
    foreach ($columns as $name => $type) {
        if (!in_array($name, $have, true)) {
            db()->exec("ALTER TABLE `HomePage` ADD COLUMN `$name` $type");
        }
    }
    if (!$copySlide) {
        return;
    }
    $slide = safe(fn () => db_one('SELECT * FROM `Slide` ORDER BY `order` ASC, id ASC LIMIT 1'));
    if ($slide) {
        db_run(
            'UPDATE `HomePage` SET heroSubtitle = ?, heroTitle = ?, heroDesc = ?, heroImg = ?, heroImgAlt = ? WHERE id = ? AND heroTitle IS NULL',
            [$slide['subtitle'], $slide['title'], $slide['desc'], $slide['bg'], $slide['metaTitle'] ?: null, $homeId]
        );
    }
}

function about_page(): array
{
    return safe(function () {
        $row = db_one('SELECT * FROM `AboutPage` LIMIT 1');
        if ($row) {
            return $row;
        }
        $id = db_insert('AboutPage', [...DEFAULT_ABOUT, 'updatedAt' => now_sql()]);
        return db_one('SELECT * FROM `AboutPage` WHERE id = ?', [$id]);
    }, DEFAULT_ABOUT) ?? DEFAULT_ABOUT;
}

/** "Kullandığım Yaklaşımlar" sayfası. Tablo yoksa oluşturulur ve varsayılan içerikle doldurulur. */
function approaches_page(): array
{
    static $cache = null;
    return $cache ??= safe(function () {
        db()->exec(APPROACH_PAGE_SQL);
        $row = db_one('SELECT * FROM `ApproachPage` LIMIT 1');
        if ($row) {
            return $row;
        }
        $id = db_insert('ApproachPage', [
            ...DEFAULT_APPROACHES,
            'items' => json_encode(DEFAULT_APPROACHES['items'], JSON_UNESCAPED_UNICODE),
            'updatedAt' => now_sql(),
        ]);
        return db_one('SELECT * FROM `ApproachPage` WHERE id = ?', [$id]);
    }, []) ?: [];
}

/** S.S.S. kaydı. Tablo yoksa oluşturulur ve koddaki FAQS listesiyle bir kez doldurulur. */
function faq_page(): array
{
    static $cache = null;
    return $cache ??= safe(function () {
        db()->exec(FAQ_PAGE_SQL);
        $row = db_one('SELECT * FROM `FaqPage` LIMIT 1');
        if ($row) {
            return $row;
        }
        $id = db_insert('FaqPage', ['items' => json_encode(FAQS, JSON_UNESCAPED_UNICODE), 'updatedAt' => now_sql()]);
        return db_one('SELECT * FROM `FaqPage` WHERE id = ?', [$id]);
    }, []) ?: [];
}

/** Sitede gösterilen sorular (panelden düzenlenir); soru ya da cevabı boş satırlar atlanır. */
function faqs(): array
{
    $row = faq_page();
    $items = $row ? parse_list($row['items'] ?? null) : FAQS;
    return array_values(array_filter(
        $items,
        fn ($f) => is_array($f) && trim((string) ($f['q'] ?? '')) !== '' && trim((string) ($f['a'] ?? '')) !== ''
    ));
}

const FAQ_PAGE_SQL = "CREATE TABLE IF NOT EXISTS `FaqPage` (
  `id` int NOT NULL AUTO_INCREMENT,
  `items` mediumtext COLLATE utf8mb4_unicode_ci,
  `updatedAt` datetime(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

const APPROACH_PAGE_SQL = "CREATE TABLE IF NOT EXISTS `ApproachPage` (
  `id` int NOT NULL AUTO_INCREMENT,
  `metaTitle` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metaDesc` text COLLATE utf8mb4_unicode_ci,
  `metaKeys` text COLLATE utf8mb4_unicode_ci,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `desc` text COLLATE utf8mb4_unicode_ci,
  `img` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imgAlt` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `introTitle` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `introText` text COLLATE utf8mb4_unicode_ci,
  `items` mediumtext COLLATE utf8mb4_unicode_ci,
  `closingTitle` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `closingText` text COLLATE utf8mb4_unicode_ci,
  `ctaTitle` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ctaDesc` text COLLATE utf8mb4_unicode_ci,
  `updatedAt` datetime(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

function production_info(): ?array
{
    return safe(function () {
        $row = db_one('SELECT * FROM `ProductionInfo` LIMIT 1');
        if (!$row) {
            $id = db_insert('ProductionInfo', [...DEFAULT_PRODUCTION, 'updatedAt' => now_sql()]);
            $row = db_one('SELECT * FROM `ProductionInfo` WHERE id = ?', [$id]);
        }
        // Alt bilgi kutuları eskiden koddaydı: sütunu ekler ve o metinleri bir kez aktarır.
        if (!array_key_exists('facts', $row)) {
            db()->exec('ALTER TABLE `ProductionInfo` ADD COLUMN `facts` TEXT NULL');
        }
        // Adımların yanındaki görsel eskiden koddaydı; boşken varsayılan görsel gösterilir.
        if (!array_key_exists('stepsImg', $row)) {
            db()->exec('ALTER TABLE `ProductionInfo` ADD COLUMN `stepsImg` VARCHAR(191) NULL');
            $row['stepsImg'] = null;
        }
        if (($row['facts'] ?? null) === null) {
            db_run('UPDATE `ProductionInfo` SET `facts` = ? WHERE id = ?', [json_encode(DEFAULT_PRODUCTION_FACTS, JSON_UNESCAPED_UNICODE), $row['id']]);
            $row = db_one('SELECT * FROM `ProductionInfo` WHERE id = ?', [$row['id']]);
        }
        return $row;
    });
}

function production_steps(): array
{
    return safe(function () {
        $rows = db_all('SELECT * FROM `ProductionStep` ORDER BY `order` ASC');
        if (!$rows) {
            foreach (DEFAULT_STEPS as $step) {
                db_insert('ProductionStep', [...$step, 'updatedAt' => now_sql()]);
            }
            $rows = db_all('SELECT * FROM `ProductionStep` ORDER BY `order` ASC');
        }
        return $rows;
    }, []);
}

/* ---------- Randevu formu ---------- */

function clean_input(mixed $value, int $max): string
{
    $text = is_string($value) ? $value : '';
    $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
    return mb_substr(trim($text), 0, $max);
}

/** @return string|null Hata mesajı; başarılıysa null. */
function submit_quote(array $input): ?string
{
    $name = clean_input($input['name'] ?? '', 120);
    $email = clean_input($input['email'] ?? '', 254);
    $phone = clean_input($input['phone'] ?? '', 40);
    $service = clean_input($input['service'] ?? '', 120);

    if ($name === '' || $email === '' || $phone === '') {
        return 'Lütfen ad, e-posta ve telefon alanlarını doldurun.';
    }
    if (empty($input['consent'])) {
        return 'Devam etmek için KVKK aydınlatma metnini onaylamanız gerekiyor.';
    }
    if (mb_strlen($name) < 2) {
        return 'Lütfen adınızı yazın.';
    }
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u', $email)) {
        return 'Lütfen geçerli bir e-posta adresi yazın.';
    }
    if (!preg_match('/^[0-9+()\s-]{7,40}$/', $phone)) {
        return 'Lütfen geçerli bir telefon numarası yazın.';
    }

    $sessionType = in_array($input['sessionType'] ?? '', array_column(SESSION_TYPES, 'value'), true)
        ? $input['sessionType']
        : SESSION_TYPES[0]['value'];
    $message = clean_input("[Seans tercihi: $sessionType]\n\n" . ($input['message'] ?? ''), 3000);

    return save_quote(compact('name', 'email', 'phone', 'service', 'message') + ['type' => QUOTE_TYPE_APPOINTMENT]);
}

const QUOTE_TYPE_APPOINTMENT = 'Randevu';
const QUOTE_TYPE_PRECALL = 'Ön görüşme';
const PRECALL_TIMES = ['Hafta içi gündüz', 'Hafta içi akşam', 'Hafta sonu', 'Fark etmez'];

/** Talep türü sütunu eski kurulumlarda yoksa eklenir; eski kayıtlar "Randevu" sayılır. */
function ensure_quote_type_column(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (!db_one("SHOW COLUMNS FROM `Quote` LIKE 'type'")) {
        db()->exec("ALTER TABLE `Quote` ADD COLUMN `type` VARCHAR(32) NOT NULL DEFAULT 'Randevu'");
    }
}

/** Telefonda ön görüşme talebi. @return string|null Hata mesajı; başarılıysa null. */
function submit_precall(array $input): ?string
{
    $name = clean_input($input['name'] ?? '', 120);
    $phone = clean_input($input['phone'] ?? '', 40);
    $time = in_array($input['callTime'] ?? '', PRECALL_TIMES, true) ? $input['callTime'] : 'Fark etmez';

    if ($name === '' || $phone === '') {
        return 'Lütfen ad soyad ve telefon alanlarını doldurun.';
    }
    if (empty($input['consent'])) {
        return 'Devam etmek için KVKK aydınlatma metnini onaylamanız gerekiyor.';
    }
    if (mb_strlen($name) < 2) {
        return 'Lütfen adınızı yazın.';
    }
    if (!preg_match('/^[0-9+()\s-]{7,40}$/', $phone)) {
        return 'Lütfen geçerli bir telefon numarası yazın.';
    }
    $message = clean_input("[Aranmak istediği zaman: $time]\n\n" . ($input['message'] ?? ''), 3000);

    return save_quote([
        'name' => $name, 'email' => '', 'phone' => $phone, 'service' => 'Telefonda ön görüşme',
        'message' => $message, 'type' => QUOTE_TYPE_PRECALL,
    ]);
}

function save_quote(array $row): ?string
{
    $rateKey = 'quote-ip:' . client_ip();
    if (rate_count($rateKey, 3600) >= 5) {
        return 'Kısa sürede çok fazla talep gönderildi. Lütfen daha sonra tekrar deneyin ya da telefonla ulaşın.';
    }
    rate_count($rateKey, 3600, true);

    try {
        ensure_quote_type_column();
        db_insert('Quote', $row + ['status' => 'Yeni']);
    } catch (Throwable $e) {
        error_log('[psikolog] ' . $e->getMessage());
        return 'Talebiniz şu anda gönderilemedi. Lütfen telefonla ulaşın.';
    }
    return null;
}

/* ---------- Dosya yükleme ---------- */

const IMAGE_MAX = 8 * 1024 * 1024;
const PDF_MAX = 15 * 1024 * 1024;

/** Tür, bildirilen MIME'a değil dosyanın gerçek içeriğine göre belirlenir. SVG kabul edilmez. */
function detect_file_kind(string $head): ?string
{
    if (strlen($head) < 12) {
        return null;
    }
    return match (true) {
        str_starts_with($head, "\xFF\xD8\xFF") => 'jpg',
        str_starts_with($head, "\x89PNG\r\n\x1A\n") => 'png',
        str_starts_with($head, 'GIF8') => 'gif',
        str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP' => 'webp',
        str_starts_with($head, '%PDF-') => 'pdf',
        default => null,
    };
}

/**
 * @param array $file $_FILES içindeki tek dosya
 * @return array{url?: string, error?: string}
 */
function save_upload(array $file, bool $allowPdf): array
{
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'Dosya, sunucunun izin verdiği boyuttan büyük.'];
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] === 0) {
        return ['error' => 'Dosya seçilmedi veya boş.'];
    }
    if ($file['size'] > PDF_MAX) {
        return ['error' => 'Dosya 15 MB’tan büyük olamaz.'];
    }

    $kind = detect_file_kind((string) file_get_contents($file['tmp_name'], false, null, 0, 16));
    if ($kind === null || ($kind === 'pdf' && !$allowPdf)) {
        return ['error' => $allowPdf
            ? 'Yalnızca JPG, PNG, WEBP, GIF görselleri veya PDF yükleyebilirsiniz.'
            : 'Yalnızca JPG, PNG, WEBP veya GIF görselleri yükleyebilirsiniz.'];
    }
    if ($kind !== 'pdf' && $file['size'] > IMAGE_MAX) {
        return ['error' => 'Görsel 8 MB’tan büyük olamaz.'];
    }

    if (!is_dir(UPLOAD_DIR)) {
        @mkdir(UPLOAD_DIR, 0755, true);
    }
    $base = (int) (microtime(true) * 1000) . '_' . bin2hex(random_bytes(6));
    $optimized = $kind === 'pdf' ? null : optimize_image($file['tmp_name'], $kind, (int) $file['size']);
    if ($optimized !== null) {
        $name = $base . '.' . $optimized['ext'];
        if (@file_put_contents(UPLOAD_DIR . '/' . $name, $optimized['bytes']) === false) {
            return ['error' => 'Sunucuda uploads klasörüne yazma izni yok (CHMOD 755 gerekli).'];
        }
        return ['url' => '/uploads/' . $name];
    }
    $name = $base . '.' . $kind;
    if (!@move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        return ['error' => 'Sunucuda uploads klasörüne yazma izni yok (CHMOD 755 gerekli).'];
    }
    return ['url' => '/uploads/' . $name];
}

const IMAGE_MAX_SIDE = 2000;

/**
 * Yüklenen görseli sayfa hızı için küçültür ve sıkıştırır: uzun kenar en fazla 2000 px,
 * saydamlığı olmayanlar JPEG, saydam olanlar WebP. GIF (animasyon) dokunulmadan kalır.
 * Sonuç orijinalden küçük değilse ya da sunucu bunu yapamıyorsa null döner; o zaman orijinal kaydedilir.
 *
 * @return array{bytes: string, ext: string}|null
 */
function optimize_image(string $path, string $kind, int $originalSize): ?array
{
    if (!in_array($kind, ['jpg', 'png', 'webp'], true) || !extension_loaded('gd')) {
        return null;
    }
    // EXIF okunamazsa yeniden kodlanan telefon fotoğrafı yan dönebilir; orijinali bırak.
    if ($kind === 'jpg' && !function_exists('exif_read_data')) {
        return null;
    }
    $info = @getimagesize($path);
    if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 30_000_000) {
        return null;
    }
    @ini_set('memory_limit', '256M');

    try {
        $img = match ($kind) {
            'jpg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        };
        if (!$img) {
            return null;
        }
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        if ($kind === 'jpg') {
            $orientation = (int) ((@exif_read_data($path)['Orientation'] ?? 1));
            $img = match ($orientation) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => $img,
            } ?: $img;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, IMAGE_MAX_SIDE / max($w, $h));
        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $img = $resized;
            [$w, $h] = [$nw, $nh];
        }

        $transparent = $kind !== 'jpg' && image_has_transparency($img, $w, $h);
        $buffering = ob_start();
        if ($transparent) {
            imagesavealpha($img, true);
            $ok = function_exists('imagewebp') ? imagewebp($img, null, 85) : imagepng($img, null, 9);
            $ext = function_exists('imagewebp') ? 'webp' : 'png';
        } else {
            imageinterlace($img, true);
            $ok = imagejpeg($img, null, 82);
            $ext = 'jpg';
        }
        $bytes = (string) ob_get_clean();
        $buffering = false;
    } catch (Throwable $e) {
        if (!empty($buffering)) {
            ob_end_clean();
        }
        error_log('[psikolog] görsel sıkıştırılamadı: ' . $e->getMessage());
        return null;
    }

    if (!$ok || $bytes === '' || strlen($bytes) >= $originalSize) {
        return null;
    }
    return ['bytes' => $bytes, 'ext' => $ext];
}

/** Görselde gerçekten saydam (alfa > 0) bir piksel var mı; ilk bulduğunda durur. */
function image_has_transparency(GdImage $img, int $w, int $h): bool
{
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            if ((imagecolorat($img, $x, $y) >> 24) & 0x7F) {
                return true;
            }
        }
    }
    return false;
}

/** Yüklenen dosyaları klasör dışına çıkılamayacak biçimde sunar. */
function serve_upload(string $name): void
{
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'pdf' => 'application/pdf'];
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $path = UPLOAD_DIR . '/' . $name;
    if (!is_file($path)) {
        $path = BUNDLED_UPLOAD_DIR . '/' . $name;
    }

    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,200}$/', $name) || str_contains($name, '..') || !isset($types[$ext]) || !is_file($path)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not found';
        return;
    }

    header('Content-Type: ' . $types[$ext]);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    // Görsel/PDF içinde betik çalıştırılmasını engeller (özellikle eski SVG dosyaları için).
    header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox");
    if ($ext === 'svg') {
        header('Content-Disposition: inline; filename="image.svg"');
    }
    readfile($path);
}
