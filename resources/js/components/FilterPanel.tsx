import { useState } from 'react'
import { SlidersHorizontal } from 'lucide-react'
import { router } from '@inertiajs/react'
import { Checkbox } from '@/components/ui/checkbox'
import { PriceRangeSlider } from '@/components/PriceRangeSlider'
import { cn } from '@/lib/utils'

interface Neighborhood {
  neighborhood_id: string
  name: string
}

interface PanelFilters {
  operation_type?: string
  property_type?: string
  neighborhood_id?: string
  min_price?: number | string
  max_price?: number | string
  rooms?: number | string
  bedrooms?: number | string
  bathrooms?: number | string
  min_m2?: number | string
  available_from?: string
  features?: string[]
  sort?: string
}

interface FilterPanelProps {
  initialFilters?: PanelFilters
  neighborhoods?: Neighborhood[]
  basePath?: string
  /** Precio más alto publicado: tope de la barra de precio. */
  maxListedPrice?: number
  className?: string
}

const PROPERTY_TYPES = [
  { value: 'house', label: 'Casa' },
  { value: 'apartment', label: 'Departamento' },
  { value: 'commercial', label: 'Local comercial' },
]

// Mismas claves que App\Support\SearchCatalog::FEATURES (HU-007 CA5).
const FEATURE_OPTIONS = [
  { value: 'patio', label: 'Patio' },
  { value: 'garage', label: 'Garaje / cochera' },
  { value: 'pets', label: 'Apto mascotas' },
  { value: 'family', label: 'Apto grupo familiar' },
  { value: 'pool', label: 'Pileta / piscina' },
  { value: 'air_conditioning', label: 'Aire acondicionado' },
  { value: 'furnished', label: 'Amueblado' },
]

const asText = (value?: number | string) => (value === undefined || value === null ? '' : String(value))

function CountRow({ label, options, value, onChange }: {
  label: string
  options: string[]
  value: string
  onChange: (value: string) => void
}) {
  return (
    <div className="flex flex-col gap-2">
      <span className="text-[13px] font-semibold text-foreground">{label}</span>
      <div className="flex gap-2">
        {options.map((n, index) => (
          <button
            key={n}
            type="button"
            onClick={() => onChange(value === n ? '' : n)}
            className={cn(
              'rounded-full border px-3.5 py-1.5 text-[13px] font-medium leading-4 transition-colors',
              value === n
                ? 'border-primary bg-primary text-white'
                : 'border-input bg-card text-[#475569] hover:border-primary/50',
            )}
          >
            {index === options.length - 1 ? `${n}+` : n}
          </button>
        ))}
      </div>
    </div>
  )
}

