import { Link } from "@inertiajs/react"
import { Sparkles } from "lucide-react"

export type PreferencesCtaVariant = "guest" | "tenant"

interface ComparisonPreferencesCtaProps {
  variant: PreferencesCtaVariant
}

/**
 * Estado sin preferencias del comparador (Pencil: "Comparación de propiedades", CTA Section;
 * TFG Fig. 16). Invita a crear una cuenta o a cargar preferencias para el análisis asistido.
 */
export function ComparisonPreferencesCta({ variant }: ComparisonPreferencesCtaProps) {
  const body = variant === "guest"
    ? "Ya podés comparar estas propiedades con sus datos principales. Si creás una cuenta y cargás tus preferencias de búsqueda, BuProp puede ayudarte a comparar mejor cuáles se ajustan a lo que estás buscando."
    : "Ya podés comparar estas propiedades con sus datos principales. Si cargás tus preferencias de búsqueda, BuProp puede ayudarte a comparar mejor cuáles se ajustan a lo que estás buscando."

  return (
    <div className="mt-8 flex flex-col gap-6 rounded-[12px] border border-[#BFDBFE] bg-[#F0F7FF] px-8 py-7 sm:flex-row sm:items-center sm:gap-8">
      <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#DBEAFE]">
        <Sparkles className="h-5 w-5 text-[#1D4ED8]" />
      </div>

      <div className="flex flex-1 flex-col gap-1.5">
        <h2 className="text-base font-semibold text-[#1E3A8A]">
          Mejorá tu comparación con tus preferencias
        </h2>
        <p className="text-sm leading-relaxed text-[#374151]">{body}</p>
      </div>

      <div className="flex shrink-0 flex-col gap-2.5">
        {variant === "guest" ? (
          <>
            <Link
              href="/register"
              className="rounded-md bg-primary px-5 py-2.5 text-center text-[13px] font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
            >
              Crear cuenta
            </Link>
            <Link
              href="/login"
              className="rounded-md border border-border bg-card px-5 py-[9px] text-center text-[13px] font-medium text-foreground transition-colors hover:bg-muted"
            >
              Iniciar sesión
            </Link>
            <Link href="/register" className="text-center text-xs font-medium text-primary hover:underline">
              Cargar preferencias →
            </Link>
          </>
        ) : (
          <Link
            href="/preferences"
            className="rounded-md bg-primary px-5 py-2.5 text-center text-[13px] font-semibold text-primary-foreground transition-colors hover:bg-primary-hover"
          >
            Cargar preferencias
          </Link>
        )}
      </div>
    </div>
  )
}
