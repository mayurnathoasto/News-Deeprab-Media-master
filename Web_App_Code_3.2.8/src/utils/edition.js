'use client'
import { useEffect, useState } from 'react'

// Client CR #03: the header "Edition" selector filters the home feed.
//   IN (India Edition)  -> national + state news (everything except the World category)
//   GL (Global Edition) -> international news (the World category)
export const EDITIONS = [
  { code: 'IN', label: 'India Edition', region: 'National & State News' },
  { code: 'GL', label: 'Global Edition', region: 'International / World News' },
]

export const DEFAULT_EDITION = 'IN'
const STORAGE_KEY = 'iq_selected_edition'
const CHANGE_EVENT = 'iq:edition-change'

const isValid = (code) => EDITIONS.some((edition) => edition.code === code)

export const getEdition = () => {
  if (typeof window === 'undefined') return DEFAULT_EDITION
  const saved = localStorage.getItem(STORAGE_KEY)
  return isValid(saved) ? saved : DEFAULT_EDITION // also migrates the retired "US" value
}

export const setEdition = (code) => {
  if (typeof window === 'undefined' || !isValid(code)) return
  localStorage.setItem(STORAGE_KEY, code)
  window.dispatchEvent(new CustomEvent(CHANGE_EVENT, { detail: code }))
}

/** Current edition, kept in sync across components (and browser tabs). */
export const useEdition = () => {
  const [edition, setEditionState] = useState(DEFAULT_EDITION)

  useEffect(() => {
    setEditionState(getEdition())
    const onChange = () => setEditionState(getEdition())
    const onStorage = (event) => event.key === STORAGE_KEY && onChange()
    window.addEventListener(CHANGE_EVENT, onChange)
    window.addEventListener('storage', onStorage)
    return () => {
      window.removeEventListener(CHANGE_EVENT, onChange)
      window.removeEventListener('storage', onStorage)
    }
  }, [])

  return edition
}
