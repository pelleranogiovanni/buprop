// Consultas y visitas tal como las arma App\Services\RequestPresenter.

export interface RequestListing {
    listing_id: string
    title: string | null
    location: string | null
    operation_type: string
    price: number
    currency: string
    moderation_status: string
}

export interface RequestPerson {
    name: string | null
    email: string | null
    phone: string | null
}

export interface ContactItem {
    contact_id: string
    status: string
    status_label: string
    message: string
    contact_preference: string
    contact_phone: string | null
    created_at: string | null
    requester: RequestPerson
    publisher_name: string | null
    listing: RequestListing | null
}

export interface VisitItem {
    visit_id: string
    status: string
    status_label: string
    preferred_date: string | null
    preferred_time_slot: string | null
    preferred_time: string | null
    alternative_date: string | null
    comment: string | null
    rejection_reason: string | null
    contact_phone: string | null
    created_at: string | null
    requester: RequestPerson
    publisher_name: string | null
    listing: RequestListing | null
    can_confirm: boolean
    can_reject: boolean
    can_mark_done: boolean
}

export interface Paginated<T> {
    data: T[]
    current_page: number
    last_page: number
    total: number
    links: Array<{ url: string | null; label: string; active: boolean }>
}

export const contactPreferenceLabels: Record<string, string> = {
    email: 'Email',
    phone: 'Teléfono',
    whatsapp: 'WhatsApp',
}

export const statusClasses: Record<string, string> = {
    // Consultas (Tabla 38)
    sent: 'bg-[#EEF2FF] text-primary',
    read: 'bg-[#DCFCE7] text-[#15803D]',
    closed: 'bg-[#F1F5F9] text-[#475569]',
    // Visitas (Tabla 39)
    requested: 'bg-[#FEF3C7] text-[#B45309]',
    scheduled: 'bg-[#DCFCE7] text-[#15803D]',
    done: 'bg-[#F1F5F9] text-[#475569]',
    cancelled: 'bg-[#FEE2E2] text-[#DC2626]',
}

export function formatShortDate(date?: string | null): string {
    if (!date) return '—'
    const parsed = new Date(date.length === 10 ? `${date}T00:00:00` : date)
    return new Intl.DateTimeFormat('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' }).format(parsed)
}
