import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { catalogUrl, formatPrice, productImageUrl } from '../storefront/catalog';

function ProductInformation({ product }) {
    const tabs = [
        { id: 'description', label: 'Mô tả sản phẩm', content: product.description },
        { id: 'ingredients', label: 'Thành phần' },
        { id: 'usage', label: 'Hướng dẫn sử dụng' },
        { id: 'reviews', label: 'Đánh giá' },
    ];
    const [activeTab, setActiveTab] = useState(0);
    const tabButtons = useRef([]);

    function handleTabKey(event, index) {
        const destinations = {
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        };
        if (!Object.hasOwn(destinations, event.key)) return;
        event.preventDefault();
        const next = destinations[event.key];
        setActiveTab(next);
        tabButtons.current[next].focus();
    }

    return (
        <section className="dt-detail__information" aria-label="Thông tin sản phẩm">
            <div className="dt-detail__tabs" role="tablist" aria-label="Nội dung chi tiết">
                {tabs.map(({ id, label }, index) => (
                    <button
                        key={id}
                        id={`dt-detail-tab-${id}`}
                        ref={element => { tabButtons.current[index] = element; }}
                        type="button"
                        role="tab"
                        aria-controls={`dt-detail-panel-${id}`}
                        aria-selected={index === activeTab}
                        tabIndex={index === activeTab ? 0 : -1}
                        onClick={() => setActiveTab(index)}
                        onKeyDown={event => handleTabKey(event, index)}
                    >
                        {label}
                    </button>
                ))}
            </div>
            <div className="dt-detail__panels">
                {tabs.map(({ id, content }, index) => (
                    <div
                        key={id}
                        id={`dt-detail-panel-${id}`}
                        role="tabpanel"
                        aria-labelledby={`dt-detail-tab-${id}`}
                        tabIndex={0}
                        hidden={index !== activeTab}
                    >
                        <p>{content || 'Đang cập nhật'}</p>
                    </div>
                ))}
            </div>
        </section>
    );
}

function ProductOverview({ product }) {
    const images = product.images ?? [];
    const variants = product.variants ?? [];
    const [activeImage, setActiveImage] = useState(() => images.find(image => image.is_primary) ?? images[0]);
    const [variant, setVariant] = useState(() => variants.find(item => item.price === product.price) ?? variants[0]);
    const [quantity, setQuantity] = useState(1);

    return (
        <div className="dt-detail__overview">
            <div className="dt-detail__gallery">
                <div className="dt-detail__main-image">
                    {activeImage ? (
                        <img src={productImageUrl(activeImage)} alt={activeImage.alt || product.name} fetchPriority="high" />
                    ) : <p>Đang cập nhật ảnh sản phẩm</p>}
                </div>
                {images.length > 1 && (
                    <div className="dt-detail__thumbnails" role="group" aria-label="Ảnh sản phẩm">
                        {images.map((image, index) => (
                            <button
                                key={image.url}
                                type="button"
                                aria-label={`Xem ảnh ${index + 1}`}
                                aria-pressed={image === activeImage}
                                onClick={() => setActiveImage(image)}
                            >
                                <img src={productImageUrl(image)} alt="" loading="lazy" />
                            </button>
                        ))}
                    </div>
                )}
            </div>

            <div className="dt-detail__summary">
                <h1>{product.name}</h1>
                <p className="dt-detail__price" aria-live="polite">{formatPrice(variant?.price ?? product.price)}</p>
                {product.description && <p className="dt-detail__description">{product.description}</p>}

                {variants.length > 0 && (
                    <fieldset className="dt-detail__variants">
                        <legend>Quy cách</legend>
                        <div>
                            {variants.map(item => (
                                <label key={item.id}>
                                    <input
                                        className="visually-hidden"
                                        type="radio"
                                        name="product-variant"
                                        checked={item === variant}
                                        onChange={() => setVariant(item)}
                                    />
                                    <span>{item.name}</span>
                                </label>
                            ))}
                        </div>
                    </fieldset>
                )}

                <div className="dt-detail__quantity">
                    <span id="dt-detail-quantity">Số lượng</span>
                    <div role="group" aria-labelledby="dt-detail-quantity">
                        <button type="button" aria-label="Giảm số lượng" disabled={quantity === 1} onClick={() => setQuantity(count => Math.max(1, count - 1))}>−</button>
                        <output>{quantity}</output>
                        <button type="button" aria-label="Tăng số lượng" onClick={() => setQuantity(count => count + 1)}>+</button>
                    </div>
                </div>

                <div className="dt-detail__actions">
                    <button className="dt-button dt-detail__cart" type="button" disabled>
                        <span className="dt-icon dt-icon--cart" aria-hidden="true" />
                        Thêm vào giỏ hàng
                    </button>
                    <button className="dt-button dt-detail__buy" type="button" disabled>Mua ngay</button>
                </div>
            </div>
        </div>
    );
}

export default function ProductDetailPage({ product }) {
    return (
        <main className="dt-detail">
            <nav className="dt-detail__breadcrumb" aria-label="Đường dẫn điều hướng">
                <ol className="dt-shell">
                    <li><Link to="/">Trang chủ</Link></li>
                    <li><Link to={catalogUrl()}>Sản phẩm</Link></li>
                    <li aria-current="page">{product?.name ?? 'Không tìm thấy sản phẩm'}</li>
                </ol>
            </nav>
            <div className="dt-shell dt-main">
                {product ? (
                    <>
                        <ProductOverview product={product} />
                        <ProductInformation product={product} />
                    </>
                ) : (
                    <div className="dt-detail__missing">
                        <h1>Không tìm thấy sản phẩm</h1>
                        <Link to={catalogUrl()} className="dt-text-button">Xem tất cả sản phẩm</Link>
                    </div>
                )}
            </div>
            <div className="dt-catalog__foot">
                <img src="/image/background/footer_banner_page.png" alt="" width="1792" height="96" />
            </div>
        </main>
    );
}
