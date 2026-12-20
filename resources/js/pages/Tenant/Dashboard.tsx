import { Head, Link, router, usePage } from '@inertiajs/react'
import { useState } from 'react'
import {
    ArrowRight, Bath, BedDouble, CircleCheck, GitCompare, Mail, MapPin, Maximize2, Pencil,
    Search, SlidersHorizontal, Sparkles, User, X,
} from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { formatPrice, operationLabels } from '@/lib/listing'
import { ContactDetailModal } from '@/components/requests/ContactDetailModal'
import { ContactCard, VisitCard } from '@/components/requests/RequestCards'
import { VisitDetailModal } from '@/components/requests/VisitDetailModal'
import type { ContactItem, VisitItem } from '@/components/requests/types'
import type { SharedData } from '@/types'

interface Match {
    score: number
    total: number
    percent: number
    compatible: boolean
    matched: string[]
}

interface RecommendedListing {
    listing_id: string
    title: string
    operation_type: string
    property_type: string
    price: number
    currency: string
    bedrooms: number
    bathrooms: number
    covered_m2: number
    total_m2: number | null
    neighborhood_name?: string | null
    city_name: string
    cover_image?: string | null
    match: Match | null
}

interface TenantDashboardProps {
    firstName: string
    preferences: string[] | null
    recommended: RecommendedListing[]
    contacts: ContactItem[]
    visits: VisitItem[]
    examples: string[]
}

type PageProps = SharedData & { flash?: { success?: string | null } }

const CONTAINER = 'mx-auto w-full max-w-[960px] px-6'

function Card({ children, className = '' }: { children: React.ReactNode; className?: string }) {
    return <div className={`rounded-[10px] border border-border bg-card ${className}`}>{children}</div>
}

