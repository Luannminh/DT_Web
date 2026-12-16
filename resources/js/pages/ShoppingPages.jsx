import { useEffect, useRef, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import Icon from '../components/Icon';
import { requestMessage, shop } from '../services/shop';
import { formatPrice, productUrl } from '../storefront/catalog';

export function ShopHeading({ title, children }) {
    return <header className="dt-shop-heading"><h1>{title}</h1>{children && <p>{children}</p>}</header>;
}

export function ErrorMessage({ message }) {
    return message && <p className="dt-shop-error" role="alert">{message}</p>;
}

export function Field({ label, ...props }) {
    return <label className="dt-shop-field"><span>{label}</span><input {...props} /></label>;
}

export function CartPage({ cart, cartError, changeCart }) {
    const [selection, setSelection] = useState({});
    const [pending, setPending] = useState(false);
    const [error, setError] = useState('');
    const items = cart?.items ?? [];
    const selected = items.filter(item => item.quantity <= item.stock && (selection[item.key] ?? true));
    const selectedKeys = new Set(selected.map(item => item.key));
    const total = selected.reduce((sum, item) => sum + item.subtotal, 0);
    const query = new URLSearchParams(selected.map(item => ['muc', item.key]));

    async function update(item, quantity) {
        setPending(true);
        setError('');
        try {
            await changeCart(quantity ? 'patch' : 'delete', item.variant_id, quantity, item.unit);
        } catch (error) {
            setError(requestMessage(error));
        } finally {
            setPending(false);
        }
    }

    return <main>
        <ShopHeading title="Giỏ hàng">Kiểm tra sản phẩm trước khi thanh toán</ShopHeading>
        <div className="dt-shell dt-shop-body">
            <ErrorMessage message={error || cartError} />
            {!cart && !cartError && <p role="status">Đang tải giỏ hàng…</p>}
            {cart && items.length === 0 && <p role="status">Giỏ hàng đang trống.</p>}
            {items.length > 0 && <>
                <div className="dt-shop-card dt-shop-table">
                    <table>
                        <thead><tr><th scope="col">Sản phẩm</th><th scope="col">Đơn giá</th><th scope="col">Số lượng</th><th scope="col">Thành tiền</th><th scope="col"><span className="visually-hidden">Thao tác</span></th></tr></thead>
                        <tbody>{items.map(item => <tr key={item.key}>
                            <td><div className="dt-cart-product">
                                <input type="checkbox" aria-label={`Chọn ${item.name} ${item.variant}`} checked={selectedKeys.has(item.key)} disabled={item.quantity > item.stock || pending}
                                    onChange={event => setSelection(current => ({ ...current, [item.key]: event.target.checked }))} />
                                {item.image_url && <img src={item.image_url} alt="" />}
                                <div>
                                    {item.slug ? <Link to={productUrl(item.slug)}><strong>{item.name}</strong></Link> : <strong>Sản phẩm không còn bán</strong>}
                                    <small>{item.variant} · {item.label}</small>
                                    {item.quantity > item.stock && <small className="dt-shop-error">Tồn kho hiện còn {item.stock}</small>}
                                </div>
                            </div></td>
                            <td>{formatPrice(item.price)}</td>
                            <td><div className="dt-stepper">
                                <button type="button" disabled={pending || item.quantity <= 1 || item.stock === 0} aria-label={`Giảm số lượng ${item.variant}`} onClick={() => update(item, Math.min(item.stock, item.quantity - 1))}><Icon name="dash" /></button>
                                <output>{item.quantity}</output>
                                <button type="button" disabled={pending || item.quantity >= item.stock} aria-label={`Tăng số lượng ${item.variant}`} onClick={() => update(item, item.quantity + 1)}><Icon name="plus" /></button>
                            </div></td>
                            <td><strong className="dt-money">{formatPrice(item.subtotal)}</strong></td>
                            <td><button className="dt-outline-button" type="button" disabled={pending} onClick={() => update(item, 0)}>Bỏ</button></td>
                        </tr>)}</tbody>
                    </table>
                </div>
                <div className="dt-shop-card dt-cart-total">
                    <p>Tổng cộng <strong className="dt-money">{formatPrice(total)}</strong></p>
                    {selected.length > 0
                        ? <Link className="dt-button" to={`/dat-hang?${query}`}>Tiến hành thanh toán <Icon name="arrowRight" /></Link>
                        : <button className="dt-button" disabled type="button">Tiến hành thanh toán</button>}
                </div>
            </>}
            <Link className="dt-outline-button gap-2" to="/san-pham"><Icon name="arrowLeft" /> Tiếp tục mua sắm</Link>
        </div>
    </main>;
}

export function CheckoutPage({ customer, refreshCart }) {
    const navigate = useNavigate();
    const { search } = useLocation();
    const [quote, setQuote] = useState(null);
    const [addresses, setAddresses] = useState([]);
    const [address, setAddress] = useState('');
    const [addressConfirmed, setAddressConfirmed] = useState(false);
    const [contact, setContact] = useState({ name: customer?.ho_ten ?? '', phone: customer?.so_dien_thoai ?? '', email: customer?.email ?? '' });
    const [shipping, setShipping] = useState('standard');
    const [payment, setPayment] = useState('COD');
    const [code, setCode] = useState(null);
    const [otp, setOtp] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);
    const requestId = useRef(null);
    const keys = new URLSearchParams(search).getAll('muc');

    function loadQuote(signal) {
        return shop('dat-hang/bao-gia', { method: 'post', data: { items: keys }, signal }).then(data => {
            setQuote(data);
            setShipping(current => current in data.shipping ? current : 'standard');
        });
    }

    useEffect(() => {
        const controller = new AbortController();
        if (keys.length === 0) {
            setLoading(false);
            return;
        }
        loadQuote(controller.signal).catch(error => {
            if (!controller.signal.aborted) setError(requestMessage(error));
        }).finally(() => {
            if (!controller.signal.aborted) setLoading(false);
        });
        return () => controller.abort();
    }, [search]);

    useEffect(() => {
        if (!customer) return;
        const controller = new AbortController();
        shop('tai-khoan', { signal: controller.signal }).then(({ addresses }) => {
            if (controller.signal.aborted) return;
            setAddresses(addresses);
            setContact(current => ({
                name: current.name || customer.ho_ten || '',
                phone: current.phone || customer.so_dien_thoai || '',
                email: current.email || customer.email || '',
            }));
        }).catch(error => {
            if (!controller.signal.aborted) setError(requestMessage(error));
        });
        return () => controller.abort();
    }, [customer?.id]);

    async function submit(event) {
        event.preventDefault();
        setBusy(true);
        setError('');
        const data = { items: keys, address, ...contact };
        try {
            if (!customer && !code) {
                setCode(await shop('dat-hang/otp', { method: 'post', data }));
                return;
            }
            requestId.current ??= crypto.randomUUID();
            const { order } = await shop('dat-hang', { method: 'post', data: {
                ...data, otp, shipping, payment, request_id: requestId.current,
                expected_total: quote.subtotal + quote.shipping[shipping],
            } });
            await refreshCart().catch(() => {});
            navigate(`/dat-hang/thanh-cong/${order.ma_don_hang}`, { replace: true });
        } catch (error) {
            setError(requestMessage(error));
            if (error.response?.data?.errors?.expected_total) await loadQuote().catch(() => {});
        } finally {
            setBusy(false);
        }
    }

    function changeContact(field, value) {
        setContact(current => ({ ...current, [field]: value }));
        if (field === 'phone') { setCode(null); setOtp(''); }
    }

    return <main>
        <ShopHeading title="Đặt hàng" />
        <div className="dt-shell dt-shop-body">
            <ErrorMessage message={error} />
            {loading && <p role="status">Đang tải đơn hàng…</p>}
            {!loading && !quote && <Link className="dt-outline-button" to="/gio-hang">Quay lại giỏ hàng</Link>}
            {quote && <div className="dt-checkout-grid">
                <div className="dt-shop-card dt-shop-form">
                    {!customer && !addressConfirmed && <p>
                        Đã có tài khoản? <Link className="dt-text-button" to={`/dang-nhap?${new URLSearchParams({ next: `/dat-hang${search}` })}`}>Đăng nhập</Link>
                    </p>}
                    <h2>Địa chỉ giao hàng</h2>
                    <form onSubmit={event => { event.preventDefault(); if (address.trim()) setAddressConfirmed(true); }}>
                        {addresses.length > 0 && <label className="dt-shop-field">Địa chỉ đã lưu<select defaultValue="" onChange={event => {
                            const selected = addresses.find(item => String(item.id) === event.target.value);
                            if (selected) {
                                setAddress(selected.dia_chi);
                                setContact(current => ({ ...current, name: selected.ten_nguoi_nhan, phone: selected.so_dien_thoai }));
                                setAddressConfirmed(true);
                                setCode(null);
                            } else {
                                setAddress('');
                                setAddressConfirmed(false);
                            }
                        }}><option value="">Nhập địa chỉ mới</option>{addresses.map(item => <option key={item.id} value={item.id}>{item.dia_chi}</option>)}</select></label>}
                        <Field label="Địa chỉ *" required maxLength={1000} autoComplete="street-address" value={address}
                            onChange={event => { setAddress(event.target.value); setAddressConfirmed(false); }} />
                        {!addressConfirmed && <button className="dt-button" type="submit">Tiếp tục</button>}
                    </form>
                    {addressConfirmed && <form onSubmit={submit}>
                        <h2>Thông tin người nhận</h2>
                        <Field label="Họ tên *" required autoComplete="name" value={contact.name} onChange={event => changeContact('name', event.target.value)} />
                        <Field label="Số điện thoại *" type="tel" required pattern="0[0-9]{9}" autoComplete="tel" value={contact.phone} onChange={event => changeContact('phone', event.target.value)} />
                        <Field label="Email" type="email" autoComplete="email" value={contact.email} onChange={event => changeContact('email', event.target.value)} />
                        <fieldset><legend>Giao hàng</legend>
                            {Object.entries(quote.shipping).map(([key, fee]) => <label className="dt-shop-option" key={key}>
                                <input type="radio" name="shipping" checked={shipping === key} onChange={() => setShipping(key)} /> {key === 'standard' ? 'Tiêu chuẩn' : 'Siêu nhanh'} · {fee ? formatPrice(fee) : 'Miễn phí'}
                            </label>)}
                        </fieldset>
                        <fieldset><legend>Thanh toán</legend>
                            <label className="dt-shop-option"><input type="radio" name="payment" checked={payment === 'COD'} onChange={() => setPayment('COD')} /> Thanh toán khi nhận hàng (COD)</label>
                            <label className="dt-shop-option"><input type="radio" name="payment" checked={payment === 'QR'} onChange={() => setPayment('QR')} /> Mã QR</label>
                            {payment === 'QR' && <p role="status">Thanh toán qua QR chưa triển khai.</p>}
                        </fieldset>
                        {code && !customer && <div>
                            {code.demo_code && <p className="dt-otp" role="status">Mã OTP thử nghiệm: <strong>{code.demo_code}</strong></p>}
                            <Field label="Mã OTP *" required inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{6}" value={otp} onChange={event => setOtp(event.target.value)} />
                            <button className="dt-text-button" type="button" onClick={() => { setCode(null); setOtp(''); }}>Yêu cầu mã mới</button>
                        </div>}
                        <button className="dt-button" type="submit" disabled={busy || payment === 'QR'}>{busy ? 'Đang xử lý…' : code && !customer ? 'Xác minh và đặt đơn' : 'Xác nhận đặt đơn'}</button>
                    </form>}
                </div>
                <aside className="dt-shop-card dt-shop-form">
                    <h2>Đơn hàng của bạn</h2>
                    {quote.items.map(item => <p className="dt-order-line" key={item.key}><span>{item.name} · {item.variant} × {item.quantity}</span><strong>{formatPrice(item.subtotal)}</strong></p>)}
                    <p className="dt-order-line"><span>Phí vận chuyển</span><strong>{formatPrice(quote.shipping[shipping])}</strong></p>
                    <p className="dt-order-line"><strong>Tổng cộng</strong><strong className="dt-money">{formatPrice(quote.subtotal + quote.shipping[shipping])}</strong></p>
                </aside>
            </div>}
        </div>
    </main>;
}
