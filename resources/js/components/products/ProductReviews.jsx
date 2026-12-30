import { useEffect, useState } from 'react';
import { getProductReviews } from '../../services/products';
import { formatDate } from '../../storefront/orders';
import Icon from '../Icon';
import Stars from './Stars';

const ratings = [5, 4, 3, 2, 1];
const score = value => value.toLocaleString('vi-VN', { minimumFractionDigits: 1, maximumFractionDigits: 1 });

export function ReviewLink({ product, onClick }) {
    const { average, total } = product.reviews;
    return <button className="dt-review-link" type="button" onClick={onClick} aria-controls="dt-detail-panel-reviews">
        <Stars value={average} />
        {total > 0 && <strong>{score(average)}/5</strong>}
        <span>{total ? total + ' đánh giá' : 'Chưa có đánh giá'}</span>
        <small>Đã bán {Number(product.sold_quantity).toLocaleString('vi-VN')}</small>
    </button>;
}

function Review({ review }) {
    return <article className="dt-review">
        <header>
            <strong>{review.author}</strong>
            {review.verified && <small className="dt-review-verified"><Icon name="check" /> Đã mua hàng</small>}
            <time dateTime={review.created_at.slice(0, 10)}>{formatDate(review.created_at)}{review.edited_at && ' · Đã chỉnh sửa'}</time>
        </header>
        <div className="dt-rating-line"><Stars value={review.rating} />{review.variants && <small>Quy cách · {review.variants}</small>}</div>
        {review.content && <p>{review.content}</p>}
        {review.reply && <div className="dt-review-reply">
            <strong>Phản hồi từ DT Nest</strong> <small>{formatDate(review.replied_at)}</small>
            <p>{review.reply}</p>
        </div>}
    </article>;
}

export default function ProductReviews({ productId, summary }) {
    const { average, total, counts } = summary;
    const [params, setParams] = useState({ page: 1, sort: 'newest' });
    const [result, setResult] = useState(null);
    const [error, setError] = useState(false);
    useEffect(() => {
        const controller = new AbortController();
        setError(false);
        setResult(null);
        getProductReviews(productId, params, controller.signal)
            .then(data => { if (!controller.signal.aborted) setResult(data); })
            .catch(() => { if (!controller.signal.aborted) setError(true); });
        return () => controller.abort();
    }, [productId, params]);

    return <section className="dt-reviews" aria-label="Đánh giá sản phẩm">
        <div className="dt-review-overview">
            <div>
                <div><strong>{total ? score(average) : '—'}</strong> / 5</div>
                <Stars value={average} />
                <div>{total ? total + ' đánh giá' : 'Chưa có đánh giá'}</div>
            </div>
            <div>{ratings.map(n => <div className="dt-rating-bar" key={n}>
                <span>{n} sao</span>
                <span aria-hidden="true"><i style={{ width: (counts[n] || 0) * 100 / (total || 1) + '%' }} /></span>
                <span>{counts[n] || 0}</span>
            </div>)}</div>
        </div>
        <p className="dt-review-help">Bạn có thể đánh giá trong chi tiết đơn hàng sau khi nhận hàng.</p>
        {total > 0 && <div className="dt-review-tools">
            {[undefined, ...ratings].map(n => <button type="button" key={n || 'all'} aria-pressed={params.rating === n}
                onClick={() => setParams({ ...params, page: 1, rating: n })}>{n ? n + ' sao' : 'Tất cả'}</button>)}
            <select aria-label="Sắp xếp đánh giá" value={params.sort} onChange={e => setParams({ ...params, page: 1, sort: e.target.value })}>
                <option value="newest">Mới nhất</option>
                <option value="highest">Sao cao nhất</option>
                <option value="lowest">Sao thấp nhất</option>
            </select>
        </div>}
        {error ? <p role="alert">Không thể tải đánh giá. <button className="dt-text-button" onClick={() => setParams({ ...params })}>Thử lại</button></p>
            : !result ? <p role="status">Đang tải đánh giá…</p> : <>
                {total > 0 && !result.data.length && <p role="status">Chưa có đánh giá phù hợp.</p>}
                {result.data.map(review => <Review key={review.id} review={review} />)}
                {result.last_page > 1 && <nav className="dt-page-controls" aria-label="Phân trang đánh giá">
                    <button className="dt-text-button" disabled={params.page === 1} onClick={() => setParams({ ...params, page: params.page - 1 })}>Trước</button>
                    <span>Trang {params.page} / {result.last_page}</span>
                    <button className="dt-text-button" disabled={params.page >= result.last_page} onClick={() => setParams({ ...params, page: params.page + 1 })}>Sau</button>
                </nav>}
            </>}
    </section>;
}
