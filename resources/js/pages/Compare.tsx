import { useEffect, useRef, useState } from 'react'
import { Head, Link, router, usePage } from '@inertiajs/react'
import { AlertTriangle, ArrowLeft, Layers, Scale, SlidersHorizontal, Sparkles, Trash2 } from 'lucide-react'
import { PublicHeader } from '@/components/PublicHeader'
import { AuthenticatedHeader } from '@/components/AuthenticatedHeader'
import { PublicFooter } from '@/components/PublicFooter'
import { ComparisonPropertyCard } from '@/components/ComparisonPropertyCard'
import { ComparisonTable, type ComparedProperty, type FitRow } from '@/components/ComparisonTable'
import { ComparisonPreferencesCard } from '@/components/ComparisonPreferencesCard'
import { ComparisonPreferencesCta, type PreferencesCtaVariant } from '@/components/ComparisonPreferencesCta'
import { ComparisonAiAnalysis, type AiAnalysis } from '@/components/ComparisonAiAnalysis'
import { Button } from '@/components/ui/button'
import { useCompare } from '@/contexts/CompareContext'

interface ComparePageProps {
  properties?: ComparedProperty[]
  maxProperties?: number
  limitMessage?: string | null
  auth: { user?: { id: number; name: string; email: string; roles?: Array<{ name: string }> } | null }
  aiEnabled?: boolean
  preferences?: { chips: string[] } | null
  [key: string]: unknown
}

const CONTAINER = 'mx-auto w-full max-w-[1248px] px-6'

const OUTLINE_ACTION =
  'flex items-center gap-1.5 rounded-md border bg-card px-4 py-[9px] text-[13px] text-[#475569] transition-colors hover:bg-muted'

