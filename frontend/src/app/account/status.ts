export function statusTone(status: string): string {
  switch (status) {
    case "paid": case "processing": case "ready": case "shipped": return "bg-gold-bg text-gold-text"
    case "delivered": return "bg-up/10 text-up"
    case "failed": case "cancelled": return "bg-down/10 text-down"
    default: return "bg-background text-sub"
  }
}
