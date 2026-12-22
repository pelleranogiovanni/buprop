import { CircleCheck, CircleX } from "lucide-react"
import type { ReactNode } from "react"
import { formatArea } from "@/lib/listing"
import { cn } from "@/lib/utils"

/** Ajuste general con las preferencias; null si no hay preferencias o no coincide en nada. */
export type Alignment = "high" | "observations" | "partial"

/** Datos objetivos de una propiedad comparada, armados en el servidor (HU-010 CA2). */
export interface ComparedProperty {
  listing_id: string
  title: string
  operation_type: string
  price: number
  currency: string
  property_type: string
  address: string
  city_name: string
  neighborhood_name?: string | null
  rooms: number | null
  bedrooms: number
  bathrooms: number
  covered_m2: number | null
  total_m2: number | null
  has_patio: boolean
  has_garage: boolean
  allows_pets: boolean
  allows_children: boolean
  requirements: string
  conditions: string
  availability_status: string
  availability_label: string
  available_from_label: string
  publisher_name: string
  cover_image?: string | null
  alignment?: Alignment | null
}

type Property = ComparedProperty

export interface FitRow {
  listing_id: string
  cells: Record<string, boolean>
}

interface ComparisonTableProps {
  properties: Property[]
  fit?: FitRow[]
}

const FIT_ROWS: { key: string; label: string }[] = [
  { key: "operation_type", label: "Coincide con tipo de operación" },
  { key: "property_type", label: "Coincide con tipo de propiedad" },
  { key: "budget", label: "Dentro del presupuesto" },
  { key: "bedrooms", label: "Coincide con dormitorios buscados" },
  { key: "patio", label: "Tiene patio" },
  { key: "garage", label: "Tiene garaje/cochera" },
  { key: "pets", label: "Cumple preferencia de mascotas" },
]

const propertyTypeLabels: Record<string, string> = {
  house: "Casa",
  apartment: "Departamento",
  commercial: "Local comercial",
}

const operationTypeLabels: Record<string, string> = {
  rent: "Alquiler",
  sale: "Venta",
}

/** Precio de la tarjeta y de la tabla del comparador: "AR$ 280.000/mes". */
export function formatComparedPrice(p: Pick<Property, "price" | "currency" | "operation_type">) {
  const amount = new Intl.NumberFormat("es-AR", { maximumFractionDigits: 0 }).format(p.price)
  return `${p.currency === "USD" ? "USD" : "AR$"} ${amount}${p.operation_type === "rent" ? "/mes" : ""}`
}

const availabilityClasses: Record<string, string> = {
  available: "bg-[#DCFCE7] text-[#065F46]",
  reserved: "bg-[#FEF3C7] text-[#92400E]",
  unavailable: "bg-[#F1F5F9] text-[#475569]",
}

export function AvailabilityBadge({ property }: { property: Property }) {
  return (
    <span
      className={cn(
        "rounded-full px-2.5 py-[3px] text-[11px] font-semibold",
        availabilityClasses[property.availability_status] ?? availabilityClasses.unavailable,
      )}
    >
      {property.availability_label}
    </span>
  )
}

function YesNo({ value }: { value: boolean }) {
  return value
    ? <CircleCheck role="img" aria-label="Sí" className="h-[18px] w-[18px] text-[#059669]" />
    : <CircleX role="img" aria-label="No" className="h-[18px] w-[18px] text-muted-foreground" />
}

const small = (text: string) => <span className="text-xs text-[#475569]">{text}</span>

type RowDef =
  | { type: "section"; label: string }
  | { type: "row"; label: string; render: (p: Property) => ReactNode }

