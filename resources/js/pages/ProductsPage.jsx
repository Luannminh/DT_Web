import { useState } from 'react';
import { Link } from 'react-router-dom';
import ProductCard from '../components/products/ProductCard';
import { catalogUrl, normalize } from '../storefront/catalog';

const priceRanges = [
    { label: 'Dưới 100.000 ₫', min: 0, max: 100_000 },
    { label: '100.000 ₫ đến dưới 300.000 ₫', min: 100_000, max: 300_000 },
    { label: '300.000 ₫ đến dưới 1.000.000 ₫', min: 300_000, max: 1_000_000 },
    { label: 'Từ 1.000.000 ₫', min: 1_000_000, max: Infinity },
];

function toggleFilter(setSelection, value) {
    setSelection(current => current.includes(value)
        ? current.filter(item => item !== value)
        : [...current, value]);
}

export default function ProductsPage({ products, categories, category, query, status }) {
    const [selectedPrices, setSelectedPrices] = useState([]);
    const [selectedBrands, setSelectedBrands] = useState([]);
    const activeCategory = categories.find(item => item.slug === category);
    const brands = [...new Set(products.map(product => product.brand).filter(Boolean))].sort();
    const searchTerm = normalize(query);
    const visibleProducts = products.filter(product => (
        (!activeCategory || product.category?.slug === activeCategory.slug)
        && normalize([product.name, product.description].join(' ')).includes(searchTerm)
        && (!selectedBrands.length || selectedBrands.includes(product.brand))
        && (!selectedPrices.length || (product.price != null
            && selectedPrices.some(range => product.price >= range.min && product.price < range.max)))
    ));
    const resultText = {
        loading: 'Đang tải sản phẩm…',
        error: 'Không thể tải danh sách sản phẩm.',
        ready: visibleProducts.length ? `${visibleProducts.length} sản phẩm` : 'Không tìm thấy sản phẩm phù hợp.',
    }[status];

    return (
        <>
            <main className="dt-catalog">
                <header className="dt-catalog__head">
                    <img src="/image/background/head_banner_page.png" alt="" width="1916" height="792" fetchPriority="high" />
                    <h1>{activeCategory?.name ?? 'Tất cả sản phẩm'}</h1>
                </header>

                <div className="dt-shell dt-main dt-catalog__body">
                    <aside className="dt-filters" aria-label="Bộ lọc sản phẩm">
                        <nav aria-labelledby="dt-filter-categories">
                            <h2 id="dt-filter-categories">Danh mục</h2>
                            <ul>
                                <li><Link to={catalogUrl('', query)} aria-current={!activeCategory ? 'page' : undefined}>Tất cả sản phẩm</Link></li>
                                {categories.map(item => (
                                    <li key={item.slug}>
                                        <Link to={catalogUrl(item.slug, query)} aria-current={activeCategory === item ? 'page' : undefined}>{item.name}</Link>
                                    </li>
                                ))}
                            </ul>
                        </nav>

                        <fieldset>
                            <legend>Khoảng giá</legend>
                            {priceRanges.map(range => (
                                <label key={range.min}>
                                    <input type="checkbox" checked={selectedPrices.includes(range)} onChange={() => toggleFilter(setSelectedPrices, range)} />
                                    {range.label}
                                </label>
                            ))}
                        </fieldset>

                        <fieldset>
                            <legend>Thương hiệu</legend>
                            {brands.map(brand => (
                                <label key={brand}>
                                    <input type="checkbox" checked={selectedBrands.includes(brand)} onChange={() => toggleFilter(setSelectedBrands, brand)} />
                                    {brand}
                                </label>
                            ))}
                        </fieldset>

                        {(selectedPrices.length > 0 || selectedBrands.length > 0) && (
                            <button type="button" className="dt-text-button" onClick={() => {
                                setSelectedPrices([]);
                                setSelectedBrands([]);
                            }}>
                                Xóa bộ lọc
                            </button>
                        )}
                    </aside>

                    <section aria-label="Danh sách sản phẩm">
                        {searchTerm && <p className="dt-feedback">Tìm theo từ khóa “{query}”</p>}
                        <p className="dt-feedback dt-catalog__results" role={status === 'error' ? 'alert' : 'status'}>
                            {resultText}
                        </p>
                        <div className="dt-grid dt-catalog__grid">
                            {visibleProducts.map(product => (
                                <ProductCard key={product.id} product={product} showActions />
                            ))}
                        </div>
                    </section>
                </div>
            </main>
            <footer className="dt-catalog__foot">
                <img src="/image/background/footer_banner_page.png" alt="" width="1792" height="96" />
            </footer>
        </>
    );
}
