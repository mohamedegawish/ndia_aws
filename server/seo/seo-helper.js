

// ── Site-wide constants ──
const SITE_NAME = 'سوق NDIA';
const SITE_TAGLINE = 'متجر دمياط الجديدة الإلكتروني';
const SITE_DESCRIPTION = 'متجر إلكتروني متخصص في عرض وبيع منتجات الشركات والمصانع بمدينة دمياط الجديدة. أثاث، مفروشات، منتجات منزلية بجودة عالية وأسعار مناسبة.';
const SITE_KEYWORDS = 'متجر إلكتروني, دمياط الجديدة, أثاث دمياط, مفروشات, منتجات منزلية, جمعية مستثمري دمياط, أثاث مصري, مصانع دمياط, شركات دمياط';
const SITE_LOCALE = 'ar_EG';
const SITE_CURRENCY = 'EGP';

function getSiteBaseUrl(req) {
    const protocol = req.protocol || 'http';
    const host = req.get('host') || 'localhost:3000';
    return `${protocol}://${host}`;
}

const LOGO_PATH = '/storage/img/big-logo.png';

/**
 * Build a full SEO object for a page.
 *
 * @param {Object} options
 * @param {string} options.title
 * @param {string} [options.description]
 * @param {string} [options.keywords]
 * @param {string} [options.type]       - 'website' | 'product' | 'article'
 * @param {string} [options.image]
 * @param {string} [options.url]
 * @param {string} [options.canonical]
 * @param {boolean} [options.noindex]
 * @param {Object} [options.product]    - product details for product pages
 * @param {Array}  [options.breadcrumbs] - [{name, url}, ...]
 * @param {Object} req                  - Express request object
 * @returns {Object}
 */
function buildSeo(options = {}, req = null) {
    const baseUrl = req ? getSiteBaseUrl(req) : '';
    const logoUrl = baseUrl + LOGO_PATH;
    const currentUrl = req ? baseUrl + req.originalUrl : '';

    const title = options.title || `${SITE_NAME} | ${SITE_TAGLINE}`;
    const description = options.description || SITE_DESCRIPTION;
    const keywords = options.keywords || SITE_KEYWORDS;
    const type = options.type || 'website';
    const image = options.image || logoUrl;
    const url = options.url || currentUrl;
    const noindex = options.noindex || false;

    // Clean canonical: remove pagination param
    let canonical = options.canonical || url;
    try {
        const canonicalUrl = new URL(canonical, baseUrl);
        canonicalUrl.searchParams.delete('page');
        canonical = canonicalUrl.toString();
    } catch (e) {
        // Keep as-is if parsing fails
    }

    // ── Meta Tags ──
    const meta = {
        title,
        description,
        keywords,
        author: SITE_NAME,
        language: 'ar',
        robots: noindex ? 'noindex, nofollow' : 'index, follow',
        canonical,
    };

    // ── Open Graph ──
    const openGraph = {
        type: type === 'product' ? 'product' : 'website',
        title,
        description,
        image,
        url,
        site_name: SITE_NAME,
        locale: SITE_LOCALE,
    };

    // ── Twitter Card ──
    const twitter = {
        card: 'summary_large_image',
        title,
        description,
        image,
    };

    // ── Product-specific OG ──
    let productOg = null;
    if (type === 'product' && options.product) {
        const p = options.product;
        productOg = {
            'price:amount': p.price || '0',
            'price:currency': SITE_CURRENCY,
            availability: (p.in_stock !== false) ? 'in stock' : 'out of stock',
            brand: p.brand || '',
        };
    }

    // ── JSON-LD Schemas ──
    const jsonLd = [];

    // Organization (always)
    jsonLd.push({
        '@context': 'https://schema.org',
        '@type': 'Organization',
        name: SITE_NAME,
        url: baseUrl,
        logo: logoUrl,
        description: SITE_DESCRIPTION,
        address: {
            '@type': 'PostalAddress',
            addressLocality: 'دمياط الجديدة',
            addressRegion: 'دمياط',
            addressCountry: 'EG',
        },
        sameAs: [],
    });

    // WebSite with SearchAction
    if (type === 'website') {
        jsonLd.push({
            '@context': 'https://schema.org',
            '@type': 'WebSite',
            name: SITE_NAME,
            url: baseUrl,
            description: SITE_DESCRIPTION,
            inLanguage: 'ar',
            potentialAction: {
                '@type': 'SearchAction',
                target: {
                    '@type': 'EntryPoint',
                    urlTemplate: `${baseUrl}/index.php?search={search_term_string}`,
                },
                'query-input': 'required name=search_term_string',
            },
        });
    }

    // Product
    if (type === 'product' && options.product) {
        const p = options.product;
        const productSchema = {
            '@context': 'https://schema.org',
            '@type': 'Product',
            name: p.name || '',
            description: p.description || '',
            image: p.image || '',
            brand: {
                '@type': 'Brand',
                name: p.brand || '',
            },
            offers: {
                '@type': 'Offer',
                price: p.price || '0',
                priceCurrency: SITE_CURRENCY,
                availability: (p.in_stock !== false)
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                seller: {
                    '@type': 'Organization',
                    name: SITE_NAME,
                },
            },
        };
        if (p.sku) productSchema.sku = p.sku;
        if (p.rating) {
            productSchema.aggregateRating = {
                '@type': 'AggregateRating',
                ratingValue: p.rating,
                reviewCount: p.review_count || 1,
            };
        }
        jsonLd.push(productSchema);
    }

    // BreadcrumbList
    if (options.breadcrumbs && options.breadcrumbs.length > 0) {
        jsonLd.push({
            '@context': 'https://schema.org',
            '@type': 'BreadcrumbList',
            itemListElement: options.breadcrumbs.map((crumb, i) => ({
                '@type': 'ListItem',
                position: i + 1,
                name: crumb.name,
                item: crumb.url || undefined,
            })),
        });
    }

    return { meta, openGraph, twitter, productOg, jsonLd };
}

