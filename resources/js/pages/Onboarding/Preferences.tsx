import { Head, Link, useForm, usePage } from "@inertiajs/react"
import { AuthenticatedHeader } from "@/components/AuthenticatedHeader"
import { PublicFooter } from "@/components/PublicFooter"
import { OnboardingStepper, StepConfig } from "@/components/OnboardingStepper"
import { PreferencesFormSection } from "@/components/PreferencesFormSection"
import { PreferenceChipGroup } from "@/components/PreferenceChipGroup"
import { PreferenceCheckboxGroup } from "@/components/PreferenceCheckboxGroup"
import { PreferencesSummaryCard } from "@/components/PreferencesSummaryCard"
import { CalendarDays, MapPin, Ruler, Save, SkipForward } from "lucide-react"
import { cn } from "@/lib/utils"

interface Neighborhood {
    neighborhood_id: string
    name: string
}

interface PreferencesForm {
    operation_type: string
    property_type: string
    neighborhood_id: string
    min_price: string
    max_price: string
    currency: string
    rooms: string
    bedrooms: string
    bathrooms: string
    min_total_m2: string
    amenities: string[]
    conditions: string[]
    desired_available_from: string
    notes: string
}

interface PreferencesProps {
    neighborhoods: Neighborhood[]
    preferences: PreferencesForm
    isOnboarding: boolean
    operations: Record<string, string>
    propertyTypes: Record<string, string>
}

const STEPS: StepConfig[] = [
    { label: "Crear cuenta", state: "completed" },
    { label: "Preferencias de búsqueda", state: "active" },
]

// Pileta, aire y amueblado no tienen columna en SearchPreference (Tabla 33):
// se guardan dentro de notes, sin cambiar la BD.
const AMENITY_CHIPS = [
    { value: "patio", label: "Patio" },
    { value: "garage", label: "Garaje / cochera" },
    { value: "pets", label: "Apto mascotas" },
    { value: "family", label: "Apto grupo familiar" },
    { value: "pool", label: "Pileta / piscina" },
    { value: "air_conditioning", label: "Aire acondicionado" },
    { value: "furnished", label: "Amueblado" },
]

const CONDITION_OPTIONS = [
    { value: "income_proof", label: "Cuento con recibo de sueldo" },
    { value: "guarantor", label: "Cuento con garantía o garante" },
]

function SectionCard({ children, className }: { children: React.ReactNode; className?: string }) {
    return (
        <div className={cn("rounded-lg border border-border bg-card p-5", className)}>
            {children}
        </div>
    )
}

function SectionTitle({ children }: { children: React.ReactNode }) {
    return <h3 className="mb-3 text-sm font-semibold text-foreground">{children}</h3>
}

