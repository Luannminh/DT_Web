import Icon from '../Icon';
import '../../../css/reviews.css';

export default function Stars({ value }) {
    return <span className="dt-stars" role="img" aria-label={value ? value + ' trên 5 sao' : 'Chưa có đánh giá'}>
        {[0, 1, 2, 3, 4].map(index => <span key={index}>
            <Icon name="star" />
            <span className="dt-star-fill" style={{ width: Math.max(0, Math.min(1, value - index)) * 100 + '%' }}><Icon name="starFill" /></span>
        </span>)}
    </span>;
}
