import { dark, light } from './tokens'

// Chart.js colors per theme (DESIGN_SYSTEM §2.4). Re-run when useTheme().isDark changes.
export function chartTheme(isDark) {
  const t = isDark ? dark : light
  return {
    risk: { rendah: t['risk-low-shape'], sedang: t['risk-mid-shape'], tinggi: t['risk-high-shape'] },
    series: [t.primary, '#E8B93A', '#6C8EBF', '#B07CC6', '#8FC9BC'],
    grid: t.border,
    label: t['text-muted'],
    font: { family: 'Plus Jakarta Sans' },
  }
}
