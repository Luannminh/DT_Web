import { Link } from 'react-router-dom';
import ProductCard from '../components/products/ProductCard';
import HeroBanner from '../components/storefront/HeroBanner';
import { catalogUrl, featuredProducts } from '../storefront/catalog';

export default function HomePage({ products, categories, soldByVariant, onShop }) {
    const featured = featuredProducts(products, soldByVariant);

    return (
        <main>
            <HeroBanner onShop={onShop} />
            <div className="dt-shell dt-main">
                <section id="danh-muc" className="dt-section" aria-labelledby="dt-category-title">
                    <div className="dt-section__heading dt-section__heading--center">
                        <h2 id="dt-category-title">Danh mục sản phẩm</h2>
                        <Link className="dt-text-button" to={catalogUrl()}>Xem tất cả <span aria-hidden="true">→</span></Link>
                    </div>
                    <div className="dt-grid">
                        {categories.map(category => (
                            <Link className="dt-category" key={category.slug} to={catalogUrl(category.slug)}>
                                <span className="dt-category__photo"><img src={category.image} alt="" loading="lazy" /></span>
                                <strong>{category.name}</strong>
                            </Link>
                        ))}
                    </div>
                </section>

                <section className="dt-section" id="san-pham" aria-labelledby="dt-products-title">
                    <div className="dt-section__heading">
                        <h2 id="dt-products-title">Sản phẩm nổi bật</h2>
                        <Link className="dt-text-button" to={catalogUrl()}>Xem tất cả <span aria-hidden="true">→</span></Link>
                    </div>
                    {featured.length === 0 && <p className="dt-feedback">Chưa có sản phẩm nổi bật.</p>}
                    <div className="dt-grid">
                        {featured.map(product => <ProductCard key={product.id} product={product} />)}
                    </div>
                </section>
            </div>
        </main>
    );
}
