export const dynamic = "force-static"
import { ImageResponse } from "next/og"

export const size = { width: 512, height: 512 }
export const contentType = "image/png"

/** Site icon and the logo in structured data: gold disc with the Latin wordmark. */
export default function Icon() {
  return new ImageResponse(
    (
      <div style={{ width: "100%", height: "100%", display: "flex", alignItems: "center", justifyContent: "center", background: "#1C1A17" }}>
        <div style={{ width: 420, height: 420, borderRadius: 210, display: "flex", alignItems: "center", justifyContent: "center", background: "linear-gradient(160deg,#F5CF74,#C38A1E)", color: "#1C1A17", fontSize: 120, fontWeight: 800, letterSpacing: 8 }}>
          AYAR
        </div>
      </div>
    ),
    size,
  )
}
