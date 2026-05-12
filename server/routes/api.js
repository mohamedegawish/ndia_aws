/**
 * NDIA E-Commerce — API Routes
 */
const express = require('express');
const router = express.Router();
const bcrypt = require('bcryptjs');
const { query } = require('../config/db');
const { requireAuth } = require('../middleware/auth');
const { homeSeo, productSeo, buildSeo } = require('../seo/seo-helper');

const PRODUCT_IMG_BASE = '/company/uploads/products/';
const DEFAULT_IMG = '/images/default-product.jpg';

// ══════════════════════════════════════════
//  PRODUCTS
// ══════════════════════════════════════════

/**
 * GET /api/products
 * Fetch products with optional filters & pagination.
 */
router.get('/products', async (req, res, next) => {
    try {
        const page = Math.max(1, parseInt(req.query.page) || 1);
        const limit = Math.min(50, Math.max(1, parseInt(req.query.limit) || 12));
        const offset = (page - 1) * limit;
        const search = (req.query.search || '').trim();
        const subcategory = parseInt(req.query.subcategory) || 0;
        const company = parseInt(req.query.company) || 0;
        const factory = parseInt(req.query.factory) || 0;

        let conditions = ["p.status = 'active'"];
        let params = [];

        if (search) {
            conditions.push("(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)");
            const searchTerm = `%${search}%`;
            params.push(searchTerm, searchTerm, searchTerm);
        }
        if (subcategory > 0) {
            conditions.push("ps.subcategory_id = ?");
            params.push(subcategory);
        }
        if (company > 0) {
            conditions.push("p.company_id = ?");
            params.push(company);
        }
        if (factory > 0) {
            conditions.push("p.factory_id = ?");
            params.push(factory);
        }

        const whereClause = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';

        const baseFrom = `FROM products p
            JOIN companies c ON p.company_id = c.id
            LEFT JOIN factories f ON p.factory_id = f.id
            LEFT JOIN product_subcategories ps ON p.id = ps.product_id
            LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
            LEFT JOIN (
                SELECT product_id, MIN(image_name) as image_name
                FROM product_images GROUP BY product_id
            ) pi_any ON p.id = pi_any.product_id`;

        // Count
        const countRows = await query(
            `SELECT COUNT(DISTINCT p.id) as total ${baseFrom} ${whereClause}`,
            params
        );
        const totalProducts = countRows[0]?.total || 0;
        const totalPages = Math.max(1, Math.ceil(totalProducts / limit));

        // Products
        const products = await query(
            `SELECT DISTINCT p.id, p.name, p.price, p.description,
                    c.name AS company_name, f.name AS factory_name,
                    COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
             ${baseFrom} ${whereClause}
             ORDER BY p.id DESC LIMIT ? OFFSET ?`,
            [...params, limit, offset]
        );

        const formattedProducts = products.map(p => ({
            id: p.id,
            name: p.name,
            price: parseFloat(p.price) || 0,
            image: p.image_name
                ? `${PRODUCT_IMG_BASE}${encodeURIComponent(p.image_name)}`
                : DEFAULT_IMG,
            company_name: p.company_name,
            factory_name: p.factory_name || null,
        }));

        // SEO data for the page
        const companyName = company > 0
            ? (await query('SELECT name FROM companies WHERE id = ?', [company]))[0]?.name
            : null;

        const seo = homeSeo({
            search,
            company: companyName,
            totalProducts,
        }, req);

        res.json({
            success: true,
            products: formattedProducts,
            pagination: {
                currentPage: Math.min(page, totalPages),
                totalPages,
                totalProducts,
                perPage: limit,
            },
            seo,
        });
    } catch (err) {
        next(err);
    }
});

// ══════════════════════════════════════════
//  CART
// ══════════════════════════════════════════

/**
 * GET /api/cart
 */
router.get('/cart', (req, res) => {
    const cart = req.session.cart || {};
    const items = Object.values(cart);
    const totalCount = items.reduce((sum, item) => sum + (item.quantity || 0), 0);
    const subtotal = items.reduce((sum, item) => sum + ((item.price || 0) * (item.quantity || 0)), 0);

    res.json({
        success: true,
        cart_items: items,
        total_count: totalCount,
        subtotal: subtotal.toFixed(2),
    });
});

