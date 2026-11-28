// WAI-ARIA radio group keys, shared by OptionGroup and ChipGroup:
// arrows move (and select) with wrap-around, Space/Enter select the focused item.
export function radioKeydown(e, index, count, select) {
  if (['ArrowDown', 'ArrowRight'].includes(e.key)) {
    e.preventDefault()
    select((index + 1) % count, true)
  } else if (['ArrowUp', 'ArrowLeft'].includes(e.key)) {
    e.preventDefault()
    select((index - 1 + count) % count, true)
  } else if (e.key === ' ' || e.key === 'Enter') {
    e.preventDefault()
    select(index)
  }
}
