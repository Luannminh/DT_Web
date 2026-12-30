import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import Icon from '../components/Icon';
import { requestMessage } from '../services/shop';
import { formatPrice } from '../storefront/catalog';
import { orderStates } from './AdminOperations';
import '../../css/admin-dashboard.css';

const number = value => Number(value).toLocaleString('vi-VN');
const date = value => value.split('-').reverse().join('/');
const metrics = [
    { key: 'revenue', label: 'Doanh thu', icon: 'wallet', format: formatPrice },
    { key: 'orders', label: 'Tổng đơn hàng', icon: 'bagCheck', format: number },
    { key: 'units', label: 'Sản phẩm đã bán', icon: 'boxSeam', format: number },
    { key: 'average', label: 'Giá trị đơn trung bình', icon: 'receipt', format: formatPrice },
];

function totals(days) {
    const sum = key => days.reduce((total, day) => total + day[key], 0);
    const revenue = sum('revenue');
    const delivered = sum('delivered');
    return { revenue, orders: sum('orders'), units: sum('units'), average: delivered ? revenue / delivered : 0 };
}

function Metrics({ current, previous }) {
    const now = totals(current);
    const before = totals(previous);
    return <div className="dash-metrics">
        {metrics.map(({ key, label, icon, format }) => {
            const difference = now[key] - before[key];
            const change = before[key] ? Math.round(Math.abs(difference) * 1000 / before[key]) / 10 : 0;
            return <article key={key} className={`dash-panel dash-metric dash-${key}`}>
                <h2><span><Icon name={icon} /></span>{label}</h2>
                <strong>{format(now[key])}</strong>
                <div>{change > 0
                    ? <><b className={difference > 0 ? 'positive' : 'negative'}>
                        <Icon name={difference > 0 ? 'arrowUpRight' : 'arrowDownRight'} />
                        {difference > 0 ? '+' : '−'}{number(change)}%
                    </b> so với kỳ trước</>
                    : <>Kỳ trước <b>{format(before[key])}</b></>}
                </div>
            </article>;
        })}
    </div>;
}

function axisStep(max) {
    const rough = Math.max(1, max / 4);
    const scale = 10 ** Math.floor(Math.log10(rough));
    return [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].map(n => n * scale).find(n => Number.isInteger(n) && n >= rough);
}

