import { CircleCheck, CircleAlert, TriangleAlert } from 'lucide-vue-next'

// PRD §7.3 bands. Only for previews; displayed results use the API's override-aware risk_level.
export function levelFromScore(score) {
  if (score <= 30) return 'rendah'
  if (score <= 60) return 'sedang'
  return 'tinggi'
}

export const RISK_META = {
  rendah: { label: 'Risiko Rendah', short: 'Rendah', icon: CircleCheck, cssVar: '--risk-low' },
  sedang: { label: 'Risiko Sedang', short: 'Sedang', icon: CircleAlert, cssVar: '--risk-mid' },
  tinggi: { label: 'Risiko Tinggi', short: 'Tinggi', icon: TriangleAlert, cssVar: '--risk-high' },
}

// Trust the API's level when it is valid; otherwise derive it from the score so the page never crashes.
export function resolveLevel(level, score) {
  if (level in RISK_META) return level
  return typeof score === 'number' ? levelFromScore(score) : 'sedang'
}
