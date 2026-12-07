<?php
$pageTitle = 'Pricing';
require __DIR__ . '/includes/header.php';

// Edit plans here. 'price' is the INR amount, 'per' is the billing label.
$plans = [
  [
    'name' => 'Free', 'icon' => 'fa-seedling', 'desc' => 'Start exploring with our free templates.',
    'price' => 0, 'per' => 'Free forever', 'popular' => false,
    'cta' => 'Get Started', 'href' => url('register.php'), 'outline' => true,
    'features' => [['Access to all free templates', 1], ['Live preview of every template', 1], ['Community support', 1], ['Premium templates', 0], ['Commercial use license', 0]],
  ],
  [
    'name' => 'Monthly', 'icon' => 'fa-calendar-days', 'desc' => 'Flexible access, cancel any time.',
    'price' => 499, 'per' => '/ month', 'popular' => false, 'sub' => 'Billed every month',
    'cta' => 'Choose Monthly', 'href' => url('contact.php?plan=monthly'), 'outline' => true,
    'features' => [['Everything in Free', 1], ['Unlimited premium template downloads', 1], ['Elementor kits included', 1], ['Commercial use license', 1], ['Priority email support', 1]],
  ],
  [
    'name' => 'Yearly', 'icon' => 'fa-crown', 'desc' => 'Best value for regular builders.',
    'price' => 3999, 'per' => '/ year', 'popular' => true, 'sub' => 'Just ₹333/month · Save 33%',
    'cta' => 'Choose Yearly', 'href' => url('contact.php?plan=yearly'), 'outline' => false,
    'features' => [['Everything in Monthly', 1], ['2 months free vs monthly', 1], ['Early access to new releases', 1], ['Priority support', 1], ['Locked-in price for 12 months', 1]],
  ],
];
?>
<section class="fwm-pricehero">
  <div class="container">
    <span class="eyebrow"><i class="fa-solid fa-tags me-1"></i> Simple, transparent pricing</span>
    <h1>Choose the <span>plan</span> that fits you</h1>
    <p>Download premium HTML templates and Elementor kits. Start free, upgrade whenever you like.</p>
  </div>
</section>

<section class="fwm-plans">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <?php foreach ($plans as $pl): ?>
      <div class="col-md-6 col-lg-4">
        <div class="fwm-plan <?= $pl['popular'] ? 'popular' : '' ?>">
          <?php if ($pl['popular']): ?><span class="badge-pop"><i class="fa-solid fa-star me-1"></i>Most Popular</span><?php endif; ?>
          <div class="picon"><i class="fa-solid <?= e($pl['icon']) ?>"></i></div>
          <h3><?= e($pl['name']) ?></h3>
          <p class="desc"><?= e($pl['desc']) ?></p>
          <div class="amount">₹<?= number_format($pl['price']) ?> <small><?= $pl['price'] ? e($pl['per']) : '' ?></small></div>
          <div class="billed"><?= e($pl['price'] ? ($pl['sub'] ?? '') : $pl['per']) ?></div>
          <ul>
            <?php foreach ($pl['features'] as [$f, $on]): ?>
              <li class="<?= $on ? '' : 'off' ?>"><i class="fa-solid <?= $on ? 'fa-check' : 'fa-xmark' ?>"></i><span><?= e($f) ?></span></li>
            <?php endforeach; ?>
          </ul>
          <a class="btn <?= $pl['outline'] ? 'btn-fwm-outline' : 'btn-fwm' ?>" href="<?= e($pl['href']) ?>"><?= e($pl['cta']) ?></a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="fwm-trust">
      <span><i class="fa-solid fa-lock"></i>Secure payments via Razorpay</span>
      <span><i class="fa-solid fa-rotate-left"></i>7-day money-back guarantee</span>
      <span><i class="fa-solid fa-headset"></i>Friendly support</span>
    </div>
  </div>
</section>

<section class="fwm-section">
  <div class="container" style="max-width:780px">
    <h2 class="text-center mb-4">Frequently asked questions</h2>
    <div class="accordion fwm-faq" id="faq">
      <?php $faqs = [
        ['Can I change my plan later?', 'Yes. You can upgrade or downgrade at any time and the change applies from your next billing cycle.'],
        ['What payment methods do you accept?', 'We accept UPI, cards and net banking in INR through Razorpay.'],
        ['Can I use the templates for client projects?', 'Pro and Agency plans include a commercial license, so you can use templates for clients.'],
        ['Do you offer refunds?', 'If you are not happy, contact us within 7 days of purchase and we will make it right.'],
      ]; foreach ($faqs as $i => [$q, $a]): ?>
      <div class="accordion-item">
        <h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#f<?= $i ?>"><?= e($q) ?></button></h3>
        <div id="f<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq"><div class="accordion-body text-muted"><?= e($a) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="pb-4"><div class="container">
  <div class="fwm-cta">
    <h2>Not sure which plan to pick?</h2>
    <p class="mb-3">Talk to us and we will help you choose.</p>
    <a class="btn btn-fwm px-4" href="<?= e(url('contact.php')) ?>">Contact Us</a>
  </div>
</div></section>

<?php require __DIR__ . '/includes/footer.php'; ?>
