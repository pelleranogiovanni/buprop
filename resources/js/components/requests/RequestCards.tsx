import { CalendarDays, Clock, Mail } from 'lucide-react'
import { formatDateTime, timeSlotLabels } from '@/lib/listing'
import { RequestStatusPill } from './RequestParts'
import { formatShortDate, type ContactItem, type VisitItem } from './types'

/** Fila de una consulta: para el publicador muestra al interesado; para el interesado, a quién la envió. */
export function ContactCard({ contact, mode, onOpen }: { contact: ContactItem; mode: 'publisher' | 'tenant'; onOpen: () => void }) {
    return (
        <div className="flex items-center justify-between gap-4 rounded-[12px] border border-border bg-card p-4">
            <div className="flex min-w-0 flex-col gap-1">
                <div className="flex flex-wrap items-center gap-2">
                    <Mail className="h-4 w-4 text-primary" />
                    <span className="text-[15px] font-semibold text-[#0F172A]">
                        {mode === 'publisher' ? contact.requester.name : contact.listing?.title ?? 'Publicación'}
                    </span>
                    {mode === 'publisher' && contact.listing && (
                        <span className="rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2 py-0.5 text-[11px] text-primary">{contact.listing.title}</span>
                    )}
                    <RequestStatusPill status={contact.status} label={contact.status_label} />
                </div>
                <span className="flex items-center gap-1.5 text-[12px] text-[#64748B]">
                    <Clock className="h-3.5 w-3.5" />
                    {mode === 'tenant' && contact.publisher_name ? `${contact.publisher_name} · ` : ''}
                    {formatDateTime(contact.created_at)}
                </span>
                <p className="line-clamp-1 text-[13px] text-[#334155]">{contact.message}</p>
            </div>
            <button type="button" onClick={onOpen} className="shrink-0 rounded-[6px] bg-[#EEF2FF] px-3 py-1.5 text-[12px] font-semibold text-primary hover:bg-[#E0E7FF]">
                {mode === 'publisher' ? 'Ver consulta' : 'Ver detalle'}
            </button>
        </div>
    )
}

export function VisitCard({ visit, mode, onOpen }: { visit: VisitItem; mode: 'publisher' | 'tenant'; onOpen: () => void }) {
    const slot = visit.preferred_time_slot ? timeSlotLabels[visit.preferred_time_slot] ?? visit.preferred_time_slot : null
    return (
        <div className="flex items-center justify-between gap-4 rounded-[12px] border border-border bg-card p-4">
            <div className="flex min-w-0 flex-col gap-1">
                <div className="flex flex-wrap items-center gap-2">
                    <CalendarDays className="h-4 w-4 text-[#7C3AED]" />
                    <span className="text-[15px] font-semibold text-[#0F172A]">
                        {mode === 'publisher' ? visit.requester.name : visit.listing?.title ?? 'Publicación'}
                    </span>
                    {mode === 'publisher' && visit.listing && (
                        <span className="rounded-full border border-[#DDD6FE] bg-[#F5F3FF] px-2 py-0.5 text-[11px] text-[#7C3AED]">{visit.listing.title}</span>
                    )}
                    <RequestStatusPill status={visit.status} label={visit.status_label} />
                </div>
                <span className="flex items-center gap-1.5 text-[12px] text-[#64748B]">
                    <Clock className="h-3.5 w-3.5" />
                    {mode === 'tenant' && visit.publisher_name ? `${visit.publisher_name} · ` : ''}
                    {formatShortDate(visit.preferred_date)}
                    {slot && ` · Franja: ${slot}`}
                    {visit.preferred_time && ` · ${visit.preferred_time}`}
                </span>
            </div>
            <button type="button" onClick={onOpen} className="shrink-0 rounded-[6px] bg-[#F5F3FF] px-3 py-1.5 text-[12px] font-semibold text-[#7C3AED] hover:bg-[#EDE9FE]">
                {mode === 'publisher' ? 'Ver solicitud' : 'Ver detalle'}
            </button>
        </div>
    )
}
