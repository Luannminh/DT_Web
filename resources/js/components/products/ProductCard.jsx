import { Link } from 'react-router-dom';
import { formatPrice, productUrl } from '../../storefront/catalog';

export default function ProductCard({ product, showActions = false }) {
    const hasPriceRange = product.price != null && Number(product.max_price) > Number(product.price);

    return (
        <article className="dt-product">
            <h3>
                <Link to={productUrl(product.slug)}>
                    <span className="dt-product__media" aria-hidden="true">
                        {product.image_url ? <img src={product.image_url} alt="" loading="lazy" /> : <span>Chưa có ảnh</span>}
                    </span>
                    <span>{product.name}</span>
                </Link>
            </h3>
            <strong>{hasPriceRange && 'Từ '}{formatPrice(product.price)}</strong>
            {showActions && (
                <div className="dt-product__actions">
                    <button className="dt-button dt-product__cart" type="button" disabled>Thêm vào giỏ hàng</button>
                    <button className="dt-button dt-product__buy" type="button" disabled>Mua ngay</button>
                </div>
            )}
        </article>
    );
}
