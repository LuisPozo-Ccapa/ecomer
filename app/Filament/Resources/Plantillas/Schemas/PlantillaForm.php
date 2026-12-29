<?php

namespace App\Filament\Resources\Plantillas\Schemas;

use App\Filament\Forms\Components\IconPicker;
use App\Filament\Forms\Components\LinkPicker;
use App\Filament\Resources\Secciones\SeccionResource;
use App\Models\Categoria;
use App\Models\Plantilla;
use App\Models\Pregunta;
use App\Models\Seccion;
use App\Models\Site;
use App\Models\Subcategoria;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MultiSelect;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PlantillaForm
{
    public static function configure(Schema $schema): Schema
    {
        $record = $schema->getRecord();
        $respuestasSchema = ($record instanceof Plantilla && $record->exists)
            ? self::respuestasFields($record)
            : [];

        return $schema
            ->components([
                Tabs::make('PlantillaTabs')
                    ->persistTabInQueryString('tab_plantilla')
                    ->tabs([
                        Tab::make('Estructura & Preguntas')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema([
                                Tabs::make('SubTabsEstructura')
                                    ->persistTabInQueryString('tab_estructura')
                                    ->tabs([
                                        Tab::make('General & Estilos')
                                            ->icon('heroicon-o-cog')
                                            ->schema([
                                                Grid::make(2)
                                                    ->schema([
                                                        Section::make('General')
                                                            ->icon('heroicon-o-cog')
                                                            ->schema([
                                                                Grid::make(2)->schema([
                                                                    TextInput::make('nombre')
                                                                        ->required()
                                                                        ->maxLength(255),
                                                                    TextInput::make('slug')
                                                                        ->required()
                                                                        ->unique(ignoreRecord: true)
                                                                        ->maxLength(255),
                                                                    Select::make('tipo')
                                                                        ->options([
                                                                            'ecommerce' => 'Ecommerce',
                                                                            'landing_page' => 'Landing Page',
                                                                            'anuncio' => 'Anuncio / Promoción',
                                                                        ])
                                                                        ->default('ecommerce')
                                                                        ->required(),
                                                                    Toggle::make('activa')
                                                                        ->default(true),
                                                                    TextInput::make('estilos.direccion')
                                                                        ->label('Dirección de la tienda / negocio')
                                                                        ->placeholder('Ej: Av. Gran Chimú N°680, San Juan de Lurigancho')
                                                                        ->prefixIcon('heroicon-m-map-pin')
                                                                        ->helperText('Dirección física visible en pie de página, cabecera y sección de contacto.')
                                                                        ->columnSpan(2),
                                                                    TextInput::make('estilos.mapa_url')
                                                                        ->label('Enlace o Ubicación de Google Maps (Opcional)')
                                                                        ->placeholder('https://maps.google.com/?q=... o enlace de compartir')
                                                                        ->prefixIcon('heroicon-m-globe-alt')
                                                                        ->helperText('Opcional. Si se deja en blanco, el mapa se generará automáticamente a partir de la dirección.')
                                                                        ->columnSpan(2),
                                                                ]),
                                                                Textarea::make('descripcion')
                                                                    ->rows(2),
                                                                FileUpload::make('imagen')
                                                                    ->webp5Mb(fn (Get $get, ?Model $record) => 'plantillas/'.(Str::slug($get('slug') ?? $record?->slug) ?: 'general'), 'public')
                                                                    ->orientImagesFromExif(false)
                                                                    ->uploadingMessage('Subiendo imagen...')
                                                                    ->deletable(true)
                                                                    ->openable()
                                                                    ->downloadable(),
                                                            ])
                                                            ->columnSpan(1),

                                                        Section::make('Estilos globales')
                                                            ->icon('heroicon-o-paint-brush')
                                                            ->schema([
                                                                Grid::make(2)->schema([
                                                                    ColorPicker::make('estilos.color_primario')
                                                                        ->label('Color primario'),
                                                                    ColorPicker::make('estilos.color_secundario')
                                                                        ->label('Color secundario'),
                                                                    ColorPicker::make('estilos.color_acento')
                                                                        ->label('Color de acento / Cards destacadas')
                                                                        ->helperText('Color para tarjetas destacadas (Llámanos, Asesor WhatsApp y badges). Si se deja vacío, tomará el color primario.')
                                                                        ->nullable(),
                                                                    Select::make('estilos.tipografia_titulos')
                                                                        ->label('Tipografía para títulos')
                                                                        ->options(self::fuentes())
                                                                        ->searchable(),
                                                                    Select::make('estilos.tipografia_texto')
                                                                        ->label('Tipografía para texto')
                                                                        ->options(self::fuentes())
                                                                        ->searchable(),
                                                                    TextInput::make('estilos.radio_bordes')
                                                                        ->label('Radio de bordes')
                                                                        ->placeholder('0.5rem')
                                                                        ->helperText('Ejemplo: 0.5rem, 8px, 4px'),
                                                                    TextInput::make('estilos.espaciado')
                                                                        ->label('Espaciado general')
                                                                        ->placeholder('1rem')
                                                                        ->helperText('Ejemplo: 1rem, 16px, 8px'),
                                                                ]),
                                                            ])
                                                            ->columnSpan(1),
                                                    ])
                                                    ->columnSpanFull(),

                                                Section::make('Almacenes')
                                                    ->icon('heroicon-o-shopping-bag')
                                                    ->description('Asocia los almacenes de la plantilla y configura el subtítulo, título e ícono por defecto para la sección de Productos / Almacenes.')
                                                    ->collapsible()
                                                    ->schema([
                                                        CheckboxList::make('tiendas')
                                                            ->label('Almacenes asociados')
                                                            ->relationship('tiendas', 'nombre')
                                                            ->columns(3)
                                                            ->searchable()
                                                            ->bulkToggleable(),

                                                        Grid::make(4)->schema([
                                                            TextInput::make('estilos.seccion_productos.sub_titulo')
                                                                ->label('Subtítulo de Productos / Almacén')
                                                                ->placeholder('Ej: Catálogo Completo'),
                                                            TextInput::make('estilos.seccion_productos.titulo')
                                                                ->label('Título de Productos / Almacén')
                                                                ->placeholder('Ej: Nuestras Tortas y Creaciones'),
                                                            IconPicker::make('estilos.seccion_productos.icono')
                                                                ->label('Ícono de Productos / Almacén'),
                                                            TextInput::make('estilos.seccion_productos.orden')
                                                                ->label('Orden en el Menú')
                                                                ->numeric()
                                                                ->placeholder('Ej: 2'),
                                                        ]),
                                                    ])
                                                    ->columnSpanFull(),

                                                Section::make('Servicios')
                                                    ->icon('heroicon-o-wrench-screwdriver')
                                                    ->collapsible()
                                                    ->schema([
                                                        Grid::make(2)->schema([
                                                            CheckboxList::make('servicios')
                                                                ->label('Servicios asociados')
                                                                ->relationship('servicios', 'nombre')
                                                                ->columns(3)
                                                                ->searchable()
                                                                ->bulkToggleable(),
                                                            TextInput::make('estilos.seccion_servicios.orden')
                                                                ->label('Orden en el Menú')
                                                                ->numeric()
                                                                ->placeholder('Ej: 3'),
                                                        ]),
                                                    ])
                                                    ->columnSpanFull(),


                                                Section::make('Catálogo de Productos')
                                                    ->icon('heroicon-o-book-open')
                                                    ->description('Configura la disponibilidad del catálogo por defecto para la plantilla.')
                                                    ->collapsible()
                                                    ->schema([
                                                        Toggle::make('estilos.catalogo.activo')
                                                            ->label('Activar Catálogo en la Navegación')
                                                            ->helperText('Muestra el enlace de Catálogo en el menú superior, menú móvil y footer.')
                                                            ->default(false)
                                                            ->live(),

                                                        Grid::make(3)->schema([
                                                            TextInput::make('estilos.catalogo.titulo')
                                                                ->label('Título en el Menú')
                                                                ->placeholder('Ej: Catálogo, Ver Catálogo, Catálogo PDF')
                                                                ->default('Catálogo')
                                                                ->visible(fn (Get $get) => (bool) $get('estilos.catalogo.activo')),

                                                            TextInput::make('estilos.catalogo.enlace')
                                                                ->label('Enlace Externo o PDF (Opcional)')
                                                                ->placeholder('https://ejemplo.com/catalogo.pdf')
                                                                ->helperText('Si ingresas un enlace, el botón abrirá este archivo/URL. Si lo dejas vacío, cargará el catálogo dinámico de productos.')
                                                                ->visible(fn (Get $get) => (bool) $get('estilos.catalogo.activo'))
                                                                ->live(onBlur: true),

                                                            TextInput::make('estilos.catalogo.orden')
                                                                ->label('Orden en el Menú')
                                                                ->numeric()
                                                                ->placeholder('Ej: 4')
                                                                ->visible(fn (Get $get) => (bool) $get('estilos.catalogo.activo')),
                                                        ]),

                                                        Section::make('Filtro de Productos para el Catálogo')
                                                            ->description('Aplica cuando no se proporciona enlace externo.')
                                                            ->visible(fn (Get $get) => (bool) $get('estilos.catalogo.activo') && blank($get('estilos.catalogo.enlace')))
                                                            ->schema([
                                                                Select::make('estilos.catalogo.tipo_filtro')
                                                                    ->label('Incluir en el catálogo')
                                                                    ->options([
                                                                        'todos' => 'Todos los productos',
                                                                        'categoria' => 'Por Categoría',
                                                                        'subcategoria' => 'Por Subcategoría',
                                                                    ])
                                                                    ->default('todos')
                                                                    ->live(),

                                                                MultiSelect::make('estilos.catalogo.categorias')
                                                                    ->label('Categorías a incluir')
                                                                    ->options(fn () => Categoria::pluck('nombre', 'id'))
                                                                    ->searchable()
                                                                    ->preload()
                                                                    ->visible(fn (Get $get) => $get('estilos.catalogo.tipo_filtro') === 'categoria'),

                                                                MultiSelect::make('estilos.catalogo.subcategorias')
                                                                    ->label('Subcategorías a incluir')
                                                                    ->options(fn () => Subcategoria::with('categoria')->get()->mapWithKeys(fn ($sub) => [$sub->id => ($sub->categoria ? $sub->categoria->nombre.' > ' : '').$sub->nombre]))
                                                                    ->searchable()
                                                                    ->preload()
                                                                    ->visible(fn (Get $get) => $get('estilos.catalogo.tipo_filtro') === 'subcategoria'),
                                                            ]),
                                                    ])
                                                    ->columnSpanFull(),

                                                Section::make('Datos de Contacto Globales')
                                                    ->icon('heroicon-o-phone')
                                                    ->description('Define números de WhatsApp, correos electrónicos y horarios por defecto para la plantilla.')
                                                    ->collapsible()
                                                    ->schema([
                                                        Repeater::make('estilos.acciones_nav')
                                                            ->label('WhatsApp, Correos y Contacto')
                                                            ->defaultItems(0)
                                                            ->schema([
                                                                Grid::make(3)->schema([
                                                                    Select::make('icono')
                                                                        ->label('Tipo / Ícono')
                                                                        ->options([
                                                                            'FaWhatsapp' => 'WhatsApp',
                                                                            'FaEnvelope' => 'Correo Electrónico',
                                                                            'FaBriefcase' => 'Correo de Trabajo / Maletín',
                                                                            'FaPhone' => 'Teléfono Fijo / Móvil',
                                                                            'FaClock' => 'Horario de Atención',
                                                                            'FaLocationDot' => 'Ubicación / Dirección',
                                                                        ])
                                                                        ->default('FaWhatsapp')
                                                                        ->required(),
                                                                    TextInput::make('Label')
                                                                        ->label('Etiqueta')
                                                                        ->placeholder('Ej. WhatsApp Ventas, Correo, Horario')
                                                                        ->required(),
                                                                    Textarea::make('texto')
                                                                        ->label('Número(s) o Correo(s)')
                                                                        ->placeholder("Ej. 987654321 o correo@gmail.com\n(Múltiples contactos ej: edward 916628409\nluciana 916354345)")
                                                                        ->helperText('Puedes poner nombre y número por línea para diferenciarlos en el WhatsApp flotante.')
                                                                        ->rows(2)
                                                                        ->required(),
                                                                ]),
                                                            ])
                                                            ->collapsible()
                                                            ->itemLabel(fn (array $state): ?string => ($state['Label'] ?? '') ? ($state['Label'].': '.($state['texto'] ?? '')) : null)
                                                            ->columnSpanFull(),
                                                    ])
                                                    ->columnSpanFull(),

                                                self::redesSocialesSection(),

                                                self::metodosPagoSection(),
                                            ]),

                                        Tab::make('Secciones & Preguntas')
                                            ->icon('heroicon-o-squares-2x2')
                                            ->schema([
                                                Repeater::make('secciones')
                                                    ->relationship()
                                                    ->label('Secciones de la plantilla')
                                                    ->reorderableWithDragAndDrop()
                                                    ->collapsible()
                                                    ->collapsed()
                                                    ->itemLabel(fn (array $state): ?string => isset($state['nombre']) && filled($state['nombre']) ? "Sección: {$state['nombre']} (".($state['slug'] ?? 'sin-slug').')' : 'Nueva Sección')
                                                    ->grid(['default' => 1])
                                                    ->schema([
                                                        Grid::make(4)->schema([
                                                            TextInput::make('nombre')
                                                                ->required()
                                                                ->maxLength(255),
                                                            TextInput::make('slug')
                                                                ->required()
                                                                ->maxLength(255),
                                                            TextInput::make('orden')
                                                                ->numeric()
                                                                ->default(0),
                                                            Toggle::make('activa')
                                                                ->default(true),
                                                        ]),
                                                        Repeater::make('preguntas')
                                                            ->relationship()
                                                            ->label('Preguntas')
                                                            ->reorderableWithDragAndDrop()
                                                            ->collapsible()
                                                            ->collapsed()
                                                            ->itemLabel(fn (array $state): ?string => isset($state['label']) && filled($state['label']) ? "Pregunta: {$state['label']} [".($state['tipo'] ?? 'texto').']' : 'Nueva Pregunta')
                                                            ->schema([
                                                                Grid::make(7)->schema([
                                                                    TextInput::make('label')
                                                                        ->required()
                                                                        ->maxLength(255)
                                                                        ->placeholder('portada, titulo1, subtitulo...'),
                                                                    Select::make('tipo')
                                                                        ->options(self::tiposPregunta())
                                                                        ->required()
                                                                        ->live(onBlur: true)
                                                                        ->default('texto'),
                                                                    Select::make('estructura')
                                                                        ->options([
                                                                            'objeto' => 'Objeto (Valor único)',
                                                                            'array' => 'Array (Múltiple/Repetible)',
                                                                        ])
                                                                        ->default('objeto')
                                                                        ->live(onBlur: true)
                                                                        ->required(),
                                                                    TextInput::make('max_items')
                                                                        ->numeric()
                                                                        ->label('Límite')
                                                                        ->placeholder('Infinito')
                                                                        ->visible(fn (Get $get): bool => $get('estructura') === 'array'),
                                                                    TextInput::make('orden')
                                                                        ->numeric()
                                                                        ->default(0),
                                                                    Toggle::make('requerida')
                                                                        ->default(false),
                                                                    Textarea::make('ayuda')
                                                                        ->rows(1)
                                                                        ->columnSpanFull(),
                                                                ]),
                                                                Repeater::make('children')
                                                                    ->relationship()
                                                                    ->label('Campos del Conjunto (Plantilla Base)')
                                                                    ->visible(fn (Get $get): bool => $get('tipo') === 'grupo')
                                                                    ->schema([
                                                                        Grid::make(6)->schema([
                                                                            TextInput::make('label')
                                                                                ->required()
                                                                                ->maxLength(255),
                                                                            Select::make('tipo')
                                                                                ->options(self::tiposPregunta())
                                                                                ->required()
                                                                                ->live(onBlur: true)
                                                                                ->default('texto'),
                                                                            Select::make('estructura')
                                                                                ->options([
                                                                                    'objeto' => 'Objeto',
                                                                                    'array' => 'Array',
                                                                                ])
                                                                                ->default('objeto')
                                                                                ->live(onBlur: true)
                                                                                ->required(),
                                                                            TextInput::make('max_items')
                                                                                ->numeric()
                                                                                ->label('Límite')
                                                                                ->placeholder('Infinito')
                                                                                ->visible(fn (Get $get): bool => $get('estructura') === 'array'),
                                                                            TextInput::make('orden')
                                                                                ->numeric()
                                                                                ->default(0),
                                                                            Toggle::make('requerida')
                                                                                ->default(false),
                                                                            TextInput::make('ayuda')
                                                                                ->placeholder('Texto de ayuda')
                                                                                ->columnSpan(1),
                                                                        ]),

                                                                        // ── Sub-campos cuando el hijo es también tipo grupo ──
                                                                        Repeater::make('children')
                                                                            ->relationship()
                                                                            ->label('Sub-campos del grupo hijo')
                                                                            ->visible(fn (Get $get): bool => $get('tipo') === 'grupo')
                                                                            ->schema([
                                                                                Grid::make(6)->schema([
                                                                                    TextInput::make('label')
                                                                                        ->required()
                                                                                        ->maxLength(255),
                                                                                    Select::make('tipo')
                                                                                        ->options(self::tiposPregunta())
                                                                                        ->required()
                                                                                        ->live(onBlur: true)
                                                                                        ->default('texto'),
                                                                                    Select::make('estructura')
                                                                                        ->options([
                                                                                            'objeto' => 'Objeto',
                                                                                            'array' => 'Array',
                                                                                        ])
                                                                                        ->default('objeto')
                                                                                        ->live(onBlur: true)
                                                                                        ->required(),
                                                                                    TextInput::make('max_items')
                                                                                        ->numeric()
                                                                                        ->label('Límite')
                                                                                        ->placeholder('Infinito')
                                                                                        ->visible(fn (Get $get): bool => $get('estructura') === 'array'),
                                                                                    TextInput::make('orden')
                                                                                        ->numeric()
                                                                                        ->default(0),
                                                                                    Toggle::make('requerida')
                                                                                        ->default(false),
                                                                                    TextInput::make('ayuda')
                                                                                        ->placeholder('Texto de ayuda')
                                                                                        ->columnSpan(1),
                                                                                ]),
                                                                            ])
                                                                            ->itemLabel(fn (array $state): ?string => isset($state['label']) ? "Sub-campo: {$state['label']}" : null)
                                                                            ->reorderableWithDragAndDrop()
                                                                            ->collapsible()
                                                                            ->collapsed()
                                                                            ->addActionLabel('+ Agregar sub-campo')
                                                                            ->columns(1),
                                                                    ])
                                                                    ->itemLabel(fn (array $state): ?string => isset($state['label']) ? "Campo: {$state['label']}" : null)
                                                                    ->reorderableWithDragAndDrop()
                                                                    ->collapsible()
                                                                    ->collapsed()
                                                                    ->columns(1),
                                                            ])
                                                            ->columns(1),
                                                    ]),
                                            ]),
                                    ]),
                            ]),

                        Tab::make('Respuestas por Defecto')
                            ->icon('heroicon-o-document-text')
                            ->visible(fn (?Plantilla $record): bool => filled($record?->id))
                            ->schema($respuestasSchema),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    public static function respuestasFields(Plantilla $plantilla): array
    {
        if (! $plantilla->relationLoaded('secciones')) {
            $plantilla->load(['secciones.preguntas' => fn ($q) => $q->orderBy('orden')->with('children.children.children')]);
        }

        $secciones = $plantilla->secciones->sortBy('orden');

        if ($secciones->isEmpty()) {
            return [];
        }

        // Definición de metadatos, títulos amigables y orden para los bloques de la Página de Inicio (Home)
        $inicioMetadata = [
            'hero' => [
                'prioridad' => 1,
                'titulo' => 'Portada Principal / Hero Slider',
                'descripcion' => 'Carrusel interactivo de bienvenida con imágenes adaptadas para PC, Tablet y Celular.',
                'icono' => 'heroicon-o-sparkles',
            ],
            'inicio' => [
                'prioridad' => 1,
                'titulo' => 'Portada Principal / Hero Slider',
                'descripcion' => 'Carrusel interactivo de bienvenida con imágenes adaptadas para PC, Tablet y Celular.',
                'icono' => 'heroicon-o-sparkles',
            ],
            'galeria' => [
                'prioridad' => 2,
                'titulo' => 'Galería / Mosaico Visual',
                'descripcion' => 'Mosaico visual de fotos o banners secundarios destacados.',
                'icono' => 'heroicon-o-photo',
            ],
            'marcas' => [
                'prioridad' => 3,
                'titulo' => 'Marcas Aliadas',
                'descripcion' => 'Carrusel de logotipos de fabricantes y marcas asociadas.',
                'icono' => 'heroicon-o-tag',
            ],
            'liquidacion' => [
                'prioridad' => 4,
                'titulo' => 'Liquidación (Filtro de Productos en Remate)',
                'descripcion' => 'Configuración de la etiqueta/filtro para listar productos en liquidación en la tienda y menú.',
                'icono' => 'heroicon-o-receipt-percent',
            ],
            'ofertas' => [
                'prioridad' => 5,
                'titulo' => 'Ofertas Destacadas (Banner Promocional)',
                'descripcion' => 'Banner gráfico y categoría vinculada para la sección de ofertas en la página de inicio.',
                'icono' => 'heroicon-o-fire',
            ],
            'categoria' => [
                'prioridad' => 6,
                'titulo' => 'Categorías y Productos en Inicio',
                'descripcion' => 'Vitrinas de categorías o productos destacados en la portada.',
                'icono' => 'heroicon-o-shopping-bag',
            ],
            'tortasdestacadas' => [
                'prioridad' => 6,
                'titulo' => 'Productos Destacados',
                'descripcion' => 'Selección de productos estrella para la portada.',
                'icono' => 'heroicon-o-star',
            ],
            'productos' => [
                'prioridad' => 6,
                'titulo' => 'Vitrina de Productos',
                'descripcion' => 'Listado o grid de productos visibles en la portada.',
                'icono' => 'heroicon-o-shopping-bag',
            ],
            'banerproducto' => [
                'prioridad' => 7,
                'titulo' => 'Banner Intermedio de Productos',
                'descripcion' => 'Banner publicitario intercalado entre los bloques de productos de la tienda.',
                'icono' => 'heroicon-o-photo',
            ],
            'sectores' => [
                'prioridad' => 8,
                'titulo' => 'Sectores Atendidos',
                'descripcion' => 'Tarjetas informativas de sectores e industrias (Minería, Construcción, Comercio, etc.).',
                'icono' => 'heroicon-o-building-office-2',
            ],
            'sobrenosotros' => [
                'prioridad' => 9,
                'titulo' => 'Sobre Nosotros (Resumen en Inicio)',
                'descripcion' => 'Resumen institucional, imagen destacada, métricas clave y enlace a la página completa.',
                'icono' => 'heroicon-o-user-group',
            ],
            'elegirnos' => [
                'prioridad' => 10,
                'titulo' => '¿Por Qué Elegirnos?',
                'descripcion' => 'Beneficios principales, fortalezas y valores agregados del negocio.',
                'icono' => 'heroicon-o-check-badge',
            ],
            'comocomprar' => [
                'prioridad' => 11,
                'titulo' => 'Cómo Comprar / Guía de Cotización',
                'descripcion' => 'Pasos explicativos para comprar o solicitar cotizaciones en la tienda.',
                'icono' => 'heroicon-o-shopping-cart',
            ],
            'sedes' => [
                'prioridad' => 12,
                'titulo' => 'Sedes y Puntos de Atención',
                'descripcion' => 'Locales físicos, direcciones, horarios de atención y mapas en el inicio.',
                'icono' => 'heroicon-o-map-pin',
            ],
            'faq' => [
                'prioridad' => 13,
                'titulo' => 'Preguntas Frecuentes (FAQ)',
                'descripcion' => 'Acordeón de dudas habituales y respuestas para los clientes.',
                'icono' => 'heroicon-o-question-mark-circle',
            ],
            'tiktok' => [
                'prioridad' => 14,
                'titulo' => 'Videos de TikTok',
                'descripcion' => 'Feed multimedia interactivo con IDs numéricos de videos de TikTok.',
                'icono' => 'heroicon-o-video-camera',
            ],
            'banerpie' => [
                'prioridad' => 15,
                'titulo' => 'Banner Promocional Inferior',
                'descripcion' => 'Banner de ancho completo de llamada a la acción previo al pie de página.',
                'icono' => 'heroicon-o-megaphone',
            ],
        ];

        // Metadatos para Páginas Secundarias independientes
        $secundariasMetadata = [
            'nosotros' => [
                'titulo' => 'Página: Nosotros',
                'descripcion' => 'Página institucional completa: Portada, Historia cronológica, Misión, Visión, Valores y CTA.',
                'icono' => 'heroicon-o-information-circle',
            ],
            'servicios' => [
                'titulo' => 'Página: Servicios',
                'descripcion' => 'Página completa de catálogo de servicios especializados, proceso y cotización.',
                'icono' => 'heroicon-o-wrench-screwdriver',
            ],
            'contacto' => [
                'titulo' => 'Página: Contacto',
                'descripcion' => 'Página completa de contacto, sedes, canales de atención y formulario.',
                'icono' => 'heroicon-o-envelope',
            ],
        ];

        $bloquesInicio = [];
        $tabsSecundarias = [];
        $camposNav = [];
        $bloquesOtras = [];

        foreach ($secciones as $seccion) {
            $fields = self::camposDeSeccion($seccion);
            if (empty($fields)) {
                continue;
            }

            $slugNorm = self::normalizarSlug($seccion->slug);
            $nombreNorm = self::normalizarSlug($seccion->nombre);

            // 1. Cabecera y Navegación (Nav)
            if (in_array($slugNorm, ['nav', 'navfooter']) || in_array($nombreNorm, ['nav', 'navfooter', 'cabecera'])) {
                $camposNav[] = Section::make('Barra Superior de Anuncios y Accesos Rápidos')
                    ->description('Personaliza el mensaje promocional superior (ej. "Hasta un 15% de descuento") y los accesos directos.')
                    ->icon('heroicon-o-bars-3')
                    ->schema($fields)
                    ->columns(2);
                continue;
            }

            // 2. Páginas Secundarias (Nosotros completa, Servicios completa, Contacto completa)
            if ($slugNorm === 'nosotros' && $nombreNorm !== 'sobrenosotros') {
                $meta = $secundariasMetadata['nosotros'];
                $bloques = self::organizarBloquesSecundaria($seccion, 'nosotros');
                $visibilidadField = 'estilos.secciones_visibilidad.nosotros';

                $toggleSecundaria = Toggle::make($visibilidadField)
                    ->label("Visibilidad de Página: {$meta['titulo']}")
                    ->helperText('Si se desactiva, esta página completa y su enlace en el menú quedarán ocultos al público. La información se conserva guardada.')
                    ->default(true)
                    ->formatStateUsing(function ($state, ?Model $record) {
                        if ($state !== null) {
                            return (bool) $state;
                        }
                        if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                            $parentVis = $record->plantilla->estilos['secciones_visibilidad']['nosotros'] ?? null;
                            if ($parentVis !== null) {
                                return (bool) $parentVis;
                            }
                        }
                        return true;
                    })
                    ->onColor('success')
                    ->offColor('gray')
                    ->live()
                    ->columnSpanFull();

                $avisoSecundaria = Placeholder::make('aviso_oculto_nosotros')
                    ->hiddenLabel()
                    ->content(new HtmlString('<div class="p-2.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-lg text-xs flex items-center gap-2 mb-2 font-medium"><span>⚠️</span> <span>Esta página está <strong>oculta en la tienda pública</strong>. Su enlace en el menú desaparecerá y su contenido no será accesible para los visitantes.</span></div>'))
                    ->visible(fn (Get $get): bool => $get($visibilidadField) === false)
                    ->columnSpanFull();

                $tabsSecundarias[] = Tab::make($meta['titulo'])
                    ->icon($meta['icono'])
                    ->extraAttributes([
                        'id' => 'cms-seccion-nosotros',
                        'data-cms-seccion' => 'nosotros',
                    ])
                    ->schema([
                        $toggleSecundaria,
                        $avisoSecundaria,
                        ...(! empty($bloques) ? $bloques : [
                            Section::make($meta['titulo'])
                                ->description($meta['descripcion'])
                                ->extraAttributes([
                                    'id' => 'cms-seccion-nosotros',
                                    'data-cms-seccion' => 'nosotros',
                                ])
                                ->schema($fields)
                                ->columns(2),
                        ]),
                    ]);
                continue;
            }

            if (in_array($slugNorm, ['servicios', 'servicio']) || in_array($nombreNorm, ['servicios', 'servicio'])) {
                $meta = $secundariasMetadata['servicios'];
                $bloques = self::organizarBloquesSecundaria($seccion, 'servicios');
                $visibilidadField = 'estilos.secciones_visibilidad.servicios';

                $toggleSecundaria = Toggle::make($visibilidadField)
                    ->label("Visibilidad de Página: {$meta['titulo']}")
                    ->helperText('Si se desactiva, esta página completa y su enlace en el menú quedarán ocultos al público. La información se conserva guardada.')
                    ->default(true)
                    ->formatStateUsing(function ($state, ?Model $record) {
                        if ($state !== null) {
                            return (bool) $state;
                        }
                        if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                            $parentVis = $record->plantilla->estilos['secciones_visibilidad']['servicios'] ?? null;
                            if ($parentVis !== null) {
                                return (bool) $parentVis;
                            }
                        }
                        return true;
                    })
                    ->onColor('success')
                    ->offColor('gray')
                    ->live()
                    ->columnSpanFull();

                $avisoSecundaria = Placeholder::make('aviso_oculto_servicios')
                    ->hiddenLabel()
                    ->content(new HtmlString('<div class="p-2.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-lg text-xs flex items-center gap-2 mb-2 font-medium"><span>⚠️</span> <span>Esta página está <strong>oculta en la tienda pública</strong>. Su enlace en el menú desaparecerá y su contenido no será accesible para los visitantes.</span></div>'))
                    ->visible(fn (Get $get): bool => $get($visibilidadField) === false)
                    ->columnSpanFull();

                $tabsSecundarias[] = Tab::make($meta['titulo'])
                    ->icon($meta['icono'])
                    ->extraAttributes([
                        'id' => 'cms-seccion-servicios',
                        'data-cms-seccion' => 'servicios',
                    ])
                    ->schema([
                        $toggleSecundaria,
                        $avisoSecundaria,
                        ...(! empty($bloques) ? $bloques : [
                            Section::make($meta['titulo'])
                                ->description($meta['descripcion'])
                                ->extraAttributes([
                                    'id' => 'cms-seccion-servicios',
                                    'data-cms-seccion' => 'servicios',
                                ])
                                ->schema($fields)
                                ->columns(2),
                        ]),
                    ]);
                continue;
            }

            if (in_array($slugNorm, ['contacto', 'contactos']) || in_array($nombreNorm, ['contacto', 'contactos'])) {
                $meta = $secundariasMetadata['contacto'];
                $bloques = self::organizarBloquesSecundaria($seccion, 'contacto');
                $visibilidadField = 'estilos.secciones_visibilidad.contacto';

                $toggleSecundaria = Toggle::make($visibilidadField)
                    ->label("Visibilidad de Página: {$meta['titulo']}")
                    ->helperText('Si se desactiva, esta página completa y su enlace en el menú quedarán ocultos al público. La información se conserva guardada.')
                    ->default(true)
                    ->formatStateUsing(function ($state, ?Model $record) {
                        if ($state !== null) {
                            return (bool) $state;
                        }
                        if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                            $parentVis = $record->plantilla->estilos['secciones_visibilidad']['contacto'] ?? null;
                            if ($parentVis !== null) {
                                return (bool) $parentVis;
                            }
                        }
                        return true;
                    })
                    ->onColor('success')
                    ->offColor('gray')
                    ->live()
                    ->columnSpanFull();

                $avisoSecundaria = Placeholder::make('aviso_oculto_contacto')
                    ->hiddenLabel()
                    ->content(new HtmlString('<div class="p-2.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-lg text-xs flex items-center gap-2 mb-2 font-medium"><span>⚠️</span> <span>Esta página está <strong>oculta en la tienda pública</strong>. Su enlace en el menú desaparecerá y su contenido no será accesible para los visitantes.</span></div>'))
                    ->visible(fn (Get $get): bool => $get($visibilidadField) === false)
                    ->columnSpanFull();

                $tabsSecundarias[] = Tab::make($meta['titulo'])
                    ->icon($meta['icono'])
                    ->extraAttributes([
                        'id' => 'cms-seccion-contacto',
                        'data-cms-seccion' => 'contacto',
                    ])
                    ->schema([
                        $toggleSecundaria,
                        $avisoSecundaria,
                        ...(! empty($bloques) ? $bloques : [
                            Section::make($meta['titulo'])
                                ->description($meta['descripcion'])
                                ->extraAttributes([
                                    'id' => 'cms-seccion-contacto',
                                    'data-cms-seccion' => 'contacto',
                                ])
                                ->schema($fields)
                                ->columns(2),
                        ]),
                    ]);
                continue;
            }

            // 3. Bloques de Página de Inicio (Home)
            $matchedKey = null;
            foreach ($inicioMetadata as $key => $meta) {
                if ($slugNorm === $key || $nombreNorm === $key || str_contains($slugNorm, $key) || str_contains($nombreNorm, $key)) {
                    $matchedKey = $key;
                    break;
                }
            }

            if ($matchedKey) {
                $meta = $inicioMetadata[$matchedKey];
                $bloquesInicio[] = [
                    'slug' => $matchedKey,
                    'prioridad' => $meta['prioridad'],
                    'titulo' => $meta['titulo'],
                    'descripcion' => $meta['descripcion'],
                    'icono' => $meta['icono'],
                    'fields' => $fields,
                ];
                continue;
            }

            // 4. Otras Secciones (adicionales o personalizadas)
            $bloquesOtras[] = Section::make($seccion->nombre)
                ->description("Sección adicional: {$seccion->slug}")
                ->icon('heroicon-o-document-text')
                ->collapsible()
                ->collapsed(true)
                ->schema($fields)
                ->columns(2);
        }

        // Ordenar los bloques de inicio según el flujo natural de la tienda
        usort($bloquesInicio, fn ($a, $b) => $a['prioridad'] <=> $b['prioridad']);

        $rawSec = request()->query('seccion');
        $secParam = $rawSec ? SeccionResource::normalizeCanonicalSlug((string) $rawSec) : null;

        $componentesInicio = [];
        foreach ($bloquesInicio as $idx => $bloque) {
            $num = $idx + 1;
            $slugKey = $bloque['slug'] ?? 'bloque_'.$idx;
            $visibilidadField = "estilos.secciones_visibilidad.{$slugKey}";
            $isRequested = $secParam === $slugKey;

            $toggleVisibilidad = Toggle::make($visibilidadField)
                ->label('Visibilidad en la Tienda')
                ->helperText('Si se desactiva, este bloque queda oculto en la tienda pública. La información se conserva guardada.')
                ->default(true)
                ->formatStateUsing(function ($state, ?Model $record) use ($slugKey) {
                    if ($state !== null) {
                        return (bool) $state;
                    }
                    if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                        $parentVis = $record->plantilla->estilos['secciones_visibilidad'][$slugKey] ?? null;
                        if ($parentVis !== null) {
                            return (bool) $parentVis;
                        }
                    }
                    return true;
                })
                ->onColor('success')
                ->offColor('gray')
                ->live()
                ->columnSpanFull();

            $avisoOculto = Placeholder::make("aviso_oculto_{$slugKey}")
                ->hiddenLabel()
                ->content(new HtmlString('<div class="p-2.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-lg text-xs flex items-center gap-2 mb-2 font-medium"><span>⚠️</span> <span>Esta sección está <strong>oculta en la tienda pública</strong>. La información permanece guardada, pero no será visible para los clientes.</span></div>'))
                ->visible(fn (Get $get): bool => $get($visibilidadField) === false)
                ->columnSpanFull();

            $componentesInicio[] = Section::make("{$num}. {$bloque['titulo']}")
                ->description($bloque['descripcion'])
                ->icon($bloque['icono'])
                ->collapsible()
                ->collapsed(fn () => $isRequested ? false : ($idx > 0))
                ->extraAttributes([
                    'id' => "cms-seccion-{$slugKey}",
                    'data-cms-seccion' => $slugKey,
                ])
                ->schema([
                    $toggleVisibilidad,
                    $avisoOculto,
                    ...$bloque['fields'],
                ])
                ->columns(2);
        }

        $makeVitrinaToggle = function (string $key, string $label, string $helper): Toggle {
            return Toggle::make("estilos.secciones_visibilidad.{$key}")
                ->label($label)
                ->helperText($helper)
                ->default(true)
                ->formatStateUsing(function ($state, ?Model $record) use ($key) {
                    if ($state !== null) {
                        return (bool) $state;
                    }
                    if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                        $parentVis = $record->plantilla->estilos['secciones_visibilidad'][$key] ?? null;
                        if ($parentVis !== null) {
                            return (bool) $parentVis;
                        }
                    }

                    return true;
                })
                ->onColor('success')
                ->offColor('gray')
                ->live();
        };

        $componentesInicio[] = Section::make('Vitrinas Automáticas de Catálogo')
            ->description('Activa o desactiva las secciones automáticas de Productos Destacados y Explorar por Categoría en la página de Inicio (sin afectar el menú Productos).')
            ->icon('heroicon-o-squares-2x2')
            ->collapsible()
            ->collapsed(false)
            ->schema([
                $makeVitrinaToggle(
                    'productos_destacados',
                    'Mostrar "Productos Destacados" en Inicio',
                    'Si se desactiva, el bloque Productos Destacados no se mostrará en la portada.'
                ),
                $makeVitrinaToggle(
                    'categoria',
                    'Mostrar "Explorar por Categoría" en Inicio',
                    'Si se desactiva, el bloque Explorar por Categoría no se mostrará en la portada.'
                ),
            ])
            ->columns(2)
            ->columnSpanFull();

        // Ensamblar las Pestañas Principales del CMS
        $tabsPrincipales = [];

        if (! empty($componentesInicio)) {
            $tabsPrincipales[] = Tab::make('Página de Inicio')
                ->icon('heroicon-o-home')
                ->badge(count($componentesInicio) . ' bloques')
                ->schema($componentesInicio);
        }

        if (! empty($tabsSecundarias)) {
            $activeSubTabSec = match ($secParam) {
                'servicios' => 2,
                'contacto' => 3,
                default => 1,
            };

            $tabsPrincipales[] = Tab::make('Páginas Secundarias')
                ->icon('heroicon-o-document-duplicate')
                ->badge(count($tabsSecundarias) . ' páginas')
                ->schema([
                    Tabs::make('SubTabsPaginasSecundarias')
                        ->persistTabInQueryString('tab_pagina')
                        ->activeTab($activeSubTabSec)
                        ->tabs($tabsSecundarias)
                        ->columnSpanFull(),
                ]);
        }

        if (! empty($camposNav)) {
            $tabsPrincipales[] = Tab::make('Cabecera & Navegación')
                ->icon('heroicon-o-bars-3')
                ->schema($camposNav);
        }

        if (! empty($bloquesOtras)) {
            $tabsPrincipales[] = Tab::make('Otras Secciones')
                ->icon('heroicon-o-squares-plus')
                ->badge(count($bloquesOtras))
                ->schema($bloquesOtras);
        }

        if (empty($tabsPrincipales)) {
            return [];
        }

        $activeTabPrincipal = match (true) {
            in_array($secParam, ['nosotros', 'servicios', 'contacto']) => 2,
            $secParam === 'nav' => 3,
            default => 1,
        };

        $autoScrollScript = Placeholder::make('cms_autoscroll_script')
            ->hiddenLabel()
            ->content(function () use ($secParam) {
                if (! $secParam) {
                    return new HtmlString('');
                }

                $target = e($secParam);

                return new HtmlString('
                    <script>
                        (function() {
                            const target = "' . $target . '";
                            if (!target) return;
                            function focusCmsSection() {
                                const el = document.getElementById("cms-seccion-" + target) || document.querySelector("[data-cms-seccion=\'" + target + "\']");
                                if (el) {
                                    el.scrollIntoView({ behavior: "smooth", block: "center" });
                                    el.classList.add("ring-2", "ring-primary-500", "ring-offset-2", "transition-all", "duration-500");
                                    setTimeout(() => {
                                        el.classList.remove("ring-2", "ring-primary-500", "ring-offset-2");
                                    }, 3500);
                                }
                            }
                            if (document.readyState === "complete") {
                                setTimeout(focusCmsSection, 350);
                            } else {
                                window.addEventListener("load", () => setTimeout(focusCmsSection, 350));
                            }
                        })();
                    </script>
                ');
            })
            ->columnSpanFull();

        return [
            Tabs::make('SubTabsSeccionesRespuestas')
                ->persistTabInQueryString('tab_cms')
                ->activeTab($activeTabPrincipal)
                ->tabs($tabsPrincipales)
                ->columnSpanFull(),
            $autoScrollScript,
        ];
    }

    /**
     * Extrae y construye recursivamente los campos de preguntas de una sección.
     *
     * @return array<int, Component>
     */
    private static function camposDeSeccion(Seccion $seccion): array
    {
        $fields = [];
        $preguntas = $seccion->preguntas->whereNull('parent_id')->sortBy('orden');

        foreach ($preguntas as $pregunta) {
            $campo = self::campoRespuesta($pregunta);
            if (is_array($campo)) {
                array_push($fields, ...$campo);
            } else {
                $fields[] = $campo;
            }
        }

        return $fields;
    }

    /**
     * Organiza las preguntas de una página secundaria en bloques modulares,
     * numerados y colapsables con estética ejecutiva de alta densidad.
     *
     * @return array<int, Component>
     */
    private static function organizarBloquesSecundaria(Seccion $seccion, string $tipo): array
    {
        $diccionarios = [
            'nosotros' => [
                'portada' => [
                    'titulo' => 'Portada & Encabezado Principal',
                    'descripcion' => 'Banner responsive (Desktop, Tablet, Celular), antetítulo, títulos, botones de acción e indicadores clave.',
                    'icono' => 'heroicon-o-presentation-chart-line',
                ],
                'historia' => [
                    'titulo' => 'Historia & Trayectoria Institucional',
                    'descripcion' => 'Reseña corporativa, hitos cronológicos, años de fundación y evolución en el mercado.',
                    'icono' => 'heroicon-o-clock',
                ],
                'mision' => [
                    'titulo' => 'Misión & Visión Corporativa',
                    'descripcion' => 'Tarjetas con íconos, títulos y textos de propósito estratégico y metas empresariales.',
                    'icono' => 'heroicon-o-flag',
                ],
                'misionvision' => [
                    'titulo' => 'Misión & Visión Corporativa',
                    'descripcion' => 'Tarjetas con íconos, títulos y textos de propósito estratégico y metas empresariales.',
                    'icono' => 'heroicon-o-flag',
                ],
                'valores' => [
                    'titulo' => 'Principios & Valores Organizacionales',
                    'descripcion' => 'Pilares éticos, cultura organizacional y tarjetas de valores de la empresa.',
                    'icono' => 'heroicon-o-shield-check',
                ],
                'aliados' => [
                    'titulo' => 'Compañías Aliadas',
                    'descripcion' => 'Logos de empresas o marcas aliadas mostrados en grilla estática o carrusel.',
                    'icono' => 'heroicon-o-building-office-2',
                ],
                'elegirnos' => [
                    'titulo' => '¿Por qué Elegirnos? (Propuesta de Valor)',
                    'descripcion' => 'Diferenciales competitivos, ventajas del servicio y garantías comerciales clave.',
                    'icono' => 'heroicon-o-sparkles',
                ],
                'accion' => [
                    'titulo' => 'Llamada a la Acción Final (CTA)',
                    'descripcion' => 'Bloque interactivo de cierre con botones de contacto, cotización o visita.',
                    'icono' => 'heroicon-o-chat-bubble-bottom-center-text',
                ],
            ],
            'servicios' => [
                'hero' => [
                    'titulo' => 'Portada de Servicios',
                    'descripcion' => 'Banner panorámico responsive, títulos principales y presentación general de la oferta técnica/comercial.',
                    'icono' => 'heroicon-o-presentation-chart-line',
                ],
                'portada' => [
                    'titulo' => 'Portada de Servicios',
                    'descripcion' => 'Banner panorámico responsive, títulos principales y presentación general de la oferta técnica/comercial.',
                    'icono' => 'heroicon-o-presentation-chart-line',
                ],
                'servicios' => [
                    'titulo' => 'Catálogo de Servicios Especializados',
                    'descripcion' => 'Listado estructurado de servicios, especificaciones técnicas, íconos y alcances.',
                    'icono' => 'heroicon-o-wrench-screwdriver',
                ],
                'servicio' => [
                    'titulo' => 'Catálogo de Servicios Especializados',
                    'descripcion' => 'Listado estructurado de servicios, especificaciones técnicas, íconos y alcances.',
                    'icono' => 'heroicon-o-wrench-screwdriver',
                ],
                'procesos' => [
                    'titulo' => 'Proceso & Metodología de Trabajo',
                    'descripcion' => 'Etapas paso a paso para la cotización, contratación, ejecución y entrega del servicio.',
                    'icono' => 'heroicon-o-arrow-path',
                ],
                'video' => [
                    'titulo' => 'Video Demostrativo & Indicadores',
                    'descripcion' => 'Presentación audiovisual, indicadores de satisfacción y métricas de desempeño.',
                    'icono' => 'heroicon-o-play-circle',
                ],
            ],
            'contacto' => [
                'contacto' => [
                    'titulo' => 'Canales de Contacto, Redes, Sedes & Ubicación',
                    'descripcion' => 'Configuración integral de canales de soporte, mapa interactivo, redes sociales, locales y formas de pago.',
                    'icono' => 'heroicon-o-envelope',
                ],
                'whatsap' => [
                    'titulo' => 'Atención por WhatsApp',
                    'descripcion' => 'Números, enlaces directos y mensajes predeterminados para chat.',
                    'icono' => 'heroicon-o-chat-bubble-oval-left-ellipsis',
                ],
                'direccion' => [
                    'titulo' => 'Dirección & Ubicación Principal',
                    'descripcion' => 'Sede central, mapa de Google Maps y horarios de atención al público.',
                    'icono' => 'heroicon-o-map-pin',
                ],
            ],
        ];

        $diccionario = $diccionarios[$tipo] ?? [];
        $preguntas = $seccion->preguntas->whereNull('parent_id')->sortBy('orden');

        if ($preguntas->isEmpty()) {
            return [];
        }

        $camposEscalares = [];
        $bloquesGrupos = [];

        foreach ($preguntas as $pregunta) {
            $campo = self::campoRespuesta($pregunta);
            if (empty($campo)) {
                continue;
            }

            if ($pregunta->tipo !== 'grupo') {
                if (is_array($campo)) {
                    array_push($camposEscalares, ...$campo);
                } else {
                    $camposEscalares[] = $campo;
                }
                continue;
            }

            $labelNorm = self::normalizarSlug($pregunta->label);
            $meta = $diccionario[$labelNorm] ?? null;

            if (! $meta) {
                foreach ($diccionario as $key => $dMeta) {
                    if (str_contains($labelNorm, $key) || str_contains($key, $labelNorm)) {
                        $meta = $dMeta;
                        break;
                    }
                }
            }

            $bloquesGrupos[] = [
                'pregunta' => $pregunta,
                'campo' => is_array($campo) ? $campo : [$campo],
                'meta' => $meta,
            ];
        }

        $seccionesFinales = [];

        // 1. Campos escalares (si hay textos o datos sueltos fuera de grupos)
        if (! empty($camposEscalares)) {
            $seccionesFinales[] = Section::make('Información General de la Página')
                ->description('Configuración básica, encabezados y textos preliminares.')
                ->icon('heroicon-o-document-text')
                ->collapsible()
                ->collapsed(false)
                ->schema($camposEscalares)
                ->columns(2)
                ->columnSpanFull();
        }

        // 2. Bloques modulares agrupados
        foreach ($bloquesGrupos as $item) {
            $meta = $item['meta'];
            $labelNorm = self::normalizarSlug($item['pregunta']->label);
            $labelHumano = self::formatearLabelHumano($item['pregunta']->label);
            $num = count($seccionesFinales) + 1;

            $titulo = $meta ? "{$num}. {$meta['titulo']}" : "{$num}. {$labelHumano}";
            $descripcion = $meta ? $meta['descripcion'] : ($item['pregunta']->ayuda ?? "Configuración del bloque {$labelHumano}.");
            $icono = $meta ? $meta['icono'] : 'heroicon-o-rectangle-stack';

            // El primer bloque arranca abierto, los siguientes colapsados para una navegación ejecutiva limpia
            $isCollapsed = count($seccionesFinales) > 0;

            $schemaBloque = $item['campo'];

            if ($labelNorm === 'aliados') {
                $visibilidadField = 'estilos.secciones_visibilidad.nosotros_aliados';
                $toggleVisibilidad = Toggle::make($visibilidadField)
                    ->label('Visibilidad en la Tienda')
                    ->helperText('Si se desactiva, este bloque queda oculto en la página Nosotros. La información se conserva guardada.')
                    ->default(true)
                    ->formatStateUsing(function ($state, ?Model $record) {
                        if ($state !== null) {
                            return (bool) $state;
                        }
                        if ($record && method_exists($record, 'plantilla') && $record->plantilla) {
                            $parentVis = $record->plantilla->estilos['secciones_visibilidad']['nosotros_aliados'] ?? null;
                            if ($parentVis !== null) {
                                return (bool) $parentVis;
                            }
                        }

                        return true;
                    })
                    ->onColor('success')
                    ->offColor('gray')
                    ->live()
                    ->columnSpanFull();

                $avisoOculto = Placeholder::make('aviso_oculto_nosotros_aliados')
                    ->hiddenLabel()
                    ->content(new HtmlString('<div class="p-2.5 bg-amber-500/10 border border-amber-500/20 text-amber-400 rounded-lg text-xs flex items-center gap-2 mb-2 font-medium"><span>⚠️</span> <span>Esta sección está <strong>oculta en la tienda pública</strong>. La información permanece guardada, pero no será visible para los clientes.</span></div>'))
                    ->visible(fn (Get $get): bool => $get($visibilidadField) === false)
                    ->columnSpanFull();

                $schemaBloque = [$toggleVisibilidad, $avisoOculto, ...$schemaBloque];
            }

            $seccionesFinales[] = Section::make($titulo)
                ->description($descripcion)
                ->icon($icono)
                ->collapsible()
                ->collapsed($isCollapsed)
                ->schema($schemaBloque)
                ->columnSpanFull();
        }

        return $seccionesFinales;
    }

    /**
     * Normaliza un slug o nombre eliminando tildes, espacios y caracteres especiales.
     */
    private static function normalizarSlug(?string $slug): string
    {
        if (blank($slug)) {
            return '';
        }

        $clean = iconv('UTF-8', 'ASCII//TRANSLIT', (string) $slug);
        $clean = $clean !== false ? $clean : (string) $slug;

        return strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $clean) ?? '');
    }

    /**
     * @return Component|array<int, Component>
     */
    private static function campoRespuesta(Pregunta $pregunta): Component|array
    {
        $statePath = "respuestas.{$pregunta->id}.valor";
        $linkPath = "respuestas.{$pregunta->id}.enlace";

        $contentDirectory = function (Get $get, ?Model $record) {
            $rawSlug = $get('slug') ?? $record?->slug;
            $slug = $rawSlug ? Str::slug($rawSlug) : null;

            if ($record instanceof Site || $get('plantilla_id') !== null) {
                $folder = $slug ?: ($record?->id ? "site-{$record->id}" : 'general');

                return "sites/{$folder}/contenido";
            }
            $folder = $slug ?: ($record?->id ? "plantilla-{$record->id}" : 'general');

            return "plantillas/{$folder}/contenido";
        };

        $humanLabel = self::formatearLabelHumano($pregunta->label);
        $humanAyuda = self::formatearAyudaHumana($pregunta->label, $pregunta->ayuda);
        $humanPlaceholder = self::formatearPlaceholderHumano($pregunta->label, null);
        $seccionSlug = $pregunta->seccion?->slug;

        // Construir el campo principal
        $field = match ($pregunta->tipo) {
            'area' => Textarea::make($statePath)
                ->rows(3)
                ->placeholder($humanPlaceholder),

            // imagen con estructura array → FileUpload múltiple con límite y diseño grid compacto
            'imagen' => $pregunta->estructura === 'array'
                ? FileUpload::make($statePath)
                    ->multiple()
                    ->panelLayout('grid')
                    ->maxFiles($pregunta->max_items ?? null)
                    ->webp5Mb($contentDirectory, 'public')
                    ->orientImagesFromExif(false)
                    ->uploadingMessage('Subiendo imágenes...')
                    ->deletable(true)
                    ->openable()
                    ->downloadable()
                    ->helperText('Puedes subir múltiples imágenes'.($pregunta->max_items ? " (máx. {$pregunta->max_items})" : '').'. '.self::sugerenciaMedidaImagen($seccionSlug, $pregunta->label))
                : FileUpload::make($statePath)
                    ->webp5Mb($contentDirectory, 'public')
                    ->orientImagesFromExif(false)
                    ->uploadingMessage('Subiendo imagen...')
                    ->deletable(true)
                    ->openable()
                    ->helperText(self::sugerenciaMedidaImagen($seccionSlug, $pregunta->label)),

            'galeria' => FileUpload::make($statePath)
                ->multiple()
                ->panelLayout('grid')
                ->webp5Mb($contentDirectory, 'public')
                ->orientImagesFromExif(false)
                ->uploadingMessage('Subiendo imágenes...')
                ->deletable(true)
                ->openable()
                ->downloadable()
                ->helperText('Puedes subir múltiples imágenes. '.self::sugerenciaMedidaImagen($seccionSlug, $pregunta->label)),

            'color' => ColorPicker::make($statePath)
                ->helperText('Selecciona un color'),

            'icono' => IconPicker::make($statePath),

            'enlace' => TextInput::make($statePath)
                ->placeholder('https://ejemplo.com'),

            'grupo' => Repeater::make($statePath)
                ->schema(function () use ($pregunta, $contentDirectory, $seccionSlug) {
                    $children = self::asegurarSubcamposResponsive($pregunta);
                    if ($children->isEmpty() && in_array(strtolower($pregunta->label), ['imagenes', 'imagen', 'portada_imagenes', 'hero_imagenes'])) {
                        return self::camposFallbackResponsive($contentDirectory);
                    }

                    return self::construirEsquemaSubcampos($children, $contentDirectory, $seccionSlug);
                })
                ->itemLabel(fn (array $state): ?string => self::generarItemLabel($state))
                ->defaultItems($pregunta->estructura === 'objeto' ? 1 : 0)
                ->minItems(($pregunta->estructura === 'objeto' && $pregunta->requerida) ? 1 : 0)
                ->maxItems($pregunta->estructura === 'objeto' ? 1 : $pregunta->max_items)
                ->afterStateHydrated(function (Repeater $component, $state) use ($pregunta): void {
                    if ($pregunta->estructura === 'objeto' && empty($state)) {
                        $component->state([[]]);
                    }
                })
                ->validationMessages([
                    'max_items' => 'El campo :attribute no puede tener más de :max elementos.',
                    'min_items' => 'El campo :attribute debe tener al menos :min elementos.',
                ])
                ->addable($pregunta->estructura === 'array' ? true : fn (?array $state): bool => count($state ?? []) < 1)
                ->deletable($pregunta->estructura === 'array')
                ->reorderable($pregunta->estructura === 'array')
                ->collapsed($pregunta->estructura === 'array')
                ->collapsible()
                ->columnSpanFull()
                ->addActionLabel('+ Agregar '.$humanLabel)
                ->collapseAllAction(fn ($action) => $action->label('Colapsar todos'))
                ->expandAllAction(fn ($action) => $action->label('Expandir todos')),

            default => $pregunta->estructura === 'array'
                ? TagsInput::make($statePath)
                    ->placeholder('Escribe y presiona Enter para agregar...')
                    ->helperText('Puedes agregar múltiples elementos de texto.')
                    ->required((bool) $pregunta->requerida)
                : TextInput::make($statePath)
                    ->placeholder($humanPlaceholder),
        };

        // Aplicar propiedades comunes
        $field = $field
            ->label($humanLabel)
            ->required((bool) $pregunta->requerida);

        if ($humanAyuda) {
            if (in_array($pregunta->tipo, ['imagen', 'galeria'], true)) {
                $medida = self::sugerenciaMedidaImagen($seccionSlug, $pregunta->label);
                $field->helperText("{$humanAyuda} — {$medida}");
            } else {
                $field->helperText($humanAyuda);
            }
        }

        if ($pregunta->tipo === 'enlace' || $pregunta->tipo === 'grupo') {
            return $field;
        }

        // Filtros internos, tags o códigos numéricos no requieren botón de enlace
        $labelNorm = strtolower($pregunta->label);
        if (in_array($labelNorm, ['filtro_producto', 'filtro', 'idvideo', 'id_video', 'numero'])) {
            return $field;
        }

        // Colocar campo de texto y LinkPicker en la misma fila horizontal (8 cols input, 4 cols botón)
        return Grid::make(['default' => 1, 'md' => 12])
            ->schema([
                $field->columnSpan(['default' => 12, 'md' => 8]),
                LinkPicker::make($linkPath)->columnSpan(['default' => 12, 'md' => 4]),
            ])
            ->columnSpanFull();
    }

    public static function tiposPregunta(): array
    {
        return [
            'texto' => 'Texto corto',
            'area' => 'Texto largo (Área)',
            'imagen' => 'Imagen',
            'galeria' => 'Galería de imágenes',
            'color' => 'Selector de color',
            'icono' => 'Ícono (react-icons)',
            'enlace' => 'Enlace (URL)',
            'grupo' => 'Grupo (Conjunto de campos)',
        ];
    }

    public static function fuentes(): array
    {
        return [
            'Inter' => 'Inter',
            'Roboto' => 'Roboto',
            'Montserrat' => 'Montserrat',
            'Poppins' => 'Poppins',
            'Playfair Display' => 'Playfair Display',
            'Lora' => 'Lora',
            'Merriweather' => 'Merriweather',
            'Outfit' => 'Outfit',
            'Plus Jakarta Sans' => 'Plus Jakarta Sans',
        ];
    }

    public static function getIconOptions(): array
    {
        return [
            'Redes Sociales y Contacto' => [
                'FaWhatsapp' => 'FaWhatsapp (WhatsApp)',
                'FaInstagram' => 'FaInstagram (Instagram)',
                'FaFacebook' => 'FaFacebook (Facebook)',
                'FaTiktok' => 'FaTiktok (TikTok)',
                'FaYoutube' => 'FaYoutube (YouTube)',
                'FaXTwitter' => 'FaXTwitter (Twitter / X)',
                'FaEnvelope' => 'FaEnvelope (Correo / Email)',
                'FaPhone' => 'FaPhone (Teléfono)',
                'FaLocationDot' => 'FaLocationDot (Ubicación / Mapa)',
                'FaGlobe' => 'FaGlobe (Sitio Web / Global)',
                'FaHouseFlag' => 'FaHouseFlag (Tienda / Sede)',
                'FaStore' => 'FaStore (Local / Tienda)',
                'TbBrandWhatsapp' => 'TbBrandWhatsapp (WhatsApp Tabler)',
                'HiOutlineEnvelope' => 'HiOutlineEnvelope (Correo Heroicons)',
                'HiOutlinePhone' => 'HiOutlinePhone (Teléfono Heroicons)',
            ],
            'Comida, Pastelería y Repostería' => [
                'HiOutlineCake' => 'HiOutlineCake (Pastel / Torta)',
                'PiCakeBold' => 'PiCakeBold (Torta Phosphor)',
                'TbCake' => 'TbCake (Torta Cumpleaños)',
                'FaCookieBite' => 'FaCookieBite (Galleta)',
                'FaCookie' => 'FaCookie (Galleta Entera)',
                'FaIceCream' => 'FaIceCream (Helado)',
                'FaBreadSlice' => 'FaBreadSlice (Pan)',
                'FaCoffee' => 'FaCoffee (Café)',
                'FaMugHot' => 'FaMugHot (Taza Caliente)',
                'FaUtensils' => 'FaUtensils (Cubiertos / Menú)',
                'FaBurger' => 'FaBurger (Hamburguesa)',
                'FaPizzaSlice' => 'FaPizzaSlice (Pizza)',
                'FaBowlFood' => 'FaBowlFood (Plato de Comida)',
                'FaAppleWhole' => 'FaAppleWhole (Manzana / Saludable)',
                'FaWineGlass' => 'FaWineGlass (Copa / Vino)',
                'TbChefHat' => 'TbChefHat (Gorro de Chef)',
                'MdOutlineCake' => 'MdOutlineCake (Torta Material)',
                'MdOutlineFastfood' => 'MdOutlineFastfood (Comida Rápida)',
            ],
            'E-commerce, Compras y Ofertas' => [
                'FaShoppingCart' => 'FaShoppingCart (Carrito de Compras)',
                'FaShoppingBag' => 'FaShoppingBag (Bolsa de Compras)',
                'HiOutlineShoppingBag' => 'HiOutlineShoppingBag (Bolsa Heroicons)',
                'TbShoppingBag' => 'TbShoppingBag (Bolsa Tabler)',
                'FaTag' => 'FaTag (Etiqueta / Precio)',
                'FaTags' => 'FaTags (Etiquetas)',
                'FaCreditCard' => 'FaCreditCard (Tarjeta de Crédito)',
                'FaMoneyBillWave' => 'FaMoneyBillWave (Dinero / Efectivo)',
                'FaGift' => 'FaGift (Regalo / Promoción)',
                'FaReceipt' => 'FaReceipt (Recibo / Factura)',
                'FaPercent' => 'FaPercent (Descuento %)',
                'TbDiscount' => 'TbDiscount (Descuento Tabler)',
                'FaBoxOpen' => 'FaBoxOpen (Caja Abierta)',
                'FaCoins' => 'FaCoins (Monedas / Puntos)',
                'PiStorefrontBold' => 'PiStorefrontBold (Fachada Tienda)',
                'MdOutlinePayments' => 'MdOutlinePayments (Pagos)',
                'MdOutlineDiscount' => 'MdOutlineDiscount (Descuento Material)',
                'HiOutlineTag' => 'HiOutlineTag (Etiqueta Heroicons)',
                'HiOutlineGift' => 'HiOutlineGift (Regalo Heroicons)',
                'PiHandbagBold' => 'PiHandbagBold (Bolso / Compra)',
            ],
            'Envíos, Logística y Horarios' => [
                'TbTruckDelivery' => 'TbTruckDelivery (Delivery / Envío)',
                'FaTruck' => 'FaTruck (Camión de Envío)',
                'FaTruckFast' => 'FaTruckFast (Envío Rápido Express)',
                'MdOutlineLocalShipping' => 'MdOutlineLocalShipping (Envío Local)',
                'FaClock' => 'FaClock (Tiempo / Horario)',
                'FaCalendarDays' => 'FaCalendarDays (Calendario / Fechas)',
                'FaShieldHalved' => 'FaShieldHalved (Seguridad / Garantía)',
                'MdOutlineVerified' => 'MdOutlineVerified (Verificado)',
                'TbRosetteDiscountCheck' => 'TbRosetteDiscountCheck (Garantía Calidad)',
                'FaBox' => 'FaBox (Paquete)',
                'TbPackage' => 'TbPackage (Paquete Tabler)',
                'FaRoute' => 'FaRoute (Ruta / En Tránsito)',
                'FaMapPin' => 'FaMapPin (Punto Mapa)',
                'HiOutlineShieldCheck' => 'HiOutlineShieldCheck (Escudo Seguro)',
                'HiOutlineClock' => 'HiOutlineClock (Horario Heroicons)',
            ],
            'Calidad, Badges y Reacciones' => [
                'PiPaintBrushHouseholdBold' => 'PiPaintBrushHouseholdBold (Diseño / Personalizado)',
                'FaStar' => 'FaStar (Estrella Rellena)',
                'FaRegStar' => 'FaRegStar (Estrella Borde)',
                'FaHeart' => 'FaHeart (Corazón Relleno)',
                'FaRegHeart' => 'FaRegHeart (Corazón Borde)',
                'FaAward' => 'FaAward (Premio / Reconocimiento)',
                'FaMedal' => 'FaMedal (Medalla)',
                'FaCircleCheck' => 'FaCircleCheck (Check / Correcto)',
                'FaThumbsUp' => 'FaThumbsUp (Me Gusta / Recomendado)',
                'FaCrown' => 'FaCrown (Premium / VIP)',
                'TbSparkles' => 'TbSparkles (Especial / Brillo)',
                'HiOutlineSparkles' => 'HiOutlineSparkles (Brillo Heroicons)',
                'FaGem' => 'FaGem (Joya / Calidad)',
                'FaCertificate' => 'FaCertificate (Certificado)',
                'FaWrench' => 'FaWrench (Servicio / Soporte)',
                'FaFire' => 'FaFire (Popular / En Tendencia)',
            ],
            'Interfaz y Navegación' => [
                'FaMagnifyingGlass' => 'FaMagnifyingGlass (Buscar / Lupa)',
                'FaUser' => 'FaUser (Usuario / Cuenta)',
                'FaRegUser' => 'FaRegUser (Usuario Borde)',
                'FaBars' => 'FaBars (Menú Hamburguesa)',
                'FaXmark' => 'FaXmark (Cerrar / X)',
                'FaChevronDown' => 'FaChevronDown (Flecha Abajo)',
                'FaChevronRight' => 'FaChevronRight (Flecha Derecha)',
                'FaChevronLeft' => 'FaChevronLeft (Flecha Izquierda)',
                'FaChevronUp' => 'FaChevronUp (Flecha Arriba)',
                'FaArrowRight' => 'FaArrowRight (Flecha Continuar)',
                'FaPlus' => 'FaPlus (Agregar / Más)',
                'FaMinus' => 'FaMinus (Quitar / Menos)',
                'FaTrash' => 'FaTrash (Eliminar / Basura)',
                'FaPenToSquare' => 'FaPenToSquare (Editar)',
                'FaFilter' => 'FaFilter (Filtrar)',
                'FaShareNodes' => 'FaShareNodes (Compartir)',
                'FaCircleInfo' => 'FaCircleInfo (Información)',
                'FaCircleQuestion' => 'FaCircleQuestion (Pregunta / Ayuda)',
                'FaEye' => 'FaEye (Ver / Previsualizar)',
                'FaLock' => 'FaLock (Bloqueado / Candado)',
            ],
            'Negocios y Soporte' => [
                'FaChartLine' => 'FaChartLine (Crecimiento / Ventas)',
                'FaBriefcase' => 'FaBriefcase (Portafolio / Negocios)',
                'FaBuilding' => 'FaBuilding (Empresa / Edificio)',
                'FaHandshake' => 'FaHandshake (Trato / Alianza)',
                'FaUsers' => 'FaUsers (Equipo / Clientes)',
                'FaBullhorn' => 'FaBullhorn (Anuncios / Novedades)',
                'FaHeadphones' => 'FaHeadphones (Audífonos / Soporte)',
                'MdOutlineSupportAgent' => 'MdOutlineSupportAgent (Agente de Soporte)',
            ],
        ];
    }

    public static function redesSocialesSection(): Section
    {
        return Section::make('Redes Sociales')
            ->icon('heroicon-o-share')
            ->description('Enlaces a los perfiles oficiales de redes sociales para el pie de página, cabecera y barra lateral.')
            ->collapsible()
            ->schema([
                Toggle::make('estilos.barra_lateral_redes.activo')
                    ->label('Mostrar barra lateral flotante de redes sociales (Borde Izquierdo)')
                    ->helperText('Muestra una barra fija en el borde izquierdo con acceso directo a Instagram, Facebook, WhatsApp y TikTok consumiendo el color principal.')
                    ->default(true),
                Grid::make(3)->schema([
                    TextInput::make('estilos.redes_sociales.facebook')
                        ->label('Facebook')
                        ->prefixIcon('heroicon-m-globe-alt')
                        ->placeholder('https://facebook.com/tu-pagina'),
                    TextInput::make('estilos.redes_sociales.instagram')
                        ->label('Instagram')
                        ->prefixIcon('heroicon-m-camera')
                        ->placeholder('https://instagram.com/tu-usuario'),
                    TextInput::make('estilos.redes_sociales.tiktok')
                        ->label('TikTok')
                        ->prefixIcon('heroicon-m-video-camera')
                        ->placeholder('https://tiktok.com/@tu-usuario'),
                    TextInput::make('estilos.redes_sociales.whatsapp')
                        ->label('WhatsApp (Número o Enlace)')
                        ->prefixIcon('heroicon-m-chat-bubble-left-right')
                        ->placeholder('916628409 o https://wa.me/...'),
                    TextInput::make('estilos.redes_sociales.youtube')
                        ->label('YouTube')
                        ->prefixIcon('heroicon-m-play-circle')
                        ->placeholder('https://youtube.com/@tu-canal'),
                    TextInput::make('estilos.redes_sociales.twitter')
                        ->label('X (Twitter)')
                        ->prefixIcon('heroicon-m-hashtag')
                        ->placeholder('https://x.com/tu-usuario'),
                ]),
            ])
            ->columnSpanFull();
    }

    public static function metodosPagoSection(): Section
    {
        return Section::make('Métodos de Pago y Carrito de Compras')
            ->icon('heroicon-o-credit-card')
            ->description('Configura los métodos de pago mostrados en el carrito lateral (Transferencia y YAPE QR) y las insignias del pie de página.')
            ->collapsible()
            ->schema([
                CheckboxList::make('estilos.metodos_pago')
                    ->label('Insignias de pago aceptadas (Pie de página)')
                    ->options([
                        'visa' => 'Visa',
                        'mastercard' => 'Mastercard',
                        'amex' => 'American Express',
                        'diners' => 'Diners Club',
                        'discover' => 'Discover',
                        'paypal' => 'PayPal',
                        'apple_pay' => 'Apple Pay',
                        'google_pay' => 'Google Pay',
                        'amazon_pay' => 'Amazon Pay',
                        'shop_pay' => 'Shop Pay',
                        'yape' => 'Yape',
                        'plin' => 'Plin',
                        'efectivo' => 'Pago Contraentrega / Efectivo',
                        'transferencia' => 'Transferencia Bancaria',
                    ])
                    ->columns([
                        'default' => 2,
                        'sm' => 3,
                        'md' => 4,
                        'lg' => 6,
                    ])
                    ->default(['visa', 'mastercard', 'amex', 'paypal', 'apple_pay', 'google_pay', 'yape', 'plin']),

                Section::make('Método 1: Transferencia / Depósito Bancario en Carrito')
                    ->description('Muestra tarjetas oscuras con número de cuenta corriente, CCI y banco para que el cliente deposite.')
                    ->collapsible()
                    ->schema([
                        Toggle::make('estilos.metodos_pago_carrito.transferencia.activo')
                            ->label('Habilitar Transferencia Bancaria en el Carrito')
                            ->helperText('Si se desactiva o no tiene cuentas, no se mostrará esta opción en el carrito.')
                            ->default(true),

                        Grid::make(2)->schema([
                            TextInput::make('estilos.metodos_pago_carrito.transferencia.titulo')
                                ->label('Título de la opción')
                                ->default('Transferencia / Deposito Bancario')
                                ->placeholder('Ej. Transferencia / Deposito Bancario'),

                            TextInput::make('estilos.metodos_pago_carrito.transferencia.descripcion')
                                ->label('Subtítulo o Instrucción')
                                ->default('Realiza tu pago directamente desde tu cuenta bancaria,')
                                ->placeholder('Ej. Realiza tu pago directamente desde tu cuenta bancaria,'),
                        ]),

                        Repeater::make('estilos.cuentas_pago')
                            ->label('Cuentas Bancarias Disponibles')
                            ->defaultItems(0)
                            ->helperText('Agrega las cuentas donde tus clientes pueden depositar (ej. BCP, Interbank, BBVA).')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('label')
                                        ->label('Tipo de cuenta')
                                        ->placeholder('Ej. Cuenta corriente / Cuenta interbancaria')
                                        ->required(),
                                    TextInput::make('metodo_pago')
                                        ->label('Banco / Moneda')
                                        ->placeholder('Ej. BCP en nuevo soles / Interbank')
                                        ->required(),
                                    TextInput::make('info')
                                        ->label('Número de Cuenta / CCI')
                                        ->placeholder('Ej. 1917358439064')
                                        ->required(),
                                ]),
                            ])
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => (filled($state['metodo_pago'] ?? null) || filled($state['label'] ?? null)) ? (($state['label'] ?? '').' | '.($state['metodo_pago'] ?? '').' — '.($state['info'] ?? '')) : null)
                            ->columnSpanFull(),
                    ]),

                Section::make('Método 2: Pago con QR YAPE en Carrito')
                    ->description('Muestra el código QR de Yape, el número telefónico y las instrucciones para enviar el comprobante.')
                    ->collapsible()
                    ->schema([
                        Toggle::make('estilos.metodos_pago_carrito.yape.activo')
                            ->label('Habilitar Pago con QR YAPE en el Carrito')
                            ->helperText('Si se desactiva o no tiene celular/QR, no se mostrará esta opción en el carrito.')
                            ->default(true),

                        Grid::make(2)->schema([
                            TextInput::make('estilos.metodos_pago_carrito.yape.titulo')
                                ->label('Título de la opción')
                                ->default('Pago con QR YAPE')
                                ->placeholder('Ej. Pago con QR YAPE'),

                            TextInput::make('estilos.metodos_pago_carrito.yape.numero')
                                ->label('Número de celular YAPE')
                                ->placeholder('Ej. 990096126 o 990 096 126')
                                ->helperText('Número editable según el celular del negocio.')
                                ->prefixIcon('heroicon-m-phone'),

                            TextInput::make('estilos.metodos_pago_carrito.yape.titular')
                                ->label('Nombre del titular de la cuenta YAPE (Opcional)')
                                ->placeholder('Ej. Mi Empresa S.A.C.'),

                            TextInput::make('estilos.metodos_pago_carrito.yape.instruccion')
                                ->label('Instrucción junto al QR')
                                ->default('Ingrese a YAPE y escanee este QR')
                                ->placeholder('Ej. Ingrese a YAPE y escanee este QR'),

                            FileUpload::make('estilos.metodos_pago_carrito.yape.qr_imagen')
                                ->label('Imagen del Código QR de YAPE')
                                ->image()
                                ->disk('public')
                                ->directory('sites/pagos/qr')
                                ->visibility('public')
                                ->openable()
                                ->downloadable()
                                ->helperText('📐 Medida óptima: 500 × 500 px (1:1, código QR legible). PNG/WebP, máx. 5 MB.')
                                ->columnSpanFull(),

                            TextInput::make('estilos.metodos_pago_carrito.yape.mensaje_voucher')
                                ->label('Texto para confirmación por WhatsApp')
                                ->default('Enviar captura del depósito por WhatsApp al {numero}')
                                ->placeholder('Enviar captura del depósito por WhatsApp al {numero}')
                                ->helperText('Usa {numero} para reemplazarlo automáticamente por el celular configurado arriba.')
                                ->columnSpanFull(),
                        ]),
                    ]),
            ])
            ->columnSpanFull();
    }

    /**
     * Asegura o genera los sub-campos responsive (Imagen_pc, Imagen_tablet, Imagen_cel)
     * para preguntas de tipo grupo dedicadas a imágenes.
     */
    public static function asegurarSubcamposResponsive(Pregunta $pregunta): mixed
    {
        $children = $pregunta->children;
        if ((! $children || $children->isEmpty()) && isset($pregunta->id)) {
            $children = Pregunta::where('parent_id', $pregunta->id)->orderBy('orden')->get();
        }

        if (($children->isEmpty() || ! $children) && in_array(strtolower($pregunta->label), ['imagenes', 'imagen', 'portada_imagenes', 'hero_imagenes'])) {
            if (isset($pregunta->id) && $pregunta->id) {
                $subCampos = [
                    ['label' => 'Imagen_pc', 'orden' => 1, 'ayuda' => 'Imagen para computadoras de escritorio (Recomendado 1920x800 o proporción panorámica).'],
                    ['label' => 'Imagen_tablet', 'orden' => 2, 'ayuda' => 'Imagen para tablets (Recomendado 1024x600 o proporción estándar).'],
                    ['label' => 'Imagen_cel', 'orden' => 3, 'ayuda' => 'Imagen para celulares (Recomendado 768x800 o proporción vertical).'],
                ];

                foreach ($subCampos as $sc) {
                    Pregunta::firstOrCreate(
                        [
                            'parent_id' => $pregunta->id,
                            'label'     => $sc['label'],
                        ],
                        [
                            'plantilla_id' => $pregunta->plantilla_id,
                            'seccion_id'   => $pregunta->seccion_id,
                            'tipo'         => 'imagen',
                            'estructura'   => 'objeto',
                            'orden'        => $sc['orden'],
                            'requerida'    => false,
                            'ayuda'        => $sc['ayuda'],
                        ]
                    );
                }

                $children = Pregunta::where('parent_id', $pregunta->id)->orderBy('orden')->get();
            }
        }

        return $children ?? collect();
    }

    /**
     * @return array<int, Component>
     */
    public static function camposFallbackResponsive(mixed $contentDirectory): array
    {
        return [
            Grid::make(['default' => 1, 'md' => 3])
                ->schema([
                    FileUpload::make('Imagen_pc')
                        ->label('🖥️ Desktop / PC')
                        ->webp5Mb($contentDirectory, 'public')
                        ->orientImagesFromExif(false)
                        ->uploadingMessage('Subiendo imagen...')
                        ->deletable(true)
                        ->openable()
                        ->downloadable()
                        ->helperText('📐 Panorámica 1920 × 800 px • WebP, máx. 5 MB.'),

                    FileUpload::make('Imagen_tablet')
                        ->label('📱 Tablet')
                        ->webp5Mb($contentDirectory, 'public')
                        ->orientImagesFromExif(false)
                        ->uploadingMessage('Subiendo imagen...')
                        ->deletable(true)
                        ->openable()
                        ->downloadable()
                        ->helperText('📐 Estándar 1024 × 600 px • WebP, máx. 5 MB.'),

                    FileUpload::make('Imagen_cel')
                        ->label('📲 Celular / Móvil')
                        ->webp5Mb($contentDirectory, 'public')
                        ->orientImagesFromExif(false)
                        ->uploadingMessage('Subiendo imagen...')
                        ->deletable(true)
                        ->openable()
                        ->downloadable()
                        ->helperText('📐 Vertical 768 × 800 px • WebP, máx. 5 MB.'),
                ])
                ->columnSpanFull(),
        ];
    }

    /**
     * Construye un esquema de alta densidad para subcampos de un grupo o repetidor,
     * agrupando imágenes responsivas (PC, tablet, celular) en un triplete horizontal (Grid 3 cols).
     *
     * @return array<int, Component>
     */
    private static function construirEsquemaSubcampos(Collection $children, mixed $contentDirectory, ?string $seccionSlug = null): array
    {
        $responsiveLabels = ['imagen_pc', 'imagen_tablet', 'imagen_cel'];

        $responsiveChildren = $children->filter(fn (Pregunta $c) => in_array(strtolower($c->label), $responsiveLabels))->sortBy('orden');
        $otherChildren = $children->reject(fn (Pregunta $c) => in_array(strtolower($c->label), $responsiveLabels))->sortBy('orden');

        $components = [];

        // 1. Triplete Responsivo en Grilla de 3 columnas (Desktop / Tablet / Celular)
        if ($responsiveChildren->isNotEmpty()) {
            $responsiveFields = $responsiveChildren->map(function (Pregunta $child) use ($contentDirectory) {
                $childPath = $child->label;
                $label = match (strtolower($child->label)) {
                    'imagen_pc' => '🖥️ Desktop / PC',
                    'imagen_tablet' => '📱 Tablet',
                    'imagen_cel' => '📲 Celular / Móvil',
                    default => $child->label,
                };

                $medidaResponsive = match (strtolower($child->label)) {
                    'imagen_pc' => '📐 WebFull 1920 × 1000 px (dejar margen seguro en bordes) • WebP, máx. 5 MB',
                    'imagen_tablet' => '📐 Estándar 1024 × 600 px • WebP, máx. 5 MB',
                    'imagen_cel' => '📐 Vertical 768 × 800 px • WebP, máx. 5 MB',
                    default => 'WebP, máx. 5 MB',
                };

                $field = FileUpload::make($childPath)
                    ->label($label)
                    ->webp5Mb($contentDirectory, 'public')
                    ->orientImagesFromExif(false)
                    ->uploadingMessage('Subiendo imagen...')
                    ->deletable(true)
                    ->openable()
                    ->downloadable()
                    ->helperText($child->ayuda ? "{$child->ayuda} — {$medidaResponsive}" : $medidaResponsive);

                return $field->required((bool) $child->requerida);
            })->all();

            $components[] = Grid::make(['default' => 1, 'md' => count($responsiveFields)])
                ->schema($responsiveFields)
                ->columnSpanFull();
        }

        // 2. Mapear los demás campos (textos, áreas, grupos anidados, etc.)
        $normalFields = [];
        foreach ($otherChildren as $child) {
            $childPath = $child->label;
            $humanChildLabel = self::formatearLabelHumano($child->label);
            $humanChildAyuda = self::formatearAyudaHumana($child->label, $child->ayuda);
            $humanChildPlaceholder = self::formatearPlaceholderHumano($child->label, null);

            $subField = match ($child->tipo) {
                'area' => Textarea::make($childPath)->rows(2)->placeholder($humanChildPlaceholder),
                'imagen' => $child->estructura === 'array'
                    ? FileUpload::make($childPath)->multiple()->panelLayout('grid')->maxFiles($child->max_items ?? null)->webp5Mb($contentDirectory, 'public')->orientImagesFromExif(false)->uploadingMessage('Subiendo imágenes...')->deletable(true)->openable()->downloadable()->helperText(self::sugerenciaMedidaImagen($seccionSlug, $child->label))
                    : FileUpload::make($childPath)->webp5Mb($contentDirectory, 'public')->orientImagesFromExif(false)->uploadingMessage('Subiendo imagen...')->deletable(true)->openable()->downloadable()->helperText(self::sugerenciaMedidaImagen($seccionSlug, $child->label)),
                'galeria' => FileUpload::make($childPath)->multiple()->panelLayout('grid')->webp5Mb($contentDirectory, 'public')->orientImagesFromExif(false)->uploadingMessage('Subiendo imágenes...')->deletable(true)->openable()->downloadable()->helperText(self::sugerenciaMedidaImagen($seccionSlug, $child->label)),
                'color' => ColorPicker::make($childPath),
                'icono' => IconPicker::make($childPath),
                'enlace' => TextInput::make($childPath)->placeholder('https://ejemplo.com'),

                // Sub-grupo anidado
                'grupo' => Repeater::make($childPath)
                    ->schema(function () use ($child, $contentDirectory, $seccionSlug) {
                        $grandChildren = self::asegurarSubcamposResponsive($child);
                        if ($grandChildren->isEmpty() && in_array(strtolower($child->label), ['imagenes', 'imagen', 'portada_imagenes', 'hero_imagenes'])) {
                            return self::camposFallbackResponsive($contentDirectory);
                        }

                        return self::construirEsquemaSubcampos($grandChildren, $contentDirectory, $seccionSlug);
                    })
                    ->label(match ($child->label) {
                        'Imagenes' => 'Imágenes de Portada / Banner',
                        default => $humanChildLabel,
                    })
                    ->itemLabel(fn (array $state): ?string => self::generarItemLabel($state))
                    ->defaultItems($child->estructura === 'objeto' ? 1 : 0)
                    ->minItems(($child->estructura === 'objeto' && $child->requerida) ? 1 : 0)
                    ->maxItems($child->estructura === 'objeto' ? 1 : $child->max_items)
                    ->collapsible()
                    ->collapsed($child->estructura === 'array')
                    ->addable($child->estructura === 'array')
                    ->deletable($child->estructura === 'array')
                    ->reorderable($child->estructura === 'array')
                    ->columnSpanFull()
                    ->addActionLabel('+ Agregar '.$humanChildLabel)
                    ->collapseAllAction(fn ($action) => $action->label('Colapsar todos'))
                    ->expandAllAction(fn ($action) => $action->label('Expandir todos')),

                default => $child->estructura === 'array' ? TagsInput::make($childPath) : TextInput::make($childPath)->placeholder($humanChildPlaceholder),
            };

            if ($child->tipo !== 'grupo') {
                $subField->label($humanChildLabel);
            }
            if ($humanChildAyuda) {
                if (in_array($child->tipo, ['imagen', 'galeria'], true)) {
                    $medida = self::sugerenciaMedidaImagen($seccionSlug, $child->label);
                    $subField->helperText("{$humanChildAyuda} — {$medida}");
                } else {
                    $subField->helperText($humanChildAyuda);
                }
            }
            $subField->required((bool) $child->requerida);

            $normalFields[] = $subField;
        }

        if (! empty($normalFields)) {
            $components[] = Grid::make(['default' => 1, 'md' => count($normalFields) > 1 ? 2 : 1])
                ->schema($normalFields)
                ->columnSpanFull();
        }

        return $components;
    }

    /**
     * Devuelve la sugerencia de medida óptima en píxeles según el slug de sección y etiqueta del campo.
     */
    private static function sugerenciaMedidaImagen(?string $seccionSlug, ?string $label): string
    {
        $slug = strtolower(trim((string) $seccionSlug));
        $lbl = strtolower(trim((string) $label));

        if (str_contains($slug, 'sector')) {
            return '📐 Medida óptima: 900 × 900 px (1:1). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'galeria') || str_contains($lbl, 'galeria')) {
            return '📐 Medida óptima: 750 × 320 px (o 1500 × 640 px para Retina). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'marca') || str_contains($lbl, 'logo')) {
            return '📐 Medida óptima: 400 × 125 px (área visible 196 × 61 px, fondo transparente). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'oferta')) {
            return '📐 Medida óptima: 720 × 800 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'banerpie') || str_contains($slug, 'banner-pie') || str_contains($lbl, 'pie')) {
            return '📐 Medida óptima: 1920 × 385 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'sobrenosotros') || str_contains($slug, 'sobre-nosotros')) {
            return '📐 Medida óptima: 420 × 525 px (proporción 4:5). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'comocomprar') || str_contains($slug, 'como-comprar')) {
            return '📐 Medida óptima: 480 × 330 px (proporción 16:11). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'sede') || str_contains($slug, 'sucursal')) {
            return '📐 Medida óptima: 655 × 400 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'faq') || str_contains($slug, 'pregunta')) {
            return '📐 Medida óptima: 400 × 500 px (proporción 4:5). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'mision') || str_contains($slug, 'vision') || str_contains($lbl, 'mision') || str_contains($lbl, 'vision')) {
            return '📐 Medida óptima: 575 × 320 px (o 1150 × 640 px). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'elegirnos') || str_contains($slug, 'propuesta')) {
            return '📐 Medida óptima: 334 × 334 px (o 670 × 670 px, 1:1). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'nosotros') || str_contains($slug, 'historia')) {
            return '📐 Medida óptima: 1920 × 950 px (portada) o 575 × 320 px (tarjetas). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'proceso') || str_contains($lbl, 'proceso')) {
            return '📐 Medida óptima: 1920 × 495 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'video') || str_contains($lbl, 'soluciones')) {
            return '📐 Medida óptima: 1540 × 660 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'servicio')) {
            return '📐 Medida óptima: 1920 × 570 px (portada) o 800 × 600 px (4:3 en tarjetas). WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'contacto')) {
            return '📐 Medida óptima: 1920 × 540 px. WebP, máx. 5 MB.';
        }

        if (str_contains($slug, 'inicio') || str_contains($slug, 'hero') || str_contains($slug, 'banner') || str_contains($lbl, 'banner')) {
            return '📐 Medida óptima: 1376 × 768 px (16:9) o 1920 × 1080 px. WebP, máx. 5 MB.';
        }

        return '📐 Medida recomendada: 1200 × 800 px. WebP, máx. 5 MB.';
    }

    /**
     * Extrae de forma segura un valor como texto plano, descartando arrays y objetos no convertibles.
     */
    private static function extraerTextoPlano(mixed $val): ?string
    {
        if (is_null($val)) {
            return null;
        }

        if (is_string($val) || is_numeric($val)) {
            $str = trim((string) $val);

            return $str !== '' ? $str : null;
        }

        return null;
    }

    /**
     * Genera un resumen inteligente para cabeceras de repeaters colapsados.
     */
    private static function generarItemLabel(array $state): ?string
    {
        $year = self::extraerTextoPlano($state['año'] ?? $state['ano'] ?? $state['anio'] ?? null);
        $title = self::extraerTextoPlano($state['Titulo'] ?? $state['titulo'] ?? $state['Label'] ?? $state['label'] ?? $state['nombre'] ?? $state['Nombre'] ?? $state['pregunta'] ?? $state['texto'] ?? $state['Texto'] ?? $state['Etiqueta'] ?? $state['Numero'] ?? null);

        if ($year && $title) {
            return "{$year} — " . Str::limit($title, 45);
        }

        $cifra = self::extraerTextoPlano($state['cifra'] ?? $state['Cifra'] ?? $state['numero'] ?? $state['Numero'] ?? null);
        $desc = self::extraerTextoPlano($state['descripcion'] ?? $state['Descripcion'] ?? null);
        if ($cifra && $desc) {
            return "{$cifra} — " . Str::limit($desc, 40);
        }

        if ($title && $desc && ! $year) {
            return "{$title} — " . Str::limit($desc, 35);
        }

        $platform = self::extraerTextoPlano($state['Plataforma'] ?? $state['plataforma'] ?? $state['Red'] ?? $state['red'] ?? null);
        if ($platform) {
            return "Red: {$platform}" . ($title ? " ({$title})" : '');
        }

        $sede = self::extraerTextoPlano($state['Sede'] ?? $state['sede'] ?? $state['Ciudad'] ?? $state['ciudad'] ?? null);
        $dir = self::extraerTextoPlano($state['Direccion'] ?? $state['direccion'] ?? null);
        if ($sede || $dir) {
            return "Sede: " . ($sede ?? $title ?? Str::limit($dir, 40));
        }

        $pct = self::extraerTextoPlano($state['Porcentaje'] ?? $state['porcentaje'] ?? null);
        if ($pct && $title) {
            return "{$title} ({$pct}%)";
        }

        if ($title) {
            return Str::limit($title, 55);
        }

        if (! empty($state['Imagen_pc'])) {
            $file = is_array($state['Imagen_pc']) ? array_values($state['Imagen_pc'])[0] : $state['Imagen_pc'];
            if (is_string($file)) {
                return 'Slide ('.basename($file).')';
            }
        }

        if (! empty($state['IdVideo']) && is_scalar($state['IdVideo'])) {
            return 'TikTok ID: '.$state['IdVideo'];
        }

        if (! empty($state['imagen'])) {
            $file = is_array($state['imagen']) ? array_values($state['imagen'])[0] : $state['imagen'];
            if (is_string($file)) {
                return 'Elemento ('.basename($file).')';
            }
        }

        return null;
    }

    /**
     * Traduce etiquetas crudas de base de datos a nombres legibles y profesionales.
     */
    private static function formatearLabelHumano(string $label): string
    {
        $norm = strtolower(trim($label));

        return match ($norm) {
            'filtro_producto', 'filtro' => 'Etiqueta o Categoría de Filtro',
            'idvideo', 'id_video' => 'ID Numérico del Video (TikTok)',
            'sub' => 'Subtítulo / Antetítulo',
            'titulo', 'título' => 'Título Principal',
            'subtitulo', 'sub_titulo' => 'Subtítulo',
            'parrafo', 'párrafo', 'descripcion', 'descripción' => 'Descripción / Párrafo',
            'boton' => 'Texto del Botón Principal',
            'boton1' => 'Texto del Primer Botón',
            'boton2' => 'Texto del Segundo Botón',
            'boton_texto' => 'Texto del Botón',
            'boton_enlace' => 'Enlace o URL del Botón',
            'badge', 'badge_destacado' => 'Insignia / Badge Destacado',
            'badge_texto' => 'Texto de la Insignia',
            'mensaje' => 'Mensaje de la Barra Superior',
            'accion' => 'Accesos Rápidos de Cabecera',
            'categorias' => 'Categorías Asociadas',
            'posicion' => 'Posición en el Mosaico',
            'cifra' => 'Cifra Numérica Destacada',
            'etiqueta' => 'Etiqueta de la Métrica',
            'mapa' => 'Enlace o Ubicación de Google Maps',
            'horarios' => 'Horario de Atención al Público',
            'direccion' => 'Dirección Física del Local',
            'pregunta' => 'Pregunta del Cliente',
            'respuesta' => 'Respuesta Informativa',
            'faqs' => 'Listado de Preguntas Frecuentes',
            'pasos' => 'Pasos de Compra / Cotización',
            'metricas' => 'Métricas e Indicadores Clave',
            'info' => 'Tarjetas de Información',
            'cards' => 'Tarjetas de Contenido',
            'imagen_pc' => '🖥️ Desktop / PC',
            'imagen_tablet' => '📱 Tablet',
            'imagen_cel' => '📲 Celular / Móvil',
            'año', 'ano' => 'Año / Hito Cronológico',
            'porcentaje' => 'Porcentaje (%)',
            'tarjetas_pago' => 'Tarjetas y Métodos de Pago',
            'redes' => 'Redes Sociales',
            'sedes' => 'Sedes y Sucursales',
            'historia' => 'Hitos de Historia',
            'mision/vision' => 'Misión y Visión',
            'valores' => 'Valores Corporativos',
            'elegirnos' => 'Propuesta de Valor',
            'servicio_detallado' => 'Servicios Detallados',
            'procesos' => 'Fases del Proceso',
            default => ucfirst(str_replace('_', ' ', $label)),
        };
    }

    /**
     * Provee texto de ayuda explicativo si el campo carece de descripción en la base de datos.
     */
    private static function formatearAyudaHumana(string $label, ?string $ayudaOriginal): ?string
    {
        if (filled($ayudaOriginal)) {
            return $ayudaOriginal;
        }

        $norm = strtolower(trim($label));

        return match ($norm) {
            'filtro_producto' => 'Escribe la etiqueta o categoría para filtrar productos en este bloque (ej. "liquidacion", "ofertas").',
            'idvideo', 'id_video' => 'Código numérico de la URL del video en TikTok (ej. 7661860945529933064).',
            'sub' => 'Texto introductorio en tamaño reducido ubicado justo encima del título principal.',
            'mensaje' => 'Frase publicitaria visible para todos los clientes en la barra superior de la tienda.',
            'categorias' => 'Presiona Enter tras cada término para asociar múltiples categorías.',
            'posicion' => 'Orden de aparición numérica dentro del mosaico de fotos.',
            'mapa' => 'Pega el enlace de Google Maps para abrir la ruta en el móvil del cliente.',
            default => null,
        };
    }

    /**
     * Provee un placeholder contextual y amigable según el tipo de campo.
     */
    private static function formatearPlaceholderHumano(string $label, ?string $placeholderOriginal): string
    {
        if (filled($placeholderOriginal)) {
            return $placeholderOriginal;
        }

        $norm = strtolower(trim($label));

        return match ($norm) {
            'filtro_producto' => 'Ej: liquidacion',
            'idvideo', 'id_video' => 'Ej: 7661860945529933064',
            'sub' => 'Ej: NUESTRA EMPRESA o CATÁLOGO EXCLUSIVO',
            'mensaje' => 'Ej: ¡Aprovecha hasta un 15% de descuento en pedidos hoy!',
            'boton', 'boton1' => 'Ej: Ver Catálogo, Cotizar Ahora',
            'boton2' => 'Ej: Más Información, Contáctanos',
            'mapa' => 'https://maps.google.com/?q=...',
            default => 'Ingresa el valor...',
        };
    }
}
