"use client"

import { useSyncExternalStore } from "react"
import { SEASON_FX_KEY, SEASON_KEY } from "./theme-script"

export type Season = "winter" | "spring" | "summer" | "autumn"
export type SeasonPref = "auto" | Season

export const SEASONS: { value: Season; label: string }[] = [
  { value: "spring", label: "بهار" },
  { value: "summer", label: "تابستان" },
  { value: "autumn", label: "پاییز" },
  { value: "winter", label: "زمستان" },
]

const listeners = new Set<() => void>()
const isSeason = (s: unknown): s is Season => s === "winter" || s === "spring" || s === "summer" || s === "autumn"

/** The season of today's date in the Iranian calendar, in Tehran. */
export function seasonOfToday(now = new Date()): Season {
  const m = Number(new Intl.DateTimeFormat("en-u-ca-persian", { month: "numeric", timeZone: "Asia/Tehran" }).format(now))
  return m <= 3 ? "spring" : m <= 6 ? "summer" : m <= 9 ? "autumn" : "winter"
}

function read(key: string): string | null {
  try {
    return localStorage.getItem(key)
  } catch {
    return null
  }
}

function write(key: string, value: string | null) {
  try {
    if (value === null) localStorage.removeItem(key)
    else localStorage.setItem(key, value)
  } catch {}
}

export const getSeasonPref = (): SeasonPref => {
  const s = read(SEASON_KEY)
  return isSeason(s) ? s : "auto"
}
const getSeason = (): Season => {
  const p = getSeasonPref()
  return p === "auto" ? seasonOfToday() : p
}
const getFx = (): boolean => read(SEASON_FX_KEY) !== "off"

function apply() {
  document.documentElement.dataset.season = getSeason()
  listeners.forEach((l) => l())
}

export function setSeasonPref(p: SeasonPref) {
  write(SEASON_KEY, p === "auto" ? null : p)
  apply()
}

export function setSeasonFx(on: boolean) {
  write(SEASON_FX_KEY, on ? null : "off")
  apply()
}

let bound = false
function subscribe(l: () => void) {
  listeners.add(l)
  if (!bound) {
    bound = true
    window.addEventListener("storage", (e) => (e.key === SEASON_KEY || e.key === SEASON_FX_KEY) && apply())
  }
  return () => { listeners.delete(l) }
}

export const useSeasonPref = () => useSyncExternalStore(subscribe, getSeasonPref, () => "auto" as SeasonPref)
export const useSeason = () => useSyncExternalStore(subscribe, getSeason, () => null)
/** Whether the falling-snow (leaves, petals, motes) layer is on. Off until the client knows. */
export const useSeasonFx = () => useSyncExternalStore(subscribe, getFx, () => false)