function Trend({ current, previous }) {
    const [metric, setMetric] = useState('revenue');
    const [index, setIndex] = useState(null);
    const money = metric === 'revenue';
    const format = money ? formatPrice : number;
    const step = axisStep(Math.max(...current.concat(previous).map(row => row[metric])));
    const unit = step * 4 >= 1e9 ? 1e9 : step * 4 >= 1e6 ? 1e6 : step * 4 >= 1000 ? 1000 : 1;
    const suffix = { 1: '', 1000: ' N', 1000000: ' Tr', 1000000000: ' Tỷ' }[unit];
    const x = i => i * 100 / (current.length - 1);
    const y = value => 100 - value * 25 / step;
    const path = rows => rows.map((row, i) => {
        if (!i) return `M0,${y(row[metric])}`;
        const mid = x(i - 0.5);
        return `C${mid},${y(rows[i - 1][metric])} ${mid},${y(row[metric])} ${x(i)},${y(row[metric])}`;
    }).join(' ');
    const line = path(current);
    const active = current[index];
    const labels = Array.from({ length: 7 }, (_, i) => Math.round(i * (current.length - 1) / 6));
    return <section className="dash-panel dash-trend">
        <div className="dash-section-head">
            <h2>Xu hướng kinh doanh</h2>
            <div className="dash-switch">
                {['revenue', 'orders'].map(key => <button key={key} type="button" aria-pressed={key === metric}
                    onClick={() => setMetric(key)}>{key === 'revenue' ? 'Doanh thu' : 'Đơn hàng'}</button>)}
            </div>
        </div>
        <div className="dash-legend"><span>Kỳ này</span><span>Kỳ trước</span></div>
        <div className="dash-plot">
            {[0, 1, 2, 3, 4].map(i => <div key={i} className="dash-gridline" style={{ bottom: i * 25 + '%' }}>
                <span>{i ? number(step * i / unit) + suffix : '0'}</span>
            </div>)}
            {labels.map(i => <span key={i} className="dash-tick" style={{ left: x(i) + '%' }}>{date(current[i].date).slice(0, 5)}</span>)}
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                <defs><linearGradient id="dash-fill" x1="0" x2="0" y1="0" y2="1">
                    <stop stopColor="#ae263a" stopOpacity=".22" /><stop offset="1" stopColor="#ae263a" stopOpacity=".02" />
                </linearGradient></defs>
                <path d={line + ' L100,100 H0 Z'} fill="url(#dash-fill)" />
                <path d={path(previous)} stroke="#d39b49" strokeWidth="2" strokeDasharray="5 5" fill="none" vectorEffect="non-scaling-stroke" />
                <path d={line} stroke="#a51f31" strokeWidth="2.5" fill="none" vectorEffect="non-scaling-stroke" />
            </svg>
            {active && <div className="dash-cursor" style={{ left: x(index) + '%' }}><i style={{ top: y(active[metric]) + '%' }} /></div>}
            {active && <div className="dash-tooltip" style={{ left: `clamp(0px, calc(${x(index)}% - 98px), 100% - 196px)` }}>
                <div>{date(active.date)} <b>{format(active[metric])}</b></div>
                <div>{date(previous[index].date)} <b>{format(previous[index][metric])}</b></div>
            </div>}
            <input type="range" min="0" max={current.length - 1} value={active ? index : 0}
                aria-label={money ? 'Doanh thu từng ngày' : 'Số đơn từng ngày'}
                aria-valuetext={[current, previous].map(rows => {
                    const row = rows[active ? index : 0];
                    return date(row.date) + ' ' + format(row[metric]);
                }).join(', ')}
                onFocus={() => setIndex(i => i ?? 0)} onBlur={() => setIndex(null)}
                onChange={event => setIndex(Number(event.target.value))}
                onPointerMove={event => {
                    const rect = event.currentTarget.getBoundingClientRect();
                    const fraction = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width));
                    setIndex(Math.round(fraction * (current.length - 1)));
                }} onPointerLeave={event => { if (event.pointerType === 'mouse') setIndex(null); }} />
        </div>
    </section>;
}

const colors = {
    DELIVERED: '#208571', SHIPPING: '#4781c6', PROCESSING: '#8765b6',
    CONFIRMED: '#61b6bf', PENDING: '#e5a23a', CANCELLED: '#c94757',
};

function OrderSummary({ statuses }) {
    const total = Object.values(statuses).reduce((sum, count) => sum + count, 0);
    let offset = 0;
    const slices = Object.keys(colors).map(key => {
        const count = statuses[key] ?? 0;
        const share = total ? 100 * count / total : 0;
        const slice = { key, count, share, offset };
        offset += share;
        return slice;
    });
    return <section className="dash-panel dash-summary">
        <h2>Trạng thái đơn hàng</h2>
        <div className="dash-ring">
            <svg viewBox="0 0 120 120" aria-hidden="true">
                <circle cx="60" cy="60" r="50" stroke="#f4eee7" />
                {slices.filter(s => s.count).map(({ key, share, offset }) => <circle key={key} cx="60" cy="60" r="50"
                    pathLength="100" stroke={colors[key]} strokeDashoffset={-offset}
                    strokeDasharray={`${share === 100 ? 100 : share * .99} 100`} />)}
            </svg>
            <div><strong>{number(total)}</strong>Đơn hàng</div>
        </div>
        <ul>{slices.map(({ key, count }) => <li key={key}><i style={{ background: colors[key] }} />
            {orderStates[key]} <b>{number(count)}</b></li>)}</ul>
    </section>;
}

