import { useEffect, useState } from 'react';
import Stars from '../components/products/Stars';
import { requestMessage } from '../services/shop';
import { formatDate } from '../storefront/orders';
import { VisibilityButton } from './AdminProducts';

export default function AdminReviews({ request, expire }) {
    const [params, setParams] = useState({ page: 1 });
    const [result, setResult] = useState(null);
    const [busy, setBusy] = useState(false);
    const [editing, setEditing] = useState(null);
    const [notice, setNotice] = useState('');
    const [error, setError] = useState('');

    function fail(reason) {
        if ([401, 403].includes(reason.response?.status)) expire();
        else setError(requestMessage(reason));
    }

    useEffect(() => {
        const controller = new AbortController();
        setResult(null);
        setError('');
        request('danh-gia', { params, signal: controller.signal }).then(data => {
            if (controller.signal.aborted) return;
            if (params.page > data.last_page) setParams({ ...params, page: data.last_page });
            else setResult(data);
        }).catch(reason => { if (!controller.signal.aborted) fail(reason); });
        return () => controller.abort();
    }, [params]);

    async function save(id, data) {
        setBusy(true);
        setError('');
        setNotice('');
        try {
            await request('danh-gia/' + id, { method: 'patch', data });
            setEditing(null);
            setNotice(data.reply ? 'Đã lưu phản hồi.' : data.visible ? 'Đã hiện đánh giá.' : 'Đã ẩn đánh giá.');
            setParams({ ...params });
        } catch (reason) {
            fail(reason);
        } finally {
            setBusy(false);
        }
    }

    function filter(changes) {
        setNotice('');
        setEditing(null);
        setParams({ ...params, page: 1, ...changes });
    }

    return <section className="adm-reviews">
        <div className="adm-heading">
            <h1>Quản lý đánh giá</h1>
            {result && <strong>{result.average != null && <><Stars value={result.average} /> {result.average.toFixed(1)}/5 · </>}{result.total} đánh giá</strong>}
        </div>
        <div className="adm-filters">
            <form role="search" onSubmit={event => { event.preventDefault(); filter({ q: event.currentTarget.elements.q.value.trim() }); }}>
                <input name="q" type="search" maxLength={255} placeholder="Sản phẩm, khách, mã đơn, nhận xét…" aria-label="Tìm đánh giá" />
                <button className="adm-neutral" disabled={busy}>Tìm</button>
            </form>
            <select aria-label="Lọc sản phẩm" value={params.product ?? ''} disabled={busy || !result} onChange={e => filter({ product: e.target.value })}>
                <option value="">Tất cả sản phẩm</option>
                {result?.products.map(item => <option key={item.id} value={item.id}>{item.ten}</option>)}
            </select>
            <select aria-label="Lọc số sao" value={params.rating ?? ''} disabled={busy} onChange={e => filter({ rating: e.target.value })}>
                <option value="">Tất cả số sao</option>
                {[5, 4, 3, 2, 1].map(n => <option key={n} value={n}>{n} sao</option>)}
            </select>
            <select aria-label="Lọc hiển thị" value={params.visible ?? ''} disabled={busy} onChange={e => filter({ visible: e.target.value })}>
                <option value="">Tất cả trạng thái</option>
                <option value="1">Đang hiện</option>
                <option value="0">Đã ẩn</option>
            </select>
        </div>
        {notice && <p role="status">{notice}</p>}
        {error && !editing && <p role="alert" className="adm-error">{error}</p>}
        {!result && !error && <p role="status">Đang tải đánh giá…</p>}
        {result?.total === 0 && <p>Không có đánh giá phù hợp.</p>}
        {result?.data.map(row => <article className="adm-card" key={row.id}>
            <div className="adm-heading">
                <div><strong>{row.product}</strong>{row.variants && ' · ' + row.variants}
                    <div><Stars value={row.rating} /> {row.author} · {formatDate(row.created_at)} {row.code && ' · #' + row.code}</div>
                </div>
                <div className="adm-actions">
                    <span className={row.visible ? 'adm-badge is-on' : 'adm-badge'}>{row.visible ? 'Đang hiện' : 'Đã ẩn'}</span>
                    <VisibilityButton active={row.visible} name={'đánh giá số ' + row.id} disabled={busy || editing !== null}
                        onClick={() => save(row.id, { visible: !row.visible })} />
                    <button className="adm-neutral" disabled={busy || editing !== null} onClick={() => {
                        setEditing(row.id); setError(''); setNotice('');
                    }}>{row.reply ? 'Sửa phản hồi' : 'Phản hồi'}</button>
                </div>
            </div>
            <p>{row.content || <em>Khách chỉ chấm sao.</em>}</p>
            {editing === row.id ? <form onSubmit={event => {
                event.preventDefault();
                const reply = event.currentTarget.elements.reply.value.trim();
                if (!reply) return setError('Vui lòng nhập phản hồi.');
                save(row.id, { reply });
            }}>
                <label>Phản hồi từ DT Nest<textarea name="reply" autoFocus required disabled={busy} maxLength={2000} rows={3} defaultValue={row.reply ?? ''} /></label>
                {error && <p role="alert" className="adm-error">{error}</p>}
                <div className="adm-actions">
                    <button className="adm-primary" disabled={busy}>Lưu phản hồi</button>
                    <button className="adm-neutral" type="button" disabled={busy} onClick={() => { setEditing(null); setError(''); }}>Hủy</button>
                </div>
            </form> : row.reply && <div className="dt-review-reply"><strong>Phản hồi từ DT Nest</strong><p>{row.reply}</p></div>}
        </article>)}
        {result?.last_page > 1 && <div className="adm-pagination">
            <button className="adm-neutral" disabled={busy || params.page === 1} onClick={() => filter({ page: params.page - 1 })}>Trước</button>
            <span>Trang {params.page} / {result.last_page}</span>
            <button className="adm-neutral" disabled={busy || params.page === result.last_page} onClick={() => filter({ page: params.page + 1 })}>Sau</button>
        </div>}
    </section>;
}
