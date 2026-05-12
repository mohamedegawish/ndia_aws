const express = require('express');
const router = express.Router();
const db = require('../config/db');

// Simple NLP Entity extraction
const INTENTS = {
    GREETING: ['مرحبا', 'اهلا', 'هاي', 'hello', 'hi', 'السلام عليكم', 'سلام'],
    THANKS: ['شكرا', 'يسلمو', 'يعطيك العافية', 'thank'],
    CHEAPEST: ['ارخص', 'أرخص', 'اقل سعر', 'أقل سعر', 'cheapest'],
    NEWEST: ['احدث', 'أحدث', 'جديد', 'newest', 'latest', 'جديدة'],
    CATEGORIES: ['فئة', 'فئات', 'قسم', 'اقسام', 'قائمة', 'انواع'],
    COMPANIES: ['شركات', 'شركة', 'مصانع']
};

function detectIntent(message) {
    const msg = message.toLowerCase();
    
    // Check specific commands first
    if (INTENTS.CHEAPEST.some(kw => msg.includes(kw))) return 'cheapest';
    if (INTENTS.NEWEST.some(kw => msg.includes(kw))) return 'newest';
    if (INTENTS.CATEGORIES.some(kw => msg.includes(kw))) return 'categories';
    if (INTENTS.COMPANIES.some(kw => msg.includes(kw))) return 'companies';
    if (INTENTS.GREETING.some(kw => msg.includes(kw))) return 'greeting';
    if (INTENTS.THANKS.some(kw => msg.includes(kw))) return 'thanks';

    return 'search'; // Default fallback
}

// POST /api/chat
router.post('/', async (req, res) => {
    try {
        const { message } = req.body;
        if (!message) {
            return res.json({ type: 'text', reply: 'عذراً لا استطيع فهم رسالة فارغة.' });
        }

        const intent = detectIntent(message);

        switch (intent) {
            case 'greeting':
                return res.json({ type: 'text', reply: 'أهلاً بك في مساعد التسوق الذكي! يمكنك سؤالي عن المنتجات، الشركات المصنعة، أو البحث عن أرخص المنتجات.' });
            
            case 'thanks':
                return res.json({ type: 'text', reply: 'على الرحب والسعة! أنا هنا في خدمتك.' });
            
            case 'categories':
                const categories = await db.query('SELECT name FROM categories LIMIT 10');
                const catNames = categories.map(c => c.name).join('، ');
                return res.json({ type: 'text', reply: `الفئات المتوفرة لدينا حالياً: ${catNames}. يمكنك البحث عن منتجات داخل أي منها!` });
            
            case 'companies':
                const companies = await db.query('SELECT name FROM companies LIMIT 10');
                const compNames = companies.map(c => c.name).join('، ');
                return res.json({ type: 'text', reply: `نحن نتعاون مع العديد من المصانع المتميزة مثل: ${compNames}.` });

            case 'cheapest':
                const cheapProducts = await db.query(`
                    SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p 
                    JOIN companies c ON p.company_id = c.id 
                    WHERE p.price > 0 
                    ORDER BY p.price ASC LIMIT 3
                `);
                return res.json({ 
                    type: 'products', 
                    reply: 'إليك قائمة بأرخص المنتجات المتوفرة لدينا الآن:',
                    products: cheapProducts 
                });

            case 'newest':
                const newProducts = await db.query(`
                    SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p 
                    JOIN companies c ON p.company_id = c.id 
                    ORDER BY p.id DESC LIMIT 4
                `);
                return res.json({ 
                    type: 'products', 
                    reply: 'تفضل، هذه أحدث الإضافات لمعرضنا:',
                    products: newProducts 
                });

            case 'search':
            default:
                // Full text search or basic LIKE search
                const searchTerm = `%${message}%`;
                const searchResults = await db.query(`
                    SELECT p.id, p.name, p.price, p.description, 
                    (SELECT image_name FROM product_images WHERE product_id = p.id LIMIT 1) as image, 
                    c.name as company_name 
                    FROM products p 
                    JOIN companies c ON p.company_id = c.id 
                    WHERE p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?
                    LIMIT 4
                `, [searchTerm, searchTerm, searchTerm]);

                if (searchResults.length > 0) {
                    return res.json({ 
                        type: 'products', 
                        reply: `لقد وجدت هذه النتائج المتعلقة بـ "${message}":`,
                        products: searchResults 
                    });
                } else {
                    return res.json({ 
                        type: 'text', 
                        reply: `عذراً، لم أتمكن من العثور على ما يطابق "${message}". هل يمكنك المحاولة بكلمات أخرى تتعلق بالمنتج أو المصنع؟` 
                    });
                }
        }

    } catch (error) {
        console.error('Chatbot Error:', error);
        res.status(500).json({ type: 'text', reply: 'حدث خطأ مؤقت في النظام الداخلي. برجاء المحاولة لاحقاً.' });
    }
});

module.exports = router;
