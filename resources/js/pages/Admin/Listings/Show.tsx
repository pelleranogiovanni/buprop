import { Head, Link, useForm, usePage } from '@inertiajs/react'
import { ReactNode, useState } from 'react'
import {
    AlertTriangle, ArrowLeft, Ban, Building2, CalendarDays, Check, CircleCheck, CircleX, ExternalLink, Link2, MapPin, Star, User,
} from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { PropertyMap } from '@/components/PropertyMap'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'
import { ADMIN_CONTAINER, AdminBreadcrumb, AdminTitle } from '@/components/admin/AdminPageHeader'
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog'
import { amenityOptions, formatDate, formatPrice, operationLabels, propertyTypeLabels } from '@/lib/listing'
import type { SharedData } from '@/types'

interface ReviewListing {
    listing_id: string
    moderation_status: string
    title: string
    description: string
    property_type: string
    operation_type: string
    price: string
    currency: string
    neighborhood: string | null
    city: string | null
    location: string
    address: string
    map_url: string | null
    latitude: string
    longitude: string
    rooms: string
    bedrooms: string
    bathrooms: string
    total_m2: string
    covered_m2: string
    amenities: string[]
    required_documents: string[]
    requirements_other: string | null
    allows_pets: boolean
    allows_children: boolean
    payment_method: string | null
    services_included: string | null
    allowed_use: string | null
    availability_status: string
    available_from: string | null
    availability_notes: string | null
    images: Array<{ image_id: string; url: string; is_cover: boolean }>
    publisher: { name: string; type: 'agency' | 'owner'; email: string }
    created_at: string | null
    published_at: string | null
    rejected_at: string | null
    last_decision: { action: string; reason: string | null; admin_name: string | null; created_at: string | null } | null
    checklist: Array<{ label: string; ok: boolean }>
}

interface Options {
    required_documents: Record<string, string>
    payment_methods: Record<string, string>
    services_included: Record<string, string>
    allowed_uses: Record<string, string>
    availability_statuses: Record<string, string>
}

type PageProps = SharedData & { flash?: { moderationResult?: string | null } }

