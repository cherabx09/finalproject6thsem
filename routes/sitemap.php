<?php
header('Content-Type: application/xml; charset=UTF-8');
$site = new SiteModel();
$urls = [app_url('/')];
foreach ($site->menus() as $menu) {
    $urls[] = app_url(ltrim($menu['url'], '/'));
}
foreach ($site->properties() as $property) {
    $urls[] = app_url('property/' . $property['slug']);
}
foreach ($site->blogs(100) as $blog) {
    $urls[] = app_url('blog/' . $blog['slug']);
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach (array_unique($urls) as $url): ?>
  <url><loc><?= e($url) ?></loc><changefreq>weekly</changefreq><priority>0.8</priority></url>
<?php endforeach; ?>
</urlset>
