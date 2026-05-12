<?php


// ── Site-wide defaults ──
define('SITE_NAME', 'سوق NDIA');
define('SITE_TAGLINE', 'متجر دمياط الجديدة الإلكتروني');
define('SITE_DESCRIPTION', 'متجر إلكتروني متخصص في عرض وبيع منتجات الشركات والمصانع بمدينة دمياط الجديدة. أثاث، مفروشات، منتجات منزلية بجودة عالية وأسعار مناسبة.');
define('SITE_KEYWORDS', 'متجر إلكتروني, دمياط الجديدة, أثاث دمياط, مفروشات, منتجات منزلية, جمعية مستثمري دمياط, أثاث مصري, مصانع دمياط, شركات دمياط');
define('SITE_LOCALE', 'ar_EG');
define('SITE_CURRENCY', 'EGP');

if (!defined('SITE_BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('SITE_BASE_URL', $protocol . '://' . $host . '/NDIA');
}

if (!defined('SITE_LOGO_URL')) {
    define('SITE_LOGO_URL', SITE_BASE_URL . '/storage/img/big-logo.png');
}

// ── Merge with defaults ──
$seo = $seo ?? [];
$seo_title = htmlspecialchars($seo['title'] ?? ($page_title ?? SITE_NAME . ' | ' . SITE_TAGLINE));
$seo_description = htmlspecialchars($seo['description'] ?? SITE_DESCRIPTION);
$seo_keywords = htmlspecialchars($seo['keywords'] ?? SITE_KEYWORDS);
$seo_type = $seo['type'] ?? 'website';
$seo_image = $seo['image'] ?? SITE_LOGO_URL;
$seo_noindex = $seo['noindex'] ?? false;

// Build current full URL
$current_path = $_SERVER['REQUEST_URI'] ?? '/';
$seo_url = $seo['url'] ?? (SITE_BASE_URL . $current_path);
$seo_canonical = $seo['canonical'] ?? $seo_url;

// Clean canonical (remove page params for pagination)
$parsed_canonical = parse_url($seo_canonical);
if (isset($parsed_canonical['query'])) {
    parse_str($parsed_canonical['query'], $canon_params);
    unset($canon_params['page']); // Remove pagination from canonical
    $clean_query = http_build_query($canon_params);
    $seo_canonical = ($parsed_canonical['scheme'] ?? 'http') . '://' .
        ($parsed_canonical['host'] ?? 'localhost') .
        ($parsed_canonical['path'] ?? '/') .
        ($clean_query ? '?' . $clean_query : '');
}
?>

<!-- ══════════════ SEO Meta Tags ══════════════ -->
<meta name="description" content="<?php echo $seo_description; ?>">
<meta name="keywords" content="<?php echo $seo_keywords; ?>">
<meta name="author" content="<?php echo SITE_NAME; ?>">
<meta name="language" content="ar">
<meta name="robots" content="<?php echo $seo_noindex ? 'noindex, nofollow' : 'index, follow'; ?>">
<link rel="canonical" href="<?php echo htmlspecialchars($seo_canonical); ?>">

<!-- ══════════════ Open Graph (Facebook / WhatsApp) ══════════════ -->
<meta property="og:type" content="<?php echo $seo_type === 'product' ? 'product' : 'website'; ?>">
<meta property="og:title" content="<?php echo $seo_title; ?>">
<meta property="og:description" content="<?php echo $seo_description; ?>">
<meta property="og:image" content="<?php echo htmlspecialchars($seo_image); ?>">
<meta property="og:url" content="<?php echo htmlspecialchars($seo_url); ?>">
<meta property="og:site_name" content="<?php echo SITE_NAME; ?>">
<meta property="og:locale" content="<?php echo SITE_LOCALE; ?>">

<!-- ══════════════ Twitter Card ══════════════ -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?php echo $seo_title; ?>">
<meta name="twitter:description" content="<?php echo $seo_description; ?>">
<meta name="twitter:image" content="<?php echo htmlspecialchars($seo_image); ?>">

<?php
// ── Product-specific OG tags ──
if ($seo_type === 'product' && isset($seo['product'])):
    $product = $seo['product'];
    ?>
    <meta property="product:price:amount" content="<?php echo htmlspecialchars($product['price'] ?? '0'); ?>">
    <meta property="product:price:currency" content="<?php echo SITE_CURRENCY; ?>">
    <meta property="product:availability"
        content="<?php echo ($product['in_stock'] ?? true) ? 'in stock' : 'out of stock'; ?>">
    <meta property="product:brand" content="<?php echo htmlspecialchars($product['brand'] ?? ''); ?>">
<?php endif; ?>

<!-- ══════════════ JSON-LD Structured Data ══════════════ -->
<?php
// ── Organization Schema (Always present) ──
$organization_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => SITE_NAME,
    'url' => SITE_BASE_URL,
    'logo' => SITE_LOGO_URL,
    'description' => SITE_DESCRIPTION,
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'دمياط الجديدة',
        'addressRegion' => 'دمياط',
        'addressCountry' => 'EG',
    ],
    'sameAs' => [],
];
?>
<script
    type="application/ld+json"><?php echo json_encode($organization_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?></script>

<?php
// ── WebSite Schema (with SearchAction for Google Sitelinks) ──
if ($seo_type === 'website'):
    $website_schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => SITE_NAME,
        'url' => SITE_BASE_URL,
        'description' => SITE_DESCRIPTION,
        'inLanguage' => 'ar',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => SITE_BASE_URL . '/index.php?search={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
    ?>
    <script
        type="application/ld+json"><?php echo json_encode($website_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?></script>
<?php endif; ?>

<?php
// ── Product Schema ──
if ($seo_type === 'product' && isset($seo['product'])):
    $p = $seo['product'];
    $product_schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $p['name'] ?? '',
        'description' => $p['description'] ?? '',
        'image' => $p['image'] ?? '',
        'brand' => [
            '@type' => 'Brand',
            'name' => $p['brand'] ?? '',
        ],
        'offers' => [
            '@type' => 'Offer',
            'price' => $p['price'] ?? '0',
            'priceCurrency' => SITE_CURRENCY,
            'availability' => ($p['in_stock'] ?? true)
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
            'seller' => [
                '@type' => 'Organization',
                'name' => SITE_NAME,
            ],
        ],
    ];
    if (!empty($p['sku']))
        $product_schema['sku'] = $p['sku'];
    if (!empty($p['rating'])) {
        $product_schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $p['rating'],
            'reviewCount' => $p['review_count'] ?? 1,
        ];
    }
    ?>
    <script
        type="application/ld+json"><?php echo json_encode($product_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?></script>
<?php endif; ?>

<?php
// ── BreadcrumbList Schema ──
if (!empty($seo['breadcrumbs'])):
    $breadcrumb_items = [];
    foreach ($seo['breadcrumbs'] as $i => $crumb) {
        $breadcrumb_items[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $crumb['name'],
            'item' => $crumb['url'] ?? '',
        ];
    }
    $breadcrumb_schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumb_items,
    ];
    ?>
    <script
        type="application/ld+json"><?php echo json_encode($breadcrumb_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?></script>
<?php endif; ?>