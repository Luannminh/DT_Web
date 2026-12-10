import { useState } from 'react';
import StoreBrand from './StoreBrand';

export default function StoreHeader({ cartCount, onHome, onShop, onSearch, onCart, onInfo }) {
    const [search, setSearch] = useState('');
    const [searchOpen, setSearchOpen] = useState(false);

    function goHome() {
        setSearch('');
        setSearchOpen(false);
        onHome();
    }

    return (
        <header className="dt-header">
            <div className="dt-shell dt-header__inner">
                <StoreBrand onHome={goHome} />
                <nav className="dt-nav" aria-label="Điều hướng chính">
                    <a href="#trang-chu" className="dt-nav__home" onClick={goHome}>Trang chủ</a>
                    <button type="button" onClick={onShop}>Sản phẩm</button>
                    <button type="button" onClick={() => onInfo('Giới thiệu')}>Giới thiệu</button>
                    <a href="#khuyen-mai">Khuyến mãi</a>
                    <button type="button" onClick={() => onInfo('Tin tức')}>Tin tức</button>
                    <a href="#lien-he">Liên hệ</a>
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
                }}>
                    <label htmlFor="dt-search" className="visually-hidden">Tìm sản phẩm</label>
                    <input id="dt-search" type="search" placeholder="Tìm sản phẩm…" value={search} onChange={event => setSearch(event.target.value)} />
                    <button className="dt-button" type="submit">Tìm sản phẩm</button>
                </form>
            </div>
        </header>
    );
}
