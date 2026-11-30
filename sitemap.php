<?php
// sitemap.php - Dynamic XML Sitemap untuk mesin pencari (Google Search Console)
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/articles_helper.php';

$db = getDB();
ensureArticlesTable($db);

header('Content-Type: application/xml; charset=utf-8');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'siaptes.id';
$baseUrl = ($host === 'siaptes.id' || $host === 'www.siaptes.id')
    ? ('https://' . $host)
    : ($scheme . '://' . $host);

$todayIso = date('Y-m-d');
$staticUrls = [
    ['loc' => $baseUrl . '/index.php', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '1.0'],
    ['loc' => $baseUrl . '/jalur.php?kategori=cpns', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/jalur.php?kategori=bumn', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/jalur.php?kategori=kedinasan', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/jalur.php?kategori=psikotes', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/tryout.php', 'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['loc' => $baseUrl . '/latihan.php', 'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['loc' => $baseUrl . '/artikel.php', 'lastmod' => $todayIso, 'changefreq' => 'daily', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/tes-potensi.php', 'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.8'],
];

$artStmt = $db->query("
    SELECT slug, created_at, updated_at
    FROM articles
    WHERE is_published = 1
    ORDER BY created_at DESC, id DESC
");
$articleRows = $artStmt->fetchAll(PDO::FETCH_ASSOC);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($staticUrls as $item): ?>
  <url>
    <loc><?= htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') ?></loc>
    <lastmod><?= htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8') ?></lastmod>
    <changefreq><?= htmlspecialchars($item['changefreq'], ENT_XML1, 'UTF-8') ?></changefreq>
    <priority><?= htmlspecialchars($item['priority'], ENT_XML1, 'UTF-8') ?></priority>
  </url>
<?php endforeach; ?>
<?php foreach ($articleRows as $art):
    $artDate = strtotime((string)(($art['updated_at'] ?: $art['created_at']) ?: 'now'));
    $lastmod = $artDate ? date('Y-m-d', $artDate) : $todayIso;
    $artUrl = $baseUrl . '/baca-artikel.php?slug=' . urlencode((string)$art['slug']);
?>
  <url>
    <loc><?= htmlspecialchars($artUrl, ENT_XML1, 'UTF-8') ?></loc>
    <lastmod><?= htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
  </url>
<?php endforeach; ?>
</urlset>
