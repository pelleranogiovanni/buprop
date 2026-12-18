import { Head, Link, router, usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import { Building2, CircleCheck, CircleHelp, ClipboardCheck, Clock, Eye, ListChecks, Search, User, X } from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'
import { ADMIN_CONTAINER, AdminBreadcrumb, AdminNav, AdminTitle } from '@/components/admin/AdminPageHeader'
import { formatDate, formatPrice, operationLabels } from '@/lib/listing'
import type { SharedData } from '@/types'

interface ReviewRow {
    listing_id: string
    title: string
    location: string
    neighborhood: string | null
    publisher: { name: string; type: 'agency' | 'owner' }
    operation_type: string
    price: number
    currency: string
    moderation_status: string
    created_at: string | null
}

interface Filters {
    search: string
    status: string
    operation: string
    publisher_type: string
    date_from: string
    date_to: string
}

interface Props {
    stats: { in_review: number; published: number; rejected: number; reviewed: number }
    listings: {
        data: ReviewRow[]
        total: number
        last_page: number
        links: Array<{ url: string | null; label: string; active: boolean }>
    }
    filters: Filters
}

const selectClass = 'h-10 rounded-[8px] border border-border bg-[#F8FAFC] px-3 text-[14px]'

// Panel de revisión de publicaciones (TFG Fig. 32, HU-005).
export default function AdminListingsIndex({ stats, listings, filters }: Props) {
    const { auth } = usePage<SharedData>().props
    const [search, setSearch] = useState(filters.search)
    const firstRender = useRef(true)

    const applyFilters = (changes: Partial<Filters>) => {
        const next = { ...filters, search, ...changes }
        const query = Object.fromEntries(Object.entries(next).filter(([, value]) => value !== ''))
        router.get('/admin/publicaciones', query, { preserveState: true, preserveScroll: true, replace: true })
    }

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false
            return
        }
        const timeout = setTimeout(() => applyFilters({ search }), 350)
        return () => clearTimeout(timeout)
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search])

    const hasFilters = Object.entries(filters).some(([, value]) => value !== '')

    const statCards = [
        { label: 'Pendientes de revisión', value: stats.in_review, icon: Clock, tone: 'bg-[#FEF3C7] text-[#B45309]' },
        { label: 'Aprobadas', value: stats.published, icon: CircleCheck, tone: 'bg-[#DCFCE7] text-[#15803D]' },
        { label: 'Rechazadas', value: stats.rejected, icon: CircleHelp, tone: 'bg-[#FEE2E2] text-[#DC2626]' },
        { label: 'Total revisadas', value: stats.reviewed, icon: ListChecks, tone: 'bg-[#EEF2FF] text-primary' },
    ]

    return (
        <>
            <Head title="Revisión de publicaciones — BuProp" />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />
                <AdminBreadcrumb items={[{ label: 'Administración' }, { label: 'Revisión de publicaciones' }]} />

                <main className={`${ADMIN_CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    <AdminTitle
                        title="Revisión de publicaciones"
                        description="Revisá las publicaciones enviadas por propietarios e inmobiliarias antes de que estén visibles públicamente."
                    />
                    <AdminNav current="listings" />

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

                    {/* Filtros (HU-005 CA4) */}
                    <div className="flex flex-col gap-3 rounded-[12px] border border-border bg-card p-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <label className="relative min-w-[240px] flex-1">
                                <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                                <input
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Buscar por título, ubicación o publicador..."
                                    aria-label="Buscar por título, ubicación o publicador"
                                    className="h-10 w-full rounded-[8px] border border-border bg-[#F8FAFC] pr-3 pl-9 text-[14px] outline-none focus:border-primary"
                                />
                            </label>
                            <select value={filters.status} onChange={(e) => applyFilters({ status: e.target.value })} aria-label="Filtrar por estado" className={selectClass}>
                                <option value="">Estado: Todas</option>
                                <option value="in_review">En revisión</option>
                                <option value="published">Aprobadas</option>
                                <option value="rejected">Rechazadas</option>
                            </select>
                            <select value={filters.operation} onChange={(e) => applyFilters({ operation: e.target.value })} aria-label="Filtrar por operación" className={selectClass}>
                                <option value="">Operación: Todas</option>
                                <option value="rent">Alquiler</option>
                                <option value="sale">Venta</option>
                            </select>
                            <select value={filters.publisher_type} onChange={(e) => applyFilters({ publisher_type: e.target.value })} aria-label="Filtrar por publicador" className={selectClass}>
                                <option value="">Publicador: Todos</option>
                                <option value="agency">Inmobiliarias</option>
                                <option value="owner">Propietarios particulares</option>
                            </select>
                        </div>
                        <div className="flex flex-wrap items-center gap-3 text-[13px] text-[#475569]">
                            <label className="flex items-center gap-2">
                                Desde
                                <input type="date" value={filters.date_from} max={filters.date_to || undefined} onChange={(e) => applyFilters({ date_from: e.target.value })} className={selectClass} />
                            </label>
                            <label className="flex items-center gap-2">
                                Hasta
                                <input type="date" value={filters.date_to} min={filters.date_from || undefined} onChange={(e) => applyFilters({ date_to: e.target.value })} className={selectClass} />
                            </label>
                            {hasFilters && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearch('')
                                        router.get('/admin/publicaciones', {}, { preserveScroll: true, replace: true })
                                    }}
                                    className="ml-auto inline-flex h-10 items-center gap-2 rounded-[8px] border border-border px-4 text-[14px] text-[#334155] hover:bg-muted"
                                >
                                    <X className="h-4 w-4" /> Limpiar
                                </button>
                            )}
                        </div>
                    </div>

                    <section className="overflow-hidden rounded-[12px] border border-border bg-card">
                        <div className="flex items-center justify-between bg-[#1E3A8A] px-5 py-3 text-white">
                            <h2 className="text-[15px] font-semibold">Publicaciones para revisión</h2>
                            <span className="text-[12px] text-white/70">{listings.total} {listings.total === 1 ? 'resultado' : 'resultados'}</span>
                        </div>

                        {listings.data.length === 0 ? (
                            <EmptyState filtered={hasFilters} />
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[980px] text-left text-[13px]">
                                    <thead className="bg-[#EFF6FF] text-[12px] font-semibold text-primary">
                                        <tr>
                                            <th className="px-4 py-2.5">Publicación</th>
                                            <th className="px-4 py-2.5">Publicador</th>
                                            <th className="px-4 py-2.5">Operación</th>
                                            <th className="px-4 py-2.5">Precio</th>
                                            <th className="px-4 py-2.5">Ubicación</th>
                                            <th className="px-4 py-2.5">Estado</th>
                                            <th className="px-4 py-2.5">Fecha</th>
                                            <th className="px-4 py-2.5">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {listings.data.map((row) => (
                                            <tr key={row.listing_id} className="border-t border-border even:bg-[#F8FAFC]">
                                                <td className="px-4 py-3">
                                                    <div className="font-medium text-[#0F172A]">{row.title}</div>
                                                    <div className="text-[11px] text-[#94A3B8]">{row.location}</div>
                                                </td>
                                                <td className="px-4 py-3 text-[#334155]">
                                                    <span className="flex items-center gap-1.5">
                                                        {row.publisher.type === 'agency'
                                                            ? <Building2 className="h-3.5 w-3.5 text-[#94A3B8]" />
                                                            : <User className="h-3.5 w-3.5 text-[#94A3B8]" />}
                                                        {row.publisher.type === 'agency' ? row.publisher.name : `${row.publisher.name} (particular)`}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-[#475569]">{operationLabels[row.operation_type] ?? row.operation_type}</td>
                                                <td className="px-4 py-3 font-semibold whitespace-nowrap text-[#0F172A]">{formatPrice(row.price, row.currency, row.operation_type)}</td>
                                                <td className="px-4 py-3 text-[#475569]">{row.neighborhood ?? '—'}</td>
                                                <td className="px-4 py-3"><ModerationStatusBadge status={row.moderation_status} /></td>
                                                <td className="px-4 py-3 whitespace-nowrap text-[#475569]">{formatDate(row.created_at)}</td>
                                                <td className="px-4 py-3">
                                                    {row.moderation_status === 'in_review' ? (
                                                        <Link
                                                            href={`/admin/publicaciones/${row.listing_id}`}
                                                            className="inline-flex items-center gap-1.5 rounded-[6px] bg-primary px-3 py-1.5 text-[12px] font-semibold text-primary-foreground hover:bg-primary/90"
                                                        >
                                                            <Eye className="h-3.5 w-3.5" /> Revisar
                                                        </Link>
                                                    ) : (
                                                        <Link
                                                            href={`/admin/publicaciones/${row.listing_id}`}
                                                            className="inline-flex rounded-[6px] border border-border bg-[#F1F5F9] px-3 py-1.5 text-[12px] font-medium text-[#334155] hover:bg-muted"
                                                        >
                                                            {row.moderation_status === 'rejected' ? 'Ver motivo' : 'Ver detalle'}
                                                        </Link>
                                                    )}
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
                                        className={`rounded-[6px] px-3 py-1 text-[12px] ${link.active ? 'bg-primary text-primary-foreground' : 'text-[#475569] hover:bg-muted'} ${link.url ? '' : 'pointer-events-none opacity-40'}`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        )}
                    </section>

                    <section className="flex flex-col gap-2.5 rounded-[12px] border border-[#BFDBFE] bg-[#EFF6FF] p-6">
                        <h2 className="flex items-center gap-2 text-[16px] font-semibold text-[#0F172A]">
                            <ClipboardCheck className="h-5 w-5 text-primary" /> Criterios de revisión
                        </h2>
                        {[
                            'Verificar que la publicación tenga título, descripción y precio.',
                            'Revisar ubicación y datos principales.',
                            'Controlar que las imágenes sean claras.',
                            'Confirmar que requisitos, condiciones y disponibilidad estén completos.',
                            'Aprobar solo publicaciones con información suficiente.',
                        ].map((item) => (
                            <span key={item} className="flex items-center gap-2 text-[14px] text-[#334155]">
                                <CircleCheck className="h-4 w-4 text-primary" /> {item}
                            </span>
                        ))}
                        <p className="text-[12px] text-[#64748B]">
                            Las publicaciones aprobadas quedarán visibles públicamente. Las rechazadas deberán incluir un motivo para que el publicador pueda corregirlas.
                        </p>
                    </section>
                </main>

                <PublicFooter />
            </div>
        </>
    )
}

function EmptyState({ filtered }: { filtered: boolean }) {
    return (
        <div className="flex flex-col items-center gap-3 px-6 py-14 text-center">
            <span className="flex h-14 w-14 items-center justify-center rounded-full bg-[#DCFCE7] text-[#15803D]">
                <CircleCheck className="h-7 w-7" />
            </span>
            <h3 className="text-[17px] font-semibold text-[#0F172A]">
                {filtered ? 'No hay publicaciones con esos filtros' : 'No hay publicaciones pendientes'}
            </h3>
            <p className="max-w-[460px] text-[14px] text-[#475569]">
                {filtered
                    ? 'Probá con otra búsqueda o limpiá los filtros.'
                    : 'Cuando un propietario o inmobiliaria envíe una publicación a revisión, aparecerá en esta sección.'}
            </p>
            {filtered && (
                <Link href="/admin/publicaciones" className="rounded-[8px] border border-border px-4 py-2 text-[14px] text-[#334155] hover:bg-muted">
                    Ver todas las publicaciones
                </Link>
            )}
        </div>
    )
}
