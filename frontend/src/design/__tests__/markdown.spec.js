import { describe, expect, it } from 'vitest'
import { renderMarkdown } from '@/design/markdown'

const dom = (html) => {
  const el = document.createElement('div')
  el.innerHTML = html
  return el
}

describe('renderMarkdown', () => {
  it('renders headings and the draft blockquote', () => {
    const el = dom(renderMarkdown('> Draf materi.\n\n## Judul'))
    expect(el.querySelector('h2').textContent).toBe('Judul')
    expect(el.querySelector('blockquote')).not.toBeNull()
  })

  it('drops script tags', () => {
    expect(dom(renderMarkdown('<script>alert(1)</script>')).querySelector('script')).toBeNull()
  })

  it('drops inline event handlers', () => {
    expect(renderMarkdown('<img src=x onerror=alert(1)>')).not.toContain('onerror')
  })

  it('removes javascript: links', () => {
    expect(renderMarkdown('[klik](javascript:alert(1))')).not.toContain('javascript:')
  })

  it('opens external links safely in a new tab', () => {
    const a = dom(renderMarkdown('Cek https://cekrekening.id dulu.')).querySelector('a')
    expect(a.getAttribute('href')).toBe('https://cekrekening.id')
    expect(a.getAttribute('target')).toBe('_blank')
    expect(a.getAttribute('rel')).toBe('noopener noreferrer')
  })
})
