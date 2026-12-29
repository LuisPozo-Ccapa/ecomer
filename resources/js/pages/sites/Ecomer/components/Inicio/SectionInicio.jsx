import { lazy, Suspense } from 'react';
import { useInicioData } from './hooks/useInicioData';
import HeroSection from './subcomponents/HeroSection';
import GaleriaSection from './subcomponents/GaleriaSection';
import OfertasSection from './subcomponents/OfertasSection';
import MarcasSection from './subcomponents/MarcasSection';
import CategoriaSection from './subcomponents/CategoriaSection';
import ProductosDestacadosSection from './subcomponents/ProductosDestacadosSection';
import SectoresSection from './subcomponents/SectoresSection';

const SobreNosotrosInicioSection = lazy(() => import('./subcomponents/SobreNosotrosInicioSection'));
const ComoComprarSection = lazy(() => import('./subcomponents/ComoComprarSection'));
const SedesSection = lazy(() => import('./subcomponents/SedesSection'));
const FaqSection = lazy(() => import('./subcomponents/FaqSection'));
const TikTokSection = lazy(() => import('./subcomponents/TikTokSection'));
const AliadosSection = lazy(() => import('../Nosotros/subcomponents/AliadosSection'));
const BanerPieSection = lazy(() => import('./subcomponents/BanerPieSection'));

export default function SectionInicio({
    site,
    dominio,
    siteSlug,
    seccion,
    seccionesData,
    productosDestacados,
    productos: initialProductos = [],
    marcasSitio = [],
    estilos,
    onSeleccionarProducto,
}) {
    const listaProductos =
        productosDestacados && productosDestacados.length > 0
            ? productosDestacados
            : initialProductos;

    const {
        inicio,
        galeria,
        ofertas,
        marcas,
        tiktok,
        banerpie,
        sectores,
        sobreNosotros,
        comoComprar,
        sedes,
        faq,
        categoria,
        productosSec,
        productosDestacados: productos,
        loading,
        error,
    } = useInicioData(
        dominio,
        siteSlug,
        seccion,
        seccionesData,
        listaProductos
    );

    const isProductosVisible = (estilos?.secciones_visibilidad?.productos_destacados ?? true) !== false
        && (seccionesData?.productos ? seccionesData.productos.activa !== false : true);
    const isCategoriaVisible = (estilos?.secciones_visibilidad?.categoria ?? true) !== false
        && (seccionesData?.categoria ? seccionesData.categoria.activa !== false : true);

    const aliadosInicio = seccionesData?.nosotros?.contenido?.find((item) =>
        ['aliados', 'companias_aliadas', 'empresas_aliadas'].includes(item.label?.toLowerCase())
    ) || null;

    if (loading) {
        return (
            <div className="fixed inset-0 z-50 flex items-center justify-center bg-white">
                <div className="flex flex-col items-center gap-4">
                    <div className="h-12 w-12 animate-spin rounded-full border-4 border-gray-200 border-t-[var(--color-primario)]" />
                    <span className="text-base font-semibold tracking-wide text-gray-700">Cargando experiencia...</span>
                </div>
            </div>
        );
    }

    if (error) {
        return (
            <div className="flex flex-1 items-center justify-center p-8 text-center text-red-500">
                <p>{error}</p>
            </div>
        );
    }

    return (
        <main className="flex-1">
            <HeroSection seccionData={inicio} site={site} />
            <GaleriaSection seccionData={galeria} site={site} />
            {marcas && (
                <div className="content-auto">
                    <MarcasSection
                        seccionData={marcas}
                        productos={initialProductos.length > 0 ? initialProductos : productos}
                        marcasSitio={marcasSitio}
                        onSeleccionarProducto={onSeleccionarProducto}
                    />
                </div>
            )}
            {isProductosVisible && (
                <ProductosDestacadosSection
                    seccionData={productosSec}
                    productos={productos}
                    onSeleccionarProducto={onSeleccionarProducto}
                />
            )}
            <div className="content-auto">
                <OfertasSection
                    seccionData={ofertas}
                    productos={initialProductos.length > 0 ? initialProductos : productos}
                    onSeleccionarProducto={onSeleccionarProducto}
                />
            </div>
            {isCategoriaVisible && (
                <div className="content-auto">
                    <CategoriaSection
                        seccionData={categoria}
                        productos={initialProductos.length > 0 ? initialProductos : productos}
                        dominio={dominio}
                        siteSlug={siteSlug}
                        onSeleccionarProducto={onSeleccionarProducto}
                    />
                </div>
            )}
            <div className="content-auto">
                <SectoresSection seccionData={sectores} />
            </div>
            <Suspense fallback={null}>
                <div className="content-auto">
                    <SobreNosotrosInicioSection seccionData={sobreNosotros} />
                </div>
                <div className="content-auto">
                    <ComoComprarSection seccionData={comoComprar} />
                </div>
                <div className="content-auto">
                    <SedesSection seccionData={sedes} />
                </div>
                <div className="content-auto">
                    <FaqSection seccionData={faq} />
                </div>
                <TikTokSection seccionData={tiktok} />
                <div className="content-auto">
                    <AliadosSection seccionData={aliadosInicio} estilos={estilos} />
                </div>
                <BanerPieSection seccionData={banerpie} />
            </Suspense>
        </main>
    );
}