function RecentOrders({ rows }) {
    return <section className="dash-panel dash-recent">
        <div className="dash-section-head"><h2>Đơn hàng gần đây</h2>
            <Link to="/admin/don-hang">Xem tất cả <Icon name="arrowRight" /></Link>
        </div>
        {rows.length ? <table>
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
            <tbody>{rows.map(row => <tr key={row.id}>
                <td><Link to={`/admin/don-hang?id=${row.id}`} title={row.ma_don_hang} aria-label={row.ma_don_hang}>
                    {row.ma_don_hang.length > 14 ? `${row.ma_don_hang.slice(0, 5)}…${row.ma_don_hang.slice(-6)}` : row.ma_don_hang}
                </Link></td>
                <td>{row.ten_khach_hang}</td><td>{formatPrice(row.tong_tien)}</td>
                <td><span style={{ '--status': colors[row.trang_thai] }}>{orderStates[row.trang_thai]}</span></td>
            </tr>)}</tbody>
        </table> : <p>Chưa có đơn hàng trong kỳ này.</p>}
    </section>;
}

function TopProducts({ products }) {
    return <section className="dash-panel dash-products">
        <div className="dash-section-head"><h2>Sản phẩm bán chạy</h2><span>Đã bán</span></div>
        {products.length ? <ol>{products.map(product => <li key={product.id}>
            <img src={product.image_url || '/image/icon/logo-placeholder.png'} alt="" loading="lazy" />
            <span title={product.ten}>{product.ten}</span><b>{number(product.units)}</b>
        </li>)}</ol> : <p>Chưa có sản phẩm được giao trong kỳ này.</p>}
    </section>;
}

function exportReport({ current, previous }) {
    const rows = [
        ['Kỳ', 'Ngày đặt hàng', 'Tổng đơn', 'Đã giao', 'Doanh thu đơn đã giao (VND)', 'Sản phẩm đã bán'],
        ...[current, previous].flatMap((days, i) => days.map(day =>
            [i ? 'Kỳ trước' : 'Kỳ này', date(day.date), day.orders, day.delivered, day.revenue, day.units])),
    ];
    const csv = rows.map(row => row.join(',')).join('\r\n');
    const url = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `thong-ke-${current[0].date}-${current.at(-1).date}.csv`;
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export default function AdminDashboard({ request, expire }) {
    const [days, setDays] = useState(30);
    const [revision, setRevision] = useState(0);
    const [data, setData] = useState(null);
    const [error, setError] = useState('');
    useEffect(() => {
        const controller = new AbortController();
        setError('');
        request('dashboard', { params: { days }, signal: controller.signal }).then(result => {
            if (!controller.signal.aborted) setData(result);
        }).catch(error => {
            if (controller.signal.aborted) return;
            if ([401, 403].includes(error.response?.status)) expire();
            else setError(requestMessage(error));
        });
        return () => controller.abort();
    }, [days, revision]);

    const report = data?.current.length === days ? data : null;
    return <section className="adm-dashboard">
        <div className="dash-title">
            <div><h1>Tổng quan kinh doanh</h1>
                {report && <span>{date(report.current[0].date)} – {date(report.current.at(-1).date)}</span>}
            </div>
            <div className="dash-actions">
                <label><Icon name="calendar" /><select value={days} aria-label="Khoảng thời gian" onChange={event => setDays(Number(event.target.value))}>
                    {[7, 14, 30, 90].map(n => <option key={n} value={n}>{n} ngày qua</option>)}
                </select><Icon name="chevronDown" /></label>
                <button className="adm-primary" type="button" disabled={!report} onClick={() => exportReport(report)}>
                    <Icon name="download" /> Xuất CSV
                </button>
            </div>
        </div>
        {error ? <div role="alert" className="adm-error">{error} <button type="button" className="adm-neutral" onClick={() => setRevision(n => n + 1)}>Thử lại</button></div>
            : !report ? <p role="status">Đang tải thống kê…</p> : <>
                <Metrics current={report.current} previous={report.previous} />
                <div className="dash-grid">
                    <Trend current={report.current} previous={report.previous} />
                    <OrderSummary statuses={report.statuses} />
                    <RecentOrders rows={report.recent} />
                    <TopProducts products={report.products} />
                </div>
                <p className="dash-note">Thống kê theo ngày đặt hàng (giờ Việt Nam). Doanh thu, giá trị đơn trung bình và số lượng bán chỉ tính đơn đã giao. Doanh thu bao gồm phí vận chuyển và đã trừ giảm giá.</p>
            </>}
    </section>;
}
