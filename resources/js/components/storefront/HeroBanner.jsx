import { useState } from 'react';
import Icon from '../Icon';
import { promotions } from '../../storefront/catalog';

export default function HeroBanner({ onShop }) {
    const [active, setActive] = useState(0);
    const promotion = promotions[active];

    function changeSlide(step) {
        setActive(index => (index + step + promotions.length) % promotions.length);
    }

    return (
        <section id="khuyen-mai" className={`dt-hero${promotion.artwork ? ' dt-hero--artwork' : ''}`} aria-label="Banner DT GROUP">
            {promotion.artwork ? (
                <>
                    <h1 className="visually-hidden">{promotion.title}</h1>
                    <img className="dt-hero__artwork" src={promotion.image} alt={promotion.imageAlt} fetchPriority="high" width="2164" height="727" />
                </>
            ) : (
                <div className="dt-hero__feature">
                    <div>
                        <h1>{promotion.title}</h1>
                        <p>{promotion.description}</p>
                    </div>
                    <img src={promotion.image} alt={promotion.imageAlt} />
                </div>
            )}
            <button className="dt-hero__cta dt-button" type="button" onClick={() => onShop(promotion.category)}>
                Khám phá ngay <Icon name="arrowRight" />
            </button>
            <button className="dt-hero__arrow dt-hero__arrow--previous" type="button" aria-label="Banner trước" onClick={() => changeSlide(-1)}><Icon name="chevronLeft" /></button>
            <button className="dt-hero__arrow dt-hero__arrow--next" type="button" aria-label="Banner tiếp theo" onClick={() => changeSlide(1)}><Icon name="chevronRight" /></button>
        </section>
    );
}
