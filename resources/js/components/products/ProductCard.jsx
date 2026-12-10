import { formatPrice, productPhoto } from '../../storefront/catalog';

export default function ProductCard({ product, onSelect }) {
    const photo = productPhoto(product);
    const hasPriceRange = product.variants?.some(variant => variant.price > product.price);

    return (
        <article className="dt-product">
            <h3>
                <button type="button" onClick={() => onSelect(product)}>
                    <span className="dt-product__media" aria-hidden="true">
                        {photo ? <img src={photo} alt="" loading="lazy" /> : <span>Chưa có ảnh</span>}
                    </span>
                    <span>{product.name}</span>
                </button>
            </h3>
            <strong>{hasPriceRange && 'Từ '}{formatPrice(product.price)}</strong>
        </article>
    );
}
