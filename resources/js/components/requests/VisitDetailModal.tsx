import { router, useForm } from '@inertiajs/react'
import { useState } from 'react'
import { CalendarCheck, CalendarDays, CalendarX, Check, CircleX } from 'lucide-react'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'
import { timeSlotLabels } from '@/lib/listing'
import { InfoGrid, ListingSummary, Notice, RequestStatusPill, SecondaryButton, ViewListingLink } from './RequestParts'
import { formatShortDate, type VisitItem } from './types'

interface Props {
    visit: VisitItem | null
    onClose: () => void
    /** publisher: Fig. 31 con confirmar, rechazar y marcar como realizada; tenant: sólo lectura. */
    mode: 'publisher' | 'tenant'
}

type Step = 'detail' | 'confirm' | 'reject'

/** Detalle de una solicitud de visita (TFG Fig. 31, modales y variantes de Pencil). */
export function VisitDetailModal({ visit, onClose, mode }: Props) {
    const [step, setStep] = useState<Step>('detail')
    const [processing, setProcessing] = useState(false)
    const rejectForm = useForm({ reason: '' })

    const close = () => {
        setStep('detail')
        rejectForm.reset()
        rejectForm.clearErrors()
        onClose()
    }

    const post = (action: 'confirm' | 'done') => {
        if (!visit) return
        router.post(`/dashboard/visit-requests/${visit.visit_id}/${action}`, {}, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => setStep('detail'),
        })
    }

    const reject = () => {
        if (!visit) return
        rejectForm.post(`/dashboard/visit-requests/${visit.visit_id}/reject`, {
            preserveScroll: true,
            onSuccess: () => {
                rejectForm.reset()
                setStep('detail')
            },
        })
    }

    const slot = visit?.preferred_time_slot ? timeSlotLabels[visit.preferred_time_slot] ?? visit.preferred_time_slot : null

    return (
        <Dialog open={visit !== null} onOpenChange={(open) => !open && close()}>
            <DialogContent className="max-h-[90vh] max-w-[640px] gap-4 overflow-y-auto p-6">
                {visit && step === 'detail' && (
                    <>
                        <Header
                            icon={<CalendarDays className="h-5 w-5" />}
                            tone="bg-[#F5F3FF] text-[#7C3AED]"
                            title="Detalle de solicitud de visita"
                            description={mode === 'publisher' ? 'Revisá la fecha y los datos enviados por el interesado.' : 'Seguimiento de la visita que solicitaste.'}
                        />

                        {visit.status === 'scheduled' && (
                            <Notice tone="success">
                                {mode === 'publisher' ? 'Esta solicitud de visita ya fue confirmada por el publicador.' : 'El publicador confirmó tu visita.'}
                            </Notice>
                        )}
                        {visit.status === 'cancelled' && (
                            <Notice tone="danger">
                                Esta solicitud de visita fue cancelada o rechazada.
                                {visit.rejection_reason && <><br /><strong>Motivo:</strong> {visit.rejection_reason}</>}
                            </Notice>
                        )}
                        {visit.status === 'done' && <Notice tone="muted">Esta visita ya fue realizada.</Notice>}

                        <ListingSummary listing={visit.listing} caption="Solicitud asociada a esta publicación" />

                        {mode === 'publisher' ? (
                            <InfoGrid
                                title="Datos del interesado"
                                rows={[
                                    ['Nombre', visit.requester.name],
                                    ['Email', visit.requester.email],
                                    ['Teléfono', visit.contact_phone ?? visit.requester.phone],
                                    ['Fecha de solicitud', formatShortDate(visit.created_at)],
                                    ['Estado', <RequestStatusPill key="s" status={visit.status} label={visit.status_label} />],
                                ]}
                                note="Estos datos fueron informados por el interesado al solicitar la visita."
                            />
                        ) : (
                            <InfoGrid
                                title="Datos de la solicitud"
                                rows={[
                                    ['Enviada a', visit.publisher_name],
                                    ['Fecha de solicitud', formatShortDate(visit.created_at)],
                                    ['Estado', <RequestStatusPill key="s" status={visit.status} label={visit.status_label} />],
                                ]}
                            />
                        )}

                        <InfoGrid
                            title="Datos de la visita"
                            rows={[
                                [visit.status === 'scheduled' ? 'Fecha confirmada' : 'Fecha preferida', formatShortDate(visit.preferred_date)],
                                ['Franja horaria', slot],
                                ['Horario aproximado', visit.preferred_time],
                                ['Fecha alternativa', visit.alternative_date ? formatShortDate(visit.alternative_date) : 'No indicó'],
                            ]}
                        />

                        {visit.comment && (
                            <div className="flex flex-col gap-2">
                                <h3 className="text-[13px] font-semibold text-[#0F172A]">Comentario adicional</h3>
                                <p className="whitespace-pre-line rounded-[10px] border border-border p-4 text-[13px] text-[#0F172A]">{visit.comment}</p>
                            </div>
                        )}

                        {visit.status === 'requested' && (
                            <Notice tone="muted">
                                {mode === 'publisher'
                                    ? 'La visita no queda confirmada automáticamente. Podés revisar la solicitud y coordinar con el interesado por el medio de contacto informado.'
                                    : 'La visita todavía no está confirmada. Te vamos a avisar por correo cuando el publicador la confirme o la rechace.'}
                            </Notice>
                        )}

                        <div className="flex flex-wrap justify-end gap-3">
                            <SecondaryButton onClick={close}>Cerrar</SecondaryButton>
                            <ViewListingLink listing={visit.listing} />
                            {mode === 'publisher' && visit.can_reject && (
                                <button type="button" onClick={() => setStep('reject')} className="inline-flex items-center gap-2 rounded-[8px] border border-[#FECACA] px-4 py-2 text-[14px] font-semibold text-[#DC2626] hover:bg-[#FEF2F2]">
                                    <CircleX className="h-4 w-4" /> {visit.status === 'scheduled' ? 'Cancelar visita' : 'Rechazar solicitud'}
                                </button>
                            )}
                            {mode === 'publisher' && visit.can_mark_done && (
                                <button type="button" disabled={processing} onClick={() => post('done')} className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-60">
                                    <Check className="h-4 w-4" /> Marcar como realizada
                                </button>
                            )}
                            {mode === 'publisher' && visit.can_confirm && (
                                <button type="button" onClick={() => setStep('confirm')} className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                                    <CalendarCheck className="h-4 w-4" /> Confirmar visita
                                </button>
                            )}
                        </div>
                    </>
                )}

                {visit && step === 'confirm' && (
                    <>
                        <Header
                            icon={<CalendarCheck className="h-5 w-5" />}
                            tone="bg-[#DCFCE7] text-[#15803D]"
                            title="Confirmar visita"
                            description="Confirmá que aceptás la fecha propuesta por el interesado."
                        />
                        <div className="flex flex-col gap-2 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-[13px]">
                            <Row label="Propiedad" value={visit.listing?.title} />
                            <Row label="Interesado" value={visit.requester.name} />
                            <Row label="Fecha preferida" value={formatShortDate(visit.preferred_date)} />
                            <Row label="Franja horaria" value={slot} />
                            <Row label="Horario aproximado" value={visit.preferred_time} />
                        </div>
                        <p className="text-[12px] text-[#64748B]">Le vamos a avisar al interesado por correo.</p>
                        <div className="flex justify-end gap-3">
                            <SecondaryButton onClick={() => setStep('detail')}>Cancelar</SecondaryButton>
                            <button type="button" disabled={processing} onClick={() => post('confirm')} className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-60">
                                <Check className="h-4 w-4" /> Confirmar visita
                            </button>
                        </div>
                    </>
                )}

                {visit && step === 'reject' && (
                    <>
                        <Header
                            icon={<CalendarX className="h-5 w-5" />}
                            tone="bg-[#FEE2E2] text-[#DC2626]"
                            title={visit.status === 'scheduled' ? 'Cancelar visita confirmada' : 'Rechazar solicitud de visita'}
                            description="Indicá el motivo para que quede registrada la decisión sobre la solicitud."
                        />
                        <label className="flex flex-col gap-1.5">
                            <span className="text-[13px] font-semibold text-[#0F172A]">
                                Motivo <span className="font-normal text-[#64748B]">(opcional)</span>
                            </span>
                            <textarea
                                value={rejectForm.data.reason}
                                onChange={(event) => rejectForm.setData('reason', event.target.value)}
                                rows={4}
                                maxLength={500}
                                placeholder="Ej. No hay disponibilidad en la fecha solicitada."
                                className="w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 py-2 text-[14px] outline-none focus:border-primary"
                            />
                            {rejectForm.errors.reason ? (
                                <span className="text-[12px] text-destructive">{rejectForm.errors.reason}</span>
                            ) : (
                                <span className="text-[11px] text-[#64748B]">La solicitud quedará registrada como cancelada y le avisaremos al interesado por correo.</span>
                            )}
                        </label>
                        <div className="flex justify-end gap-3">
                            <SecondaryButton onClick={() => setStep('detail')}>Cancelar</SecondaryButton>
                            <button type="button" disabled={rejectForm.processing} onClick={reject} className="inline-flex items-center gap-2 rounded-[8px] bg-[#DC2626] px-4 py-2 text-[14px] font-semibold text-white hover:bg-[#B91C1C] disabled:opacity-60">
                                <CircleX className="h-4 w-4" /> Confirmar rechazo
                            </button>
                        </div>
                    </>
                )}
            </DialogContent>
        </Dialog>
    )
}

function Header({ icon, tone, title, description }: { icon: React.ReactNode; tone: string; title: string; description: string }) {
    return (
        <div className="flex items-start gap-3">
            <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${tone}`}>{icon}</span>
            <div className="flex flex-col gap-0.5">
                <DialogTitle className="text-[17px] font-bold text-[#0F172A]">{title}</DialogTitle>
                <DialogDescription className="text-[13px] text-[#475569]">{description}</DialogDescription>
            </div>
        </div>
    )
}

function Row({ label, value }: { label: string; value?: string | null }) {
    return (
        <div className="flex justify-between gap-4">
            <span className="text-[#64748B]">{label}</span>
            <span className="text-right font-medium text-[#0F172A]">{value || '—'}</span>
        </div>
    )
}
