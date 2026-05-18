<?php $page = ['title' => $blog['title'], 'excerpt' => $blog['excerpt']]; require ROOT_PATH . '/views/partials/frontend-header.php'; ?>
<section class="inner-hero"><div class="container"><span class="eyebrow"><?= e($blog['category_name']) ?></span><h1><?= e($blog['title']) ?></h1><p><?= e(date('M d, Y', strtotime($blog['published_at'] ?? 'now'))) ?></p></div></section>
<section class="section"><div class="container narrow"><article class="glass-panel cms-content"><?php if ($blog['image']): ?><img class="article-image" src="<?= e(upload_url($blog['image'])) ?>" alt="<?= e($blog['title']) ?>"><?php endif; ?><?= $blog['content'] ?></article></div></section>
<?php require ROOT_PATH . '/views/partials/frontend-footer.php'; ?>
