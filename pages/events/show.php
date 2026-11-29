<?php
require_once __DIR__ . '/../../config/bootstrap.php';
$eventId = (int)($_GET['id'] ?? 0);
if (preg_match('#/show/(\\d+)#', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), $match)) {
    $eventId = (int)$match[1];
}
$event = get_event($pdo, $eventId);
if (!$event) {
    set_flash('error', 'Acara tidak ditemukan.');
    redirect('/pages/events/list.php');
}
$ticket_classes = get_ticket_classes($pdo, $event['id']);
$title = $event['name'];
ob_start();
?>
<?php
$eventStatus = $event['status'] ?? '';
$isPreOrder = $eventStatus === 'po_open';
$isPublicSale = $eventStatus === 'public';
$canBuy = $isPreOrder || $isPublicSale;
$banner = eventBannerUrl($event['banner_image'] ?? '');
$displayDate = !empty($event['event_date']) ? date('d F Y', strtotime($event['event_date'])) : '-';
$availableTickets = array_values(array_filter($ticket_classes, static function ($ticket) {
 return !isset($ticket['remaining']) || (int) $ticket['remaining'] > 0;
}));
$firstTicket = $availableTickets[0] ?? ($ticket_classes[0] ?? null);
?>
<div class="container event-detail-page <?= $isPreOrder ? 'event-detail-preorder' : 'event-detail-public' ?>">
 <div class="breadcrumb"><a href="/">Beranda</a> / <a href="/pages/events/list.php">Acara</a> / <?= h($event['name']) ?></div>
 <div class="event-detail-layout">
  <section class="event-detail-main">
   <div class="event-hero-media">
    <img class="event-media-img" src="<?= h($banner) ?>" alt="<?= h($event['name']) ?>">
   </div>
   <article class="card detail-info-card">
    <div class="card-header">
     <h3>Deskripsi Acara</h3>
    </div>
    <div class="card-body"><?= nl2br(h($event['description'] ?? 'Belum ada deskripsi acara.')) ?></div>
   </article>
   <article class="card detail-info-card">
    <div class="card-header">
     <h3>Venue</h3>
    </div>
    <div class="card-body">
     <strong><?= h($event['venue_name'] ?? 'Venue belum ditentukan') ?></strong>
     <p class="text-muted"><?= h($event['venue_city'] ?? '') ?></p>
     <?php if (!empty($event['venue_address'])): ?>
      <p><?= h($event['venue_address']) ?></p><?php endif; ?>
     <?php if (!empty($event['venue_capacity'])): ?>
      <p class="text-muted">Kapasitas: <?= number_format((int) $event['venue_capacity'], 0, ',', '.') ?> orang</p>
     <?php endif; ?>
    </div>
   </article>
  </section>

  <aside class="card ticket-panel <?= $isPreOrder ? 'ticket-panel-preorder' : 'ticket-panel-public' ?>">
   <div class="card-header">
    <h3>Pilih Tiket</h3>
   </div>
   <div class="card-body">
    <div class="ticket-event-heading">
     <h3><?= h($event['name']) ?></h3>
     <span class="badge <?= $isPreOrder ? 'badge-warning' : ($isPublicSale ? 'badge-success' : 'badge-secondary') ?>">
      <?= $isPreOrder ? 'Flash Sale' : ($isPublicSale ? 'For Sale' : h(eventStatusLabel($eventStatus))) ?>
     </span>
    </div>
    <div class="event-meta"><span>▦</span> <?= h($displayDate) ?> &nbsp; ◷ <?= h($event['event_time'] ?? '-') ?></div>
    <div class="event-meta">⌖
     <?= h($event['venue_name'] ?? '-') ?><?= !empty($event['venue_city']) ? ', ' . h($event['venue_city']) : '' ?>
    </div>

    <?php if (!$canBuy): ?>
     <div class="alert alert-warning mt-4">
      <?= $eventStatus === 'draft' ? 'Acara belum dipublikasikan.' : 'Penjualan tiket acara ini tidak tersedia.' ?>
     </div>
    <?php elseif (!$ticket_classes): ?>
     <div class="alert alert-info mt-4">Belum ada kategori tiket yang tersedia.</div>
    <?php else: ?>

     <form method="POST" action="/actions/checkout_action.php" id="ticketCheckoutForm">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="checkout">
      <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">

      <div class="ticket-options">
       <?php foreach ($ticket_classes as $index => $ticket): ?>
        <?php $soldOut = isset($ticket['remaining']) && (int) $ticket['remaining'] < 1; ?>
        <label
         class="ticket-option <?= $firstTicket && (int) $firstTicket['id'] === (int) $ticket['id'] ? 'selected' : '' ?> <?= $soldOut ? 'ticket-sold-out' : '' ?>">
         <input type="radio" name="ticket_class_id" value="<?= (int) $ticket['id'] ?>"
          data-price="<?= h((string) $ticket['price']) ?>" <?= $firstTicket && (int) $firstTicket['id'] === (int) $ticket['id'] ? 'checked' : '' ?>   <?= $soldOut ? 'disabled' : 'required' ?>>
         <span class="ticket-option-content">
          <span
           class="ticket-option-top"><strong><?= h($ticket['name']) ?></strong><b><?= h(format_rupiah($ticket['price'])) ?></b></span>
          <span class="text-muted text-sm"><?= h(ticket_type_label($ticket['class_type'] ?? '')) ?></span>
          <?php if (!empty($ticket['section'])): ?><span class="text-muted text-sm">Seksi:
            <?= h($ticket['section']) ?></span><?php endif; ?>
          <?php if (!empty($ticket['description'])): ?><span
            class="text-muted text-sm"><?= h($ticket['description']) ?></span><?php endif; ?>
          <?php if (isset($ticket['remaining'])): ?><span
            class="text-muted text-sm"><?= $soldOut ? 'Stok habis' : 'Tersedia: ' . number_format((int) $ticket['remaining'], 0, ',', '.') . ' tiket' ?></span><?php endif; ?>
          <?php if (!empty($ticket['benefits'])): ?><span class="ticket-benefits"><strong>Benefit:</strong>
            <?= h($ticket['benefits']) ?></span><?php endif; ?>
         </span>
        </label>
       <?php endforeach; ?>
      </div>
      <?php if (!$availableTickets): ?>
       <div class="alert alert-warning">Semua kategori tiket untuk acara ini sudah habis.</div>
      <?php else: ?>
       <label class="form-label" for="ticketQuantity">Jumlah Tiket</label>
       <div class="quantity-control">
        <button type="button" class="btn btn-outline qty-minus" aria-label="Kurangi tiket">−</button>
        <input id="ticketQuantity" class="form-input qty-input" type="number" name="quantity" min="1" max="10" value="1"
         required>
        <button type="button" class="btn btn-outline qty-plus" aria-label="Tambah tiket">+</button>
       </div>
       <p class="form-help">Maksimal pembelian per transaksi: 10 tiket. Stok mengikuti kategori yang dipilih.</p>

       <?php if ($isPreOrder): ?>
        <div class="preorder-notice">
         <strong>Status Flash Sale</strong>
         <p>Acara ini sedang dalam periode Pre-Order. Pastikan Anda memenuhi ketentuan akses Pre-Order sebelum melanjutkan
          pembelian.</p>
        </div>
       <?php endif; ?>

       <?php if ($isPreOrder): ?>
        <div class="flash-sale-code-field">
         <label class="form-label" for="flashSaleCode">Kode Flash Sale</label>
         <div class="flash-sale-code-control">
          <input type="text" id="flashSaleCode" name="flash_sale_code" class="form-input"
           placeholder="Masukkan kode Flash Sale" autocomplete="off" maxlength="100">
          <button type="button" class="btn btn-primary" id="checkFlashSaleCode">Cek</button>
         </div>
         <small class="form-help" id="flashSaleCodeHelp">Masukkan kode Flash Sale untuk melanjutkan pembelian.</small>
        </div>
       <?php endif; ?>

       <div class="checkout-summary">
        <strong>Ringkasan:</strong>
        <div><span>Harga tiket</span><b id="ticketPrice"><?= h(format_rupiah($firstTicket['price'])) ?></b></div>
        <div><span>Jumlah</span><b id="ticketQtySummary">1</b></div>
        <hr>
        <div class="summary-total"><strong>Total</strong><strong
          id="ticketTotal"><?= h(format_rupiah($firstTicket['price'])) ?></strong></div>
       </div>
       <div class="ticket-actions">
        <a class="btn btn-outline" href="/pages/events/list.php">Kembali</a>
        <button type="submit" class="btn btn-primary">Checkout</button>
       </div>
      <?php endif; ?>
     </form>
    <?php endif; ?>
   </div>
  </aside>
 </div>
