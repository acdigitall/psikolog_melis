<?php
$raw = about_page();
$d = [];
// Varsayılan metin yalnızca alan hiç kaydedilmemişse (NULL) kullanılır; panelde boş bırakılan metin sitede gösterilmez.
// Görseller boşsa varsayılan görsel kalır, aksi hâlde sayfa düzeni bozulur.
foreach ([...DEFAULT_ABOUT, ...$raw] as $k => $v) {
    $isImage = in_array($k, ['storyImg', 'bridgeImg'], true);
    $d[$k] = ($v === null || ($isImage && trim((string) $v) === '')) ? (DEFAULT_ABOUT[$k] ?? $v) : $v;
}
$has = fn (string $k): bool => trim((string) ($d[$k] ?? '')) !== '';
$header = page_header('about');
$highlights = array_values(array_filter(
    isset($raw['brochureHighlights']) ? parse_list($raw['brochureHighlights']) : parse_list(DEFAULT_ABOUT['brochureHighlights']),
    fn ($h) => is_array($h) && trim(($h['title'] ?? '') . ($h['desc'] ?? '')) !== ''
));
// Varsayılan ilkeler yalnızca kayıt hiç yokken kullanılır; panelde hepsi silinirse bölüm gizlenir.
$policies = array_values(array_filter(
    isset($raw['policies']) ? parse_list($raw['policies']) : parse_list(DEFAULT_ABOUT['policies']),
    fn ($p) => is_array($p) && trim(($p['title'] ?? '') . ($p['desc'] ?? '')) !== ''
));
// Varsayılan yalnızca kayıt hiç yokken kullanılır; panelde liste boşaltılırsa bölüm gizlenir.
$areas = split_csv(isset($raw['materials']) ? (string) $raw['materials'] : DEFAULT_ABOUT['materials']);
$areasTitle = isset($raw['materialsTitle']) ? trim((string) $raw['materialsTitle']) : DEFAULT_ABOUT['materialsTitle'];

// Yaklaşımlar (eskiden ayrı sayfaydı; içerik admin'de "Hakkımda › Yaklaşımlar"dan düzenlenir)
$approachRaw = approaches_page();
// Varsayılan yalnızca alan hiç kaydedilmemişse (NULL) kullanılır; panelde boşaltılan parça gizlenir.
$ap = [];
foreach (['introTitle', 'introText', 'closingTitle', 'closingText'] as $k) {
    $ap[$k] = trim((string) ($approachRaw[$k] ?? DEFAULT_APPROACHES[$k]));
}
$approachItems = array_values(array_filter(
    isset($approachRaw['items']) ? parse_list($approachRaw['items']) : DEFAULT_APPROACHES['items'],
    fn ($a) => is_array($a) && trim(($a['title'] ?? '') . ($a['tagline'] ?? '') . ($a['desc'] ?? '') . ($a['fit'] ?? '')) !== ''
));
$hasIntro = $ap['introTitle'] !== '' || $ap['introText'] !== '';
$hasClosing = $ap['closingTitle'] !== '' || $ap['closingText'] !== '';
$paragraphs = fn (string $text) => array_filter(array_map('trim', preg_split('/\n+/', $text) ?: []));

$meta = page_meta([
    'title' => $d['metaTitle'] ?: 'Hakkımda · İzmir Uzman Klinik Psikolog',
    'description' => $d['metaDesc'] ?: "İzmir Alsancak'ta çalışan uzman klinik psikolog: eğitim, terapi yaklaşımı (BDT, Şema Terapi, EMDR) ve çalışma alanları.",
    'keywords' => $d['metaKeys'] ?: 'izmir uzman klinik psikolog, izmir emdr terapisti, izmir bdt',
    'path' => '/about',
    'image' => $d['storyImg'],
]);

