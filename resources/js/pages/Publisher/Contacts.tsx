import { useState } from 'react'
import { ContactDetailModal } from '@/components/requests/ContactDetailModal'
import { ContactCard } from '@/components/requests/RequestCards'
import { RequestsPage } from '@/components/requests/RequestsPage'
import type { ContactItem, Paginated } from '@/components/requests/types'

interface Props {
    contacts: Paginated<ContactItem>
    filters: { status: string }
    statuses: Record<string, string>
}

export default function PublisherContacts({ contacts, filters, statuses }: Props) {
    // Se guarda el id para que el modal muestre los datos actualizados después de una acción.
    const [openId, setOpenId] = useState<string | null>(null)
    const open = contacts.data.find((contact) => contact.contact_id === openId) ?? null

    return (
        <>
            <RequestsPage
                title="Consultas recibidas"
                description="Consultas que recibiste en tus publicaciones."
                parent={{ label: 'Panel de publicaciones', href: '/dashboard' }}
                url="/dashboard/contact-requests"
                statuses={statuses}
                status={filters.status}
                page={contacts}
                emptyText="Todavía no recibiste consultas en tus publicaciones."
            >
                {contacts.data.map((contact) => (
                    <ContactCard key={contact.contact_id} contact={contact} mode="publisher" onOpen={() => setOpenId(contact.contact_id)} />
                ))}
            </RequestsPage>
            <ContactDetailModal contact={open} mode="publisher" onClose={() => setOpenId(null)} />
        </>
    )
}
