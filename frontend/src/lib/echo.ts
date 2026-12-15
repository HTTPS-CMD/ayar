"use client"

import Echo from "laravel-echo"
import Pusher from "pusher-js"

let echo: Echo<"reverb"> | null = null

/** One shared Reverb connection for the tab. Returns null when Reverb is not configured. */
export function getEcho(): Echo<"reverb"> | null {
  if (typeof window === "undefined") return null
  const key = process.env.NEXT_PUBLIC_REVERB_APP_KEY
  if (!key) return null
  if (echo) return echo

  ;(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher
  const scheme = process.env.NEXT_PUBLIC_REVERB_SCHEME ?? "https"
  const port = Number(process.env.NEXT_PUBLIC_REVERB_PORT ?? (scheme === "https" ? 443 : 80))

  echo = new Echo({
    broadcaster: "reverb",
    key,
    wsHost: process.env.NEXT_PUBLIC_REVERB_HOST ?? window.location.hostname,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === "https",
    enabledTransports: ["ws", "wss"],
  })
  return echo
}
