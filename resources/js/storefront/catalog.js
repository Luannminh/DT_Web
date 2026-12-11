const photos = {
    gift: '/image/storefront/gift-box.jpg',
    unsweetened: '/image/storefront/unsweetened-nest.jpg',
    milkNest: '/image/storefront/milk-nest.jpg',
    calcium: '/image/storefront/calcium-nest.jpg',
    okinawa: '/image/storefront/okinawa-sea-grapes.jpg',
    khasea: '/image/storefront/khasea-sea-grapes.jpg',
    jelly: '/image/storefront/okinawa-jelly.jpg',
    premium: '/image/storefront/che-yen-rong-nho.jpg',
    cordyceps: '/image/storefront/yen-dong-trung.jpg',
    assorted: '/image/storefront/yen-tu-vi.jpg',
    rockSugar: '/image/storefront/yen-duong-phen.jpg',
    bowl: '/image/storefront/yen-tho-800g.jpg',
    giftSet: '/image/storefront/hop-qua-che-yen.jpg',
};

export const promotions = [
    {
        title: 'Chè tổ yến rong nho Premium',
        image: '/image/background/banner_01.png',
        imageAlt: 'Chè tổ yến rong nho Premium DTNEST, cho sức khỏe vững vàng',
        artwork: true,
        category: '',
    },
    {
        title: 'Quà tặng cao cấp',
        description: 'Khám phá các hộp quà yến DTNEST.',
        image: photos.giftSet,
        imageAlt: 'Hộp quà chè yến DTNEST',
        category: 'che-yen',
    },
];

const photoRules = [
    [/che to yen.*rong nho/, photos.premium],
    [/dong trung ha thao/, photos.cordyceps],
    [/hat sen|tu vi/, photos.assorted],
    [/duong phen/, photos.rockSugar],
    [/yen tho/, photos.bowl],
    [/khong duong/, photos.unsweetened],
    [/(hop qua|qua bieu).*dtnest|dtnest.*(hop qua|qua bieu)/, photos.gift],
    [/canxi/, photos.calcium],
    [/yen sua/, photos.milkNest],
    [/thach/, photos.jelly],
    [/rong nho.*okinawa/, photos.okinawa],
    [/rong nho.*khasea/, photos.khasea],
];

export function normalize(text = '') {
    return text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '').replace(/đ/g, 'd').trim();
}

export function productPhoto(product) {
    if (Array.isArray(product.images)) {
        const image = product.images.find(item => item.is_primary) ?? product.images[0];
        return image && productImageUrl(image);
    }

    const label = normalize(product.name);
    return photoRules.find(([pattern]) => pattern.test(label))?.[1];
}

export function productImageUrl(image) {
    return image.url.split('/').map(encodeURIComponent).join('/');
}

export function productUrl(slug) {
    return '/san-pham/' + encodeURIComponent(slug);
}

export function productCategories(products) {
    const categories = new Map();
    for (const product of products) {
        const category = product.category;
        if (category && !categories.has(category.slug)) {
            categories.set(category.slug, { ...category, image: productPhoto(product) });
        }
    }

    return [...categories.values()].sort((first, second) => first.position - second.position);
}

export function featuredProducts(products, soldByVariant) {
    return products
        .map(product => ({
            product,
            sold: product.variants.reduce((total, variant) => total + (soldByVariant[variant.id] ?? 0), 0),
        }))
        .filter(item => item.sold > 0)
        .sort((first, second) => second.sold - first.sold)
        .slice(0, 4)
        .map(item => item.product);
}

export function catalogUrl(category = '', query = '') {
    const params = new URLSearchParams();
    if (category) params.set('category', category);
    if (query.trim()) params.set('q', query.trim());
    return params.size ? '/san-pham?' + params.toString() : '/san-pham';
}

const priceFormat = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });

export function formatPrice(value) {
    return priceFormat.format(Number(value));
}