export function FilterPanel({
  initialFilters = {},
  neighborhoods = [],
  basePath = '/properties',
  maxListedPrice = 0,
  className,
}: FilterPanelProps) {
  const [op, setOp] = useState(initialFilters.operation_type ?? '')
  const [propType, setPropType] = useState(initialFilters.property_type ?? '')
  const [neighborhoodId, setNeighborhoodId] = useState(initialFilters.neighborhood_id ?? '')
  const [minPrice, setMinPrice] = useState(asText(initialFilters.min_price))
  const [maxPrice, setMaxPrice] = useState(asText(initialFilters.max_price))
  const [rooms, setRooms] = useState(asText(initialFilters.rooms))
  const [bedrooms, setBedrooms] = useState(asText(initialFilters.bedrooms))
  const [bathrooms, setBathrooms] = useState(asText(initialFilters.bathrooms))
  const [minM2, setMinM2] = useState(asText(initialFilters.min_m2))
  const [availableFrom, setAvailableFrom] = useState(initialFilters.available_from ?? '')
  const [features, setFeatures] = useState<string[]>(
    Array.isArray(initialFilters.features) ? initialFilters.features : []
  )

  const toggleFeature = (value: string) =>
    setFeatures(prev => (prev.includes(value) ? prev.filter(f => f !== value) : [...prev, value]))

  // Los filtros manuales reemplazan a la frase: lo que se interpretó ya está cargado acá.
  const handleApply = () => {
    const params: Record<string, string | string[]> = {}
    if (initialFilters.sort) params.sort = initialFilters.sort
    if (op) params.operation_type = op
    if (propType) params.property_type = propType
    if (neighborhoodId) params.neighborhood_id = neighborhoodId
    if (minPrice) params.min_price = minPrice
    if (maxPrice) params.max_price = maxPrice
    if (rooms) params.rooms = rooms
    if (bedrooms) params.bedrooms = bedrooms
    if (bathrooms) params.bathrooms = bathrooms
    if (minM2) params.min_m2 = minM2
    if (availableFrom) params.available_from = availableFrom
    if (features.length > 0) params.features = features
    router.get(basePath, params)
  }

  const handleClear = () => router.get(basePath, {})

  const inputClass =
    'h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none placeholder:text-muted-foreground focus:border-primary'

  return (
    <div className={cn('w-full shrink-0 overflow-hidden rounded-lg border border-border bg-card lg:w-[280px]', className)}>
      {/* Header */}
      <div className="flex items-center justify-between border-b border-border px-5 py-[14px]">
        <div className="flex items-center gap-2">
          <SlidersHorizontal className="h-4 w-4 text-foreground" />
          <span className="text-[15px] font-semibold text-foreground">Filtros</span>
        </div>
        <button
          type="button"
          onClick={handleClear}
          className="rounded px-2 py-1 text-xs text-primary transition-colors hover:bg-muted"
        >
          Limpiar
        </button>
      </div>

      <div className="flex flex-col divide-y divide-border">
        {/* Tipo de operación */}
        <div className="flex flex-col gap-3 px-5 py-4">
          <span className="text-[13px] font-semibold text-foreground">Tipo de operación</span>
          {[
            { value: 'sale', label: 'Venta' },
            { value: 'rent', label: 'Alquiler' },
          ].map(({ value, label }) => (
            <div key={value} className="flex items-center gap-2.5">
              <Checkbox id={`op-${value}`} checked={op === value} onCheckedChange={() => setOp(prev => (prev === value ? '' : value))} />
              <label htmlFor={`op-${value}`} className="cursor-pointer select-none text-[13px] text-[#475569]">{label}</label>
            </div>
          ))}
        </div>

        {/* Tipo de propiedad */}
        <div className="flex flex-col gap-3 px-5 py-4">
          <span className="text-[13px] font-semibold text-foreground">Tipo de propiedad</span>
          {PROPERTY_TYPES.map(({ value, label }) => (
            <div key={value} className="flex items-center gap-2.5">
              <Checkbox id={`type-${value}`} checked={propType === value} onCheckedChange={() => setPropType(prev => (prev === value ? '' : value))} />
              <label htmlFor={`type-${value}`} className="cursor-pointer select-none text-[13px] text-[#475569]">{label}</label>
            </div>
          ))}
        </div>

        {/* Zona / Barrio */}
        {neighborhoods.length > 0 && (
          <div className="flex flex-col gap-3 px-5 py-4">
            <span className="text-[13px] font-semibold text-foreground">Zona / Barrio</span>
            <select value={neighborhoodId} onChange={e => setNeighborhoodId(e.target.value)} className={inputClass}>
              <option value="">Todos los barrios</option>
              {neighborhoods.map(n => (
                <option key={n.neighborhood_id} value={n.neighborhood_id}>{n.name}</option>
              ))}
            </select>
          </div>
        )}

        {/* Rango de precio */}
        <div className="flex flex-col gap-3 px-5 py-4">
          <span className="text-[13px] font-semibold text-foreground">Rango de precio</span>
          {maxListedPrice > 0 && (
            <PriceRangeSlider limit={maxListedPrice} min={minPrice} max={maxPrice} onMinChange={setMinPrice} onMaxChange={setMaxPrice} />
          )}
          <div className="grid grid-cols-2 gap-2">
            {[
              { id: 'min-price', label: 'Mínimo', value: minPrice, set: setMinPrice },
              { id: 'max-price', label: 'Máximo', value: maxPrice, set: setMaxPrice },
            ].map(({ id, label, value, set }) => (
              <div key={id} className="flex flex-col gap-1">
                <label htmlFor={id} className="text-[11px] text-muted-foreground">{label}</label>
                <input
                  id={id}
                  type="text"
                  inputMode="numeric"
                  value={value ? `$${Number(value).toLocaleString('es-AR')}` : ''}
                  onChange={e => set(e.target.value.replace(/\D/g, '').slice(0, 12))}
                  placeholder="$"
                  className="h-8 w-full rounded-sm border border-input bg-card px-2.5 text-xs text-foreground outline-none placeholder:text-muted-foreground focus:border-primary"
                />
              </div>
            ))}
          </div>
        </div>

        {/* Ambientes, dormitorios y baños (HU-007 CA4) */}
        <div className="flex flex-col gap-4 px-5 py-4">
          <CountRow label="Ambientes" options={['1', '2', '3', '4']} value={rooms} onChange={setRooms} />
          <CountRow label="Dormitorios" options={['1', '2', '3', '4']} value={bedrooms} onChange={setBedrooms} />
          <CountRow label="Baños" options={['1', '2', '3']} value={bathrooms} onChange={setBathrooms} />
        </div>

        {/* Superficie y fecha (HU-007 CA5) */}
        <div className="flex flex-col gap-3 px-5 py-4">
          <div className="flex flex-col gap-1.5">
            <span className="text-[13px] font-semibold text-foreground">Metros cuadrados mínimos</span>
            <input type="number" min={1} value={minM2} onChange={e => setMinM2(e.target.value)} placeholder="Ej: 80" className={inputClass} />
          </div>
          <div className="flex flex-col gap-1.5">
            <span className="text-[13px] font-semibold text-foreground">Disponible desde</span>
            <input type="date" value={availableFrom} onChange={e => setAvailableFrom(e.target.value)} className={inputClass} />
            <span className="text-[11px] text-muted-foreground">Muestra las que ya están disponibles a esa fecha.</span>
          </div>
        </div>

        {/* Características */}
        <div className="flex flex-col gap-3 px-5 py-4">
          <span className="text-[13px] font-semibold text-foreground">Características</span>
          {FEATURE_OPTIONS.map(({ value, label }) => (
            <div key={value} className="flex items-center gap-2.5">
              <Checkbox id={`feat-${value}`} checked={features.includes(value)} onCheckedChange={() => toggleFeature(value)} />
              <label htmlFor={`feat-${value}`} className="cursor-pointer select-none text-[13px] text-[#475569]">{label}</label>
            </div>
          ))}
        </div>
      </div>

      <div className="px-5 py-4">
        <button
          type="button"
          onClick={handleApply}
          className="w-full rounded-md bg-primary py-[10px] text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover"
        >
          Aplicar filtros
        </button>
      </div>
    </div>
  )
}
