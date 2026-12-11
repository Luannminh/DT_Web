export default function StoreBrand({ onHome }) {
    return (
        <a className="dt-brand" href="/" onClick={onHome} aria-label="DTNEST, trang chủ">
            <span className="dt-brand__seal" aria-hidden="true">D</span>
            <span className="dt-brand__wordmark">DTNEST<small>Tinh hoa yến Việt</small></span>
        </a>
    );
}
