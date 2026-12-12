import { useEffect, useState } from 'react';
import { getProductReviews } from '../../services/products';

export default function ProductReviews({ productId }) {
    const [request, setRequest] = useState({ page: 1 });
    const [result, setResult] = useState(null);
    const [status, setStatus] = useState('loading');

    useEffect(() => {
        const controller = new AbortController();

        getProductReviews(productId, request.page, controller.signal)
            .then(data => {
                if (!controller.signal.aborted) {
                    setResult(data);
                    setStatus('ready');
                }
            })
            .catch(() => {
                if (!controller.signal.aborted) setStatus('error');
            });

        return () => controller.abort();
    }, [productId, request]);

    function loadPage(page) {
        setStatus('loading');
        setRequest({ page });
    }

    return (
        <>
            {status === 'loading' && <p role="status">Đang tải đánh giá…</p>}
            {status === 'error' && (
                <div>
                    <p role="alert">Không thể tải đánh giá.</p>
                    <button className="dt-text-button" type="button" onClick={() => loadPage(request.page)}>
                        Thử lại
                    </button>
                </div>
            )}
            {status === 'ready' && (
                result.data.length === 0 ? <p role="status">Chưa có đánh giá.</p> : (
                    <ul className="list-unstyled d-grid gap-3 mb-0">
                        {result.data.map(review => {
                            const date = review.created_at.slice(0, 10);

                            return (
                                <li key={review.id} className="border-bottom pb-3">
                                    <div className="d-flex flex-wrap align-items-baseline gap-3">
                                        <strong>{review.rating}/5 sao</strong>
                                        <time dateTime={date}>{date.split('-').reverse().join('/')}</time>
                                    </div>
                                    {review.content && <p>{review.content}</p>}
                                </li>
                            );
                        })}
                    </ul>
                )
            )}
            {result?.last_page > 1 && (
                <nav className="d-flex flex-wrap align-items-center gap-3 mt-3" aria-label="Phân trang đánh giá">
                    <button className="dt-text-button" type="button"
                        disabled={status === 'loading' || result.current_page <= 1}
                        onClick={() => loadPage(result.current_page - 1)}>
                        Trang trước
                    </button>
                    <span aria-live="polite">Trang {result.current_page} / {result.last_page}</span>
                    <button className="dt-text-button" type="button"
                        disabled={status === 'loading' || result.current_page >= result.last_page}
                        onClick={() => loadPage(result.current_page + 1)}>
                        Trang sau
                    </button>
                </nav>
            )}
        </>
    );
}
