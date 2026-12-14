import React from 'react';
import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';

function resolveImageUrl(path) {
    if (!path) return '';
    if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) {
        return path;
    }
    return `/storage/${path}`;
}

function AliadoLogoCard({ item }) {
    const logoUrl = resolveImageUrl(item.imagen || item.logo || item.url_imagen || '');
    const nombre = item.nombre || item.titulo || 'Compañía aliada';
    const enlace = item.url || item.enlace || '';

    const content = (
        <div className="group flex h-24 w-full items-center justify-center rounded-2xl border border-gray-100 bg-white px-6 py-4 shadow-xs transition-all duration-300 hover:-translate-y-0.5 hover:border-gray-200 hover:shadow-md">
            <img
                src={logoUrl}
                alt={nombre}
                loading="lazy"
                decoding="async"
                className="max-h-14 w-auto max-w-full object-contain grayscale opacity-75 transition-all duration-300 group-hover:grayscale-0 group-hover:opacity-100"
            />
        </div>
    );

    if (enlace) {
        return (
            <a
                href={enlace}
                target="_blank"
                rel="noopener noreferrer"
                title={nombre}
                className="block w-full"
            >
                {content}
            </a>
        );
    }

    return content;
}

export default function AliadosSection({ seccionData }) {
    if (!seccionData || seccionData?.visible === false) {
        return null;
    }

    const contenido = seccionData?.contenido || {};
    const etiqueta = contenido?.etiqueta || 'RESPALDO Y CONFIANZA';
    const titulo = contenido?.titulo || 'Compañías Aliadas';
    const subtitulo = contenido?.subtitulo || '';

    const rawLista =
        contenido?.aliados ||
        contenido?.companias ||
        contenido?.empresas ||
        contenido?.logos ||
        contenido?.items ||
        [];

    const aliados = Array.isArray(rawLista)
        ? rawLista.filter((item) => Boolean(item?.imagen || item?.logo || item?.url_imagen))
        : [];

    if (aliados.length === 0) {
        return null;
    }

    const usarCarrusel = aliados.length > 4;

    return (
        <section className="py-16 bg-gray-50/60">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div className="mx-auto max-w-2xl text-center mb-12">
                    {etiqueta && (
                        <span
                            className="inline-block text-xs font-bold uppercase tracking-widest mb-2"
                            style={{ color: 'var(--color-primario)', fontFamily: 'var(--tipografia-texto)' }}
                        >
                            {etiqueta}
                        </span>
                    )}
                    <h2
                        className="text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight"
                        style={{ fontFamily: 'var(--tipografia-titulos)' }}
                    >
                        {titulo}
                    </h2>
                    {subtitulo && (
                        <p
                            className="mt-3 text-base text-gray-600"
                            style={{ fontFamily: 'var(--tipografia-texto)' }}
                        >
                            {subtitulo}
                        </p>
                    )}
                </div>

                {usarCarrusel ? (
                    <Swiper
                        modules={[Autoplay, Pagination]}
                        spaceBetween={24}
                        slidesPerView={2}
                        loop={true}
                        autoplay={{
                            delay: 2800,
                            disableOnInteraction: false,
                            pauseOnMouseEnter: true,
                        }}
                        pagination={{ clickable: true }}
                        breakpoints={{
                            640: { slidesPerView: 3 },
                            1024: { slidesPerView: 4 },
                            1280: { slidesPerView: 5 },
                        }}
                        className="pb-12"
                    >
                        {aliados.map((item, idx) => (
                            <SwiperSlide key={item.id || idx}>
                                <AliadoLogoCard item={item} />
                            </SwiperSlide>
                        ))}
                    </Swiper>
                ) : (
                    <div className="flex flex-wrap items-center justify-center gap-6">
                        {aliados.map((item, idx) => (
                            <div
                                key={item.id || idx}
                                className="w-full max-w-[240px] sm:w-[calc(50%-12px)] lg:w-[calc(25%-18px)]"
                            >
                                <AliadoLogoCard item={item} />
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </section>
    );
}