// Detalle de revisión y moderación (TFG Fig. 33 y 34, HU-005).
export default function AdminListingShow({ listing, options }: { listing: ReviewListing; options: Options }) {
    const { auth, flash } = usePage<PageProps>().props
    const [modal, setModal] = useState<'approve' | 'reject' | 'suspend' | null>(null)
    // El resultado llega como flash; se cierra recordando qué flash ya se mostró.
    const [closedFlash, setClosedFlash] = useState<unknown>(null)
    const result = flash?.moderationResult && closedFlash !== flash ? flash.moderationResult : null
    const closeResult = () => setClosedFlash(flash)
    const approveForm = useForm({})
    const rejectForm = useForm({ reason: '' })
    const suspendForm = useForm({ reason: '' })

    const inReview = listing.moderation_status === 'in_review'
    const cover = listing.images.find((image) => image.is_cover) ?? listing.images[0]
    const thumbnails = listing.images.filter((image) => image.image_id !== cover?.image_id)
    const publisherLabel = listing.publisher.type === 'agency' ? 'Inmobiliaria' : 'Propietario particular'

    const approve = () =>
        approveForm.post(`/admin/publicaciones/${listing.listing_id}/aprobar`, {
            preserveScroll: true,
            onSuccess: () => setModal(null),
        })

    const reject = () =>
        rejectForm.post(`/admin/publicaciones/${listing.listing_id}/rechazar`, {
            preserveScroll: true,
            onSuccess: () => {
                setModal(null)
                rejectForm.reset()
            },
        })

    const suspend = () =>
        suspendForm.post(`/admin/publicaciones/${listing.listing_id}/suspender`, {
            preserveScroll: true,
            onSuccess: () => {
                setModal(null)
                suspendForm.reset()
            },
        })

    const moderationError = [approveForm, rejectForm, suspendForm]
        .map((form) => (form.errors as Record<string, string>).moderation)
        .find(Boolean)

    return (
        <>
            <Head title={`Revisión: ${listing.title} — BuProp`} />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />
                <AdminBreadcrumb
                    items={[
                        { label: 'Administración' },
                        { label: 'Revisión de publicaciones', href: '/admin/publicaciones' },
                        { label: listing.title },
                    ]}
                />

                <main className={`${ADMIN_CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    <AdminTitle
                        title="Revisión de publicación"
                        description="Revisá la información cargada antes de aprobar o rechazar la publicación."
                        extra={<ModerationStatusBadge status={listing.moderation_status} />}
                        actions={
                            <Link href="/admin/publicaciones" className="inline-flex items-center gap-2 rounded-[8px] border border-border bg-card px-4 py-2 text-[14px] text-[#334155] hover:bg-muted">
                                <ArrowLeft className="h-4 w-4" /> Volver al panel de revisión
                            </Link>
                        }
                    />

                    {moderationError && (
                        <div className="rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] p-4 text-[13px] text-[#991B1B]">{moderationError}</div>
                    )}

                    {!inReview && <DecisionBanner listing={listing} onSuspend={() => setModal('suspend')} />}

                    {/* Resumen */}
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-[12px] border border-border bg-card p-5">
                        <div className="flex flex-col gap-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-[18px] font-semibold text-[#0F172A]">{listing.title}</span>
                                <span className="rounded-full bg-[#EEF2FF] px-2 py-0.5 text-[11px] font-semibold text-primary">{operationLabels[listing.operation_type]}</span>
                            </div>
                            <div className="flex flex-wrap gap-4 text-[12px] text-[#64748B]">
                                <span className="flex items-center gap-1"><MapPin className="h-3.5 w-3.5" />{listing.location}</span>
                                <span className="flex items-center gap-1">
                                    {listing.publisher.type === 'agency' ? <Building2 className="h-3.5 w-3.5" /> : <User className="h-3.5 w-3.5" />}
                                    {listing.publisher.name}
                                </span>
                                <span className="flex items-center gap-1"><CalendarDays className="h-3.5 w-3.5" />{formatDate(listing.created_at)}</span>
                            </div>
                        </div>
                        <div className="flex flex-col items-end gap-1">
                            <span className="text-[20px] font-bold text-[#0F172A]">{formatPrice(listing.price, listing.currency, listing.operation_type)}</span>
                            <span className="rounded-full bg-[#EEF2FF] px-2 py-0.5 text-[11px] text-primary">{publisherLabel}</span>
                        </div>
                    </div>

                    <div className="grid items-start gap-6 lg:grid-cols-[1fr_320px]">
                        <div className="flex flex-col gap-6">
                            <Section title="Imágenes">
                                {cover ? (
                                    <>
                                        <div className="relative overflow-hidden rounded-[10px]">
                                            <img src={cover.url} alt="Imagen principal" className="aspect-[16/7] w-full object-cover" />
                                            <span className="absolute top-3 left-3 inline-flex items-center gap-1 rounded-[6px] bg-primary px-2 py-1 text-[11px] font-semibold text-primary-foreground">
                                                <Star className="h-3 w-3" /> Imagen principal
                                            </span>
                                        </div>
                                        {thumbnails.length > 0 && (
                                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                                {thumbnails.map((image) => (
                                                    <a key={image.image_id} href={image.url} target="_blank" rel="noreferrer">
                                                        <img src={image.url} alt="" className="aspect-[4/3] w-full rounded-[8px] object-cover" />
                                                    </a>
                                                ))}
                                            </div>
                                        )}
                                    </>
                                ) : (
                                    <p className="text-[13px] text-destructive">La publicación no tiene imágenes.</p>
                                )}
                                <Hint>Verificá que las imágenes sean claras y correspondan a la propiedad publicada.</Hint>
                            </Section>

                            <Section title="Datos generales">
                                <Grid cols={2}>
                                    <Value label="Título">{listing.title}</Value>
                                    <Value label="Tipo de propiedad">{propertyTypeLabels[listing.property_type] ?? listing.property_type}</Value>
                                </Grid>
                                <Value label="Descripción"><span className="whitespace-pre-line">{listing.description}</span></Value>
                            </Section>

                            <Section title="Operación y precio">
                                <Grid cols={3}>
                                    <Value label="Operación">{operationLabels[listing.operation_type]}</Value>
                                    <Value label="Precio">{formatPrice(listing.price, listing.currency, listing.operation_type)}</Value>
                                    <Value label="Moneda">{listing.currency}</Value>
                                </Grid>
                            </Section>

                            <Section title="Ubicación">
                                <Grid cols={3}>
                                    <Value label="Provincia">Chaco</Value>
                                    <Value label="Ciudad">{listing.city ?? '—'}</Value>
                                    <Value label="Barrio o zona">{listing.neighborhood ?? '—'}</Value>
                                </Grid>
                                <Value label="Dirección o referencia">{listing.address}</Value>
                                <Value label="Enlace de Google Maps (opcional)">
                                    {listing.map_url ? (
                                        <a href={listing.map_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1.5 rounded-[6px] bg-[#EFF6FF] px-2.5 py-1 text-primary hover:underline">
                                            <Link2 className="h-3.5 w-3.5" /> {listing.map_url}
                                        </a>
                                    ) : 'No informado'}
                                </Value>
                                <Grid cols={2}>
                                    <Value label="Latitud">{listing.latitude || 'No informada'}</Value>
                                    <Value label="Longitud">{listing.longitude || 'No informada'}</Value>
                                </Grid>
                                <PropertyMap address={listing.address} cityName={listing.city ?? 'Villa Ángela'} neighborhoodName={listing.neighborhood ?? undefined} />
                            </Section>

                            <Section title="Características principales">
                                <Grid cols={5}>
                                    <Value label="Ambientes">{listing.rooms}</Value>
                                    <Value label="Dormitorios">{listing.bedrooms}</Value>
                                    <Value label="Baños">{listing.bathrooms}</Value>
                                    <Value label="M² totales">{listing.total_m2}</Value>
                                    <Value label="M² cubiertos">{listing.covered_m2}</Value>
                                </Grid>
                                <Value label="Comodidades">
                                    {listing.amenities.length === 0 ? 'Sin comodidades informadas' : (
                                        <span className="flex flex-wrap gap-2">
                                            {listing.amenities.map((amenity) => (
                                                <span key={amenity} className="inline-flex items-center gap-1 rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2.5 py-0.5 text-[12px] text-primary">
                                                    <Check className="h-3 w-3" />
                                                    {amenityOptions.find((option) => option.value === amenity)?.label ?? amenity}
                                                </span>
                                            ))}
                                        </span>
                                    )}
                                </Value>
                            </Section>

                            <Section title="Requisitos para avanzar">
                                {listing.required_documents.length === 0 ? (
                                    <p className="text-[13px] text-[#64748B]">No se marcaron requisitos.</p>
                                ) : (
                                    <div className="flex flex-col gap-2">
                                        {listing.required_documents.map((doc) => (
                                            <span key={doc} className="flex items-center gap-2 text-[14px] text-[#0F172A]">
                                                <span className="flex h-4 w-4 items-center justify-center rounded-[4px] bg-primary text-primary-foreground"><Check className="h-3 w-3" /></span>
                                                {options.required_documents[doc] ?? doc}
                                            </span>
                                        ))}
                                    </div>
                                )}
                                <Value label="Otros requisitos">{listing.requirements_other || 'Sin requisitos adicionales informados.'}</Value>
                            </Section>

                            <Section title="Condiciones">
                                <Grid cols={3}>
                                    <Value label="Acepta mascotas">{listing.allows_pets ? 'Sí' : 'No'}</Value>
                                    <Value label="Acepta grupo familiar">{listing.allows_children ? 'Sí' : 'No'}</Value>
                                    <Value label="Forma de pago">{label(options.payment_methods, listing.payment_method)}</Value>
                                    <Value label="Servicios incluidos">{label(options.services_included, listing.services_included)}</Value>
                                    <Value label="Uso permitido">{label(options.allowed_uses, listing.allowed_use)}</Value>
                                </Grid>
                            </Section>

                            <Section title="Disponibilidad">
                                <Grid cols={2}>
                                    <Value label="Estado de disponibilidad">{label(options.availability_statuses, listing.availability_status)}</Value>
                                    <Value label="Disponible desde">{listing.available_from ? formatDate(listing.available_from) : 'Sin fecha'}</Value>
                                </Grid>
                                <Value label="Observación">{listing.availability_notes || 'Sin observaciones.'}</Value>
                            </Section>
                        </div>

                        {/* Acciones de revisión */}
                        <aside className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-5 lg:sticky lg:top-24">
                            <h2 className="text-[15px] font-semibold text-[#0F172A]">Acciones de revisión</h2>
                            <div className="flex flex-col gap-2 text-[13px]">
                                <Row label="Estado actual"><ModerationStatusBadge status={listing.moderation_status} /></Row>
                                <Row label="Publicador"><span className="font-semibold text-[#0F172A]">{listing.publisher.name}</span></Row>
                                <Row label="Fecha de envío"><span className="font-semibold text-[#0F172A]">{formatDate(listing.created_at)}</span></Row>
                            </div>
                            <div className="flex flex-col gap-2 border-t border-border pt-4">
                                <span className="text-[13px] font-semibold text-[#0F172A]">Checklist de revisión</span>
                                {listing.checklist.map((item) => (
                                    <span key={item.label} className={`flex items-center gap-2 text-[13px] ${item.ok ? 'text-[#334155]' : 'text-[#DC2626]'}`}>
                                        {item.ok ? <CircleCheck className="h-4 w-4 text-[#15803D]" /> : <CircleX className="h-4 w-4" />}
                                        {item.label}
                                    </span>
                                ))}
                            </div>
                            {inReview ? (
                                <div className="flex flex-col gap-3 border-t border-border pt-4">
                                    <p className="text-[12px] text-[#64748B]">
                                        Aprobá la publicación solo si la información es suficiente y coherente. Si falta información, rechazala indicando el motivo para que el publicador pueda corregirla.
                                    </p>
                                    <button type="button" onClick={() => setModal('approve')} className="inline-flex items-center justify-center gap-2 rounded-[8px] bg-primary px-4 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                                        <CircleCheck className="h-4 w-4" /> Aprobar publicación
                                    </button>
                                    <button type="button" onClick={() => setModal('reject')} className="inline-flex items-center justify-center gap-2 rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] px-4 py-2.5 text-[14px] font-semibold text-[#DC2626] hover:bg-[#FEE2E2]">
                                        <CircleX className="h-4 w-4" /> Rechazar publicación
                                    </button>
                                </div>
                            ) : (
                                <p className="border-t border-border pt-4 text-[12px] text-[#64748B]">
                                    Esta publicación ya fue moderada. Si el publicador la edita, vuelve a revisión.
                                    {listing.moderation_status === 'published' && ' Si hace falta, podés suspenderla desde el aviso de estado.'}
                                </p>
                            )}
                        </aside>
                    </div>
                </main>

                <PublicFooter />
            </div>

            {/* Confirmar aprobación */}
            <Dialog open={modal === 'approve'} onOpenChange={(open) => !open && setModal(null)}>
                <DialogContent className="max-w-[520px] gap-4 p-6">
                    <ModalHeader icon={<CircleCheck className="h-5 w-5 text-[#15803D]" />} tone="bg-[#DCFCE7]" title="Aprobar publicación" description="La publicación quedará visible públicamente para los interesados." />
                    <ModalSummary listing={listing} next="published" />
                    <div className="flex justify-end gap-3">
                        <button type="button" onClick={() => setModal(null)} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cancelar</button>
                        <button type="button" disabled={approveForm.processing} onClick={approve} className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-4 py-2 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-60">
                            <Check className="h-4 w-4" /> Confirmar aprobación
                        </button>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Rechazar con motivo obligatorio */}
            <Dialog open={modal === 'reject'} onOpenChange={(open) => !open && setModal(null)}>
                <DialogContent className="max-w-[520px] gap-4 p-6">
                    <ModalHeader icon={<AlertTriangle className="h-5 w-5 text-[#DC2626]" />} tone="bg-[#FEE2E2]" title="Rechazar publicación" description="Indicá el motivo del rechazo para que el publicador pueda corregir la publicación." />
                    <ModalSummary listing={listing} next="rejected" />
                    <label className="flex flex-col gap-1.5">
                        <span className="text-[13px] font-semibold text-[#0F172A]">Motivo de rechazo <span className="text-[#DC2626]">*</span></span>
                        <textarea
                            value={rejectForm.data.reason}
                            onChange={(event) => rejectForm.setData('reason', event.target.value)}
                            rows={4}
                            placeholder="Ej. La publicación requiere completar información de ubicación y mejorar la calidad de las imágenes."
                            className="w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 py-2 text-[14px] outline-none focus:border-primary"
                        />
                        {rejectForm.errors.reason ? (
                            <span className="text-[12px] text-destructive">{rejectForm.errors.reason}</span>
                        ) : (
                            <span className="text-[11px] text-[#64748B]">Este motivo será visible para el propietario o inmobiliaria en su panel de publicaciones.</span>
                        )}
                    </label>
                    <div className="flex justify-end gap-3">
                        <button type="button" onClick={() => setModal(null)} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cancelar</button>
                        <button type="button" disabled={rejectForm.processing} onClick={reject} className="inline-flex items-center gap-2 rounded-[8px] bg-[#DC2626] px-4 py-2 text-[14px] font-semibold text-white hover:bg-[#B91C1C] disabled:opacity-60">
                            <CircleX className="h-4 w-4" /> Confirmar rechazo
                        </button>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Suspender una publicación publicada (TFG, Roles y permisos) */}
            <Dialog open={modal === 'suspend'} onOpenChange={(open) => !open && setModal(null)}>
                <DialogContent className="max-w-[520px] gap-4 p-6">
                    <ModalHeader icon={<AlertTriangle className="h-5 w-5 text-[#DC2626]" />} tone="bg-[#FEE2E2]" title="Suspender publicación" description="La publicación dejará de mostrarse públicamente y volverá al publicador con el motivo para que la corrija." />
                    <ModalSummary listing={listing} next="rejected" />
                    <label className="flex flex-col gap-1.5">
                        <span className="text-[13px] font-semibold text-[#0F172A]">Motivo de la suspensión <span className="text-[#DC2626]">*</span></span>
                        <textarea
                            value={suspendForm.data.reason}
                            onChange={(event) => suspendForm.setData('reason', event.target.value)}
                            rows={4}
                            placeholder="Ej. Se recibieron reportes de que la propiedad ya no está disponible."
                            className="w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 py-2 text-[14px] outline-none focus:border-primary"
                        />
                        {suspendForm.errors.reason ? (
                            <span className="text-[12px] text-destructive">{suspendForm.errors.reason}</span>
                        ) : (
                            <span className="text-[11px] text-[#64748B]">Este motivo será visible para el propietario o inmobiliaria en su panel de publicaciones.</span>
                        )}
                    </label>
                    <div className="flex justify-end gap-3">
                        <button type="button" onClick={() => setModal(null)} className="rounded-[8px] border border-border px-4 py-2 text-[14px] hover:bg-muted">Cancelar</button>
                        <button type="button" disabled={suspendForm.processing} onClick={suspend} className="inline-flex items-center gap-2 rounded-[8px] bg-[#DC2626] px-4 py-2 text-[14px] font-semibold text-white hover:bg-[#B91C1C] disabled:opacity-60">
                            <Ban className="h-4 w-4" /> Confirmar suspensión
                        </button>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Resultado */}
            <Dialog open={result !== null} onOpenChange={(open) => !open && closeResult()}>
                <DialogContent className="max-w-[480px] gap-4 p-8 text-center">
                    <div className={`mx-auto flex h-14 w-14 items-center justify-center rounded-full ${result === 'published' ? 'bg-[#DCFCE7]' : 'bg-[#FEE2E2]'}`}>
                        {result === 'published' ? <CircleCheck className="h-7 w-7 text-[#15803D]" /> : <AlertTriangle className="h-7 w-7 text-[#DC2626]" />}
                    </div>
                    <DialogTitle className="text-[18px] font-bold text-[#0F172A]">
                        {resultTitles[result ?? ''] ?? ''}
                    </DialogTitle>
                    <DialogDescription className="text-[14px] text-[#475569]">
                        {resultDescriptions[result ?? ''] ?? ''}
                    </DialogDescription>
                    <Link href="/admin/publicaciones" className="mx-auto rounded-[8px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90">
                        Volver al panel de revisión
                    </Link>
                </DialogContent>
            </Dialog>
        </>
    )
}

const resultTitles: Record<string, string> = {
    published: 'Publicación aprobada',
    rejected: 'Publicación rechazada',
    suspended: 'Publicación suspendida',
}

const resultDescriptions: Record<string, string> = {
    published: 'La publicación fue aprobada correctamente y ya puede mostrarse públicamente.',
    rejected: 'La publicación fue rechazada y el motivo quedó disponible para el publicador.',
    suspended: 'La publicación dejó de mostrarse públicamente y el motivo quedó disponible para el publicador.',
}

function label(options: Record<string, string>, value: string | null): string {
    return value ? options[value] ?? value : 'No informado'
}

function DecisionBanner({ listing, onSuspend }: { listing: ReviewListing; onSuspend: () => void }) {
    const decision = listing.last_decision
    if (listing.moderation_status === 'published') {
        return (
            <div className="flex flex-wrap items-start gap-4 rounded-[12px] border border-[#A7F3D0] bg-[#ECFDF5] p-5">
                <CircleCheck className="h-6 w-6 text-[#15803D]" />
                <div className="flex flex-1 flex-col gap-2 text-[13px]">
                    <span className="flex flex-wrap items-center gap-2">
                        <span className="font-semibold text-[#0F172A]">Estado:</span>
                        <ModerationStatusBadge status="published" />
                        <span className="text-[#64748B]">Aprobada el {formatDate(listing.published_at)}{decision?.admin_name ? ` por ${decision.admin_name}` : ''}</span>
                    </span>
                    <span className="text-[#334155]">Esta publicación ya fue aprobada y se encuentra disponible públicamente.</span>
                    <div className="flex flex-wrap gap-2">
                        <Link href={`/properties/${listing.listing_id}`} className="inline-flex w-fit items-center gap-2 rounded-[8px] bg-primary px-4 py-2 font-semibold text-primary-foreground hover:bg-primary/90">
                            <ExternalLink className="h-4 w-4" /> Ver publicación pública
                        </Link>
                        <button type="button" onClick={onSuspend} className="inline-flex w-fit items-center gap-2 rounded-[8px] border border-[#FECACA] bg-white px-4 py-2 font-semibold text-[#DC2626] hover:bg-[#FEF2F2]">
                            <Ban className="h-4 w-4" /> Suspender publicación
                        </button>
                    </div>
                </div>
            </div>
        )
    }

    if (listing.moderation_status === 'rejected') {
        const suspended = decision?.action === 'suspended'
        return (
            <div className="flex flex-wrap items-start gap-4 rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] p-5">
                <AlertTriangle className="h-6 w-6 text-[#DC2626]" />
                <div className="flex flex-1 flex-col gap-2 text-[13px]">
                    <span className="flex flex-wrap items-center gap-2">
                        <span className="font-semibold text-[#0F172A]">Estado:</span>
                        <ModerationStatusBadge status="rejected" />
                        <span className="text-[#64748B]">{suspended ? 'Suspendida' : 'Rechazada'} el {formatDate(listing.rejected_at)}{decision?.admin_name ? ` por ${decision.admin_name}` : ''}</span>
                    </span>
                    <div className="rounded-[8px] border border-[#FECACA] bg-white p-3">
                        <span className="text-[11px] text-[#64748B]">{suspended ? 'Motivo de la suspensión' : 'Motivo de rechazo'}</span>
                        <p className="text-[14px] text-[#0F172A]">{decision?.reason ?? 'Sin motivo registrado.'}</p>
                    </div>
                    <span className="text-[#475569]">El publicador deberá corregir la publicación y enviarla nuevamente a revisión.</span>
                </div>
            </div>
        )
    }

    return null
}

function ModalHeader({ icon, tone, title, description }: { icon: ReactNode; tone: string; title: string; description: string }) {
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

function ModalSummary({ listing, next }: { listing: ReviewListing; next: string }) {
    return (
        <div className="flex flex-col gap-2 rounded-[10px] border border-border bg-[#F8FAFC] p-4 text-[13px]">
            <Row label="Propiedad"><span className="font-semibold text-[#0F172A]">{listing.title}</span></Row>
            <Row label="Publicador"><span className="font-semibold text-[#0F172A]">{listing.publisher.name}</span></Row>
            <Row label="Estado actual"><ModerationStatusBadge status={listing.moderation_status} /></Row>
            <Row label="Nuevo estado"><ModerationStatusBadge status={next} /></Row>
        </div>
    )
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-6">
            <h2 className="text-[16px] font-semibold text-[#0F172A]">{title}</h2>
            {children}
        </section>
    )
}

function Grid({ cols, children }: { cols: 2 | 3 | 5; children: ReactNode }) {
    const classes = { 2: 'sm:grid-cols-2', 3: 'sm:grid-cols-3', 5: 'sm:grid-cols-5' }
    return <div className={`grid gap-4 ${classes[cols]}`}>{children}</div>
}

function Value({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1">
            <span className="text-[11px] text-[#64748B]">{label}</span>
            <span className="text-[14px] text-[#0F172A]">{children}</span>
        </div>
    )
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-[#64748B]">{label}</span>
            {children}
        </div>
    )
}

function Hint({ children }: { children: ReactNode }) {
    return <p className="text-[12px] text-[#64748B]">{children}</p>
}
