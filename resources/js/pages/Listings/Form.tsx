import { Head, Link, useForm, usePage } from '@inertiajs/react'
import { FormEvent, InputHTMLAttributes, ReactNode, useEffect, useMemo, useState } from 'react'
import {
    AlertTriangle, ArrowLeft, Bath, BedDouble, Building2, Check, Clock, ImagePlus, Lightbulb, Link2, MapPin, Maximize, Send, Star, X,
} from 'lucide-react'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { ModerationStatusBadge } from '@/components/listings/ModerationStatusBadge'
import { amenityOptions, formatPrice, operationLabels, propertyTypeLabels } from '@/lib/listing'
import type { SharedData } from '@/types'

interface Neighborhood {
    neighborhood_id: string
    name: string
}

interface ExistingImage {
    image_id: string
    url: string
    is_cover: boolean
}

interface ListingFormData {
    listing_id: string
    moderation_status: string
    rejection_reason: string | null
    rejection_action: string | null
    title: string
    description: string
    property_type: string
    operation_type: string
    price: string
    currency: string
    neighborhood_id: string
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
    images: ExistingImage[]
}

interface Options {
    required_documents: Record<string, string>
    payment_methods: Record<string, string>
    services_included: Record<string, string>
    allowed_uses: Record<string, string>
    availability_statuses: Record<string, string>
}

interface ListingFormProps {
    neighborhoods: Neighborhood[]
    options: Options
    publisher: { is_agency: boolean; label: string }
    listing: ListingFormData | null
}

const MAX_IMAGES = 5
const MAX_IMAGE_BYTES = 5 * 1024 * 1024
const ACCEPTED_TYPES = ['image/jpeg', 'image/png']
const CONTAINER = 'mx-auto w-full max-w-[1200px] px-6'

