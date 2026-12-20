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

export default function PublisherVisits({ visits, filters, statuses }: Props) {
    // Se guarda el id para que el modal muestre los datos actualizados después de una acción.
    const [openId, setOpenId] = useState<string | null>(null)
    const open = visits.data.find((visit) => visit.visit_id === openId) ?? null

    return (
        <>
            <RequestsPage
                title="Solicitudes de visita recibidas"
                description="Solicitudes de visita a tus publicaciones. Confirmalas, rechazalas o marcalas como realizadas."
                parent={{ label: 'Panel de publicaciones', href: '/dashboard' }}
                url="/dashboard/visit-requests"
                statuses={statuses}
                status={filters.status}
                page={visits}
                emptyText="Todavía no recibiste solicitudes de visita."
            >
                {visits.data.map((visit) => (
                    <VisitCard key={visit.visit_id} visit={visit} mode="publisher" onOpen={() => setOpenId(visit.visit_id)} />
                ))}
            </RequestsPage>
            <VisitDetailModal visit={open} mode="publisher" onClose={() => setOpenId(null)} />
        </>
    )
}
