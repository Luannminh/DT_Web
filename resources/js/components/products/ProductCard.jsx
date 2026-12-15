import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from '../Icon';
import { requestMessage } from '../../services/shop';
import { formatPrice, productUrl } from '../../storefront/catalog';

export function ProductCardPlaceholder() {
    return (
        <div className="dt-product dt-product--placeholder" aria-hidden="true">
            <div className="dt-product__media dt-media-placeholder" />
            <span />
            <span />
        </div>
    );
}

export default function ProductCard({ product, showActions = false, onAction }) {
    const hasPriceRange = product.price != null && Number(product.max_price) > Number(product.price);
    const image = product.image_preview_url ?? product.image_url;
    const [orderError, setOrderError] = useState('');
    const [busy, setBusy] = useState(false);
    const detailDialog = useRef(null);
    async function act(buyNow) {
        setBusy(true);
        setOrderError('');
        try {
            await onAction(buyNow);
        } catch (error) {
            setOrderError(requestMessage(error));
        } finally {
            setBusy(false);
        }
    }

    return (
        <article className="dt-product">
            <h3>
                <Link to={productUrl(product.slug)}>
                    <span className="dt-product__media" aria-hidden="true">
                        {image ? (
                            <img src={image} alt="" loading={product.image_preview_url ? 'eager' : 'lazy'} decoding="async" />
                        ) : <span>Chưa có ảnh</span>}
                    </span>
                    <span>{product.name}</span>
                </Link>
            </h3>
            <strong>{hasPriceRange && 'Từ '}{formatPrice(product.price)}</strong>
            {showActions && (
                <div className="dt-product__actions">
                    <button
                        className="dt-button dt-product__cart"
                        type="button"
                        aria-label="Thêm vào giỏ hàng"
                        disabled={busy || !Number(product.quantity)}
                        onClick={() => act(false)}
                    >
                        <Icon name="cartPlus" />
                    </button>
                    <button className="dt-button dt-product__buy" type="button" onClick={() => detailDialog.current?.showModal()}>Xem chi tiết</button>
                    {orderError && <p role="alert">{orderError}</p>}
                </div>
            )}
            {showActions && (
                <dialog className="dt-dialog dt-product-detail-dialog" ref={detailDialog} aria-labelledby={`product-title-${product.id}`}>
                    <form method="dialog"><button className="dt-dialog__close" type="submit" aria-label="Đóng">×</button></form>
                    <div className="dt-product-detail-dialog__body">
                        {image && <img src={image} alt={product.name} />}
                        <div>
                            <h2 id={`product-title-${product.id}`}>{product.name}</h2>
                            <strong>{hasPriceRange && 'Từ '}{formatPrice(product.price)}</strong>
                            {product.description && <p>{product.description}</p>}
                            <button className="dt-button dt-product__cart" type="button" disabled={busy || !Number(product.quantity)} onClick={async () => { await act(false); if (!orderError) detailDialog.current?.close(); }}><Icon name="cartPlus" /> Thêm vào giỏ hàng</button>
                        </div>
                    </div>
                </dialog>
            )}
        </article>
    );
}
