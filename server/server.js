/**
 * NDIA E-Commerce — Express.js Server Entry Point
 */
require('dotenv').config();
const express = require('express');
const session = require('express-session');
const cors = require('cors');
const path = require('path');

const { pool, testConnection } = require('./config/db');
const { seoMiddleware } = require('./seo/seo-helper');
const apiRoutes = require('./routes/api');
const pagesRoutes = require('./routes/pages');
const chatbotRoutes = require('./routes/chatbot');

const app = express();
const PORT = process.env.PORT || 3000;

// ── Middleware ──
app.use(cors({
    origin: process.env.NODE_ENV === 'production' ? 'https://yourdomain.com' : '*',
    credentials: true,
}));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// ── Session ──
app.use(session({
    secret: process.env.SESSION_SECRET || 'ndia-default-secret-change-me',
    resave: false,
    saveUninitialized: false,
    cookie: {
        secure: process.env.NODE_ENV === 'production',
        httpOnly: true,
        maxAge: 24 * 60 * 60 * 1000, // 24 hours
    },
}));

// ── Static Files ──
app.use('/public', express.static(path.join(__dirname, '..', 'public')));
app.use('/storage', express.static(path.join(__dirname, '..', 'storage')));
app.use('/images', express.static(path.join(__dirname, '..', 'images')));
app.use('/company/uploads', express.static(path.join(__dirname, '..', 'company', 'uploads')));

// ── SEO Middleware ──
app.use(seoMiddleware);

// ── Make session data available to all routes ──
app.use((req, res, next) => {
    res.locals.user = req.session.user || null;
    res.locals.cartCount = req.session.cart
        ? Object.values(req.session.cart).reduce((sum, item) => sum + (item.quantity || 0), 0)
        : 0;
    next();
});

// --- Routes ---
app.use('/api', apiRoutes);
app.use('/api/chat', chatbotRoutes);
app.use('/', pagesRoutes);

// ── 404 Handler ──
app.use((req, res) => {
    res.status(404).json({
        success: false,
        message: 'الصفحة المطلوبة غير موجودة.',
    });
});

// ── Error Handler ──
app.use((err, req, res, next) => {
    console.error('Server Error:', err.stack);
    res.status(500).json({
        success: false,
        message: process.env.NODE_ENV === 'production'
            ? 'حدث خطأ في الخادم.'
            : err.message,
    });
});

// ── Start Server ──
async function start() {
    try {
        await testConnection();
        app.listen(PORT, () => {
            console.log(`🚀 NDIA Server running on http://localhost:${PORT}`);
            console.log(`   Environment: ${process.env.NODE_ENV || 'development'}`);
        });
    } catch (err) {
        console.error('❌ Failed to start server:', err.message);
        process.exit(1);
    }
}

start();
