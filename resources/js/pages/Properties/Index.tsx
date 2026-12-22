import { useRef, useState } from 'react'
import { Head, router } from '@inertiajs/react'
import { Sparkles, Search, SlidersHorizontal, ListFilter, Lightbulb, RotateCcw, X } from 'lucide-react'
import { PublicHeader } from '@/components/PublicHeader'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { PropertyGrid } from '@/components/PropertyGrid'
import { ComparisonBar } from '@/components/ComparisonBar'
import { FilterPanel } from '@/components/FilterPanel'
import { useCompare } from '@/contexts/CompareContext'
import { cn } from '@/lib/utils'

interface Neighborhood {
  neighborhood_id: string
  name: string
}

interface Match {
  score: number
  total: number
  percent: number
  compatible: boolean
  matched: string[]
}

interface Property {
  listing_id: string
  match?: Match | null
  operation_type: string
  price: number
  currency: string
  property_type: string
  title?: string | null
  address: string
  bedrooms: number
  bathrooms: number
  covered_m2: number
  amenities: string[]
  city_name: string
  neighborhood_name?: string
  publisher_name: string
  cover_image?: string
}

interface PaginatedListings {
  data: Property[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  links: Array<{ url: string | null; label: string; active: boolean }>
}

export interface SearchFiltersState {
  operation_type?: string
  property_type?: string
  neighborhood_id?: string
  min_price?: number
  max_price?: number
  rooms?: number
  bedrooms?: number
  bathrooms?: number
  min_m2?: number
  available_from?: string
  features?: string[]
  q?: string | null
  sort?: string
}

interface Chip {
  key: string
  value: string | null
  label: string
}

interface Interpretation {
  understood: boolean
  source: 'ai' | 'rules'
  examples: string[]
}

interface PropertiesIndexProps {
  listings: PaginatedListings
  neighborhoods: Neighborhood[]
  filters: SearchFiltersState
  chips: Chip[]
  interpretation: Interpretation | null
  maxListedPrice: number
  hasPreferences: boolean
  sorts: Record<string, string>
  auth: {
    user?: {
      id: number
      name: string
      email: string
      avatar_url?: string
      roles?: Array<{ name: string }>
    } | null
  }
}

// Parámetros de búsqueda sin la frase: al tocar un filtro o un chip, los criterios
// interpretados pasan a ser filtros comunes (así no se vuelven a interpretar).
function filterParams(filters: SearchFiltersState): Record<string, string | number | string[]> {
  const params: Record<string, string | number | string[]> = {}
  Object.entries(filters).forEach(([key, value]) => {
    if (key === 'q' || value === null || value === undefined || value === '') return
    if (Array.isArray(value) && value.length === 0) return
    params[key] = value as string | number | string[]
  })
  return params
}

export default function PropertiesIndex({
  listings,
  neighborhoods,
  filters,
  chips,
  interpretation,
  maxListedPrice,
  hasPreferences,
  sorts,
  auth,
}: PropertiesIndexProps) {
  const [searchQuery, setSearchQuery] = useState(filters.q ?? '')
  const activeSort = filters.sort ?? 'newest'
  const sidebarRef = useRef<HTMLDivElement>(null)
  // En pantallas chicas el panel arranca cerrado y se abre con "Usar filtros tradicionales".
  const [filtersOpen, setFiltersOpen] = useState(false)
  const { compareList } = useCompare()
  const sortOptions = Object.entries(sorts)
    .filter(([value]) => value !== 'relevance' || hasPreferences)
    .map(([value, label]) => ({ value, label }))

  // Una búsqueda nueva en lenguaje natural arranca de cero (HU-008).
  const runSearch = (phrase: string) => {
    const q = phrase.trim()
    router.get('/properties', q ? { q } : {})
  }

  const toggleFilters = () => {
    const isDesktop = window.matchMedia('(min-width: 1024px)').matches
    setFiltersOpen(open => !open)
    if (isDesktop || !filtersOpen) {
      requestAnimationFrame(() => sidebarRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }))
    }
  }

  const handleSort = (value: string) => {
    const params = filters.q ? { ...filterParams(filters), q: filters.q } : filterParams(filters)
    router.get('/properties', { ...params, sort: value }, { preserveScroll: true })
  }

  const removeChip = (chip: Chip) => {
    const next = { ...filters }
    if (chip.key === 'features') {
      next.features = (filters.features ?? []).filter(f => f !== chip.value)
    } else {
      delete next[chip.key as keyof SearchFiltersState]
    }
    router.get('/properties', filterParams(next), { preserveScroll: true })
  }

  return (
    <>
      <Head title="Propiedades — BuProp" />

      <div className={cn('flex min-h-screen flex-col bg-[#F8FAFC]', compareList.length > 0 && 'pb-36 sm:pb-20')}>
        {auth?.user
          ? <AuthenticatedHeader user={auth.user} />
          : <PublicHeader />
        }

        {/* ── Search Section ── */}
        <div
          className="w-full border-b border-border bg-white py-8"
        >
          <div className="mx-auto flex w-full max-w-[1248px] flex-col gap-5 px-6">

            {/* Title Row */}
            <div className="flex flex-wrap items-center gap-3">
              <h1 className="text-[26px] font-extrabold text-foreground">
                Resultados de búsqueda
              </h1>
              {listings?.total != null && (
                <span className="whitespace-nowrap rounded-full bg-primary-light px-3 py-1 text-[13px] font-semibold text-primary">
                  {listings.total.toLocaleString('es-AR')} propiedades
                </span>
              )}
            </div>

            {/* Subtitle */}
            <p className="text-sm text-[#475569]">
              Encontramos propiedades según los criterios interpretados de tu consulta.
            </p>

            {/* NaturalSearchBar */}
            <div
              className="flex w-full overflow-hidden rounded-xl border-2 border-primary bg-white"
              style={{ boxShadow: '0 2px 8px #3B5BDB18' }}
            >
              <div className="flex min-w-0 flex-1 items-center gap-2.5 px-4 py-[14px]">
                <Sparkles className="h-[18px] w-[18px] shrink-0 text-primary" />
                <input
                  type="text"
                  value={searchQuery}
                  onChange={e => setSearchQuery(e.target.value)}
                  onKeyDown={e => e.key === 'Enter' && runSearch(searchQuery)}
                  placeholder="Ej: Casa en alquiler con 2 dormitorios, patio y hasta $300.000"
                  className="min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground"
                />
              </div>
              <button
                type="button"
                onClick={() => runSearch(searchQuery)}
                className="flex shrink-0 items-center gap-2 bg-primary px-4 py-[14px] sm:px-6 text-sm font-bold text-white transition-colors hover:bg-primary-hover"
                style={{ borderRadius: '0 10px 10px 0' }}
              >
                <Search className="h-[15px] w-[15px]" />
                Buscar
              </button>
            </div>

            {/* Filter link */}
            <button
              type="button"
              onClick={toggleFilters}
              aria-expanded={filtersOpen}
              className="flex w-fit items-center gap-1.5 text-[13px] text-[#475569] transition-colors hover:text-foreground"
            >
              <SlidersHorizontal className="h-3 w-3 text-muted-foreground" />
              Usar filtros tradicionales
            </button>

            {/* Frase que no se pudo interpretar: ejemplos de uso (HU-008 CA4) */}
            {interpretation && !interpretation.understood && (
              <div className="flex flex-col gap-2 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] px-4 py-3">
                <div className="flex items-center gap-2 text-[13px] font-semibold text-[#92400E]">
                  <Lightbulb className="h-4 w-4" />
                  No pudimos interpretar tu búsqueda. Probá con frases como estas:
                </div>
                <div className="flex flex-wrap gap-2">
                  {interpretation.examples.map(example => (
                    <button
                      key={example}
                      type="button"
                      onClick={() => { setSearchQuery(example); runSearch(example) }}
                      className="rounded-full border border-[#FCD34D] bg-white px-3 py-1 text-[12px] text-[#92400E] hover:bg-[#FEF3C7]"
                    >
                      {example}
                    </button>
                  ))}
                </div>
              </div>
            )}

            {/* Criterios detectados o filtros aplicados (Fig. 14) */}
            {chips.length > 0 && (
              <div className="flex flex-col gap-2.5">
                <span className="text-xs font-semibold tracking-[0.5px] text-muted-foreground">
                  {interpretation?.understood ? 'Criterios detectados en tu búsqueda' : 'Filtros aplicados'}
                </span>
                <div className="flex flex-wrap items-center gap-2">
                  {chips.map(chip => (
                    <button
                      key={`${chip.key}-${chip.value ?? ''}`}
                      type="button"
                      onClick={() => removeChip(chip)}
                      className="flex items-center gap-1.5 rounded-full border border-primary/50 bg-primary-light px-3 py-[5px] transition-opacity hover:opacity-80"
                    >
                      <span className="text-xs font-semibold text-primary">{chip.label}</span>
                      <X className="h-[11px] w-[11px] text-primary" />
                    </button>
                  ))}
                  <button
                    type="button"
                    onClick={() => { setSearchQuery(''); router.get('/properties') }}
                    className="flex items-center gap-1 rounded-full px-2.5 py-[5px] text-xs text-muted-foreground transition-colors hover:text-foreground"
                  >
                    <RotateCcw className="h-[11px] w-[11px]" />
                    Limpiar
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>

        {/* ── Results Section ── */}
        <section className="flex w-full flex-1 justify-center py-8 pb-12">
          <div
            ref={sidebarRef}
            className="flex w-full max-w-[1248px] scroll-mt-20 flex-col items-start gap-6 px-6 lg:flex-row"
          >
            {/* FilterPanel sidebar */}
            <FilterPanel key={JSON.stringify(filterParams(filters))} initialFilters={filters} neighborhoods={neighborhoods} basePath="/properties" maxListedPrice={maxListedPrice} className={cn(!filtersOpen && 'hidden lg:block')} />

            {/* Results content */}
            <div className="flex w-full min-w-0 flex-1 flex-col gap-5">

              {/* Results bar: count + sort */}
              <div className="flex flex-wrap items-center justify-between gap-3 rounded-md border border-border bg-card px-4 py-3">
                <div className="flex items-center gap-2.5">
                  <ListFilter className="h-[15px] w-[15px] text-primary" />
                  <div className="flex flex-col">
                    <span className="text-sm font-semibold text-foreground">
                      {(listings?.total ?? 0).toLocaleString('es-AR')} propiedades encontradas
                    </span>
                    {hasPreferences && activeSort === 'relevance' && (
                      <span className="text-[12px] text-muted-foreground">
                        Primero las que más coinciden con tus preferencias.
                      </span>
                    )}
                  </div>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <span className="text-[13px] text-[#475569]">Ordenar por:</span>
                  {sortOptions.map(opt => (
                    <button
                      key={opt.value}
                      type="button"
                      onClick={() => handleSort(opt.value)}
                      className={cn(
                        'rounded-full border px-3.5 py-[7px] text-[13px] transition-colors',
                        activeSort === opt.value
                          ? 'border-primary bg-primary font-medium text-white'
                          : 'border-border bg-card text-foreground hover:border-primary/40',
                      )}
                    >
                      {opt.label}
                    </button>
                  ))}
                </div>
              </div>

              {/* Property grid */}
              <PropertyGrid listings={listings} />
            </div>
          </div>
        </section>

        <PublicFooter />
      </div>

      <ComparisonBar />
    </>
  )
}
