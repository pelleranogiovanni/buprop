// Etiquetas y formatos compartidos de publicaciones (HU-004).

// Estados del DER (Tabla 36). draft no se usa todavía: toda publicación nueva va a revisión.
export type ModerationStatus = 'draft' | 'in_review' | 'published' | 'rejected'

export const moderationStatusLabels: Record<string, string> = {
    draft: 'Borrador',
    in_review: 'En revisión',
    published: 'Aprobada',
    rejected: 'Rechazada',
}

export const moderationStatusClasses: Record<string, string> = {
    draft: 'bg-[#F1F5F9] text-[#475569]',
    in_review: 'bg-[#FEF3C7] text-[#B45309]',
    published: 'bg-[#DCFCE7] text-[#15803D]',
    rejected: 'bg-[#FEE2E2] text-[#DC2626]',
}

export const operationLabels: Record<string, string> = {
    rent: 'Alquiler',
    sale: 'Venta',
}

export const propertyTypeLabels: Record<string, string> = {
    house: 'Casa',
    apartment: 'Departamento',
    commercial: 'Local comercial',
}

export const amenityOptions: Array<{ value: string; label: string }> = [
    { value: 'patio', label: 'Patio' },
    { value: 'garage', label: 'Garaje / cochera' },
    { value: 'piscina', label: 'Pileta / piscina' },
    { value: 'aire_acondicionado', label: 'Aire acondicionado' },
    { value: 'amoblado', label: 'Amoblado' },
]

export const timeSlotLabels: Record<string, string> = {
    morning: 'Mañana',
    afternoon: 'Tarde',
    evening: 'Noche',
}

export function formatPrice(price: number | string, currency: string, operation?: string): string {
    const value = Number(price)
    if (!Number.isFinite(value) || value <= 0) return ''
    const symbol = currency === 'USD' ? 'US$' : 'AR$'
    const formatted = new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 }).format(value)
    return `${symbol} ${formatted}${operation === 'rent' ? '/mes' : ''}`
}

export function formatArea(value: number | string | null | undefined): string {
    const area = Number(value)
    if (!Number.isFinite(area) || area <= 0) return ''
    return `${new Intl.NumberFormat('es-AR', { maximumFractionDigits: 2 }).format(area)} m²`
}

export function formatDate(date?: string | null): string {
    if (!date) return '—'
    const parsed = new Date(date.length === 10 ? `${date}T00:00:00` : date)
    return new Intl.DateTimeFormat('es-AR', { day: 'numeric', month: 'short', year: 'numeric' }).format(parsed)
}

export function formatDateTime(date?: string | null): string {
    if (!date) return '—'
    return new Intl.DateTimeFormat('es-AR', {
        weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit',
    }).format(new Date(date))
}
