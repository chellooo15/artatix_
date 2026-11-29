<?php if (!empty($flash)): ?>
<div class="flash-container"><div class="flash flash-<?= h($flash['type']) ?>" role="alert"><?= h($flash['message']) ?></div></div>
<?php endif; ?>