export default function Preferences({ neighborhoods, preferences, isOnboarding, operations, propertyTypes }: PreferencesProps) {
    const { auth } = usePage<{
        auth: { user?: { id: number; name: string; email: string; roles?: Array<{ name: string }> } | null }
    }>().props

    const { data, setData, post, processing, errors } = useForm<PreferencesForm>(preferences)

    // "Ambas" se guarda sin operación: la tabla la define como opcional.
    const operationChips = [
        ...Object.entries(operations).map(([value, label]) => ({ value, label })),
        { value: "", label: "Ambas" },
    ]
    const propertyChips = Object.entries(propertyTypes).map(([value, label]) => ({ value, label }))

    const toggleChip = (key: "operation_type" | "property_type", value: string) => {
        setData(key, data[key] === value ? "" : value)
    }
    const skipHref = "/dashboard"

    const toggleArray = (key: "amenities" | "conditions", value: string) => {
        const current = data[key]
        setData(key, current.includes(value)
            ? current.filter(v => v !== value)
            : [...current, value]
        )
    }

    const handleSave = () => {
        post("/preferencias")
    }

    const selectedNeighborhoodName = data.neighborhood_id
        ? neighborhoods.find(n => n.neighborhood_id === data.neighborhood_id)?.name
        : undefined

    const locationLabel = selectedNeighborhoodName
        ? `Villa Ángela · ${selectedNeighborhoodName}`
        : "Villa Ángela"

    return (
        <>
            <Head title="Preferencias de búsqueda — BuProp" />
            <div className="flex min-h-screen flex-col bg-background">
                {auth?.user && <AuthenticatedHeader user={auth.user} />}

                {/* Breadcrumb */}
                <div className="border-b border-border bg-card">
                    <div className="mx-auto max-w-screen-xl px-6 py-2.5">
                        <nav className="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <Link href="/" className="transition-colors hover:text-foreground">Inicio</Link>
                            <span>/</span>
                            {!isOnboarding && (
                                <>
                                    <Link href="/dashboard" className="transition-colors hover:text-foreground">Mi panel</Link>
                                    <span>/</span>
                                </>
                            )}
                            <span className="text-foreground">Preferencias de búsqueda</span>
                        </nav>
                    </div>
                </div>

                {/* Main */}
                <div className="mx-auto w-full max-w-screen-xl flex-1 px-6 py-8">
                    {/* Stepper: sólo en la carga inicial, después del registro */}
                    {isOnboarding && (
                        <div className="mb-6">
                            <OnboardingStepper steps={STEPS} />
                        </div>
                    )}

                    {/* Page heading */}
                    <div className="mb-3 flex items-center gap-3">
                        <h1 className="text-2xl font-bold text-foreground">Preferencias de búsqueda</h1>
                        <span className="rounded-full bg-amber-100 px-3 py-1 text-[12px] font-medium text-amber-800">
                            Opcional
                        </span>
                    </div>
                    <p className="mb-4 text-sm text-muted-foreground">
                        {isOnboarding
                            ? "Completá tus preferencias para mejorar futuras búsquedas y comparaciones. También podés omitir este paso y hacerlo más adelante."
                            : "Indicá qué tipo de propiedad estás buscando. Podés modificar esta información cuando quieras."}
                    </p>

                    {/* Onboarding note */}
                    <div className={cn("mb-6 flex max-w-xl items-start gap-2 rounded-md border border-border bg-muted px-4 py-3", !isOnboarding && "hidden")}>
                        <svg className="mt-0.5 h-3.5 w-3.5 shrink-0 text-muted-foreground" fill="none" stroke="currentColor" strokeWidth={2} viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                        <p className="text-xs leading-relaxed text-muted-foreground">
                            Este paso es opcional. Podés completarlo más adelante desde tu perfil.
                        </p>
                    </div>

                    {/* Two-column layout */}
                    <div className="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-8">
                        {/* Left: Form */}
                        <div className="flex min-w-0 flex-1 flex-col gap-4">

                            {/* Tipo de búsqueda */}
                            <SectionCard>
                                <SectionTitle>Tipo de búsqueda</SectionTitle>
                                <div className="flex flex-col gap-4">
                                    <div className="flex flex-col gap-2">
                                        <span className="text-xs font-medium text-muted-foreground">Tipo de operación</span>
                                        <div className="flex flex-wrap gap-2">
                                            {operationChips.map(c => (
                                                <button
                                                    key={c.label}
                                                    type="button"
                                                    onClick={() => setData("operation_type", c.value)}
                                                    className={cn(
                                                        "rounded-full border px-4 py-[7px] text-[13px] transition-colors",
                                                        data.operation_type === c.value
                                                            ? "border-primary bg-primary font-semibold text-white"
                                                            : "border-border bg-card font-normal text-muted-foreground hover:border-foreground/30"
                                                    )}
                                                >
                                                    {c.label}
                                                </button>
                                            ))}
                                        </div>
                                        {errors.operation_type && (
                                            <p className="text-xs text-red-500">{errors.operation_type}</p>
                                        )}
                                    </div>
                                    <div className="flex flex-col gap-2">
                                        <span className="text-xs font-medium text-muted-foreground">Tipo de propiedad</span>
                                        <div className="flex flex-wrap gap-2">
                                            {propertyChips.map(c => (
                                                <button
                                                    key={c.value}
                                                    type="button"
                                                    onClick={() => toggleChip("property_type", c.value)}
                                                    className={cn(
                                                        "rounded-full border px-4 py-[7px] text-[13px] transition-colors",
                                                        data.property_type === c.value
                                                            ? "border-primary bg-primary font-semibold text-white"
                                                            : "border-border bg-card font-normal text-muted-foreground hover:border-foreground/30"
                                                    )}
                                                >
                                                    {c.label}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            </SectionCard>

                            {/* Ubicación */}
                            <SectionCard>
                                <SectionTitle>Ubicación</SectionTitle>
                                <div className="flex flex-col gap-3">
                                    {/* Ciudad fija */}
                                    <div className="flex items-center gap-2 rounded-md bg-primary/10 px-3 py-2">
                                        <MapPin className="h-3.5 w-3.5 shrink-0 text-primary" />
                                        <span className="text-[13px] font-medium text-primary">Villa Ángela, Chaco</span>
                                        <span className="ml-auto text-[11px] text-muted-foreground">Ciudad del sistema</span>
                                    </div>
                                    {/* Barrio */}
                                    <div className="flex flex-col gap-1.5">
                                        <span className="text-xs text-muted-foreground">Barrio preferido</span>
                                        <select
                                            value={data.neighborhood_id}
                                            onChange={e => setData("neighborhood_id", e.target.value)}
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm text-foreground outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                        >
                                            <option value="">— Cualquier barrio —</option>
                                            {neighborhoods.map(n => (
                                                <option key={n.neighborhood_id} value={n.neighborhood_id}>
                                                    {n.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>
                            </SectionCard>

                            {/* Presupuesto */}
                            <SectionCard>
                                <SectionTitle>Presupuesto</SectionTitle>
                                <div className="flex items-center gap-3">
                                    <div className="flex flex-1 flex-col gap-1.5">
                                        <span className="text-xs text-muted-foreground">Mínimo</span>
                                        <input
                                            type="number"
                                            value={data.min_price}
                                            onChange={e => setData("min_price", e.target.value)}
                                            placeholder="$0"
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                        />
                                    </div>
                                    <span className="mt-5 text-muted-foreground">—</span>
                                    <div className="flex flex-1 flex-col gap-1.5">
                                        <span className="text-xs text-muted-foreground">Máximo</span>
                                        <input
                                            type="number"
                                            value={data.max_price}
                                            onChange={e => setData("max_price", e.target.value)}
                                            placeholder="Sin límite"
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                        />
                                    </div>
                                </div>
                                <div className="mt-3 flex items-center gap-2">
                                    <span className="text-xs text-muted-foreground">Moneda</span>
                                    {["ARS", "USD"].map(currency => (
                                        <button
                                            key={currency}
                                            type="button"
                                            onClick={() => setData("currency", currency)}
                                            className={cn(
                                                "rounded-full border px-3 py-1 text-[12px] transition-colors",
                                                data.currency === currency
                                                    ? "border-primary bg-primary font-semibold text-white"
                                                    : "border-border bg-card text-muted-foreground hover:border-foreground/30"
                                            )}
                                        >
                                            {currency}
                                        </button>
                                    ))}
                                </div>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    El presupuesto se usará como referencia para ordenar y destacar resultados.
                                </p>
                                {errors.min_price && (
                                    <p className="mt-1 text-xs text-red-500">{errors.min_price}</p>
                                )}
                                {errors.max_price && (
                                    <p className="mt-1 text-xs text-red-500">{errors.max_price}</p>
                                )}
                            </SectionCard>

                            {/* Características principales */}
                            <PreferencesFormSection
                                bedrooms={data.bedrooms}
                                bathrooms={data.bathrooms}
                                rooms={data.rooms}
                                onChange={(key, val) => setData(key, val)}
                            />

                            {/* Superficie y fecha */}
                            <SectionCard>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="flex flex-col gap-1.5">
                                        <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                            <Ruler className="h-3.5 w-3.5" /> Metros cuadrados mínimos
                                        </span>
                                        <input
                                            type="number"
                                            min={1}
                                            value={data.min_total_m2}
                                            onChange={e => setData("min_total_m2", e.target.value)}
                                            placeholder="Ej: 80 m²"
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                        />
                                        {errors.min_total_m2 && <p className="text-xs text-red-500">{errors.min_total_m2}</p>}
                                    </div>
                                    <div className="flex flex-col gap-1.5">
                                        <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                            <CalendarDays className="h-3.5 w-3.5" /> Fecha deseada de disponibilidad
                                        </span>
                                        <input
                                            type="date"
                                            value={data.desired_available_from}
                                            onChange={e => setData("desired_available_from", e.target.value)}
                                            className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                        />
                                        {errors.desired_available_from && <p className="text-xs text-red-500">{errors.desired_available_from}</p>}
                                    </div>
                                </div>
                            </SectionCard>

                            {/* Comodidades deseadas */}
                            <SectionCard>
                                <PreferenceChipGroup
                                    title="Comodidades deseadas"
                                    chips={AMENITY_CHIPS}
                                    selected={data.amenities}
                                    onToggle={v => toggleArray("amenities", v)}
                                />
                            </SectionCard>

                            {/* Condiciones y requisitos */}
                            <SectionCard>
                                <PreferenceCheckboxGroup
                                    title="Condiciones y requisitos"
                                    options={CONDITION_OPTIONS}
                                    selected={data.conditions}
                                    onToggle={v => toggleArray("conditions", v)}
                                />
                                <p className="mt-2 text-xs text-muted-foreground">
                                    Estos datos ayudan a comparar mejor las condiciones de cada publicación.
                                </p>
                            </SectionCard>

                            {/* Preferencias adicionales */}
                            <SectionCard>
                                <SectionTitle>Preferencias adicionales</SectionTitle>
                                <div className="mb-2 flex items-center gap-2">
                                    <span className="text-xs text-muted-foreground">Contanos algo más sobre lo que buscás</span>
                                    <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">Opcional</span>
                                </div>
                                <textarea
                                    value={data.notes}
                                    onChange={e => setData("notes", e.target.value)}
                                    rows={3}
                                    placeholder="Ejemplo: Busco una casa en alquiler con dos dormitorios, patio y buena ubicación."
                                    className="w-full resize-none rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-1 focus:ring-ring"
                                />
                            </SectionCard>

                            {/* Actions */}
                            <div className="flex items-center gap-3 pt-2">
                                <Link
                                    href={skipHref}
                                    className="flex items-center gap-1.5 rounded-md border border-border bg-card px-4 py-2.5 text-[13px] text-muted-foreground transition-colors hover:bg-muted"
                                >
                                    <SkipForward className="h-3.5 w-3.5" />
                                    {isOnboarding ? "Omitir por ahora" : "Volver a mi panel"}
                                </Link>
                                <button
                                    type="button"
                                    onClick={handleSave}
                                    disabled={processing}
                                    className="flex items-center gap-2 rounded-md bg-primary px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    <Save className="h-3.5 w-3.5" />
                                    {processing ? "Guardando…" : "Guardar preferencias"}
                                </button>
                            </div>
                        </div>

                        {/* Right: Summary card (sticky sidebar) */}
                        <div className="lg:sticky lg:top-6 lg:w-[340px] lg:shrink-0">
                            <PreferencesSummaryCard
                                operation_type={data.operation_type}
                                property_type={data.property_type}
                                location={locationLabel}
                                min_price={data.min_price}
                                max_price={data.max_price}
                                currency={data.currency}
                                bedrooms={data.bedrooms}
                                amenities={AMENITY_CHIPS.filter(c => data.amenities.includes(c.value)).map(c => c.label).join(", ")}
                            />
                        </div>
                    </div>
                </div>

                <PublicFooter />
            </div>
        </>
    )
}