page_hero([
    'background' => 'scene-suluboya',
    'image' => ($header['image'] ?? null) ?: '/images/klinik-pencere.jpg',
    'title' => ($header['title'] ?? null) ?: 'Hakkımda',
    'description' => $header['description'] ?? null,
    'crumbs' => [['label' => 'Hakkımda']],
]);
?>
<section class="mx-auto max-w-[1240px] px-6 py-16 md:py-24 lg:py-32 lg:px-10">
  <div class="grid gap-14 lg:grid-cols-[1fr_1.15fr] lg:gap-24">
    <div data-reveal="image" class="lg:sticky lg:top-28 lg:self-start">
      <div class="arch relative aspect-[4/5] max-w-[480px] bg-sage-light"><?= img_fill($d['storyImg'], '', '', true) ?></div>
    </div>
    <div data-reveal class="lg:pt-10">
      <?php if ($has('storyTitle')): ?><h2 class="h-section"><?= e($d['storyTitle']) ?></h2><?php endif; ?>
      <?php if ($has('storyDesc1') || $has('storyDesc2')): ?>
      <div class="<?= $has('storyTitle') ? 'mt-10 ' : '' ?>max-w-xl space-y-6 text-[1.08rem] leading-[1.8] text-ink/80">
        <?php if ($has('storyDesc1')): ?><p class="first-letter:float-left first-letter:mr-3 first-letter:mt-1 first-letter:font-serif first-letter:text-[4.4rem] first-letter:leading-[0.8] first-letter:text-forest"><?= e($d['storyDesc1']) ?></p><?php endif; ?>
        <?php if ($has('storyDesc2')): ?><p><?= e($d['storyDesc2']) ?></p><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php // Panelde bu bölümün bütün metinleri silinirse görsel tek başına kalmasın, bölüm gizlensin.
if ($has('bridgeLabel') || $has('bridgeTitle') || $has('bridgeDesc1') || $has('bridgeDesc2')): ?>
<section class="bg-forest text-paper">
  <div class="mx-auto grid max-w-[1240px] items-center gap-14 px-6 py-16 md:py-24 lg:py-32 lg:grid-cols-[1.1fr_1fr] lg:gap-24 lg:px-10">
    <div data-reveal>
      <?php if ($has('bridgeLabel')): ?><p class="kicker mb-6 !text-sage-light"><?= e($d['bridgeLabel']) ?></p><?php endif; ?>
      <?php if ($has('bridgeTitle')): ?><h2 class="h-section !text-paper"><?= with_breaks($d['bridgeTitle']) ?></h2><?php endif; ?>
      <?php if ($has('bridgeDesc1')): ?><p class="mt-8 max-w-xl text-[1.08rem] leading-[1.75] text-paper/80"><?= e($d['bridgeDesc1']) ?></p><?php endif; ?>
      <?php if ($has('bridgeDesc2')): ?><p class="mt-5 max-w-xl text-[15px] leading-relaxed text-paper/60"><?= e($d['bridgeDesc2']) ?></p><?php endif; ?>
    </div>
    <div data-reveal="image" class="relative aspect-[4/5] overflow-hidden rounded-[1.25rem] bg-forest-dark"><?= img_fill($d['bridgeImg']) ?></div>
  </div>
</section>
<?php endif; ?>

<?php if ($hasIntro || $approachItems || $hasClosing): ?>
<div id="yaklasimlar" class="scroll-mt-24">
<?php if ($hasIntro): ?>
<section class="mx-auto max-w-[1240px] px-6 py-16 md:py-24 lg:px-10">
  <div class="grid gap-8 lg:grid-cols-[1fr_1.4fr] lg:gap-24">
    <div data-reveal><?php if ($ap['introTitle'] !== ''): ?><h2 class="h-section"><?= e($ap['introTitle']) ?></h2><?php endif; ?></div>
    <div data-reveal <?= delay(80) ?> class="space-y-5">
      <?php foreach ($paragraphs($ap['introText']) as $p): ?>
        <p class="lead"><?= e($p) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($approachItems): ?>
<section class="mx-auto max-w-[1240px] px-6 <?= $hasIntro ? 'pb-16 md:pb-24 lg:pb-28' : 'py-16 md:py-24' ?> lg:px-10">
  <ol class="border-t border-line">
    <?php foreach ($approachItems as $i => $item): ?>
      <li data-reveal class="grid gap-6 border-b border-line py-12 md:py-16 lg:grid-cols-[1fr_1.4fr] lg:gap-24">
        <div>
          <span class="font-serif text-[2.4rem] leading-none italic text-clay"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <h3 class="mt-5 font-serif text-[clamp(1.6rem,1.2rem+1.1vw,2.3rem)] leading-tight text-forest"><?= e($item['title'] ?? '') ?></h3>
          <?php if (!empty($item['tagline'])): ?>
            <p class="mt-3 text-[1.05rem] italic text-olive"><?= e($item['tagline']) ?></p>
          <?php endif; ?>
        </div>
        <div>
          <div class="space-y-4 text-ink/80 leading-[1.8]">
            <?php foreach ($paragraphs((string) ($item['desc'] ?? '')) as $p): ?>
              <p><?= e($p) ?></p>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($item['fit'])): ?>
            <div class="mt-8 rounded-2xl bg-clay-light/70 px-6 py-5">
              <p class="kicker mb-2 font-sans">Hangi konularda?</p>
              <p class="text-ink/80 leading-relaxed"><?= e($item['fit']) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<?php if ($hasClosing): ?>
