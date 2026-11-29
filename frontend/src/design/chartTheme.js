import { dark, light } from './tokens'

// Chart colours per theme (DESIGN_SYSTEM §2.4). Series hues come from the dataviz reference palette and pass
// its validator against our own surfaces; re-run validate_palette.js before adding a third series.
const SERIES = {
  light: ['#257de0', '#f47230'],
  dark: ['#338ced', '#e76624'],
}

// Re-run when useTheme().isDark changes. Risk levels are not coloured here: RiskBadge (icon + text) carries them.
export function chartTheme(isDark) {
  const t = isDark ? dark : light
  const series = SERIES[isDark ? 'dark' : 'light']
  return {
    series,
    single: series[0],
    grid: t.border,
    label: t['text-muted'],
    tooltip: { bg: t.surface, text: t.text },
    font: { family: 'Plus Jakarta Sans' },
  }
}