</div>
<script>
 document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('ticketCheckoutForm'); if (!form) return;
  const qty = document.getElementById('ticketQuantity'); if (!qty) return;
  const radios = [...form.querySelectorAll('[name="ticket_class_id"]')];
  const flashCode = document.getElementById('flashSaleCode');
  const flashCodeButton = document.getElementById('checkFlashSaleCode');
  const flashCodeHelp = document.getElementById('flashSaleCodeHelp');
  if (flashCodeButton && flashCode && flashCodeHelp) {
   flashCodeButton.addEventListener('click', () => {
    if (!flashCode.value.trim()) {
     flashCodeHelp.textContent = 'Masukkan kode Flash Sale terlebih dahulu.';
     flashCodeHelp.classList.add('text-danger');
     flashCode.focus();
     return;
    }
    flashCodeHelp.textContent = 'Kode akan diperiksa saat proses checkout.';
    flashCodeHelp.classList.remove('text-danger');
   });
   flashCode.addEventListener('input', () => {
    flashCodeHelp.textContent = 'Masukkan kode Flash Sale untuk melanjutkan pembelian.';
    flashCodeHelp.classList.remove('text-danger');
   });
  }
  const money = n => 'Rp ' + Number(n).toLocaleString('id-ID');
  function update() {
   const r = radios.find(x => x.checked && !x.disabled); if (!r) return;
   const price = Number(r.dataset.price || 0), q = Math.max(1, Math.min(10, Number(qty.value) || 1)); qty.value = q;
   document.getElementById('ticketPrice').textContent = money(price);
   document.getElementById('ticketQtySummary').textContent = q;
   document.getElementById('ticketTotal').textContent = money(price * q);
   form.querySelectorAll('.ticket-option').forEach(el => el.classList.toggle('selected', el.querySelector('input').checked));
  }
  radios.forEach(r => r.addEventListener('change', update)); qty.addEventListener('input', update);
  form.querySelector('.qty-minus')?.addEventListener('click', () => { qty.value = Math.max(1, (Number(qty.value) || 1) - 1); update() });
  form.querySelector('.qty-plus')?.addEventListener('click', () => { qty.value = Math.min(10, (Number(qty.value) || 1) + 1); update() });
  update();
 });
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/main.php';
?>
