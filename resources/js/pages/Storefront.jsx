import { useLayoutEffect, useRef, useState } from 'react';
import { useLocation, useMatch, useNavigate } from 'react-router-dom';
import HomePage from './HomePage';
import ProductDetailPage from './ProductDetailPage';
import ProductsPage from './ProductsPage';
import StoreFooter from '../components/storefront/StoreFooter';
import StoreHeader from '../components/storefront/StoreHeader';
import products from '../mocks/products.json';
import { catalogUrl, productCategories } from '../storefront/catalog';
import '../../css/storefront.css';

const categories = productCategories(products);

export default function Storefront({ soldByVariant }) {
    const navigate = useNavigate();
    const { pathname, search } = useLocation();
    const isCatalog = pathname === '/san-pham' || pathname === '/san-pham/';
    const detailRoute = useMatch('/san-pham/:slug');
    const product = detailRoute && products.find(item => item.slug === detailRoute.params.slug);
    const params = new URLSearchParams(search);
    const category = params.get('category') ?? '';
    const query = params.get('q') ?? '';
    const [panel, setPanel] = useState({ kind: 'cart', title: 'Giỏ hàng' });
    const dialog = useRef(null);

    useLayoutEffect(() => {
        window.scrollTo(0, 0);
    }, [pathname]);

    function goHome(event) {
        event?.preventDefault();
        navigate('/');
    }

    function openCatalog(nextCategory = '', nextQuery = '') {
        navigate(catalogUrl(nextCategory, nextQuery));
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
                cartCount={0}
                onHome={goHome}
                categories={categories}
                isCatalog={isCatalog || Boolean(detailRoute)}
                category={product?.category?.slug ?? category}
                onSearch={value => openCatalog('', value)}
                onCart={() => openDialog({ kind: 'cart', title: 'Giỏ hàng' })}
                onInfo={openInfo}
            />

            {detailRoute && <ProductDetailPage key={detailRoute.params.slug} product={product} />}
            {isCatalog && (
                <ProductsPage
                    key={search}
                    products={products}
                    categories={categories}
                    category={category}
                    query={query}
                />
            )}
            {!isCatalog && !detailRoute && (
                <HomePage products={products} categories={categories} soldByVariant={soldByVariant} onShop={openCatalog} />
            )}
            {!isCatalog && <StoreFooter onHome={goHome} onShop={() => openCatalog()} onInfo={openInfo} />}

            <dialog className="dt-dialog" ref={dialog} aria-labelledby="dt-dialog-title">
                <div className="dt-dialog__heading">
                    <h2 id="dt-dialog-title">{panel.title}</h2>
                    <form method="dialog">
                        <button className="dt-dialog__close" type="submit" aria-label="Đóng">×</button>
                    </form>
                </div>
                {panel.kind === 'info' && <p>{panel.title === 'Giới thiệu' ? 'DTNEST giới thiệu các dòng yến chưng sẵn và hộp quà yến.' : 'Nội dung đang được cập nhật.'}</p>}
                {panel.kind === 'cart' && <p>Giỏ hàng đang trống.</p>}
            </dialog>
        </div>
    );
}
