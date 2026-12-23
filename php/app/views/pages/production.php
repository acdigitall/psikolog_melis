<?php
$info = production_info() ?? ['title' => 'Terapi süreci nasıl ilerler?', 'desc' => '', 'img' => '', 'metaTitle' => null, 'metaDesc' => null, 'metaKeys' => null];
$heroImage = ($info['img'] ?? '') ?: '/images/surec-yolculuk.jpg';
$steps = production_steps();
$meta = page_meta([
    'title' => $info['metaTitle'] ?: 'Terapi Süreci Nasıl İlerler? · İzmir Psikolog',
    'description' => $info['metaDesc'] ?: ($info['desc'] ?: 'İlk görüşmeden sonlandırmaya kadar adım adım terapi süreci.'),
    'keywords' => $info['metaKeys'],
    'path' => '/production',
    'image' => $heroImage,
]);
// Başlık, açıklama ve görsel paneldeki "Terapi Süreci" sayfasından gelir.
page_hero([
    'image' => $heroImage,
    'title' => $info['title'],
    'description' => $info['desc'],
    'crumbs' => [['label' => 'Terapi süreci']],
]);
$facts = array_values(array_filter(
    array_key_exists('facts', $info) ? parse_list($info['facts']) : DEFAULT_PRODUCTION_FACTS,
    fn ($f) => is_array($f) && trim(($f['title'] ?? '') . ($f['desc'] ?? '')) !== ''
));
?>
<section class="mx-auto max-w-[1240px] px-6 py-16 md:py-24 lg:py-32 lg:px-10">
  <div class="grid gap-16 lg:grid-cols-[1fr_1.4fr] lg:gap-24">
    <div class="lg:sticky lg:top-28 lg:self-start">
      <div data-reveal="image" class="arch relative aspect-[4/5] max-w-[440px] bg-sage-light"><?= img_fill(($info['stepsImg'] ?? '') ?: '/images/hero-orman-yolu.jpg', '', '', true) ?></div>
    </div>
    <ol class="border-t border-line">
      <?php foreach ($steps as $i => $step): ?>
        <li data-reveal <?= delay($i * 40) ?> class="grid gap-4 border-b border-line py-10 md:grid-cols-[5rem_1fr]">
          <span class="font-serif text-[2.4rem] leading-none italic text-clay"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div>
            <h2 class="font-serif text-[clamp(1.5rem,1.2rem+0.9vw,2rem)] leading-tight"><?= e($step['title']) ?></h2>
            <p class="mt-4 max-w-xl text-ink/75 leading-[1.75]"><?= e($step['desc']) ?></p>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($facts):
    // Üç ve üzeri kutu üç sütuna yayılır; daha azsa kutular ortalanır, ikisi dar bir alanda yan yana durur.
    $centered = count($facts) < 3;
    $layout = match (count($facts)) {
        1 => 'max-w-[1240px] text-center',
        2 => 'max-w-[880px] text-center md:grid-cols-2',
        default => 'max-w-[1240px] md:grid-cols-3',
    };
?>
<section class="border-t border-line">
  <dl class="mx-auto grid gap-10 px-6 py-20 lg:px-10 <?= $layout ?>">
    <?php foreach ($facts as $i => $fact): ?>
      <div data-reveal <?= delay($i * 80) ?>>
        <dt class="font-serif text-[2rem] leading-tight text-forest"><?= e($fact['title'] ?? '') ?></dt>
        <dd class="mt-3 max-w-xs text-muted leading-relaxed <?= $centered ? 'mx-auto' : '' ?>"><?= e($fact['desc'] ?? '') ?></dd>
      </div>
    <?php endforeach; ?>
  </dl>
</section>
<?php endif; ?>
<?php cta_band(); ?>
