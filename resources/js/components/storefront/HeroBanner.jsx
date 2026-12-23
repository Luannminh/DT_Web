import { useEffect, useState } from 'react';
import Icon from '../Icon';
import { promotions } from '../../storefront/catalog';

const slides = [
    { ...promotions[0], id: 'rong-nho-premium', category: '' },
    {
        id: 'khanh-hoa-pure', title: 'Yến sào Khánh Hòa nguyên chất',
        artwork: true, image: '/image/background/banner_02.png',
        imageAlt: 'Tổ yến chưng tươi DTNEST – Tinh túy từ thiên nhiên', category: 'yen-tinh-che',
    },
    {
        id: 'corporate-gifts', title: 'Bộ quà tặng sức khỏe doanh nghiệp',
        artwork: true, image: '/image/background/banner_03.png',
        imageAlt: 'Chè tổ yến ngũ vị Premium DTNEST – Trao gửi lời chúc an khang', category: 'qua-bieu',
    },
];

export default function HeroBanner({ onShop }) {
    const [active, setActive] = useState(0);
    const [paused, setPaused] = useState(false);
    const slide = slides[active];

    useEffect(() => {
        if (paused) return undefined;
        const timer = window.setInterval(() => setActive(index => (index + 1) % slides.length), 5000);
        return () => window.clearInterval(timer);
    }, [paused]);

    function changeSlide(step) {
        setActive(index => (index + step + slides.length) % slides.length);
    }

    return (
        <section id="khuyen-mai" className={`dt-hero${slide.artwork ? ' dt-hero--artwork' : ''}`} aria-label="Banner DT GROUP"
            onMouseEnter={() => setPaused(true)} onMouseLeave={() => setPaused(false)} onFocus={() => setPaused(true)} onBlur={event => {
                if (!event.currentTarget.contains(event.relatedTarget)) setPaused(false);
            }}>
            <div className="dt-hero__slides" aria-live="off">
                <div className="dt-hero__slide" key={slide.id}>
                    {slide.artwork ? <>
                        <h1 className="visually-hidden">{slide.title}</h1>
                        <img className="dt-hero__artwork" src={slide.image} alt={slide.imageAlt} fetchPriority="high" width="2164" height="727" />
                    </> : <div className="dt-hero__feature">
                        <div><h1>{slide.title}</h1><p>{slide.description}</p></div>
                        <img src={slide.image} alt={slide.imageAlt} />
                    </div>}
                </div>
            </div>
            <button className="dt-hero__cta dt-button" type="button" onClick={() => onShop(slide.category)}>
                Khám phá ngay <Icon name="arrowRight" />
            </button>
            <button className="dt-hero__arrow dt-hero__arrow--previous" type="button" aria-label="Banner trước" onClick={() => changeSlide(-1)}><Icon name="chevronLeft" /></button>
            <button className="dt-hero__arrow dt-hero__arrow--next" type="button" aria-label="Banner tiếp theo" onClick={() => changeSlide(1)}><Icon name="chevronRight" /></button>
            <div className="dt-hero__dots" role="group" aria-label="Chọn banner">
                {slides.map((item, index) => <button key={item.id} type="button" className={index === active ? 'is-active' : ''} aria-label={`Đến banner ${index + 1}`} aria-current={index === active ? 'true' : undefined} onClick={() => setActive(index)} />)}
            </div>
        </section>
    );
}
