import React from 'react';
import { Swiper, SwiperSlide } from 'swiper/react';
import { Autoplay, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';

function resolveImageUrl(path) {
    const raw = Array.isArray(path) ? path[0] : path;
    if (!raw || typeof raw !== 'string') return '';
    if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('/')) {
        return raw;
    }
    return `/storage/${raw}`;
}

function getLogoPath(item) {
    return item?.Logo || item?.logo || item?.Imagen || item?.imagen || item?.url_imagen || '';
}

function AliadoLogoCard({ item }) {
    const logoUrl = resolveImageUrl(getLogoPath(item));
    const nombre = item?.Nombre || item?.nombre || item?.Titulo || item?.titulo || 'Compañía aliada';
    const enlace = item?.Enlace || item?.enlace || item?.Url || item?.url || '';

    const content = (
        <div className="group flex h-32 sm:h-36 w-full items-center justify-center px-3 py-2">
            <img
                src={logoUrl}
                alt={nombre}
                loading="lazy"
                decoding="async"
                className="max-h-24 sm:max-h-28 w-auto max-w-full object-contain transition-transform duration-300 group-hover:scale-105"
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

export default function AliadosSection({ seccionData, estilos }) {
    const visibleSwitch = estilos?.secciones_visibilidad?.nosotros_aliados;
    if (visibleSwitch === false) {
        return null;
    }

    if (!seccionData || seccionData?.visible === false) {
        return null;
    }

    const rawValor = seccionData?.valor;
    const data = Array.isArray(rawValor) ? rawValor[0] : (rawValor || seccionData?.contenido || {});

    const etiqueta = data?.sub || data?.Sub || data?.etiqueta || 'RESPALDO Y CONFIANZA';
    const titulo = data?.Titulo || data?.titulo || 'Compañías Aliadas';
    const subtitulo = data?.Descripcion || data?.descripcion || data?.subtitulo || '';

    const rawLista =
        data?.Logos ||
        data?.logos ||
        data?.aliados ||
        data?.companias ||
        data?.empresas ||
        data?.items ||
        [];

    const aliados = Array.isArray(rawLista)
        ? rawLista.filter((item) => Boolean(resolveImageUrl(getLogoPath(item))))
        : [];

    if (aliados.length === 0) {
        return null;
    }

    const usarCarrusel = aliados.length > 4;

    return (
        <section className="py-16 bg-gray-50/60 border-t border-gray-100">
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
                                className="w-full max-w-[280px] sm:w-[calc(50%-12px)] lg:w-[calc(25%-18px)]"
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