// Alta y edición de publicaciones (TFG Fig. 27 y 28, HU-004).
export default function ListingForm({ neighborhoods, options, publisher, listing }: ListingFormProps) {
    const { auth } = usePage<SharedData>().props
    const isEdit = listing !== null

    const { data, setData, post, processing, errors, transform } = useForm({
        title: listing?.title ?? '',
        description: listing?.description ?? '',
        property_type: listing?.property_type ?? 'house',
        operation_type: listing?.operation_type ?? 'rent',
        price: listing?.price ?? '',
        currency: listing?.currency ?? 'ARS',
        neighborhood_id: listing?.neighborhood_id ?? '',
        address: listing?.address ?? '',
        map_url: listing?.map_url ?? '',
        latitude: listing?.latitude ?? '',
        longitude: listing?.longitude ?? '',
        rooms: listing?.rooms ?? '',
        bedrooms: listing?.bedrooms ?? '',
        bathrooms: listing?.bathrooms ?? '',
        total_m2: listing?.total_m2 ?? '',
        covered_m2: listing?.covered_m2 ?? '',
        amenities: listing?.amenities ?? ([] as string[]),
        required_documents: listing?.required_documents ?? ([] as string[]),
        requirements_other: listing?.requirements_other ?? '',
        allows_pets: listing?.allows_pets ?? false,
        allows_children: listing?.allows_children ?? true,
        payment_method: listing?.payment_method ?? 'transfer',
        services_included: listing?.services_included ?? 'not_included',
        allowed_use: listing?.allowed_use ?? 'residential',
        availability_status: listing?.availability_status ?? 'available',
        available_from: listing?.available_from ?? '',
        availability_notes: listing?.availability_notes ?? '',
        images: [] as File[],
        removed_image_ids: [] as string[],
        cover_image: '' as string,
        cover_image_index: 0,
    })

    const [imageError, setImageError] = useState<string | null>(null)
    const keptImages = (listing?.images ?? []).filter((image) => !data.removed_image_ids.includes(image.image_id))
    const totalImages = keptImages.length + data.images.length

    // Portada: "existing:{id}" o "new:{índice}".
    const initialCover = listing?.images.find((image) => image.is_cover)
    const [cover, setCover] = useState<string>(initialCover ? `existing:${initialCover.image_id}` : 'new:0')

    const newPreviews = useMemo(() => data.images.map((file) => URL.createObjectURL(file)), [data.images])
    useEffect(() => () => newPreviews.forEach((url) => URL.revokeObjectURL(url)), [newPreviews])

    // Si la portada elegida desaparece, pasa a la primera imagen disponible.
    useEffect(() => {
        const [type, value] = cover.split(':')
        const stillThere = type === 'existing'
            ? keptImages.some((image) => image.image_id === value)
            : Number(value) < data.images.length
        if (!stillThere) {
            setCover(keptImages[0] ? `existing:${keptImages[0].image_id}` : 'new:0')
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [data.images.length, data.removed_image_ids.length])

    const addFiles = (files: FileList | null) => {
        if (!files) return
        setImageError(null)
        const accepted: File[] = []
        for (const file of Array.from(files)) {
            if (!ACCEPTED_TYPES.includes(file.type)) {
                setImageError(`"${file.name}" no es JPG o PNG.`)
                continue
            }
            if (file.size > MAX_IMAGE_BYTES) {
                setImageError(`"${file.name}" supera los 5 MB.`)
                continue
            }
            accepted.push(file)
        }
        const room = MAX_IMAGES - totalImages
        if (accepted.length > room) {
            setImageError(`Podés tener hasta ${MAX_IMAGES} imágenes.`)
        }
        setData('images', [...data.images, ...accepted.slice(0, Math.max(room, 0))])
    }

    const removeNewImage = (index: number) => {
        setData('images', data.images.filter((_, i) => i !== index))
        const [type, value] = cover.split(':')
        if (type === 'new' && Number(value) > index) setCover(`new:${Number(value) - 1}`)
    }

    const removeExistingImage = (imageId: string) => {
        setData('removed_image_ids', [...data.removed_image_ids, imageId])
    }

    const toggleInArray = (field: 'amenities' | 'required_documents', value: string) => {
        const current = data[field]
        setData(field, current.includes(value) ? current.filter((item) => item !== value) : [...current, value])
    }

    const submit = (event: FormEvent) => {
        event.preventDefault()
        const [coverType, coverValue] = cover.split(':')

        if (isEdit) {
            transform((form) => ({ ...form, cover_image: cover, _method: 'put' }))
            post(`/listings/${listing.listing_id}`, { forceFormData: true, preserveScroll: true })
        } else {
            transform((form) => ({ ...form, cover_image_index: coverType === 'new' ? Number(coverValue) : 0 }))
            post('/listings', { forceFormData: true, preserveScroll: true })
        }
    }

    const coverPreview = (() => {
        const [type, value] = cover.split(':')
        if (type === 'existing') return keptImages.find((image) => image.image_id === value)?.url
        return newPreviews[Number(value)] ?? keptImages[0]?.url
    })()

    const isAgency = publisher.is_agency
    const publisherLabel = publisher.label
    const neighborhoodName = neighborhoods.find((n) => n.neighborhood_id === data.neighborhood_id)?.name
    const pricePreview = formatPrice(data.price, data.currency, data.operation_type)
    const errorCount = Object.keys(errors).length

    return (
        <>
            <Head title={`${isEdit ? 'Editar publicación' : 'Crear publicación'} — BuProp`} />

            <div className="flex min-h-screen flex-col bg-[#F8FAFC]">
                <AuthenticatedHeader user={auth.user} />

                <div className="w-full border-b border-border bg-card">
                    <nav className={`${CONTAINER} flex items-center gap-2 py-3 text-[13px]`}>
                        <Link href="/" className="text-primary hover:underline">Inicio</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <Link href="/dashboard" className="text-primary hover:underline">Panel de publicaciones</Link>
                        <span className="text-[#94A3B8]">›</span>
                        <span className="font-medium text-[#0F172A]">{isEdit ? 'Editar publicación' : 'Crear publicación'}</span>
                    </nav>
                </div>

                <main className={`${CONTAINER} flex flex-1 flex-col gap-6 py-9`}>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="flex flex-col gap-1.5">
                            <div className="flex flex-wrap items-center gap-3">
                                <h1 className="text-[26px] font-bold text-[#0F172A]">{isEdit ? 'Editar publicación' : 'Crear publicación'}</h1>
                                {isAgency && (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-[#C7D2FE] bg-[#EEF2FF] px-2.5 py-0.5 text-[12px] font-semibold text-primary">
                                        <Building2 className="h-3.5 w-3.5" /> Inmobiliaria
                                    </span>
                                )}
                            </div>
                            <p className="text-[14px] text-[#475569]">
                                {isEdit
                                    ? 'Corregí los datos de la publicación y volvé a enviarla a revisión.'
                                    : 'Completá los datos de la propiedad para enviarla a revisión.'}
                            </p>
                        </div>
                        <Link
                            href="/dashboard"
                            className="inline-flex items-center gap-2 rounded-[8px] border border-border bg-card px-4 py-2 text-[14px] text-[#334155] hover:bg-muted"
                        >
                            <ArrowLeft className="h-4 w-4" /> Volver al panel
                        </Link>
                    </div>

                    {isEdit && listing.moderation_status === 'rejected' ? (
                        <div className="flex gap-3 rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] p-4">
                            <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0 text-[#DC2626]" />
                            <div className="flex flex-col gap-1 text-[13px]">
                                <div className="flex items-center gap-2">
                                    <span className="font-semibold text-[#991B1B]">{listing.rejection_action === 'suspended' ? 'Publicación suspendida' : 'Publicación rechazada'}</span>
                                    <ModerationStatusBadge status="rejected" />
                                </div>
                                <p className="text-[#7F1D1D]">
                                    <span className="font-medium">Motivo: </span>
                                    {listing.rejection_reason ?? 'El administrador no indicó un motivo.'}
                                </p>
                                <p className="text-[#991B1B]">Al guardar los cambios, la publicación vuelve a revisión.</p>
                            </div>
                        </div>
                    ) : (
                        <div className="flex gap-3 rounded-[12px] border border-[#FDE68A] bg-[#FFFBEB] p-4">
                            <Clock className="mt-0.5 h-5 w-5 shrink-0 text-[#B45309]" />
                            <div className="flex flex-col gap-1 text-[13px]">
                                <div className="flex items-center gap-2">
                                    <span className="font-semibold text-[#92400E]">{isEdit ? 'Al guardar:' : 'Estado inicial:'}</span>
                                    <ModerationStatusBadge status="in_review" />
                                </div>
                                <p className="text-[#92400E]">
                                    {isEdit
                                        ? 'Cualquier cambio vuelve a enviar la publicación a revisión y deja de mostrarse hasta que un administrador la apruebe.'
                                        : 'Una vez enviada, la publicación será revisada por un administrador antes de mostrarse públicamente.'}
                                </p>
                            </div>
                        </div>
                    )}

                    {errorCount > 0 && (
                        <div className="rounded-[12px] border border-[#FECACA] bg-[#FEF2F2] p-4 text-[13px] text-[#991B1B]">
                            Revisá los campos marcados: hay {errorCount} {errorCount === 1 ? 'error' : 'errores'} en el formulario.
                        </div>
                    )}

                    <form onSubmit={submit} className="grid items-start gap-6 lg:grid-cols-[1fr_340px]" noValidate>
                        <div className="flex flex-col gap-6">
                            <Section title="Datos generales">
                                <Field label="Título de la publicación" error={errors.title}>
                                    <TextInput value={data.title} onChange={(v) => setData('title', v)} placeholder="Ej. Casa en alquiler con patio" maxLength={200} />
                                </Field>
                                <Field label="Tipo de propiedad" error={errors.property_type}>
                                    <SelectInput value={data.property_type} onChange={(v) => setData('property_type', v)} options={propertyTypeLabels} />
                                </Field>
                                <Field label="Descripción" error={errors.description}>
                                    <textarea
                                        value={data.description}
                                        onChange={(event) => setData('description', event.target.value)}
                                        rows={4}
                                        placeholder="Describí la propiedad, sus ambientes, ubicación y principales características."
                                        className={inputClass}
                                    />
                                </Field>
                            </Section>

                            <Section title="Operación y precio">
                                <Field label="Tipo de operación" error={errors.operation_type}>
                                    <ChipGroup value={data.operation_type} onChange={(v) => setData('operation_type', v)} options={operationLabels} />
                                </Field>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label={data.operation_type === 'rent' ? 'Precio mensual' : 'Precio'} error={errors.price}>
                                        <TextInput type="number" value={data.price} onChange={(v) => setData('price', v)} placeholder="Ej. 280000" min={1} />
                                    </Field>
                                    <Field label="Moneda" error={errors.currency}>
                                        <SelectInput value={data.currency} onChange={(v) => setData('currency', v)} options={{ ARS: 'ARS', USD: 'USD' }} />
                                    </Field>
                                </div>
                                {pricePreview && (
                                    <div className="rounded-[8px] border border-[#BFDBFE] bg-[#EFF6FF] px-4 py-2.5 text-[13px] text-[#475569]">
                                        Vista previa: <span className="font-semibold text-primary">{pricePreview}</span>
                                    </div>
                                )}
                            </Section>

                            <Section title="Ubicación">
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field label="Provincia">
                                        <TextInput value="Chaco" onChange={() => {}} disabled />
                                    </Field>
                                    <Field label="Ciudad">
                                        <TextInput value="Villa Ángela" onChange={() => {}} disabled />
                                    </Field>
                                    <Field label="Barrio o zona" error={errors.neighborhood_id}>
                                        <select
                                            value={data.neighborhood_id}
                                            onChange={(event) => setData('neighborhood_id', event.target.value)}
                                            className={inputClass}
                                        >
                                            <option value="">Elegí un barrio</option>
                                            {neighborhoods.map((n) => (
                                                <option key={n.neighborhood_id} value={n.neighborhood_id}>{n.name}</option>
                                            ))}
                                        </select>
                                    </Field>
                                </div>
                                <Field label="Dirección o referencia" error={errors.address}>
                                    <TextInput value={data.address} onChange={(v) => setData('address', v)} placeholder="Ej. Zona céntrica, cercana a avenida principal" maxLength={140} />
                                </Field>
                                <Field
                                    label="Enlace de Google Maps (opcional)"
                                    error={errors.map_url}
                                    hint="Este enlace puede ayudar a completar la ubicación y las coordenadas de la propiedad."
                                >
                                    <div className="relative">
                                        <Link2 className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#94A3B8]" />
                                        <TextInput value={data.map_url} onChange={(v) => setData('map_url', v)} placeholder="Pegá el link de Google Maps de la ubicación" className="pl-9" />
                                    </div>
                                </Field>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Latitud (opcional)" error={errors.latitude}>
                                        <TextInput type="number" value={data.latitude} onChange={(v) => setData('latitude', v)} placeholder="Ej. -27.580" step="any" />
                                    </Field>
                                    <Field label="Longitud (opcional)" error={errors.longitude}>
                                        <TextInput type="number" value={data.longitude} onChange={(v) => setData('longitude', v)} placeholder="Ej. -60.720" step="any" />
                                    </Field>
                                </div>
                                <p className="text-[12px] text-[#64748B]">
                                    La ubicación puede mostrarse de forma aproximada para proteger la privacidad del publicador.
                                </p>
                            </Section>

                            <Section title="Características principales">
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field label="Ambientes" error={errors.rooms}>
                                        <TextInput type="number" value={data.rooms} onChange={(v) => setData('rooms', v)} placeholder="3" min={1} />
                                    </Field>
                                    <Field label="Dormitorios" error={errors.bedrooms}>
                                        <TextInput type="number" value={data.bedrooms} onChange={(v) => setData('bedrooms', v)} placeholder="2" min={0} />
                                    </Field>
                                    <Field label="Baños" error={errors.bathrooms}>
                                        <TextInput type="number" value={data.bathrooms} onChange={(v) => setData('bathrooms', v)} placeholder="1" min={1} />
                                    </Field>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Metros cuadrados totales" error={errors.total_m2}>
                                        <TextInput type="number" value={data.total_m2} onChange={(v) => setData('total_m2', v)} placeholder="120" min={1} />
                                    </Field>
                                    <Field label="Metros cuadrados cubiertos" error={errors.covered_m2}>
                                        <TextInput type="number" value={data.covered_m2} onChange={(v) => setData('covered_m2', v)} placeholder="90" min={1} />
                                    </Field>
                                </div>
                                <Field label="Comodidades" error={errors.amenities}>
                                    <div className="flex flex-wrap gap-2">
                                        {amenityOptions.map((amenity) => (
                                            <Chip
                                                key={amenity.value}
                                                active={data.amenities.includes(amenity.value)}
                                                onClick={() => toggleInArray('amenities', amenity.value)}
                                            >
                                                {amenity.label}
                                            </Chip>
                                        ))}
                                    </div>
                                </Field>
                            </Section>

                            <Section title="Imágenes de la propiedad">
                                <label className="flex cursor-pointer flex-col items-center gap-2 rounded-[10px] border-2 border-dashed border-[#BFDBFE] bg-[#EFF6FF] px-6 py-8 text-center">
                                    <ImagePlus className="h-7 w-7 text-primary" />
                                    <span className="text-[14px] font-semibold text-[#0F172A]">Arrastrá imágenes o seleccioná archivos</span>
                                    <span className="text-[12px] text-[#64748B]">JPG, PNG hasta 5 MB cada una · máximo {MAX_IMAGES} imágenes ({totalImages}/{MAX_IMAGES})</span>
                                    <span className="mt-1 rounded-[8px] bg-primary px-4 py-1.5 text-[13px] font-semibold text-primary-foreground">Subir imágenes</span>
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png"
                                        multiple
                                        className="sr-only"
                                        disabled={totalImages >= MAX_IMAGES}
                                        onChange={(event) => {
                                            addFiles(event.target.files)
                                            event.target.value = ''
                                        }}
                                    />
                                </label>
                                {(imageError || errors.images || imageFieldError(errors)) && (
                                    <p className="text-[12px] text-destructive">{imageError ?? errors.images ?? imageFieldError(errors)}</p>
                                )}
                                {totalImages > 0 && (
                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        {keptImages.map((image) => (
                                            <ImageTile
                                                key={image.image_id}
                                                src={image.url}
                                                isCover={cover === `existing:${image.image_id}`}
                                                onCover={() => setCover(`existing:${image.image_id}`)}
                                                onRemove={() => removeExistingImage(image.image_id)}
                                            />
                                        ))}
                                        {newPreviews.map((src, index) => (
                                            <ImageTile
                                                key={src}
                                                src={src}
                                                isCover={cover === `new:${index}`}
                                                onCover={() => setCover(`new:${index}`)}
                                                onRemove={() => removeNewImage(index)}
                                            />
                                        ))}
                                    </div>
                                )}
                                <p className="text-[12px] text-[#64748B]">
                                    Las imágenes ayudan a que la publicación sea revisada correctamente. Tocá la estrella para elegir la portada.
                                </p>
                            </Section>

                            <Section title="Requisitos para avanzar">
                                <div className="flex flex-col gap-2.5">
                                    {Object.entries(options.required_documents).map(([value, label]) => (
                                        <label key={value} className="flex items-center gap-2.5 text-[14px] text-[#0F172A]">
                                            <input
                                                type="checkbox"
                                                checked={data.required_documents.includes(value)}
                                                onChange={() => toggleInArray('required_documents', value)}
                                                className="h-4 w-4 accent-[var(--primary)]"
                                            />
                                            {label}
                                        </label>
                                    ))}
                                </div>
                                <Field label="Otros requisitos" error={errors.requirements_other}>
                                    <textarea
                                        value={data.requirements_other}
                                        onChange={(event) => setData('requirements_other', event.target.value)}
                                        rows={3}
                                        placeholder="Agregá requisitos adicionales si corresponde."
                                        className={inputClass}
                                    />
                                </Field>
                            </Section>

                            <Section title="Condiciones">
                                <Field label="Acepta mascotas" error={errors.allows_pets}>
                                    <ChipGroup
                                        value={data.allows_pets ? '1' : '0'}
                                        onChange={(v) => setData('allows_pets', v === '1')}
                                        options={{ '1': 'Sí', '0': 'No' }}
                                    />
                                </Field>
                                <Field label="Acepta niños o grupo familiar" error={errors.allows_children}>
                                    <ChipGroup
                                        value={data.allows_children ? '1' : '0'}
                                        onChange={(v) => setData('allows_children', v === '1')}
                                        options={{ '1': 'Sí', '0': 'No' }}
                                    />
                                </Field>
                                <Field label="Forma de pago" error={errors.payment_method}>
                                    <ChipGroup value={data.payment_method} onChange={(v) => setData('payment_method', v)} options={options.payment_methods} />
                                </Field>
                                <Field label="Servicios incluidos" error={errors.services_included}>
                                    <ChipGroup value={data.services_included} onChange={(v) => setData('services_included', v)} options={options.services_included} />
                                </Field>
                                <Field label="Uso permitido" error={errors.allowed_use}>
                                    <ChipGroup value={data.allowed_use} onChange={(v) => setData('allowed_use', v)} options={options.allowed_uses} />
                                </Field>
                            </Section>

                            <Section title="Disponibilidad">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Estado de disponibilidad" error={errors.availability_status}>
                                        <SelectInput value={data.availability_status} onChange={(v) => setData('availability_status', v)} options={options.availability_statuses} />
                                    </Field>
                                    <Field label="Disponible desde" error={errors.available_from}>
                                        <TextInput type="date" value={data.available_from} onChange={(v) => setData('available_from', v)} />
                                    </Field>
                                </div>
                                <Field label="Observación de disponibilidad" error={errors.availability_notes}>
                                    <textarea
                                        value={data.availability_notes}
                                        onChange={(event) => setData('availability_notes', event.target.value)}
                                        rows={2}
                                        placeholder="Ej. Disponible a partir del 01/07/2026."
                                        className={inputClass}
                                    />
                                </Field>
                                {isEdit && listing.moderation_status === 'published' && (
                                    <p className="text-[12px] text-[#475569]">
                                        Si sólo cambiás la disponibilidad, la publicación sigue visible sin pasar por revisión. Cualquier otro cambio la vuelve a revisión.
                                    </p>
                                )}
                            </Section>

                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div className="flex gap-3">
                                    <Link href="/dashboard" className="rounded-[8px] border border-border bg-card px-4 py-2.5 text-[14px] text-[#334155] hover:bg-muted">
                                        Cancelar
                                    </Link>
                                </div>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="inline-flex items-center gap-2 rounded-[8px] bg-primary px-5 py-2.5 text-[14px] font-semibold text-primary-foreground hover:bg-primary/90 disabled:opacity-60"
                                >
                                    <Send className="h-4 w-4" />
                                    {processing ? 'Enviando...' : isEdit ? 'Guardar cambios y enviar a revisión' : 'Enviar a revisión'}
                                </button>
                            </div>
                        </div>

                        {/* Resumen lateral */}
                        <aside className="flex flex-col gap-4 lg:sticky lg:top-24">
                            <div className="flex flex-col gap-3 rounded-[12px] border border-border bg-card p-5">
                                <h2 className="text-[14px] font-semibold text-[#0F172A]">Resumen de publicación</h2>
                                <div className="aspect-[4/3] overflow-hidden rounded-[8px] bg-[#F1F5F9]">
                                    {coverPreview ? (
                                        <img src={coverPreview} alt="Portada" className="h-full w-full object-cover" />
                                    ) : (
                                        <div className="flex h-full items-center justify-center text-[12px] text-[#94A3B8]">Sin imagen de portada</div>
                                    )}
                                </div>
                                <div className="flex flex-col gap-1">
                                    <span className="text-[15px] font-semibold text-[#0F172A]">{data.title || 'Título de la publicación'}</span>
                                    <span className="flex items-center gap-1 text-[12px] text-[#64748B]">
                                        <MapPin className="h-3.5 w-3.5" />
                                        {neighborhoodName ? `${neighborhoodName}, Villa Ángela` : 'Villa Ángela, Chaco'}
                                    </span>
                                </div>
                                <div className="flex items-center gap-2 text-[13px]">
                                    <span className="rounded-full bg-[#EEF2FF] px-2 py-0.5 text-[11px] font-semibold text-primary">
                                        {operationLabels[data.operation_type]}
                                    </span>
                                    <span className="font-semibold text-[#0F172A]">{pricePreview || '—'}</span>
                                </div>
                                <div className="flex gap-4 text-[12px] text-[#475569]">
                                    <span className="flex items-center gap-1"><BedDouble className="h-3.5 w-3.5" />{data.bedrooms || '–'}</span>
                                    <span className="flex items-center gap-1"><Bath className="h-3.5 w-3.5" />{data.bathrooms || '–'}</span>
                                    <span className="flex items-center gap-1"><Maximize className="h-3.5 w-3.5" />{data.total_m2 ? `${data.total_m2} m²` : '–'}</span>
                                </div>
                                <div className="flex items-center justify-between border-t border-border pt-3 text-[13px]">
                                    <span className="text-[#475569]">Estado</span>
                                    <ModerationStatusBadge status="in_review" />
                                </div>
                                <div className="flex flex-col gap-0.5 text-[12px]">
                                    <span className="text-[#64748B]">Publicado por</span>
                                    <span className="font-semibold text-[#0F172A]">{publisherLabel}</span>
                                    <span className="text-[#64748B]">La publicación sólo estará visible públicamente cuando sea aprobada.</span>
                                </div>
                            </div>

                            <div className="flex flex-col gap-2 rounded-[12px] border border-[#BFDBFE] bg-[#EFF6FF] p-5 text-[12px] text-[#334155]">
                                <span className="flex items-center gap-1.5 text-[13px] font-semibold text-primary">
                                    <Lightbulb className="h-4 w-4" /> Antes de enviar
                                </span>
                                {[
                                    'Completá ubicación, características e imágenes principales.',
                                    'Verificá precio, operación y forma de pago.',
                                    'Las publicaciones se revisan en un plazo de 24 a 48 hs.',
                                ].map((tip) => (
                                    <span key={tip} className="flex gap-1.5"><Check className="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" />{tip}</span>
                                ))}
                            </div>
                        </aside>
                    </form>
                </main>

                <PublicFooter />
            </div>
        </>
    )
}

const inputClass =
    'w-full rounded-[8px] border border-border bg-[#F8FAFC] px-3 py-2 text-[14px] text-[#0F172A] outline-none placeholder:text-[#94A3B8] focus:border-primary disabled:cursor-not-allowed disabled:opacity-70'

function imageFieldError(errors: Record<string, string>): string | undefined {
    const key = Object.keys(errors).find((k) => k.startsWith('images.'))
    return key ? errors[key] : undefined
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-6">
            <h2 className="text-[16px] font-semibold text-[#0F172A]">{title}</h2>
            {children}
        </section>
    )
}

function Field({ label, error, hint, children }: { label: string; error?: string; hint?: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-1.5">
            <span className="text-[13px] font-medium text-[#334155]">{label}</span>
            {children}
            {hint && !error && <span className="text-[12px] text-[#64748B]">{hint}</span>}
            {error && <span className="text-[12px] text-destructive">{error}</span>}
        </div>
    )
}

function TextInput({
    value, onChange, className = '', ...props
}: { value: string; onChange: (value: string) => void; className?: string } & Omit<InputHTMLAttributes<HTMLInputElement>, 'value' | 'onChange'>) {
    return <input {...props} value={value} onChange={(event) => onChange(event.target.value)} className={`${inputClass} ${className}`} />
}

function SelectInput({ value, onChange, options }: { value: string; onChange: (value: string) => void; options: Record<string, string> }) {
    return (
        <select value={value} onChange={(event) => onChange(event.target.value)} className={inputClass}>
            {Object.entries(options).map(([key, label]) => (
                <option key={key} value={key}>{label}</option>
            ))}
        </select>
    )
}

function Chip({ active, onClick, children }: { active: boolean; onClick: () => void; children: ReactNode }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[13px] transition-colors ${
                active ? 'border-primary bg-[#EEF2FF] font-medium text-primary' : 'border-border bg-card text-[#475569] hover:bg-muted'
            }`}
        >
            {active && <Check className="h-3.5 w-3.5" />}
            {children}
        </button>
    )
}

function ChipGroup({ value, onChange, options }: { value: string; onChange: (value: string) => void; options: Record<string, string> }) {
    return (
        <div role="radiogroup" className="flex flex-wrap gap-2">
            {Object.entries(options).map(([key, label]) => (
                <Chip key={key} active={value === key} onClick={() => onChange(key)}>{label}</Chip>
            ))}
        </div>
    )
}

function ImageTile({ src, isCover, onCover, onRemove }: { src: string; isCover: boolean; onCover: () => void; onRemove: () => void }) {
    return (
        <div className={`group relative aspect-[4/3] overflow-hidden rounded-[8px] border-2 ${isCover ? 'border-primary' : 'border-transparent'}`}>
            <img src={src} alt="" className="h-full w-full object-cover" />
            {isCover && (
                <span className="absolute top-1.5 left-1.5 rounded-[4px] bg-primary px-1.5 py-0.5 text-[10px] font-semibold text-primary-foreground">Portada</span>
            )}
            <div className="absolute top-1.5 right-1.5 flex gap-1">
                {!isCover && (
                    <button type="button" onClick={onCover} aria-label="Usar como portada" className="rounded-full bg-white/90 p-1 text-[#B45309] hover:bg-white">
                        <Star className="h-3.5 w-3.5" />
                    </button>
                )}
                <button type="button" onClick={onRemove} aria-label="Quitar imagen" className="rounded-full bg-white/90 p-1 text-[#DC2626] hover:bg-white">
                    <X className="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    )
}