function getXsrfToken(): string {
  const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

export default function Compare() {
  const {
    auth,
    properties = [],
    maxProperties = 3,
    limitMessage = null,
    aiEnabled = false,
    preferences = null,
  } = usePage<ComparePageProps>().props
  const { compareList, removeFromCompare, clearCompare, replaceCompare } = useCompare()

  // Los datos de la comparación vienen del servidor (HU-010 CA2); la selección vive
  // en el contexto (guardada en la pestaña). Si se abre un link con otros ids, manda
  // el link: se copia a la selección. Después, cada cambio de la selección (quitar,
  // limpiar) se refleja en la URL. El ref evita que el doble efecto de StrictMode
  // tome la selección vieja antes de que se aplique la del link.
  const serverIds = properties.map(p => p.listing_id).join(',')
  const selectedIds = compareList.map(p => p.listing_id).join(',')
  const pendingSeed = useRef<string | null>(
    properties.length > 0 && selectedIds !== serverIds ? serverIds : null,
  )

  useEffect(() => {
    if (pendingSeed.current !== null) {
      if (selectedIds !== pendingSeed.current) {
        replaceCompare(properties)
        return
      }
      pendingSeed.current = null
      return
    }
    if (selectedIds !== serverIds) {
      router.get('/compare', selectedIds ? { ids: selectedIds } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
      })
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selectedIds])

  const [analysis, setAnalysis] = useState<AiAnalysis | null>(null)
  const [fit, setFit] = useState<FitRow[] | null>(null)
  const [loading, setLoading] = useState(false)

  const showAi = aiEnabled && properties.length >= 2

  // Sin preferencias: visitante o interesado sin preferencias ven la invitación a
  // cargarlas (Pencil "Comparación de propiedades"); otros roles, sólo la comparación.
  const isTenant = auth?.user?.roles?.some(role => role.name === 'tenant') ?? false
  const ctaVariant: PreferencesCtaVariant | null = aiEnabled
    ? null
    : !auth?.user ? 'guest' : isTenant ? 'tenant' : null
  const idsKey = properties.map(p => p.listing_id).sort().join(',')

  useEffect(() => {
    if (!showAi) {
      setAnalysis(null)
      setFit(null)
      return
    }

    let cancelled = false
    setLoading(true)

    fetch('/comparisons/analysis', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-XSRF-TOKEN': getXsrfToken(),
      },
      credentials: 'same-origin',
      body: JSON.stringify({ listing_ids: properties.map(p => p.listing_id) }),
    })
      .then(res => (res.ok ? res.json() : Promise.reject(res.status)))
      .then(data => {
        if (!cancelled) {
          setAnalysis(data.analysis ?? null)
          setFit(data.structuredFit ?? null)
        }
      })
      .catch(() => {
        if (!cancelled) {
          setAnalysis(null)
          setFit(null)
        }
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => {
      cancelled = true
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [idsKey, showAi])

  const header = auth?.user
    ? <AuthenticatedHeader user={auth.user} />
    : <PublicHeader />

  /* ── Empty state ─────────────────────────────────────────────────────────── */
  if (properties.length === 0) {
    return (
      <>
        <Head title="Comparador — BuProp" />
        <div className="flex min-h-screen flex-col bg-background">
          {header}
          <div className="flex flex-1 items-center justify-center px-6 py-16">
            <div className="flex w-full max-w-[480px] flex-col items-center gap-4 rounded-xl border border-border bg-card px-8 py-12 text-center">
              <div className="flex h-14 w-14 items-center justify-center rounded-full bg-muted">
                <Scale className="h-6 w-6 text-muted-foreground" />
              </div>
              <h2 className="text-base font-semibold text-foreground">
                Sin propiedades para comparar
              </h2>
              <p className="text-sm leading-relaxed text-muted-foreground">
                Seleccioná al menos 2 propiedades desde los resultados de búsqueda para comenzar una comparación.
              </p>
              <Button asChild className="mt-2">
                <Link href="/properties">Ir a resultados</Link>
              </Button>
            </div>
          </div>
          <PublicFooter />
        </div>
      </>
    )
  }

  /* ── Compare page ────────────────────────────────────────────────────────── */
  return (
    <>
      <Head title="Comparación de propiedades — BuProp" />
      <div className="flex min-h-screen flex-col bg-background">
        {header}

        {/* Navegación */}
        <div className="border-b border-border bg-card">
          <div className={`${CONTAINER} flex flex-wrap items-center justify-between gap-3 py-3.5`}>
            <nav aria-label="Ruta de navegación" className="flex items-center gap-1.5 text-[13px] text-muted-foreground">
              <Link href="/" className="transition-colors hover:text-foreground">Inicio</Link>
              <span aria-hidden="true">/</span>
              <Link href="/properties" className="transition-colors hover:text-foreground">Propiedades</Link>
              <span aria-hidden="true">/</span>
              <span aria-current="page" className="font-medium text-foreground">Comparación</span>
            </nav>
            <Link
              href="/properties"
              className="flex items-center gap-[5px] rounded-md border border-border bg-card px-3.5 py-[7px] text-[13px] font-medium text-[#475569] transition-colors hover:bg-muted"
            >
              <ArrowLeft className="h-3.5 w-3.5" />
              Volver a resultados
            </Link>
          </div>
        </div>

        {/* Encabezado */}
        <div className="border-b border-border bg-card">
          <div className={`${CONTAINER} flex flex-wrap items-center justify-between gap-4 py-8`}>
            <div className="flex flex-col gap-2.5">
              <h1 className="text-2xl font-bold leading-tight text-foreground">Comparación de propiedades</h1>
              <p className="text-sm text-[#475569]">
                Compará hasta tres propiedades seleccionadas y revisá sus características principales.
              </p>
              <div className="flex flex-wrap items-center gap-2">
                {aiEnabled && (
                  <span className="flex items-center gap-[5px] rounded-full bg-[#ECFDF5] px-3 py-1 text-xs font-medium text-[#059669]">
                    <Sparkles className="h-3 w-3" />
                    Preferencias aplicadas
                  </span>
                )}
                <span className="flex items-center gap-[5px] rounded-full bg-[#EFF6FF] px-3 py-1 text-xs font-medium text-[#1D4ED8]">
                  <Layers className="h-3 w-3" />
                  {properties.length === 1 ? '1 propiedad seleccionada' : `${properties.length} propiedades seleccionadas`}
                </span>
              </div>
            </div>
            <button type="button" onClick={clearCompare} className={`${OUTLINE_ACTION} border-[#94A3B8]`}>
              <Trash2 className="h-3.5 w-3.5" />
              Limpiar comparación
            </button>
          </div>
        </div>

        <main className={`${CONTAINER} flex flex-1 flex-col gap-10 py-10`}>
          {/* Más de 3 propiedades pedidas (HU-010 CA4) */}
          {limitMessage && (
            <div role="alert" className="flex items-start gap-3 rounded-md border border-amber-200 bg-amber-50 px-5 py-3.5">
              <AlertTriangle className="mt-0.5 h-[18px] w-[18px] shrink-0 text-amber-600" />
              <p className="text-sm text-amber-800">
                {limitMessage} Se muestran las primeras {maxProperties}.
              </p>
            </div>
          )}

          {aiEnabled && preferences && <ComparisonPreferencesCard chips={preferences.chips} />}

          <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {properties.map(p => (
              <ComparisonPropertyCard key={p.listing_id} property={p} onRemove={removeFromCompare} />
            ))}
          </div>

          {properties.length >= 2 ? (
            <ComparisonTable properties={properties} fit={showAi ? fit ?? undefined : undefined} />
          ) : (
            <div className="rounded-lg border border-dashed border-border bg-card px-6 py-10 text-center text-sm text-muted-foreground">
              Agregá al menos 2 propiedades para ver la comparación completa.
            </div>
          )}

          {/* Sin preferencias cargadas (Fig. 16) */}
          {ctaVariant && <ComparisonPreferencesCta variant={ctaVariant} />}

          {/* Análisis asistido por IA (interesado con preferencias, Fig. 17) */}
          {showAi && <ComparisonAiAnalysis analysis={analysis} loading={loading} />}
        </main>

        {/* Acciones */}
        <div className="border-t border-border bg-card">
          <div className={`${CONTAINER} flex flex-wrap items-center justify-between gap-3 py-6`}>
            <div className="flex flex-wrap items-center gap-3">
              <Link href="/properties" className={`${OUTLINE_ACTION} border-border font-medium`}>
                <ArrowLeft className="h-3.5 w-3.5" />
                Volver a resultados
              </Link>
              {!aiEnabled && (
                <button type="button" onClick={clearCompare} className={`${OUTLINE_ACTION} border-[#94A3B8]`}>
                  <Trash2 className="h-3.5 w-3.5" />
                  Limpiar comparación
                </button>
              )}
            </div>
            {ctaVariant && (
              <Button asChild>
                <Link href={ctaVariant === 'guest' ? '/register' : '/preferences'}>
                  <SlidersHorizontal className="h-3.5 w-3.5" />
                  {ctaVariant === 'guest' ? 'Crear cuenta y cargar preferencias' : 'Cargar preferencias'}
                </Link>
              </Button>
            )}
            {showAi && analysis?.recommended_listing_id && (
              <Button asChild>
                <Link href={`/properties/${analysis.recommended_listing_id}`}>
                  <Sparkles className="h-3.5 w-3.5" />
                  Ver propiedad recomendada
                </Link>
              </Button>
            )}
          </div>
        </div>

        <PublicFooter />
      </div>
    </>
  )
}
