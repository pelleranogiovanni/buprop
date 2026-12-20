import { useState } from 'react'
import { VisitDetailModal } from '@/components/requests/VisitDetailModal'
import { VisitCard } from '@/components/requests/RequestCards'
import { RequestsPage } from '@/components/requests/RequestsPage'
import type { Paginated, VisitItem } from '@/components/requests/types'

interface Props {
    visits: Paginated<VisitItem>
    filters: { status: string }
    statuses: Record<string, string>
}

export default function TenantVisits({ visits, filters, statuses }: Props) {
    // Se guarda el id para que el modal muestre los datos actualizados después de una acción.
    const [openId, setOpenId] = useState<string | null>(null)
    const open = visits.data.find((visit) => visit.visit_id === openId) ?? null

    return (
        <>
            <RequestsPage
                title="Mis solicitudes de visita"
                description="Visitas que solicitaste y su estado."
                parent={{ label: 'Mi panel', href: '/dashboard' }}
                url="/my-visit-requests"
                statuses={statuses}
                status={filters.status}
                page={visits}
                emptyText="Todavía no solicitaste visitas."
            >
                {visits.data.map((visit) => (
                    <VisitCard key={visit.visit_id} visit={visit} mode="tenant" onOpen={() => setOpenId(visit.visit_id)} />
                ))}
            </RequestsPage>
            <VisitDetailModal visit={open} mode="tenant" onClose={() => setOpenId(null)} />
        </>
    )
}
