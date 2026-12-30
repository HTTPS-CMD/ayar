"use client"

import { useSyncExternalStore } from "react"

export type ThemePref = "auto" | "light" | "dark"
export type Theme = "light" | "dark"

import { THEME_KEY as KEY } from "./theme-script"
const GROUND: Record<Theme, string> = { light: "#FBFAF7", dark: "#0A0908" }
const listeners = new Set<() => void>()

export function getPref(): ThemePref {
  try {
    const s = localStorage.getItem(KEY)
    return s === "light" || s === "dark" ? s : "auto"
  } catch {
    return "auto"
  }
}

function resolve(): Theme {
  const p = getPref()
  return p === "auto" ? (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light") : p
}

function apply() {
  const t = resolve()
  document.documentElement.dataset.theme = t
  document.querySelectorAll('meta[name="theme-color"]').forEach((m) => m.setAttribute("content", GROUND[t]))
  listeners.forEach((l) => l())
}

/** "auto" follows the device; "light" and "dark" stay put until changed. */
export function setPref(p: ThemePref) {
  try {
    if (p === "auto") localStorage.removeItem(KEY)
    else localStorage.setItem(KEY, p)
  } catch {}
  apply()
}

let bound = false
function subscribe(l: () => void) {
  listeners.add(l)
  if (!bound) {
    bound = true
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", apply)
    window.addEventListener("storage", (e) => e.key === KEY && apply())
  }
  return () => { listeners.delete(l) }
}

export function useThemePref(): ThemePref {
  return useSyncExternalStore(subscribe, getPref, () => "auto")
}

export function useTheme(): Theme {
  return useSyncExternalStore(subscribe, resolve, () => "light")
}
