import { Head, Link, router, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import {
    Building2, CalendarDays, CircleCheck, CircleHelp, Clock, LayoutList, Mail, Plus, Search, X,
} from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'
import { ListingSubmittedModal } from '@/components/listings/ListingSubmittedModal'
import { formatDate, formatDateTime, formatPrice, operationLabels, timeSlotLabels } from '@/lib/listing'
import type { SharedData } from '@/types'

interface ListingRow {
    listing_id: string
    title: string
    operation_type: string
    price: number
    currency: string
    location: string | null
    moderation_status: string
    created_at: string | null
    contacts_count: number
    visits_count: number
}

interface Paginated<T> {
    data: T[]
    current_page: number
    last_page: number
    total: number
    links: Array<{ url: string | null; label: string; active: boolean }>
}

interface RecentContact {
    contact_id: string
    requester_name: string
    property_title: string
    message: string
    created_at: string | null
}

interface RecentVisit {
    visit_id: string
    requester_name: string
    property_title: string
    preferred_date: string | null
    preferred_time_slot: string
    preferred_time: string | null
}

interface Filters {
    search: string
    status: string
    operation: string
}

interface PublisherDashboardProps {
    publisher: { type: 'agency' | 'owner'; label: string }
    stats: { total: number; in_review: number; published: number; rejected: number }
    listings: Paginated<ListingRow>
    filters: Filters
    recentContacts: RecentContact[]
    recentVisits: RecentVisit[]
}

type PageProps = SharedData & {
    flash?: { submittedListing?: { listing_id: string; title: string } | null; success?: string | null }
}

const CONTAINER = 'mx-auto w-full max-w-[1200px] px-6'

export default function PublisherDashboard({
    publisher, stats, listings, filters, recentContacts, recentVisits,
}: PublisherDashboardProps) {
    const { auth, flash } = usePage<PageProps>().props
    // El modal se abre con el flash de "enviada a revisión" y se cierra recordando ese flash.
    const [closedFlash, setClosedFlash] = useState<unknown>(null)
    const submittedTitle = flash?.submittedListing && closedFlash !== flash ? flash.submittedListing.title : null
    const successMessage = flash?.success && closedFlash !== flash ? flash.success : null
    const [search, setSearch] = useState(filters.search)
    const firstRender = useRef(true)

    const applyFilters = (changes: Partial<Filters>) => {
        const next = { ...filters, search, ...changes }
        const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== ''))
        router.get('/dashboard', query, { preserveState: true, preserveScroll: true, replace: true })
    }

    // Búsqueda con espera para no recargar en cada tecla.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false
            return
        }
        const timeout = setTimeout(() => applyFilters({ search }), 350)
        return () => clearTimeout(timeout)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search])

    const hasFilters = filters.search !== '' || filters.status !== '' || filters.operation !== ''

    const statCards = [
        { label: 'Publicaciones totales', value: stats.total, icon: LayoutList, tone: 'bg-[#EEF2FF] text-primary' },
        { label: 'En revisión', value: stats.in_review, icon: Clock, tone: 'bg-[#FEF3C7] text-[#B45309]' },
        { label: 'Aprobadas', value: stats.published, icon: CircleCheck, tone: 'bg-[#DCFCE7] text-[#15803D]' },
        { label: 'Rechazadas', value: stats.rejected, icon: CircleHelp, tone: 'bg-[#FEE2E2] text-[#DC2626]' },
    ]

    return (
        <>
            <Head title="Panel de publicaciones — BuProp" />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />

                <div className="w-full border-b border-border bg-card">
                    <nav className={`${CONTAINER} flex items-center gap-2 py-3 text-[13px]`}>
                        <Link href="/" className="text-primary hover:underline">Inicio</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <span className="font-medium text-[#0F172A]">Panel de publicaciones</span>
                    </nav>
                </div>

                <main className={`${CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    {successMessage && (
                        <div className="flex items-center gap-3 rounded-[10px] border border-[#BBF7D0] bg-[#F0FDF4] px-4 py-3 text-[14px] text-[#15803D]">
                            <CircleCheck className="h-4 w-4 shrink-0" />
                            <span className="flex-1">{successMessage}</span>
                            <button type="button" onClick={() => setClosedFlash(flash)} aria-label="Cerrar" className="text-[#15803D]/70 hover:text-[#15803D]">
                                <X className="h-4 w-4" />
                            </button>
                        </div>
                    )}
                    {/* Encabezado */}
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="flex flex-col gap-1.5">
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-[26px] font-bold text-[#0F172A]">Panel de publicaciones</h1>
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2.5 py-0.5 text-[12px] font-semibold text-primary">
                                    <Building2 className="h-3.5 w-3.5" />
                                    {publisher.label}
                                </span>
                            </div>
                            <p className="text-[14px] text-[#475569]">
                                Gestioná tus propiedades publicadas, revisá su estado y consultá los contactos recibidos.
                            </p>
                        </div>
                        <Link
                            href="/publicar"
                            className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90"
                        >
                            <Plus className="h-4 w-4" />
                            Crear publicación
                        </Link>
                    </div>

                    {/* Métricas */}
                    <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                        {statCards.map(({ label, value, icon: Icon, tone }) => (
                            <div key={label} className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-5">
                                <div className="flex items-start justify-between">
                                    <span className={`flex h-10 w-10 items-center justify-center rounded-[10px] ${tone}`}>
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <span className="text-[30px] font-bold leading-none text-[#0F172A]">{value}</span>
                                </div>
                                <span className="text-[13px] text-[#334155]">{label}</span>
                            </div>
                        ))}
                    </div>

                    {/* Filtros */}
                    <div className="flex flex-wrap items-center gap-3 rounded-[12px] border border-border bg-card p-4">
                        <label className="relative min-w-[220px] flex-1 sm:max-w-[260px]">
                            <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                            <input
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Buscar por título o dirección..."
                                aria-label="Buscar por título o dirección"
                                className="h-10 w-full rounded-[8px] border border-border bg-[#F8FAFC] pr-3 pl-9 text-[14px] outline-none focus:border-primary"
                            />
                        </label>
                        <select
                            value={filters.status}
                            onChange={(event) => applyFilters({ status: event.target.value })}
                            aria-label="Filtrar por estado"
                            className="h-10 rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]"
                        >
                            <option value="">Estado: Todas</option>
                            <option value="in_review">En revisión</option>
                            <option value="published">Aprobadas</option>
                            <option value="rejected">Rechazadas</option>
                        </select>
                        <select
                            value={filters.operation}
                            onChange={(event) => applyFilters({ operation: event.target.value })}
                            aria-label="Filtrar por operación"
                            className="h-10 rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]"
                        >
                            <option value="">Operación: Todas</option>
                            <option value="rent">Alquiler</option>
                            <option value="sale">Venta</option>
                        </select>
                        {hasFilters && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('')
                                    router.get('/dashboard', {}, { preserveScroll: true, replace: true })
                                }}
                                className="ml-auto inline-flex h-10 items-center gap-2 rounded-[8px] border border-border px-4 text-[14px] text-[#334155] hover:bg-muted"
                            >
                                <X className="h-4 w-4" />
                                Limpiar filtros
                            </button>
                        )}
                    </div>

                    {/* Tabla de publicaciones */}
                    <section className="overflow-hidden rounded-[12px] border border-border bg-card">
                        <div className="flex items-center justify-between bg-[#1E3A8A] px-5 py-3 text-white">
                            <h2 className="text-[15px] font-semibold">Mis publicaciones</h2>
                            <span className="text-[12px] text-white/70">
                                {listings.total} {listings.total === 1 ? 'resultado' : 'resultados'}
                            </span>
                        </div>

                        {listings.data.length === 0 ? (
                            <EmptyListings filtered={hasFilters} />
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[900px] text-left text-[13px]">
                                    <thead className="bg-[#EFF6FF] text-[12px] font-semibold text-primary">
                                        <tr>
                                            <th className="px-4 py-2.5">Propiedad</th>
                                            <th className="px-4 py-2.5">Operación</th>
                                            <th className="px-4 py-2.5">Precio</th>
                                            <th className="px-4 py-2.5">Ubicación</th>
                                            <th className="px-4 py-2.5">Estado</th>
                                            <th className="px-4 py-2.5">Fecha</th>
                                            <th className="px-4 py-2.5">Consultas</th>
                                            <th className="px-4 py-2.5">Visitas</th>
                                            <th className="px-4 py-2.5">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {listings.data.map((listing) => (
                                            <tr key={listing.listing_id} className="border-t border-border even:bg-[#F8FAFC]">
                                                <td className="px-4 py-3 font-medium text-[#0F172A]">{listing.title}</td>
                                                <td className="px-4 py-3 text-[#475569]">{operationLabels[listing.operation_type] ?? listing.operation_type}</td>
                                                <td className="px-4 py-3 font-semibold whitespace-nowrap text-[#0F172A]">
                                                    {formatPrice(listing.price, listing.currency, listing.operation_type)}
                                                </td>
                                                <td className="px-4 py-3 text-[#475569]">{listing.location ?? '—'}</td>
                                                <td className="px-4 py-3"><ModerationStatusBadge status={listing.moderation_status} /></td>
                                                <td className="px-4 py-3 whitespace-nowrap text-[#475569]">{formatDate(listing.created_at)}</td>
                                                <td className="px-4 py-3 text-[#0F172A]">{listing.contacts_count}</td>
                                                <td className="px-4 py-3 text-[#0F172A]">{listing.visits_count}</td>
                                                <td className="px-4 py-3">
                                                    <div className="flex gap-2">
                                                        <Link
                                                            href={`/properties/${listing.listing_id}`}
                                                            className="rounded-[6px] bg-[#EEF2FF] px-3 py-1 text-[12px] font-medium text-primary hover:bg-[#E0E7FF]"
                                                        >
                                                            Ver
                                                        </Link>
                                                        <Link
                                                            href={`/listings/${listing.listing_id}/edit`}
                                                            className="rounded-[6px] border border-border bg-[#F1F5F9] px-3 py-1 text-[12px] font-medium text-[#334155] hover:bg-muted"
                                                        >
                                                            Editar
                                                        </Link>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {listings.last_page > 1 && (
                            <div className="flex flex-wrap justify-end gap-1 border-t border-border px-4 py-3">
                                {listings.links.map((link, index) => (
                                    <Link
                                        key={index}
                                        href={link.url ?? '#'}
                                        preserveScroll
                                        className={`rounded-[6px] px-3 py-1 text-[12px] ${
                                            link.active ? 'bg-primary text-primary-foreground' : 'text-[#475569] hover:bg-muted'
                                        } ${link.url ? '' : 'pointer-events-none opacity-40'}`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        )}
                    </section>

                    {/* Consultas recientes */}
                    <section className="flex flex-col gap-3">
                        <h2 className="text-[18px] font-bold text-[#0F172A]">Consultas recientes recibidas</h2>
                        {recentContacts.length === 0 ? (
                            <EmptyBox icon={Mail} text="Todavía no recibiste consultas en tus publicaciones." />
                        ) : (
                            recentContacts.map((contact) => (
                                <div key={contact.contact_id} className="flex flex-col gap-1 rounded-[12px] border border-border bg-card p-5">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Mail className="h-4 w-4 text-primary" />
                                        <span className="text-[15px] font-semibold text-[#0F172A]">{contact.requester_name}</span>
                                        <span className="rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2 py-0.5 text-[11px] text-primary">
                                            {contact.property_title}
                                        </span>
                                    </div>
                                    <span className="flex items-center gap-1.5 text-[13px] text-[#475569]">
                                        <Clock className="h-3.5 w-3.5" />
                                        {formatDateTime(contact.created_at)}
                                    </span>
                                    <p className="line-clamp-1 text-[13px] text-[#334155]">{contact.message}</p>
                                </div>
                            ))
                        )}
                    </section>

                    {/* Visitas recientes */}
                    <section className="flex flex-col gap-3">
                        <h2 className="text-[18px] font-bold text-[#0F172A]">Solicitudes de visita recibidas</h2>
                        {recentVisits.length === 0 ? (
                            <EmptyBox icon={CalendarDays} text="Todavía no recibiste solicitudes de visita." />
                        ) : (
                            recentVisits.map((visit) => (
                                <div key={visit.visit_id} className="flex flex-col gap-1 rounded-[12px] border border-border bg-card p-5">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <CalendarDays className="h-4 w-4 text-[#7C3AED]" />
                                        <span className="text-[15px] font-semibold text-[#0F172A]">{visit.requester_name}</span>
                                        <span className="rounded-full border border-[#DDD6FE] bg-[#F5F3FF] px-2 py-0.5 text-[11px] text-[#7C3AED]">
                                            {visit.property_title}
                                        </span>
                                    </div>
                                    <span className="flex items-center gap-1.5 text-[13px] text-[#475569]">
                                        <Clock className="h-3.5 w-3.5" />
                                        {formatDate(visit.preferred_date)} · {visit.preferred_time ?? timeSlotLabels[visit.preferred_time_slot] ?? visit.preferred_time_slot}
                                    </span>
                                </div>
                            ))
                        )}
                    </section>
                </main>

                <PublicFooter />
            </div>

            <ListingSubmittedModal title={submittedTitle} onClose={() => setClosedFlash(flash)} />
        </>
    )
}

function EmptyListings({ filtered }: { filtered: boolean }) {
    return (
        <div className="flex flex-col items-center gap-3 px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-[#EEF2FF] text-primary">
                <LayoutList className="h-6 w-6" />
            </span>
            <h3 className="text-[16px] font-semibold text-[#0F172A]">
                {filtered ? 'No hay publicaciones con esos filtros' : 'Todavía no tenés publicaciones'}
            </h3>
            <p className="max-w-[420px] text-[13px] text-[#475569]">
                {filtered
                    ? 'Probá con otra búsqueda o limpiá los filtros.'
                    : 'Creá tu primera publicación. Un administrador la revisará antes de mostrarla públicamente.'}
            </p>
            {!filtered && (
                <Link
                    href="/publicar"
                    className="mt-1 inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90"
                >
                    <Plus className="h-4 w-4" />
                    Crear publicación
                </Link>
            )}
        </div>
    )
}

function EmptyBox({ icon: Icon, text }: { icon: typeof Mail; text: string }) {
    return (
        <div className="flex items-center gap-3 rounded-[12px] border border-dashed border-border bg-card p-5 text-[13px] text-[#475569]">
            <Icon className="h-4 w-4 text-[#94A3B8]" />
            {text}
        </div>
    )
}
