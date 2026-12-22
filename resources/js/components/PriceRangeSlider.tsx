interface PriceRangeSliderProps {
  /** Precio más alto entre las publicaciones disponibles: extremo derecho de la barra. */
  limit: number
  min: string
  max: string
  onMinChange: (value: string) => void
  onMaxChange: (value: string) => void
}

const STEPS = 100

// Escala no lineal: alquileres y ventas conviven en la misma barra, así que los
// precios bajos necesitan más recorrido que los altos.
const toPrice = (position: number, limit: number) => {
  const raw = limit * (position / STEPS) ** 3
  const unit = 10 ** Math.max(0, Math.floor(Math.log10(Math.max(raw, 1))) - 1)
  return Math.round(raw / unit) * unit
}

const toPosition = (price: number, limit: number) =>
  Math.min(STEPS, Math.max(0, Math.round(Math.cbrt(price / limit) * STEPS)))

const thumbClass =
  'pointer-events-none absolute inset-0 h-4 w-full appearance-none bg-transparent outline-none ' +
  '[&::-webkit-slider-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:size-4 [&::-webkit-slider-thumb]:cursor-pointer ' +
  '[&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:border-2 ' +
  '[&::-webkit-slider-thumb]:border-primary [&::-webkit-slider-thumb]:bg-card focus-visible:[&::-webkit-slider-thumb]:ring-2 ' +
  'focus-visible:[&::-webkit-slider-thumb]:ring-primary/40 ' +
  '[&::-moz-range-thumb]:pointer-events-auto [&::-moz-range-thumb]:box-border [&::-moz-range-thumb]:size-4 ' +
  '[&::-moz-range-thumb]:cursor-pointer [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:border-2 ' +
  '[&::-moz-range-thumb]:border-solid [&::-moz-range-thumb]:border-primary [&::-moz-range-thumb]:bg-card'

export function PriceRangeSlider({ limit, min, max, onMinChange, onMaxChange }: PriceRangeSliderProps) {
  const low = min ? toPosition(Number(min), limit) : 0
  const high = max ? toPosition(Number(max), limit) : STEPS
  const start = Math.min(low, high)
  const end = Math.max(low, high)

  // En los extremos no hay límite: el campo queda vacío.
  const moveLow = (position: number) => {
    const next = Math.min(position, high - 1)
    onMinChange(next <= 0 ? '' : String(toPrice(next, limit)))
  }
  const moveHigh = (position: number) => {
    const next = Math.max(position, low + 1)
    onMaxChange(next >= STEPS ? '' : String(toPrice(next, limit)))
  }

  return (
    <div className="relative h-4">
      <div className="absolute inset-x-0 top-[5px] h-1.5 rounded-full bg-border" />
      <div
        className="absolute top-[5px] h-1.5 rounded-full bg-primary"
        style={{ left: `${start}%`, right: `${STEPS - end}%` }}
      />
      <input
        type="range"
        min={0}
        max={STEPS}
        value={low}
        onChange={e => moveLow(Number(e.target.value))}
        aria-label="Precio mínimo"
        aria-valuetext={min ? `$${Number(min).toLocaleString('es-AR')}` : 'Sin mínimo'}
        // Con los dos controles a la derecha, el mínimo queda arriba para poder volver.
        className={`${thumbClass} ${low > STEPS / 2 ? 'z-10' : ''}`}
      />
      <input
        type="range"
        min={0}
        max={STEPS}
        value={high}
        onChange={e => moveHigh(Number(e.target.value))}
        aria-label="Precio máximo"
        aria-valuetext={max ? `$${Number(max).toLocaleString('es-AR')}` : 'Sin máximo'}
        className={thumbClass}
      />
    </div>
  )
}
