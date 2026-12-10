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

export const categories = [
    { id: 'yen-chung', label: 'Yến chưng sẵn', image: photos.rockSugar },
    { id: 'yen-tinh-che', label: 'Yến tinh chế', image: photos.premium },
    { id: 'yen-tho', label: 'Yến thô', image: photos.bowl },
    { id: 'qua-bieu', label: 'Quà tặng cao cấp', image: photos.giftSet },
];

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
        category: 'qua-bieu',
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
        return image?.url.split('/').map(encodeURIComponent).join('/');
    }

    const label = normalize(product.name);
    return photoRules.find(([pattern]) => pattern.test(label))?.[1];
}

export function matchesCategory(product, category) {
    const name = normalize(product.name);

    switch (category) {
        case 'yen-chung': return product.category?.slug === 'yen-chung' || /yen chung|che (to )?yen|nuoc yen|yen sua|sua yen/.test(name);
        case 'yen-tinh-che': return /tinh che/.test(name);
        case 'yen-tho': return product.name.toLowerCase().includes('yến thô');
        case 'qua-bieu': return /hop qua|qua bieu|qua tang|hop che yen cao cap/.test(name);
        default: return true;
    }
}

export function featuredProducts(products) {
    const selected = [
        ['hop-che-yen-cao-cap', /che to yen.*rong nho/],
        ['dtnest-yen-dong-trung-ha-thao', /dong trung ha thao/],
        ['dtnest-yen-tu-vi', /hat sen|tu vi/],
        ['dtnest-yen-chung-duong-phen', /duong phen/],
    ].map(([slug, pattern]) => (
        products.find(product => product.slug === slug)
        ?? products.find(product => pattern.test(normalize(product.name)))
    )).filter(Boolean);

    return [...new Set([...selected, ...products])].slice(0, 4);
}

const priceFormat = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' });

export function formatPrice(value) {
    return priceFormat.format(Number(value));
}