export default function TenantDashboard({ firstName, preferences, recommended, contacts, visits, examples }: TenantDashboardProps) {
    const { auth, flash } = usePage<PageProps>().props
    const [query, setQuery] = useState('')
    const [closedFlash, setClosedFlash] = useState<unknown>(null)
    const success = flash?.success && closedFlash !== flash ? flash.success : null
    const [openContactId, setOpenContactId] = useState<string | null>(null)
    const [openVisitId, setOpenVisitId] = useState<string | null>(null)
    const openContact = contacts.find((contact) => contact.contact_id === openContactId) ?? null
    const openVisit = visits.find((visit) => visit.visit_id === openVisitId) ?? null

    const search = () => {
        const q = query.trim()
        router.get('/properties', q ? { q } : {})
    }

    const shortcuts = [
        { icon: SlidersHorizontal, title: 'Mis preferencias', text: 'Revisá o actualizá los criterios que usás para buscar.', href: '/preferences', action: 'Editar preferencias' },
        { icon: Search, title: 'Buscar propiedades', text: 'Explorá publicaciones disponibles en Villa Ángela.', href: '/properties', action: 'Ver propiedades' },
        { icon: GitCompare, title: 'Comparar propiedades', text: 'Compará propiedades seleccionadas por precio, ubicación y características.', href: '/compare', action: 'Ir a comparación' },
        { icon: Mail, title: 'Mis consultas', text: 'Revisá las consultas enviadas a publicaciones.', href: '/my-contact-requests', action: 'Ver consultas' },
    ]

    return (
        <>
            <Head title="Mi panel — BuProp" />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />

                <div className="w-full border-b border-border bg-card">
                    <nav className={`${CONTAINER} flex items-center gap-2 py-3 text-[13px]`}>
                        <Link href="/" className="text-primary hover:underline">Inicio</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <span className="font-medium text-[#0F172A]">Mi panel</span>
                    </nav>
                </div>

                <main className={`${CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    {success && (
                        <div className="flex items-center gap-3 rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-[14px] text-[#15803D]">
                            <CircleCheck className="h-4 w-4 shrink-0" />
                            <span className="flex-1">{success}</span>
                            <button type="button" onClick={() => setClosedFlash(flash)} aria-label="Cerrar" className="text-[#15803D]/70 hover:text-[#15803D]">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                    )}

                    {/* Saludo */}
                    <div className="flex flex-col gap-1.5">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-[26px] font-bold text-[#0F172A]">Hola, {firstName}.</h1>
                            <span className="inline-flex items-center gap-1.5 rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2.5 py-0.5 text-[12px] font-semibold text-primary">
                                <User className="h-3.5 w-3.5" />
                                Interesado
                            </span>
                        </div>
                        <p className="text-[14px] text-[#475569]">
                            Continuá buscando propiedades, revisá tus preferencias y seguí tus consultas desde un solo lugar.
                        </p>
                    </div>

                    {/* Búsqueda rápida en lenguaje natural (HU-008) */}
                    <Card className="flex flex-col gap-3 p-6">
                        <h2 className="text-[15px] font-semibold text-[#0F172A]">¿Qué propiedad estás buscando?</h2>
                        <form
                            className="flex flex-col gap-3 sm:flex-row"
                            onSubmit={e => { e.preventDefault(); search() }}
                        >
                            <label className="flex flex-1 items-center gap-2.5 rounded-[8px] border border-border bg-background px-3.5 py-2.5 focus-within:border-primary">
                                <Sparkles className="h-4 w-4 shrink-0 text-primary" />
                                <input
                                    value={query}
                                    onChange={e => setQuery(e.target.value)}
                                    placeholder={`Ej. ${examples[0] ?? 'Casa en alquiler con 2 dormitorios, patio y hasta AR$ 300.000'}`}
                                    className="flex-1 bg-transparent text-[14px] outline-none placeholder:text-muted-foreground"
                                />
                            </label>
                            <button type="submit" className="inline-flex items-center justify-center gap-2 rounded-[8px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                                <Search className="h-4 w-4" />
                                Buscar propiedades
                            </button>
                        </form>
                        <Link href="/properties" className="inline-flex w-fit items-center gap-1 text-[13px] text-primary hover:underline">
                            Usar filtros tradicionales <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </Card>

                    {/* Accesos */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {shortcuts.map(({ icon: Icon, title, text, href, action }) => (
                            <Card key={title} className="flex flex-col gap-2 p-4">
                                <span className="flex h-8 w-8 items-center justify-center rounded-[6px] bg-[#EEF2FF] text-primary">
                                    <Icon className="h-4 w-4" />
                                </span>
                                <h3 className="text-[14px] font-semibold text-[#0F172A]">{title}</h3>
                                <p className="flex-1 text-[12px] leading-relaxed text-[#475569]">{text}</p>
                                <Link href={href} className="w-fit rounded-[6px] bg-[#EEF2FF] px-3 py-1.5 text-[12px] font-semibold text-primary hover:bg-[#E0E7FF]">
                                    {action}
                                </Link>
                            </Card>
                        ))}
                    </div>

                    {/* Preferencias (HU-006) */}
                    <Card className="flex flex-col gap-3 p-5">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-[15px] font-semibold text-[#0F172A]">Tus preferencias de búsqueda</h2>
                            {preferences && (
                                <Link href="/preferences" className="inline-flex items-center gap-1.5 rounded-[6px] border border-border px-3 py-1.5 text-[12px] text-[#475569] hover:bg-muted">
                                    <Pencil className="h-3.5 w-3.5" /> Editar preferencias
                                </Link>
                            )}
                        </div>
                        {preferences ? (
                            <>
                                <div className="flex flex-wrap gap-2">
                                    {preferences.map(chip => (
                                        <span key={chip} className="rounded-full border border-border bg-[#F8FAFC] px-3 py-1 text-[12px] text-[#475569]">{chip}</span>
                                    ))}
                                </div>
                                <p className="text-[12px] text-[#94A3B8]">Podés modificar tus preferencias cuando quieras.</p>
                            </>
                        ) : (
                            <div className="flex flex-col items-start gap-3 rounded-[8px] bg-[#F8FAFC] p-4">
                                <p className="text-[13px] text-[#475569]">
                                    Todavía no cargaste preferencias de búsqueda. Cargar tus preferencias ayuda a mejorar futuras búsquedas y comparaciones.
                                </p>
                                <Link href="/preferences" className="rounded-[6px] bg-primary px-4 py-2 text-[13px] font-semibold text-primary-foreground hover:bg-primary/90">
                                    Cargar preferencias
                                </Link>
                            </div>
                        )}
                    </Card>

                    {/* Recomendadas (HU-006 CA4) */}
                    {preferences && (
                        <section className="flex flex-col gap-3">
                            <div>
                                <h2 className="text-[17px] font-semibold text-[#0F172A]">Propiedades para revisar</h2>
                                <p className="text-[13px] text-[#475569]">Estas propiedades coinciden con algunos de tus criterios de búsqueda.</p>
                            </div>
                            {recommended.length === 0 ? (
                                <Card className="p-5 text-[13px] text-[#475569]">
                                    Por ahora no hay publicaciones disponibles que coincidan con tus preferencias.{' '}
                                    <Link href="/properties" className="text-primary hover:underline">Ver todas las propiedades</Link>
                                </Card>
                            ) : (
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                    {recommended.map(listing => (
                                        <Card key={listing.listing_id} className="flex flex-col overflow-hidden">
                                            <div className="relative h-40 bg-muted">
                                                {listing.cover_image && (
                                                    <img src={listing.cover_image} alt={listing.title} className="h-full w-full object-cover" />
                                                )}
                                                <span className="absolute left-2.5 top-2.5 rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-primary">
                                                    {operationLabels[listing.operation_type] ?? listing.operation_type}
                                                </span>
                                                <span className="absolute bottom-2.5 left-2.5 rounded-[6px] bg-[#0F172A]/85 px-2.5 py-1 text-[14px] font-bold text-white">
                                                    {formatPrice(listing.price, listing.currency, listing.operation_type)}
                                                </span>
                                            </div>
                                            <div className="flex flex-1 flex-col gap-2 p-3.5">
                                                <h3 className="line-clamp-1 text-[14px] font-semibold text-[#0F172A]">{listing.title}</h3>
                                                <span className="flex items-center gap-1 text-[12px] text-[#94A3B8]">
                                                    <MapPin className="h-3.5 w-3.5" />
                                                    {listing.neighborhood_name ?? listing.city_name}
                                                </span>
                                                <div className="flex gap-3 text-[12px] text-[#475569]">
                                                    <span className="flex items-center gap-1"><BedDouble className="h-3.5 w-3.5" />{listing.bedrooms} dorm.</span>
                                                    <span className="flex items-center gap-1"><Bath className="h-3.5 w-3.5" />{listing.bathrooms} {listing.bathrooms === 1 ? 'baño' : 'baños'}</span>
                                                    <span className="flex items-center gap-1"><Maximize2 className="h-3.5 w-3.5" />{Number(listing.total_m2 ?? listing.covered_m2)} m²</span>
                                                </div>
                                                <div className="mt-auto flex items-center justify-between gap-2 pt-1">
                                                    {/* Las recomendadas siempre están disponibles (Fig. 21) */}
                                                    <span className="rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[11px] font-semibold text-[#15803D]">
                                                        Disponible
                                                    </span>
                                                    <Link href={`/properties/${listing.listing_id}`} className="rounded-[6px] bg-primary px-3 py-1.5 text-[12px] font-semibold text-primary-foreground hover:bg-primary/90">
                                                        Ver propiedad
                                                    </Link>
                                                </div>
                                            </div>
                                        </Card>
                                    ))}
                                </div>
                            )}
                        </section>
                    )}

                    {/* Consultas recientes */}
                    <section id="consultas" className="flex flex-col gap-3">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-[17px] font-semibold text-[#0F172A]">Consultas recientes</h2>
                            <Link href="/my-contact-requests" className="text-[13px] text-primary hover:underline">Ver todas las consultas →</Link>
                        </div>
                        {contacts.length === 0 ? (
                            <Card className="p-5 text-[13px] text-[#475569]">
                                Todavía no enviaste consultas. Cuando contactes una publicación, la consulta aparecerá en esta sección.
                            </Card>
                        ) : contacts.map(contact => (
                            <ContactCard key={contact.contact_id} contact={contact} mode="tenant" onOpen={() => setOpenContactId(contact.contact_id)} />
                        ))}
                    </section>

                    {/* Solicitudes de visita */}
                    <section className="flex flex-col gap-3">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-[17px] font-semibold text-[#0F172A]">Solicitudes de visita</h2>
                            <Link href="/my-visit-requests" className="text-[13px] text-primary hover:underline">Ver todas las solicitudes →</Link>
                        </div>
                        {visits.length === 0 ? (
                            <Card className="p-5 text-[13px] text-[#475569]">
                                Todavía no solicitaste visitas. Cuando solicites visitar una propiedad, la solicitud aparecerá en esta sección.
                            </Card>
                        ) : visits.map(visit => (
                            <VisitCard key={visit.visit_id} visit={visit} mode="tenant" onOpen={() => setOpenVisitId(visit.visit_id)} />
                        ))}
                    </section>
                </main>

                <PublicFooter />
            </div>

            <ContactDetailModal contact={openContact} mode="tenant" onClose={() => setOpenContactId(null)} />
            <VisitDetailModal visit={openVisit} mode="tenant" onClose={() => setOpenVisitId(null)} />
        </>
    )
}