/**
 * POST /api/cart/add
 */
router.post('/cart/add', async (req, res, next) => {
    try {
        const { product_id, quantity = 1 } = req.body;
        if (!product_id || product_id < 1) {
            return res.status(400).json({ success: false, message: 'معرف المنتج غير صالح.' });
        }

        const rows = await query(
            `SELECT p.name, p.price,
                    COALESCE(pi.image_name, pi2.image_name) as image_name
             FROM products p
             LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
             LEFT JOIN (SELECT product_id, image_name FROM product_images ORDER BY id LIMIT 1) pi2
                 ON p.id = pi2.product_id
             WHERE p.id = ? LIMIT 1`,
            [product_id]
        );

        if (rows.length === 0) {
            return res.status(404).json({ success: false, message: 'المنتج غير موجود.' });
        }

        const product = rows[0];
        if (!req.session.cart) req.session.cart = {};

        if (req.session.cart[product_id]) {
            req.session.cart[product_id].quantity += quantity;
        } else {
            req.session.cart[product_id] = {
                id: product_id,
                name: product.name,
                price: parseFloat(product.price),
                image: product.image_name
                    ? `${PRODUCT_IMG_BASE}${encodeURIComponent(product.image_name)}`
                    : DEFAULT_IMG,
                quantity,
            };
        }

        const items = Object.values(req.session.cart);
        const totalCount = items.reduce((s, i) => s + i.quantity, 0);
        const subtotal = items.reduce((s, i) => s + (i.price * i.quantity), 0);

        res.json({
            success: true,
            message: `تمت إضافة "${product.name}" للسلة!`,
            cart_items: items,
            total_count: totalCount,
            subtotal: subtotal.toFixed(2),
        });
    } catch (err) {
        next(err);
    }
});

/**
 * POST /api/cart/remove
 */
router.post('/cart/remove', (req, res) => {
    const { product_id } = req.body;
    if (!product_id || !req.session.cart?.[product_id]) {
        return res.status(400).json({ success: false, message: 'المنتج غير موجود في السلة.' });
    }

    const name = req.session.cart[product_id].name;
    delete req.session.cart[product_id];

    const items = Object.values(req.session.cart);
    const totalCount = items.reduce((s, i) => s + i.quantity, 0);
    const subtotal = items.reduce((s, i) => s + (i.price * i.quantity), 0);

    res.json({
        success: true,
        message: `تمت إزالة "${name}" من السلة.`,
        cart_items: items,
        total_count: totalCount,
        subtotal: subtotal.toFixed(2),
    });
});

// ══════════════════════════════════════════
//  AUTH
// ══════════════════════════════════════════

/**
 * POST /api/auth/login
 */
router.post('/auth/login', async (req, res, next) => {
    try {
        const { username, password } = req.body;
        if (!username || !password) {
            return res.status(400).json({ success: false, message: 'اسم المستخدم وكلمة المرور مطلوبان.' });
        }

        const rows = await query(
            'SELECT id, name, username, password, role FROM users WHERE username = ?',
            [username]
        );

        if (rows.length === 0) {
            return res.status(401).json({ success: false, message: 'بيانات الدخول غير صحيحة.' });
        }

        const user = rows[0];
        const passwordMatch = await bcrypt.compare(password, user.password);

        if (!passwordMatch) {
            return res.status(401).json({ success: false, message: 'بيانات الدخول غير صحيحة.' });
        }

        req.session.user = {
            id: user.id,
            name: user.name,
            username: user.username,
            role: user.role,
        };

        res.json({
            success: true,
            message: `مرحباً ${user.name}!`,
            user: req.session.user,
        });
    } catch (err) {
        next(err);
    }
});

/**
 * POST /api/auth/register
 */
