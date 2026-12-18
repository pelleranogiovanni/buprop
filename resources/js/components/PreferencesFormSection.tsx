import { cn } from "@/lib/utils"

interface ChipOption {
  value: string
  label: string
}

interface ChipRowProps {
  label: string
  options: ChipOption[]
  value: string
  onSelect: (v: string) => void
}

function ChipRow({ label, options, value, onSelect }: ChipRowProps) {
  return (
    <div className="flex flex-col gap-2">
      <span className="text-xs font-medium text-muted-foreground">{label}</span>
      <div className="flex flex-wrap gap-1.5">
        {options.map(opt => {
          const isSelected = value === opt.value
          return (
            <button
              key={opt.value}
              type="button"
              onClick={() => onSelect(isSelected ? "" : opt.value)}
              className={cn(
                "rounded-full border px-4 py-[7px] text-[13px] transition-colors",
                isSelected
                  ? "border-primary bg-primary font-semibold text-white"
                  : "border-border bg-card font-normal text-muted-foreground hover:border-foreground/30"
              )}
            >
              {opt.label}
            </button>
          )
        })}
      </div>
    </div>
  )
}

// Son mínimos: "4 o más" se guarda como 4 (HU-006 CA1).
const COUNT_4: ChipOption[] = [
  { value: "1", label: "1" },
  { value: "2", label: "2" },
  { value: "3", label: "3" },
  { value: "4", label: "4 o más" },
]

const COUNT_3: ChipOption[] = [
  { value: "1", label: "1" },
  { value: "2", label: "2" },
  { value: "3", label: "3 o más" },
]

interface PreferencesFormSectionProps {
  bedrooms: string
  bathrooms: string
  rooms: string
  onChange: (key: "bedrooms" | "bathrooms" | "rooms", value: string) => void
}

export function PreferencesFormSection({ bedrooms, bathrooms, rooms, onChange }: PreferencesFormSectionProps) {
  return (
    <div className="flex flex-col gap-4 rounded-lg border border-border bg-card p-6">
      <h3 className="text-sm font-semibold text-foreground">Características principales</h3>
      <div className="flex flex-col gap-6">
        <ChipRow
          label="Dormitorios"
          options={COUNT_4}
          value={bedrooms}
          onSelect={v => onChange("bedrooms", v)}
        />
        <ChipRow
          label="Baños"
          options={COUNT_3}
          value={bathrooms}
          onSelect={v => onChange("bathrooms", v)}
        />
        <ChipRow
          label="Ambientes"
          options={COUNT_4}
          value={rooms}
          onSelect={v => onChange("rooms", v)}
        />
      </div>
    </div>
  )
}
