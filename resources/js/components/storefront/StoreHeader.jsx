import { useState } from 'react';
import { Link } from 'react-router-dom';
import StoreBrand from './StoreBrand';
import { catalogUrl } from '../../storefront/catalog';

export default function StoreHeader({ cartCount, categories, category, isCatalog, onHome, onSearch, onCart, onInfo }) {
    const [search, setSearch] = useState('');
    const [searchOpen, setSearchOpen] = useState(false);

    function goHome(event) {
        setSearch('');
        setSearchOpen(false);
        onHome(event);
    }

    return (
        <header className="dt-header">
            <div className="dt-shell dt-header__inner">
                <StoreBrand onHome={goHome} />
                <nav className="dt-nav" aria-label="Điều hướng chính">
                    <a href="/" className="dt-nav__home" aria-current={isCatalog ? undefined : 'page'} onClick={goHome}>Trang chủ</a>
                    <div className="dropdown dt-nav__categories">
                        <button
                            className="dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-controls="dt-nav-categories"
                        >
                            Danh mục
                        </button>
                        <ul id="dt-nav-categories" className="dropdown-menu">
                            <li><Link className="dropdown-item" to={catalogUrl()} aria-current={isCatalog && !category ? 'page' : undefined}>Tất cả sản phẩm</Link></li>
                            {categories.map(item => (
                                <li key={item.slug}>
                                    <Link className="dropdown-item" to={catalogUrl(item.slug)} aria-current={isCatalog && category === item.slug ? 'page' : undefined}>{item.name}</Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <button type="button" onClick={() => onInfo('Giới thiệu')}>Giới thiệu</button>
                    <a href={isCatalog ? '/#khuyen-mai' : '#khuyen-mai'}>Khuyến mãi</a>
                    <button type="button" onClick={() => onInfo('Tin tức')}>Tin tức</button>
                    <a href={isCatalog ? '/#lien-he' : '#lien-he'}>Liên hệ</a>
                </nav>
                <div className="dt-header__actions">
                    <button type="button" aria-label="Tìm kiếm" aria-expanded={searchOpen} aria-controls="dt-search-panel" onClick={() => setSearchOpen(!searchOpen)}>
                        <span className="dt-icon dt-icon--search" aria-hidden="true" />
                    </button>
                    <button type="button" aria-label="Tài khoản" onClick={() => onInfo('Tài khoản')}>
                        <span className="dt-icon dt-icon--account" aria-hidden="true" />
                    </button>
                    <button className="dt-header__cart" type="button" onClick={onCart} aria-label={`Giỏ hàng (${cartCount})`}>
                        <span className="dt-icon dt-icon--cart" aria-hidden="true" />
                        {cartCount > 0 && <span className="dt-header__count" aria-hidden="true">{cartCount}</span>}
                    </button>
                </div>
                <form id="dt-search-panel" className="dt-search" role="search" hidden={!searchOpen} onSubmit={event => {
                    event.preventDefault();
                    onSearch(search);
                    setSearchOpen(false);
                }}>
                    <label htmlFor="dt-search" className="visually-hidden">Tìm sản phẩm</label>
                    <input id="dt-search" type="search" placeholder="Tìm sản phẩm…" value={search} onChange={event => setSearch(event.target.value)} />
                    <button className="dt-button" type="submit">Tìm sản phẩm</button>
                </form>
            </div>
        </header>
    );
}