// Mismas secciones y filas que la Fig. 16 (HU-010 CA2).
const buildRows = (properties: Property[]): RowDef[] => [
  { type: "section", label: "General" },
  { type: "row", label: "Tipo de operación", render: p => operationTypeLabels[p.operation_type] ?? p.operation_type },
  { type: "row", label: "Tipo de propiedad", render: p => propertyTypeLabels[p.property_type] ?? p.property_type },
  {
    type: "row",
    label: properties.every(p => p.operation_type === "rent") ? "Precio mensual" : "Precio",
    render: p => <span className="text-sm font-bold text-primary">{formatComparedPrice(p)}</span>,
  },
  { type: "row", label: "Ubicación", render: p => p.neighborhood_name || `${p.address}, ${p.city_name}` },
  { type: "section", label: "Espacio y dimensiones" },
  { type: "row", label: "Ambientes", render: p => p.rooms ?? "—" },
  { type: "row", label: "Dormitorios", render: p => p.bedrooms },
  { type: "row", label: "Baños", render: p => p.bathrooms },
  { type: "row", label: "Metros totales", render: p => formatArea(p.total_m2) || "—" },
  { type: "row", label: "Metros cubiertos", render: p => formatArea(p.covered_m2) || "—" },
  { type: "section", label: "Características" },
  { type: "row", label: "Patio", render: p => <YesNo value={p.has_patio} /> },
  { type: "row", label: "Garaje", render: p => <YesNo value={p.has_garage} /> },
  { type: "section", label: "Condiciones" },
  { type: "row", label: "Acepta mascotas", render: p => <YesNo value={p.allows_pets} /> },
  { type: "row", label: "Acepta grupo familiar", render: p => <YesNo value={p.allows_children} /> },
  { type: "row", label: "Requisitos", render: p => small(p.requirements || "Sin requisitos informados") },
  { type: "row", label: "Condiciones de uso", render: p => small(p.conditions || "Sin condiciones informadas") },
  { type: "section", label: "Disponibilidad" },
  { type: "row", label: "Estado", render: p => <AvailabilityBadge property={p} /> },
  { type: "row", label: "Disponible desde", render: p => p.available_from_label },
]

const LABEL_COL = "w-[160px] shrink-0 sm:w-[220px]"

export function ComparisonTable({ properties, fit }: ComparisonTableProps) {
  if (properties.length === 0) return null

  const rows = buildRows(properties)
  const fitByListing = new Map((fit ?? []).map(f => [f.listing_id, f.cells]))

  return (
    <div className="overflow-x-auto rounded-lg border border-border">
      <div className="min-w-[640px]">
        {/* Header */}
        <div className="flex rounded-t-lg bg-[#1E3A8A]">
          <div className={cn(LABEL_COL, "flex items-center px-5 py-3.5")}>
            <span className="text-[11px] font-semibold text-white">
              Criterio
            </span>
          </div>
          {properties.map(p => (
            <div
              key={p.listing_id}
              className="flex min-w-0 flex-1 items-center border-l border-white/20 px-5 py-3.5"
            >
              <span className="line-clamp-2 text-[13px] font-semibold text-white" title={p.title}>
                {p.title}
              </span>
            </div>
          ))}
        </div>

        {/* Rows */}
        {rows.map((row, idx) => {
          if (row.type === "section") {
            return (
              <div key={idx} className="flex border-t border-border bg-muted">
                <div className={cn(LABEL_COL, "flex items-center px-5 py-2.5")}>
                  <span className="text-[10px] font-bold uppercase tracking-wider text-muted-foreground">
                    {row.label}
                  </span>
                </div>
                {properties.map(p => (
                  <div
                    key={p.listing_id}
                    className="min-w-0 flex-1 border-l border-border py-2.5"
                  />
                ))}
              </div>
            )
          }

          const isEven = rows.slice(0, idx).filter(r => r.type === "row").length % 2 === 0

          return (
            <div
              key={idx}
              className={cn(
                "flex border-t border-border",
                isEven ? "bg-card" : "bg-background"
              )}
            >
              <div className={cn(LABEL_COL, "flex items-center px-5 py-4")}>
                <span className="text-[13px] leading-[19px] text-[#475569]">{row.label}</span>
              </div>
              {properties.map(p => (
                <div
                  key={p.listing_id}
                  className="flex min-w-0 flex-1 items-center border-l border-border px-5 py-4 text-[13px] leading-[19px] text-foreground"
                >
                  {row.render(p)}
                </div>
              ))}
            </div>
          )
        })}

        {/* Ajuste con preferencias */}
        {fitByListing.size > 0 && (
          <>
            <div className="flex border-t border-border bg-primary-light">
              <div className={cn(LABEL_COL, "flex items-center px-5 py-2.5")}>
                <span className="text-[10px] font-bold uppercase tracking-wider text-primary">
                  Ajuste con preferencias
                </span>
              </div>
              {properties.map(p => (
                <div key={p.listing_id} className="min-w-0 flex-1 border-l border-border py-2.5" />
              ))}
            </div>

            {FIT_ROWS.map(row => (
              <div key={row.key} className="flex border-t border-border bg-card">
                <div className={cn(LABEL_COL, "flex items-center px-5 py-4")}>
                  <span className="text-[13px] leading-[19px] text-[#475569]">{row.label}</span>
                </div>
                {properties.map(p => {
                  const ok = fitByListing.get(p.listing_id)?.[row.key] ?? false
                  return (
                    <div
                      key={p.listing_id}
                      className="flex min-w-0 flex-1 items-center border-l border-border px-5 py-4"
                    >
                      <YesNo value={ok} />
                    </div>
                  )
                })}
              </div>
            ))}
          </>
        )}
      </div>
    </div>
  )
}
