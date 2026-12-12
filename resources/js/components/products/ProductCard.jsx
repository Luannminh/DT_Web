import { useState } from 'react';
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
                    <button className="dt-button dt-product__buy" type="button" disabled={busy || !Number(product.quantity)} onClick={() => act(true)}>Mua ngay</button>
                    {orderError && <p role="alert">{orderError}</p>}
                </div>
            )}
        </article>
    );
}
