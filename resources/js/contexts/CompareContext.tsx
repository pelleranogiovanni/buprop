import { createContext, useContext, useEffect, useState, ReactNode } from 'react'

/** Máximo de propiedades en una comparación (HU-010 CA1 y CA4). */
export const MAX_COMPARE = 3
export const COMPARE_LIMIT_MESSAGE = 'Alcanzaste el límite máximo: podés comparar hasta 3 propiedades a la vez.'

export interface CompareProperty {
  listing_id: string
  operation_type: string
  price: number
  currency: string
  property_type: string
  address: string
  bedrooms: number
  bathrooms: number
  covered_m2: number | null
  city_name: string
  neighborhood_name?: string | null
  publisher_name: string
  cover_image?: string | null
}

interface CompareContextType {
  compareList: CompareProperty[]
  addToCompare: (property: CompareProperty) => void
  removeFromCompare: (listingId: string) => void
  clearCompare: () => void
  isInCompare: (listingId: string) => boolean
  replaceCompare: (properties: CompareProperty[]) => void
  /** Aviso cuando se intenta agregar una propiedad más allá del máximo. */
  limitNotice: string | null
  dismissLimitNotice: () => void
}

const STORAGE_KEY = 'buprop.compare'

function loadStoredList(): CompareProperty[] {
  if (typeof window === 'undefined') return []
  try {
    const stored = JSON.parse(window.sessionStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(stored) ? stored.slice(0, MAX_COMPARE) : []
  } catch {
    return []
  }
}

const CompareContext = createContext<CompareContextType | undefined>(undefined)

export function CompareProvider({ children }: { children: ReactNode }) {
  // La selección se guarda en la pestaña (sessionStorage) para que sobreviva a un F5.
  const [compareList, setCompareList] = useState<CompareProperty[]>(loadStoredList)
  const [limitNotice, setLimitNotice] = useState<string | null>(null)

  useEffect(() => {
    try {
      window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(compareList))
    } catch {
      // Sin sessionStorage (modo privado estricto) la selección vive sólo en memoria.
    }
  }, [compareList])

  const addToCompare = (property: CompareProperty) => {
    if (compareList.some(p => p.listing_id === property.listing_id)) {
      return
    }
    if (compareList.length >= MAX_COMPARE) {
      setLimitNotice(COMPARE_LIMIT_MESSAGE)
      return
    }
    setCompareList(prev => [...prev, property])
  }

  const removeFromCompare = (listingId: string) => {
    setCompareList(prev => prev.filter(p => p.listing_id !== listingId))
    setLimitNotice(null)
  }

  const clearCompare = () => {
    setCompareList([])
    setLimitNotice(null)
  }

  const dismissLimitNotice = () => setLimitNotice(null)

  /** Reemplaza la selección (p. ej. al abrir el comparador desde un link con ids). */
  const replaceCompare = (properties: CompareProperty[]) => {
    setCompareList(properties.slice(0, MAX_COMPARE))
  }

  const isInCompare = (listingId: string) => {
    return compareList.some(p => p.listing_id === listingId)
  }

  return (
    <CompareContext.Provider value={{
      compareList,
      addToCompare,
      removeFromCompare,
      clearCompare,
      isInCompare,
      replaceCompare,
      limitNotice,
      dismissLimitNotice,
    }}>
      {children}
    </CompareContext.Provider>
  )
}

export function useCompare() {
  const context = useContext(CompareContext)
  if (!context) {
    throw new Error('useCompare must be used within CompareProvider')
  }
  return context
}