/**
 * Shortcut: build SEO for a product page.
 */
function productSeo(product, req) {
    return buildSeo({
        title: `${product.name} | ${SITE_NAME}`,
        description: `اشترِ ${product.name} من ${product.brand || SITE_NAME}. السعر: ${product.price} ج.م. شحن سريع لجميع أنحاء مصر.`,
        keywords: `${product.name}, ${product.brand || ''}, شراء أثاث, أثاث دمياط`,
        type: 'product',
        image: product.image || undefined,
        product,
        breadcrumbs: [
            { name: 'الرئيسية', url: getSiteBaseUrl(req) },
            { name: 'المنتجات', url: getSiteBaseUrl(req) + '/index.php#products-section' },
            { name: product.name, url: '' },
        ],
    }, req);
}

/**
 * Shortcut: build SEO for the homepage.
 */
function homeSeo(options = {}, req) {
    const { search, company, totalProducts } = options;

    let desc = SITE_DESCRIPTION;
    let kw = SITE_KEYWORDS;
    const breadcrumbs = [{ name: 'الرئيسية', url: getSiteBaseUrl(req) }];

    if (search) {
        desc = `نتائج البحث عن "${search}" — ${totalProducts || 0} منتج متاح في متجر ${SITE_NAME}.`;
        kw += `, ${search}`;
        breadcrumbs.push({ name: 'المنتجات', url: getSiteBaseUrl(req) + '/index.php#products-section' });
        breadcrumbs.push({ name: `بحث: ${search}`, url: '' });
    }

    if (company) {
        desc = `منتجات شركة ${company} — تسوق أحدث العروض والمنتجات. ${totalProducts || 0} منتج متاح.`;
        kw += `, ${company}`;
    }

    return buildSeo({
        title: search ? `بحث عن "${search}" | ${SITE_NAME}` : `${SITE_NAME} | ${SITE_TAGLINE}`,
        description: desc,
        keywords: kw,
        type: 'website',
        breadcrumbs,
    }, req);
}

/**
 * Express middleware: attach seo helper to res.locals.
 */
function seoMiddleware(req, res, next) {
    res.locals.buildSeo = (opts) => buildSeo(opts, req);
    res.locals.productSeo = (product) => productSeo(product, req);
    res.locals.homeSeo = (opts) => homeSeo(opts, req);
    res.locals.siteInfo = {
        name: SITE_NAME,
        tagline: SITE_TAGLINE,
        description: SITE_DESCRIPTION,
        locale: SITE_LOCALE,
        currency: SITE_CURRENCY,
        baseUrl: getSiteBaseUrl(req),
        logoUrl: getSiteBaseUrl(req) + LOGO_PATH,
    };
    next();
}

module.exports = {
    buildSeo,
    productSeo,
    homeSeo,
    seoMiddleware,
    SITE_NAME,
    SITE_TAGLINE,
    SITE_DESCRIPTION,
    SITE_KEYWORDS,
    SITE_LOCALE,
    SITE_CURRENCY,
};
