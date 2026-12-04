import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay, Pagination, EffectFade } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';
import 'swiper/css/effect-fade';

export default function HeroSwiper({ slides, renderResponsiveImage }) {
    return (
        <Swiper
            modules={[Autoplay, Pagination, EffectFade]}
            effect="fade"
            fadeEffect={{ crossFade: true }}
            loop={slides.length >= 3}
            autoplay={{ delay: 4500, disableOnInteraction: false }}
            pagination={{ clickable: true }}
            className="hero-swiper w-full h-auto"
        >
            {slides.map((slide, idx) => (
                <SwiperSlide key={idx} className="relative w-full h-auto overflow-hidden bg-slate-950">
                    {renderResponsiveImage(slide, idx)}
                </SwiperSlide>
            ))}
        </Swiper>
    );
}
