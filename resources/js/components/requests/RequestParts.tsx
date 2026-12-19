import { Link } from '@inertiajs/react'
import { MapPin } from 'lucide-react'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'
import { formatPrice, operationLabels } from '@/lib/listing'
import { statusClasses, type Paginated, type RequestListing } from './types'

export function RequestStatusPill({ status, label }: { status: string; label: string }) {
    return (
        <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${statusClasses[status] ?? 'bg-[#F1F5F9] text-[#475569]'}`}>
            {label}
        </span>
    )
}

/** Resumen de la publicación asociada, arriba de los modales (Fig. 30 y 31). */
export function ListingSummary({ listing, caption }: { listing: RequestListing | null; caption: string }) {
    if (!listing) return null
    return (
        <div className="flex flex-col gap-1.5 rounded-[10px] border border-border bg-[#F8FAFC] p-4">
            <span className="text-[15px] font-semibold text-[#0F172A]">{listing.title}</span>
            {listing.location && (
                <span className="flex items-center gap-1 text-[12px] text-[#64748B]">
                    <MapPin className="h-3.5 w-3.5" /> {listing.location}
                </span>
            )}
            <div className="flex flex-wrap items-center gap-2 text-[12px]">
                <span className="rounded-full bg-[#EEF2FF] px-2 py-0.5 font-semibold text-primary">
                    {operationLabels[listing.operation_type] ?? listing.operation_type}
                </span>
                <ModerationStatusBadge status={listing.moderation_status} />
                <span className="font-semibold text-[#0F172A]">{formatPrice(listing.price, listing.currency, listing.operation_type)}</span>
            </div>
            <span className="text-[11px] text-[#64748B]">{caption}</span>
        </div>
    )
}

export function InfoGrid({ title, rows, note }: { title: string; rows: Array<[string, React.ReactNode]>; note?: string }) {
    return (
        <div className="flex flex-col gap-2">
            <h3 className="text-[13px] font-semibold text-[#0F172A]">{title}</h3>
            <dl className="grid grid-cols-1 gap-x-4 gap-y-2 rounded-[10px] border border-border p-4 sm:grid-cols-2">
                {rows.map(([label, value]) => (
                    <div key={label} className="flex flex-col">
                        <dt className="text-[11px] text-[#64748B]">{label}</dt>
                        <dd className="text-[13px] text-[#0F172A]">{value || '—'}</dd>
                    </div>
                ))}
            </dl>
            {note && <p className="text-[11px] text-[#64748B]">{note}</p>}
        </div>
    )
}

export function Notice({ tone, children }: { tone: 'info' | 'success' | 'danger' | 'muted'; children: React.ReactNode }) {
    const classes = {
        info: 'border-[#C7D2FE] bg-[#EEF2FF] text-[#3730A3]',
        success: 'border-[#BBF7D0] bg-[#F0FDF4] text-[#15803D]',
        danger: 'border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C]',
        muted: 'border-border bg-[#F8FAFC] text-[#475569]',
    }[tone]
    return <div className={`rounded-[8px] border px-3 py-2 text-[12px] ${classes}`}>{children}</div>
}

export function SecondaryButton({ children, onClick }: { children: React.ReactNode; onClick: () => void }) {
    return (
        <button type="button" onClick={onClick} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">
            {children}
        </button>
    )
}

export function ViewListingLink({ listing }: { listing: RequestListing | null }) {
    if (!listing) return null
    return (
        <Link href={`/properties/${listing.listing_id}`} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">
            Ver publicación
        </Link>
    )
}

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) return null
    return (
        <div className="flex flex-wrap justify-end gap-1 pt-2">
            {page.links.map((link, index) => (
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
    )
}
