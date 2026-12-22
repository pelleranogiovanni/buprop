import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Link } from "@inertiajs/react"
import { MapPin, Bed, Bath, Maximize2, GitCompare, CircleCheck, Sparkles } from "lucide-react"
import { COMPARE_LIMIT_MESSAGE, MAX_COMPARE, useCompare } from "@/contexts/CompareContext"
import { formatArea } from "@/lib/listing"
import { cn } from "@/lib/utils"

interface Property {
  listing_id: string
  operation_type: string
  price: number
  currency: string
  property_type: string
  title?: string | null
  address: string
  bedrooms: number
  bathrooms: number
  covered_m2: number
  amenities: string[] | string | null
  city_name: string
  neighborhood_name?: string
  publisher_name: string
  cover_image?: string
  // Compatibilidad con las preferencias del interesado (HU-006 CA5).
  match?: { score: number; total: number; compatible: boolean } | null
}

interface PropertyCardProps {
  property: Property
  status?: 'active' | 'reserved' | 'inactive' | 'sold'
  /** Tarjeta de resultados (Fig. 14): "Ver propiedad" y selección para comparar. */
  showCompare?: boolean
}

const statusLabels: Record<string, string> = {
  active: 'Disponible',
  reserved: 'Reservado',
  inactive: 'No disponible',
  sold: 'Vendido',
}

const propertyTypeLabels: Record<string, string> = {
  house: 'Casa',
  apartment: 'Departamento',
  commercial: 'Local comercial',
}

export function PropertyCard({ property, status = 'active', showCompare = false }: PropertyCardProps) {
  const { addToCompare, removeFromCompare, isInCompare, compareList } = useCompare()

  const formatPrice = (price: number, currency: string, operationType: string) => {
    const n = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 0 }).format(price)
    const prefix = currency === 'USD' ? 'USD ' : 'AR$ '
    const suffix = operationType === 'rent' ? '/mes' : ''
    return `${prefix}${n}${suffix}`
  }

  const typeLabel = propertyTypeLabels[property.property_type] ?? property.property_type
  const title = property.title || `${typeLabel} en ${property.neighborhood_name || property.city_name}`
  const area = formatArea(property.covered_m2)
  const inCompare = isInCompare(property.listing_id)
  const canAdd = compareList.length < MAX_COMPARE

  return (
    <div
      className={cn(
        "bg-card rounded-xl border border-border shadow-sm overflow-hidden transition-shadow hover:shadow-md",
        inCompare && "border-primary ring-1 ring-primary"
      )}
    >
      {/* Image area */}
      <Link href={`/properties/${property.listing_id}`} className="relative block h-[200px] overflow-hidden">
        <img
          src={property.cover_image || `https://picsum.photos/400/300?random=${property.listing_id}`}
          alt={title}
          className="h-full w-full object-cover transition-transform duration-300 hover:scale-105"
          loading="lazy"
        />

        {/* Operation badge — pill, top-left */}
        <div className="absolute left-3 top-3">
          <Badge
            variant={property.operation_type === 'rent' ? 'rent' : 'sale'}
            className="rounded-full text-[11px] font-semibold"
          >
            {property.operation_type === 'rent' ? 'Alquiler' : 'Venta'}
          </Badge>
        </div>

        {property.match?.compatible && (
          <div className="absolute right-3 top-3">
            <span title="Compatible con tus preferencias" className="flex items-center gap-1 rounded-full bg-[#DCFCE7] px-2.5 py-1 text-[11px] font-semibold text-[#15803D]">
              <Sparkles className="h-3 w-3" />
              Compatible
            </span>
          </div>
        )}

        {/* Price overlay — bottom-left */}
        <div className="absolute bottom-3 left-3">
          <span className="rounded-lg bg-black/80 px-3 py-1.5 text-base font-bold text-white">
            {formatPrice(property.price, property.currency, property.operation_type)}
          </span>
        </div>
      </Link>

      {/* Card content */}
      <div className="flex flex-col gap-3 p-4">
        {/* Title */}
        <Link href={`/properties/${property.listing_id}`}>
          <h3 className="text-[15px] font-semibold leading-snug text-foreground transition-colors hover:text-primary">
            {title}
          </h3>
        </Link>

        {property.match && property.match.total > 0 && (
          <span className="text-[11px] text-muted-foreground">
            Coincide en {property.match.score} de {property.match.total} de tus preferencias
          </span>
        )}

        {/* Location */}
        <div className="flex items-center gap-1.5">
          <MapPin className="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
          <span className="truncate text-xs text-muted-foreground">
            {property.neighborhood_name || property.address}, {property.city_name}
          </span>
        </div>

        {/* Features row */}
        <div className="flex items-center gap-4">
          {property.bedrooms > 0 && (
            <div className="flex items-center gap-1">
              <Bed className="h-3.5 w-3.5 text-[#475569]" />
              <span className="text-xs text-[#475569]">{property.bedrooms} dorm.</span>
            </div>
          )}
          {property.bathrooms > 0 && (
            <div className="flex items-center gap-1">
              <Bath className="h-3.5 w-3.5 text-[#475569]" />
              <span className="text-xs text-[#475569]">
                {property.bathrooms} {property.bathrooms === 1 ? 'baño' : 'baños'}
              </span>
            </div>
          )}
          {area && (
            <div className="flex items-center gap-1">
              <Maximize2 className="h-3.5 w-3.5 text-[#475569]" />
              <span className="text-xs text-[#475569]">{area}</span>
            </div>
          )}
        </div>

        {/* Footer */}
        <div className="flex items-center justify-between">
          <Badge variant={status} className="rounded-full text-[11px]">
            {statusLabels[status]}
          </Badge>
          <Button size="sm" className="h-8 px-3.5 text-xs font-semibold" asChild>
            <Link href={`/properties/${property.listing_id}`}>{showCompare ? 'Ver propiedad' : 'Ver detalle'}</Link>
          </Button>
        </div>

        {/* Compare action — only on results page */}
        {showCompare && (
          <button
            type="button"
            onClick={() => inCompare ? removeFromCompare(property.listing_id) : addToCompare(property)}
            aria-disabled={!inCompare && !canAdd}
            title={!inCompare && !canAdd ? COMPARE_LIMIT_MESSAGE : undefined}
            className={cn(
              'flex w-fit items-center gap-1.5 text-xs transition-colors',
              inCompare
                ? 'font-semibold text-primary hover:text-primary-hover'
                : canAdd
                  ? 'text-muted-foreground hover:text-primary'
                  : 'cursor-not-allowed text-muted-foreground/50',
            )}
          >
            {inCompare ? (
              <>
                <CircleCheck className="h-3 w-3" />
                Seleccionada
              </>
            ) : (
              <>
                <GitCompare className="h-3 w-3" />
                {canAdd ? 'Agregar a comparación' : 'Máximo 3 propiedades'}
              </>
            )}
          </button>
        )}
      </div>
    </div>
  )
}
