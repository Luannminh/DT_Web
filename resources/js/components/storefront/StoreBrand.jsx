export default function StoreBrand({ onHome }) {
    return (
        <a className="dt-brand" href="/" onClick={onHome} aria-label="DTNEST, trang chủ">
            <img className="dt-brand__icon" src="/image/icon/logo_1.png" alt="" />
            <span className="dt-brand__wordmark">DTNEST<small>Tinh hoa yến Việt</small></span>
        </a>
    );
}
