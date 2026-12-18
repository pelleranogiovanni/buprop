import { MapPin, ExternalLink } from "lucide-react"

interface PropertyMapProps {
  address: string
  cityName: string
  neighborhoodName?: string
  mapUrl?: string | null
  latitude?: number | string | null
  longitude?: number | string | null
}

// Centro de Villa Ángela, Chaco: se usa cuando la publicación no cargó coordenadas.
const CITY_CENTER = { latitude: -27.5667, longitude: -60.7167 }

export function PropertyMap({ address, cityName, neighborhoodName, mapUrl: externalMapUrl, latitude: lat, longitude: lng }: PropertyMapProps) {
  const hasCoordinates = lat !== null && lat !== undefined && lat !== '' && lng !== null && lng !== undefined && lng !== ''
  const latitude = hasCoordinates ? Number(lat) : CITY_CENTER.latitude
  const longitude = hasCoordinates ? Number(lng) : CITY_CENTER.longitude
  const delta = hasCoordinates ? 0.01 : 0.03

  const fullAddress = `${address}, ${cityName}, Chaco, Argentina`
  // HU-009 CA2: si la publicación cargó un enlace de mapa, se usa ese.
  const openHref = externalMapUrl || `https://www.google.com/maps/search/${encodeURIComponent(fullAddress)}`
  const mapUrl = `https://www.openstreetmap.org/export/embed.html?bbox=${longitude - delta},${latitude - delta},${longitude + delta},${latitude + delta}&layer=mapnik${hasCoordinates ? `&marker=${latitude},${longitude}` : ''}`

  return (
    <div className="flex flex-col gap-4 rounded-[12px] border border-border bg-card p-6">
      <h2 className="text-[15px] font-semibold text-[#0F172A]">Ubicación</h2>

      <div className="flex items-center gap-1.5">
        <MapPin className="h-3.5 w-3.5 shrink-0 text-primary" />
        <span className="text-[13px] text-[#475569]">
          {neighborhoodName && `${neighborhoodName}, `}
          {cityName}, Chaco — ubicación aproximada
        </span>
      </div>

      <div className="h-[180px] overflow-hidden rounded-[10px] border border-border">
        <iframe
          src={mapUrl}
          width="100%"
          height="100%"
          style={{ border: 0 }}
          allowFullScreen
          loading="lazy"
          referrerPolicy="no-referrer-when-downgrade"
          title={`Mapa de ${address}`}
        />
      </div>

      <a
        href={openHref}
        target="_blank"
        rel="noopener noreferrer"
        className="flex w-fit items-center gap-1.5 rounded-[8px] border border-border px-4 py-2 text-[13px] font-medium text-primary transition-colors hover:bg-primary-light"
      >
        <ExternalLink className="h-3.5 w-3.5" />
        {externalMapUrl ? "Abrir enlace de mapa" : "Abrir en mapa"}
      </a>
    </div>
  )
}