router.post('/auth/register', async (req, res, next) => {
    try {
        const { name, username, email, password, role = 'customer' } = req.body;

        if (!name || !username || !email || !password) {
            return res.status(400).json({ success: false, message: 'جميع الحقول مطلوبة.' });
        }

        if (!/^[a-zA-Z0-9_]+$/.test(username)) {
            return res.status(400).json({ success: false, message: 'اسم المستخدم يحتوي على أحرف غير مسموح بها.' });
        }

        if (password.length < 6) {
            return res.status(400).json({ success: false, message: 'كلمة المرور يجب أن لا تقل عن 6 أحرف.' });
        }

        // Check existing
        const existing = await query(
            'SELECT id FROM users WHERE username = ? OR email = ?',
            [username, email]
        );

        if (existing.length > 0) {
            return res.status(409).json({ success: false, message: 'اسم المستخدم أو البريد الإلكتروني مسجل بالفعل.' });
        }

        const hashedPassword = await bcrypt.hash(password, 12);
        await query(
            'INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)',
            [name, username, email, hashedPassword, role]
        );

        res.status(201).json({
            success: true,
            message: 'تم إنشاء الحساب بنجاح!',
        });
    } catch (err) {
        next(err);
    }
});

/**
 * POST /api/auth/logout
 */
router.post('/auth/logout', (req, res) => {
    req.session.destroy(err => {
        if (err) {
            return res.status(500).json({ success: false, message: 'خطأ أثناء تسجيل الخروج.' });
        }
        res.json({ success: true, message: 'تم تسجيل الخروج بنجاح.' });
    });
});

// ══════════════════════════════════════════
//  FILTERS (Subcategories, Companies, Factories)
// ══════════════════════════════════════════

router.get('/filters', async (req, res, next) => {
    try {
        const [subcategories, companies, factories] = await Promise.all([
            query('SELECT id, name FROM subcategories ORDER BY name'),
            query('SELECT id, name, logoName FROM companies ORDER BY name'),
            query(`SELECT f.id, f.name, c.name AS company_name
                   FROM factories f JOIN companies c ON f.companyID = c.id
                   ORDER BY c.name, f.name`),
        ]);

        res.json({
            success: true,
            subcategories,
            companies: companies.map(c => ({
                ...c,
                logo: c.logoName ? `/storage/img/${encodeURIComponent(c.logoName)}` : null,
            })),
            factories,
        });
    } catch (err) {
        next(err);
    }
});

// ══════════════════════════════════════════
//  SEO — Product Page
// ══════════════════════════════════════════

/**
 * GET /api/seo/product/:id
 * Returns full SEO data for a product detail page.
 */
router.get('/seo/product/:id', async (req, res, next) => {
    try {
        const productId = parseInt(req.params.id);
        if (!productId || productId < 1) {
            return res.status(400).json({ success: false, message: 'معرف المنتج غير صالح.' });
        }

        const rows = await query(
            `SELECT p.id, p.name, p.price, p.description, p.status,
                    c.name AS company_name,
                    COALESCE(pi_primary.image_name, pi_any.image_name) as image_name
             FROM products p
             JOIN companies c ON p.company_id = c.id
             LEFT JOIN product_images pi_primary ON p.id = pi_primary.product_id AND pi_primary.is_primary = 1
             LEFT JOIN (
                 SELECT product_id, MIN(image_name) as image_name
                 FROM product_images GROUP BY product_id
             ) pi_any ON p.id = pi_any.product_id
             WHERE p.id = ?
             LIMIT 1`,
            [productId]
        );

        if (rows.length === 0) {
            return res.status(404).json({ success: false, message: 'المنتج غير موجود.' });
        }

        const p = rows[0];
        const imgPath = p.image_name
            ? `/company/uploads/products/${encodeURIComponent(p.image_name)}`
            : '/images/default-product.jpg';

        const seo = productSeo({
            name: p.name,
            price: parseFloat(p.price) || 0,
            description: p.description || '',
            image: imgPath,
            brand: p.company_name,
            in_stock: p.status === 'active',
        }, req);

        res.json({ success: true, seo });
    } catch (err) {
        next(err);
    }
});

module.exports = router;
