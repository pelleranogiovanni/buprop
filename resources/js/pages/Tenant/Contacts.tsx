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

export default function TenantContacts({ contacts, filters, statuses }: Props) {
    // Se guarda el id para que el modal muestre los datos actualizados después de una acción.
    const [openId, setOpenId] = useState<string | null>(null)
    const open = contacts.data.find((contact) => contact.contact_id === openId) ?? null

    return (
        <>
            <RequestsPage
                title="Mis consultas"
                description="Consultas que enviaste a propietarios e inmobiliarias."
                parent={{ label: 'Mi panel', href: '/dashboard' }}
                url="/my-contact-requests"
                statuses={statuses}
                status={filters.status}
                page={contacts}
                emptyText="Todavía no enviaste consultas."
            >
                {contacts.data.map((contact) => (
                    <ContactCard key={contact.contact_id} contact={contact} mode="tenant" onOpen={() => setOpenId(contact.contact_id)} />
                ))}
            </RequestsPage>
            <ContactDetailModal contact={open} mode="tenant" onClose={() => setOpenId(null)} />
        </>
    )
}
