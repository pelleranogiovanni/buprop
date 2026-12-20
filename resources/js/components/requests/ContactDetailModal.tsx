import { router } from '@inertiajs/react'
import { useState } from 'react'
import { CheckCheck, Mail } from 'lucide-react'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'
import { InfoGrid, ListingSummary, Notice, RequestStatusPill, SecondaryButton, ViewListingLink } from './RequestParts'
import { contactPreferenceLabels, formatShortDate, type ContactItem } from './types'

interface Props {
    contact: ContactItem | null
    onClose: () => void
    /** publisher: Fig. 30 con "Marcar como revisada"; tenant: sólo lectura. */
    mode: 'publisher' | 'tenant'
}

/** Detalle de una consulta (TFG Fig. 30 y su variante "Revisada"). */
export function ContactDetailModal({ contact, onClose, mode }: Props) {
    const [processing, setProcessing] = useState(false)

    const markRead = () => {
        if (!contact) return
        router.post(`/dashboard/contact-requests/${contact.contact_id}/read`, {}, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        })
    }

    const time = contact?.created_at
        ? new Intl.DateTimeFormat('es-AR', { hour: '2-digit', minute: '2-digit' }).format(new Date(contact.created_at))
        : ''

    return (
        <Dialog open={contact !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh] max-w-[640px] gap-4 overflow-y-auto p-6">
                {contact && (
                    <>
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#EEF2FF] text-primary">
                                <Mail className="h-5 w-5" />
                            </span>
                            <div className="flex flex-col gap-0.5">
                                <DialogTitle className="text-[17px] font-bold text-[#0F172A]">Detalle de consulta</DialogTitle>
                                <DialogDescription className="text-[13px] text-[#475569]">
                                    {mode === 'publisher' ? 'Revisá la consulta enviada por el interesado.' : 'Seguimiento de la consulta que enviaste.'}
                                </DialogDescription>
                            </div>
                        </div>

                        {mode === 'publisher' && contact.status !== 'sent' && (
                            <Notice tone="success">Esta consulta ya fue revisada por el publicador.</Notice>
                        )}

                        <ListingSummary listing={contact.listing} caption="Consulta asociada a esta publicación" />

                        {mode === 'publisher' ? (
                            <InfoGrid
                                title="Datos del interesado"
                                rows={[
                                    ['Nombre', contact.requester.name],
                                    ['Email', contact.requester.email],
                                    ['Teléfono', contact.contact_phone ?? contact.requester.phone],
                                    ['Preferencia de contacto', contactPreferenceLabels[contact.contact_preference] ?? contact.contact_preference],
                                    ['Fecha de consulta', formatShortDate(contact.created_at)],
                                    ['Estado', <RequestStatusPill key="s" status={contact.status} label={contact.status_label} />],
                                ]}
                                note="Estos datos fueron informados por el interesado al enviar la consulta."
                            />
                        ) : (
                            <InfoGrid
                                title="Datos de la consulta"
                                rows={[
                                    ['Enviada a', contact.publisher_name],
                                    ['Fecha de consulta', formatShortDate(contact.created_at)],
                                    ['Preferencia de contacto', contactPreferenceLabels[contact.contact_preference] ?? contact.contact_preference],
                                    ['Estado', <RequestStatusPill key="s" status={contact.status} label={contact.status_label} />],
                                ]}
                            />
                        )}

                        <div className="flex flex-col gap-2">
                            <h3 className="text-[13px] font-semibold text-[#0F172A]">Mensaje</h3>
                            <div className="flex flex-col gap-1 rounded-[10px] border border-border p-4">
                                <span className="text-[11px] text-[#64748B]">
                                    {contact.requester.name} · {formatShortDate(contact.created_at)} {time && `· ${time}`}
                                </span>
                                <p className="whitespace-pre-line text-[13px] text-[#0F172A]">{contact.message}</p>
                            </div>
                        </div>

                        <Notice tone="muted">
                            {mode === 'publisher'
                                ? 'Podés contactar al interesado por el medio indicado. BuProp registra la consulta inicial, pero no incluye chat en tiempo real.'
                                : 'El propietario o inmobiliaria te va a responder por el medio de contacto que elegiste.'}
                        </Notice>

                        <div className="flex flex-wrap justify-end gap-3">
                            <SecondaryButton onClick={onClose}>Cerrar</SecondaryButton>
                            <ViewListingLink listing={contact.listing} />
                            {mode === 'publisher' && contact.status === 'sent' && (
                                <button
                                    type="button"
                                    disabled={processing}
                                    onClick={markRead}
                                    className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-60"
                                >
                                    <CheckCheck className="h-4 w-4" /> Marcar como revisada
                                </button>
                            )}
                        </div>
                    </>
                )}
            </DialogContent>
        </Dialog>
    )
}