<section class="scene-adacayi border-y border-line">
  <div class="mx-auto grid max-w-[1240px] gap-8 px-6 py-16 md:py-24 lg:grid-cols-[1fr_1.4fr] lg:gap-24 lg:px-10">
    <div data-reveal><?php if ($ap['closingTitle'] !== ''): ?><h2 class="h-section"><?= e($ap['closingTitle']) ?></h2><?php endif; ?></div>
    <div data-reveal <?= delay(80) ?> class="space-y-5">
      <?php foreach ($paragraphs($ap['closingText']) as $p): ?>
        <p class="lead"><?= e($p) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
</div>
<?php endif; ?>

<section class="mx-auto max-w-[1240px] px-6 py-16 md:py-24 lg:py-32 lg:px-10">
  <?php if ($has('brochureTitle') || $has('brochureDesc') || $highlights): ?>
  <div class="grid gap-14 lg:grid-cols-[1fr_1.5fr] lg:gap-24">
    <div data-reveal>
      <?php if ($has('brochureTitle')): ?><h2 class="h-section"><?= e($d['brochureTitle']) ?></h2><?php endif; ?>
      <?php if ($has('brochureDesc')): ?><p class="lead <?= $has('brochureTitle') ? 'mt-6 ' : '' ?>max-w-sm"><?= e($d['brochureDesc']) ?></p><?php endif; ?>
    </div>
    <dl class="border-t border-line">
      <?php foreach ($highlights as $i => $item): ?>
        <div data-reveal <?= delay($i * 60) ?> class="grid gap-2 border-b border-line py-7 md:grid-cols-[1fr_1.3fr] md:gap-10">
          <dt class="font-serif text-[1.4rem] leading-snug text-forest"><?= e($item['title'] ?? '') ?></dt>
          <dd class="text-muted leading-relaxed"><?= e($item['desc'] ?? '') ?></dd>
        </div>
      <?php endforeach; ?>
    </dl>
  </div>
  <?php endif; ?>
  <?php if ($areas): ?>
    <div data-reveal class="scene-kolaj mt-24 md:mt-32 rounded-[2rem] bg-sage-light/70 p-8 md:p-14">
      <?php if ($areasTitle !== ''): ?><h3 class="h-sub"><?= e($areasTitle) ?></h3><?php endif; ?>
      <ul class="<?= $areasTitle !== '' ? 'mt-8 ' : '' ?>flex flex-wrap gap-3">
        <?php foreach ($areas as $a): ?>
          <li class="rounded-full bg-paper px-5 py-2.5 font-serif text-[1.15rem] text-forest"><?= e($a) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</section>

<?php if ($policies): ?>
<section class="border-t border-line">
  <div class="mx-auto max-w-[1240px] px-6 py-16 md:py-24 lg:py-32 lg:px-10">
    <?php if ($has('policyTitle')): ?><h2 data-reveal class="h-section max-w-2xl"><?= e($d['policyTitle']) ?></h2><?php endif; ?>
    <div class="<?= $has('policyTitle') ? 'mt-14 ' : '' ?>grid gap-5 md:grid-cols-3">
      <?php foreach ($policies as $i => $p): ?>
        <div data-reveal <?= delay($i * 90) ?> class="rounded-[1.75rem] p-8 <?= ['bg-sand', 'bg-mist', 'bg-sage-light/70'][$i % 3] ?>">
          <h3 class="font-serif text-[1.5rem] leading-tight"><?= e($p['title'] ?? '') ?></h3>
          <p class="mt-3 text-muted leading-relaxed"><?= e($p['desc'] ?? '') ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <a data-reveal href="/services" class="link-line mt-16">Çalışma alanlarım <?= arrow_right() ?></a>
  </div>
</section>
<?php endif; ?>
<?php render_blocks('about'); ?>
<?php cta_band(); ?>
