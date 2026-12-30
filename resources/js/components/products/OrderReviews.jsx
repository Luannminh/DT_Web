import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { shop } from '../../services/shop';
import { orderError } from '../../storefront/orders';
import Icon from '../Icon';
import Stars from './Stars';

const levels = ['Chọn số sao', 'Rất không hài lòng', 'Không hài lòng', 'Bình thường', 'Hài lòng', 'Rất hài lòng'];
const date = new Intl.DateTimeFormat('vi-VN', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Ho_Chi_Minh' });

function ReviewDialog({ product, code, close, saved }) {
    const dialog = useRef(null);
    const [rating, setRating] = useState(product.rating ?? 0);
    const [hover, setHover] = useState(0);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const edit = product.can_edit;
    useEffect(() => {
        const element = dialog.current;
        element.showModal();
        return () => element.close();
    }, []);

    async function submit(event) {
        event.preventDefault();
        const content = event.currentTarget.elements.content.value.trim();
        setBusy(true);
        setError('');
        try {
            const result = await shop('don-hang/' + encodeURIComponent(code) + '/danh-gia/' + product.id, {
                method: edit ? 'patch' : 'post', data: { rating, content },
            });
            saved(result, edit ? 'Đã cập nhật đánh giá.' : 'Cảm ơn bạn đã đánh giá sản phẩm!');
        } catch (reason) {
            setError(orderError(reason));
            setBusy(false);
        }
    }

    return <dialog className="dt-review-dialog" aria-labelledby="review-title" ref={dialog}
        onCancel={event => { event.preventDefault(); if (!busy) close(); }}>
        <form onSubmit={submit}>
            <h2 id="review-title">{edit ? 'Sửa đánh giá' : 'Đánh giá sản phẩm'}</h2>
            <strong>{product.name}</strong> · {product.variants}
            <fieldset disabled={busy} className="dt-star-picker" onMouseLeave={() => setHover(0)}>
                <legend className="visually-hidden">Chọn số sao</legend>
                {[1, 2, 3, 4, 5].map(n => <label key={n} onMouseEnter={() => setHover(n)}>
                    <input type="radio" className="visually-hidden" name="rating" value={n} required checked={rating === n}
                        aria-label={n + ' sao'} onChange={() => { setRating(n); setHover(0); }} />
                    <Icon name={n <= (hover || rating) ? 'starFill' : 'star'} />
                </label>)}
                <div aria-live="polite">{levels[hover || rating]}</div>
            </fieldset>
            <label className="dt-shop-field">Nhận xét (không bắt buộc)
                <textarea name="content" rows={4} maxLength={2000} disabled={busy} defaultValue={product.content ?? ''}
                    placeholder="Chia sẻ trải nghiệm của bạn về sản phẩm…" />
            </label>
            <p className="dt-address-note">{edit ? 'Đây là lần chỉnh sửa duy nhất.' : 'Đánh giá sẽ hiển thị ngay. Bạn có thể sửa một lần trong vòng 7 ngày.'}</p>
            {error && <p className="dt-shop-error" role="alert">{error}</p>}
            <div className="dt-review-actions">
                <button className="dt-outline-button" type="button" disabled={busy} onClick={close}>Hủy</button>
                <button className="dt-button" type="submit" disabled={busy || !rating}>{busy ? 'Đang lưu…' : edit ? 'Lưu thay đổi' : 'Gửi đánh giá'}</button>
            </div>
        </form>
    </dialog>;
}

export default function OrderReviews({ reviews, code, update }) {
    const [product, setProduct] = useState(null);
    const [message, setMessage] = useState('');
    if (!reviews) return null;
    return <section className="dt-order-reviews">
        <h2>Đánh giá sản phẩm</h2>
        {reviews.login_required && <p><Link to={'/dang-nhap?next=' + encodeURIComponent('/don-hang/' + code)}>Đăng nhập hoặc tạo tài khoản</Link> bằng số điện thoại đặt hàng để đánh giá.</p>}
        {reviews.wrong_account && <p>Hãy đăng nhập bằng số điện thoại đã dùng khi đặt đơn này để đánh giá.</p>}
        {message && <p role="status">{message}</p>}
        {reviews.products?.map(item => <article key={item.id}>
            <div>
                <strong>{item.name}</strong> · {item.variants}
                {item.rating && <div className="dt-rating-line"><Stars value={item.rating} /> Đã đánh giá</div>}
                {item.content && <p>{item.content}</p>}
                {item.can_create || item.can_edit
                    ? <small>{item.can_create ? 'Đánh giá' : 'Có thể sửa một lần'} trước {date.format(new Date(item.deadline))}</small>
                    : !item.reviewed ? <small>Đã hết hạn đánh giá</small> : !item.rating && <small>Đã đánh giá</small>}
            </div>
            {(item.can_create || item.can_edit) && <button type="button" className="dt-outline-button"
                onClick={() => { setMessage(''); setProduct(item); }}>{item.can_edit ? 'Sửa đánh giá' : 'Đánh giá'}</button>}
        </article>)}
        {product && <ReviewDialog product={product} code={code} close={() => setProduct(null)}
            saved={(result, notice) => { update(result); setProduct(null); setMessage(notice); }} />}
    </section>;
}
