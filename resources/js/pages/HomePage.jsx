import { useEffect, useRef, useState } from 'react';
import ProductCard from '../components/products/ProductCard';
import HeroBanner from '../components/storefront/HeroBanner';
import StoreFooter from '../components/storefront/StoreFooter';
import StoreHeader from '../components/storefront/StoreHeader';
import { listProducts } from '../services/products';
import { categories, featuredProducts, formatPrice, matchesCategory, normalize, productPhoto } from '../storefront/catalog';
import '../../css/storefront.css';

export default function HomePage() {
    const [products, setProducts] = useState([]);
    const [status, setStatus] = useState('loading');
    const [category, setCategory] = useState('');
    const [query, setQuery] = useState('');
    const [showCatalog, setShowCatalog] = useState(false);
    const [cart, setCart] = useState({});
    const [panel, setPanel] = useState({ kind: 'cart', title: 'Giỏ hàng' });
    const productsSection = useRef(null);
    const dialog = useRef(null);

    useEffect(() => {
        const request = new AbortController();

        listProducts(request.signal)
            .then(items => {
                setProducts(items);
                setStatus('ready');
            })
            .catch(() => {
                if (!request.signal.aborted) setStatus('error');
            });

        return () => request.abort();
    }, []);

    const searchTerm = normalize(query);
    const visibleProducts = showCatalog
        ? products.filter(product => (
            matchesCategory(product, category)
            && normalize([product.name, product.description].join(' ')).includes(searchTerm)
        ))
        : featuredProducts(products);
    const cartProducts = products.filter(product => cart[product.id]);
    const cartCount = cartProducts.reduce((count, product) => count + cart[product.id], 0);
    const cartTotal = cartProducts.reduce((total, product) => total + product.price * cart[product.id], 0);
    const categoryLabel = categories.find(item => item.id === category)?.label;
    const productsTitle = searchTerm ? 'Kết quả tìm kiếm' : categoryLabel || (showCatalog ? 'Tất cả sản phẩm' : 'Sản phẩm nổi bật');
    const activeProduct = panel.product;
    const activePhoto = activeProduct && productPhoto(activeProduct);
    const activeQuantity = activeProduct ? (cart[activeProduct.id] ?? 0) : 0;
    const defaultVariant = activeProduct?.variants?.find(variant => variant.price === activeProduct.price);
    const hasStock = activeProduct?.quantity != null;
    const atStockLimit = hasStock && activeQuantity >= activeProduct.quantity;

    function goHome() {
        setCategory('');
        setQuery('');
        setShowCatalog(false);
    }

    function openCatalog(nextCategory = '', nextQuery = '') {
        setCategory(nextCategory);
        setQuery(nextQuery.trim());
        setShowCatalog(true);
        productsSection.current.scrollIntoView({ block: 'start' });
    }

    function addToCart(product) {
        setCart(current => {
            const quantity = current[product.id] ?? 0;
            if (product.quantity != null && quantity >= product.quantity) return current;
            return { ...current, [product.id]: quantity + 1 };
        });
    }

    function removeFromCart(product) {
        setCart(current => {
            const next = { ...current };
            delete next[product.id];
            return next;
        });
    }

    function openDialog(nextPanel) {
        setPanel(nextPanel);
        dialog.current.showModal();
    }

    function openInfo(title) {
        openDialog({ kind: 'info', title });
    }

    return (
        <div className="dt-store" id="trang-chu">
            <StoreHeader
                cartCount={cartCount}
                onHome={goHome}
                onShop={() => openCatalog()}
                onSearch={value => openCatalog('', value)}
                onCart={() => openDialog({ kind: 'cart', title: 'Giỏ hàng' })}
                onInfo={openInfo}
            />

            <main>
                <HeroBanner onShop={openCatalog} />

                <div className="dt-shell dt-main">
                    <section id="danh-muc" className="dt-section" aria-labelledby="dt-category-title">
                        <div className="dt-section__heading dt-section__heading--center">
                            <h2 id="dt-category-title">Danh mục sản phẩm</h2>
                            <button className="dt-text-button" type="button" onClick={() => openCatalog()}>Xem tất cả <span aria-hidden="true">→</span></button>
                        </div>
                        <div className="dt-grid">
                            {categories.map(item => (
                                <button
                                    type="button"
                                    className="dt-category"
                                    key={item.id}
                                    aria-pressed={category === item.id}
                                    onClick={() => openCatalog(item.id)}
                                >
                                    <span className="dt-category__photo"><img src={item.image} alt="" loading="lazy" /></span>
                                    <strong>{item.label}</strong>
                                </button>
                            ))}
                        </div>
                    </section>

                    <section className="dt-section" id="san-pham" ref={productsSection} aria-labelledby="dt-products-title">
                        <div className="dt-section__heading">
                            <h2 id="dt-products-title">{productsTitle}</h2>
                            {(!showCatalog || category || searchTerm) && (
                                <button className="dt-text-button" type="button" onClick={() => openCatalog()}>Xem tất cả <span aria-hidden="true">→</span></button>
                            )}
                        </div>
                        {searchTerm && <p className="dt-feedback">Tìm theo từ khóa “{query}”</p>}
                        {status === 'loading' && <p className="dt-feedback" role="status">Đang tải sản phẩm…</p>}
                        {status === 'error' && <p className="dt-feedback" role="alert">Không thể tải sản phẩm. Vui lòng thử tải lại trang.</p>}
                        {status === 'ready' && visibleProducts.length === 0 && <p className="dt-feedback" role="status">Không tìm thấy sản phẩm phù hợp.</p>}
                        <div className="dt-grid">
                            {visibleProducts.map(product => (
                                <ProductCard key={product.id} product={product} onSelect={() => openDialog({ kind: 'product', title: product.name, product })} />
                            ))}
                        </div>
                    </section>

                </div>
            </main>
            <StoreFooter onHome={goHome} onShop={() => openCatalog()} onInfo={openInfo} />

            <span className="visually-hidden" role="status">{cartCount} sản phẩm trong giỏ hàng</span>
            <dialog className="dt-dialog" ref={dialog} aria-labelledby="dt-dialog-title">
                <div className="dt-dialog__heading">
                    <h2 id="dt-dialog-title">{panel.title}</h2>
                    <form method="dialog">
                        <button className="dt-dialog__close" type="submit" aria-label="Đóng">×</button>
                    </form>
                </div>
                {panel.kind === 'info' && <p>{panel.title === 'Giới thiệu' ? 'DTNEST giới thiệu các dòng yến chưng sẵn và hộp quà yến.' : 'Nội dung đang được cập nhật.'}</p>}
                {activeProduct && (
                    <div className="dt-dialog__product">
                        {activePhoto && <img src={activePhoto} alt={activeProduct.name} />}
                        {activeProduct.description && <p>{activeProduct.description}</p>}
                        {defaultVariant && <p>{defaultVariant.name}</p>}
                        <strong>{formatPrice(activeProduct.price)}</strong>
                        <button className="dt-button" type="button" disabled={atStockLimit} onClick={() => addToCart(activeProduct)}>
                            {hasStock && activeProduct.quantity <= 0 ? 'Hết hàng' : atStockLimit ? 'Đã đạt số lượng tồn kho' : 'Thêm vào giỏ'}
                        </button>
                        {activeQuantity > 0 && <p role="status">Đã thêm {activeQuantity} sản phẩm vào giỏ.</p>}
                    </div>
                )}
                {panel.kind === 'cart' && (cartProducts.length === 0 ? <p>Giỏ hàng đang trống.</p> : (
                    <>
                        <ul className="dt-cart-list">
                            {cartProducts.map(product => (
                                <li key={product.id}>
                                    <div><strong>{product.name}</strong><small>{cart[product.id]} × {formatPrice(product.price)}</small></div>
                                    <button className="dt-text-button" type="button" aria-label={`Xóa ${product.name} khỏi giỏ`} onClick={() => removeFromCart(product)}>Xóa</button>
                                </li>
                            ))}
                        </ul>
                        <div className="dt-cart-total"><span>Tạm tính</span><strong>{formatPrice(cartTotal)}</strong></div>
                    </>
                ))}
            </dialog>
        </div>
    );
}
