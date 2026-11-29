<?php
$eventId = (int)($event['id'] ?? 0);
$eventName = $event['name'] ?? '';
$eventDate = $event['event_date'] ?? '';
$eventTime = $event['event_time'] ?? '';
$eventStatus = $event['status'] ?? '';
$eventBanner = $event['banner_image'] ?? '';
$eventUrl = '/pages/events/show.php?id=' . $eventId;

$statusClass = 'badge-secondary';
if ($eventStatus === 'po_open') {
    $statusClass = 'badge-warning';
} elseif ($eventStatus === 'public') {
    $statusClass = 'badge-success';
} elseif ($eventStatus === 'cancelled') {
    $statusClass = 'badge-danger';
}

$displayDate = $eventDate ? date('d F Y', strtotime($eventDate)) : '-';
$eventSaleLabel = $eventStatus === 'po_open' ? 'Flash Sale' : 'For Sale';
?>
<article class="card event-card">
    <?php if ($eventBanner): ?>
        <a href="<?= h($eventUrl) ?>" class="event-media" aria-label="<?= h($eventName) ?>">
            <img class="event-media-img" src="<?= h(eventBannerUrl($eventBanner)) ?>" alt="<?= h($eventName) ?>" loading="lazy">
        </a>
    <?php else: ?>
        <a href="<?= h($eventUrl) ?>" class="event-media event-placeholder" aria-label="<?= h($eventName) ?>">
            <span>Artatix</span>
        </a>
    <?php endif; ?>

    <div class="card-body">
        <div class="event-status-row">
            <span class="badge <?= h($statusClass) ?>"><?= h($eventSaleLabel) ?></span>
        </div>
        <h3 class="event-card-title"><a href="<?= h($eventUrl) ?>"><?= h($eventName) ?></a></h3>
        <p class="event-meta">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
            <span><?= h($displayDate) ?><?= $eventTime ? ' · ' . h($eventTime) : '' ?></span>
        </p>
        <?php if (!empty($event['venue_name'])): ?>
            <p class="event-meta">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                <span><?= h($event['venue_name']) ?><?= !empty($event['venue_city']) ? ', ' . h($event['venue_city']) : '' ?></span>
            </p>
        <?php endif; ?>
        <a href="<?= h($eventUrl) ?>" class="btn btn-primary btn-block event-card-button">Lihat Detail &amp; Beli</a>
    </div>
</article>
