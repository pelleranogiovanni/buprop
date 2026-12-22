import { Link } from "@inertiajs/react"
import { CircleCheck, CircleX, Info, MapPin, TriangleAlert } from "lucide-react"
import { AvailabilityBadge, formatComparedPrice, type Alignment, type ComparedProperty } from "@/components/ComparisonTable"
import { cn } from "@/lib/utils"

interface ComparisonPropertyCardProps {
  property: ComparedProperty
  onRemove: (id: string) => void
}

// Ajuste con las preferencias del interesado (Fig. 17).
const ALIGNMENT: Record<Alignment, { label: string; Icon: typeof Info; className: string }> = {
  high: { label: "Muy alineada", Icon: CircleCheck, className: "bg-[#ECFDF5] text-[#059669]" },
  observations: { label: "Alineada con observaciones", Icon: Info, className: "bg-[#EFF6FF] text-[#1E3A8A]" },
  partial: { label: "Parcialmente alineada", Icon: TriangleAlert, className: "bg-[#FFFBEB] text-[#92400E]" },
}

/** Tarjeta del comparador (Fig. 16 y 17). */
export function ComparisonPropertyCard({ property, onRemove }: ComparisonPropertyCardProps) {
  const href = `/properties/${property.listing_id}`
  const alignment = property.alignment ? ALIGNMENT[property.alignment] : null

  return (
    <div className="flex flex-col overflow-hidden rounded-lg border border-border bg-card">
      <Link href={href} className="relative block h-[190px] overflow-hidden">
        <img
          src={property.cover_image || `https://picsum.photos/400/300?random=${property.listing_id}`}
          alt={property.title}
          className="h-full w-full object-cover"
        />
        <span className="absolute left-3 top-3 rounded-full bg-[#1E40AF] px-2.5 py-1 text-[11px] font-semibold leading-none text-white">
          {property.operation_type === "rent" ? "Alquiler" : "Venta"}
        </span>
      </Link>

      <div className="flex flex-1 flex-col items-start gap-2 p-4">
        <Link href={href}>
          <h2 className="line-clamp-2 text-sm font-semibold leading-snug text-foreground transition-colors hover:text-primary">
            {property.title}
          </h2>
        </Link>
        <span className="text-base font-bold leading-tight text-primary">
          {formatComparedPrice(property)}
        </span>
        <div className="flex items-center gap-[5px] text-xs text-muted-foreground">
          <MapPin className="h-3 w-3 shrink-0" />
          {property.neighborhood_name || property.address}, {property.city_name}
        </div>
        <AvailabilityBadge property={property} />
        {alignment && (
          <span className={cn("flex items-center gap-[5px] rounded-full px-3 py-1 text-[11px] font-semibold", alignment.className)}>
            <alignment.Icon className="h-[11px] w-[11px]" />
            {alignment.label}
          </span>
        )}
      </div>

      <div className="flex flex-col gap-2 px-4 pb-4">
        <Link
          href={href}
          className="rounded-md bg-primary py-[9px] text-center text-[13px] font-semibold leading-4 text-white transition-colors hover:bg-primary-hover"
        >
          Ver propiedad
        </Link>
        <button
          type="button"
          onClick={() => onRemove(property.listing_id)}
          className="flex items-center justify-center gap-[5px] py-0.5 text-xs font-medium text-[#475569] transition-colors hover:text-foreground"
        >
          <CircleX className="h-3 w-3" />
          Quitar de comparación
        </button>
      </div>
    </div>
  )
}
