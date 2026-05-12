/**
 * NDIA E-Commerce — Auth Middleware
 */

/**
 * Middleware: Require authenticated session.
 */
function requireAuth(req, res, next) {
    if (req.session && req.session.user) {
        return next();
    }
    return res.status(401).json({
        success: false,
        message: 'يرجى تسجيل الدخول أولاً.',
    });
}

/**
 * Middleware: Require admin role.
 */
function requireAdmin(req, res, next) {
    if (req.session && req.session.user && req.session.user.role === 'admin') {
        return next();
    }
    return res.status(403).json({
        success: false,
        message: 'ليس لديك صلاحية للوصول إلى هذا المورد.',
    });
}

module.exports = { requireAuth, requireAdmin };
