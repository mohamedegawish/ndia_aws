/**
 * NDIA E-Commerce — Page Routes
 * Serves HTML pages (can be used with a template engine later).
 */
const express = require('express');
const router = express.Router();
const path = require('path');

// For now, serve homepage redirect to PHP
router.get('/', (req, res) => {
    res.json({
        success: true,
        message: 'مرحباً بك في NDIA API. استخدم /api/* للوصول إلى نقاط النهاية.',
        endpoints: {
            products: '/api/products',
            cart: '/api/cart',
            filters: '/api/filters',
            login: 'POST /api/auth/login',
            register: 'POST /api/auth/register',
        },
    });
});

module.exports = router;
