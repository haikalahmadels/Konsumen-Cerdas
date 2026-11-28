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

  // Raw HTML is escaped to visible text, so check the DOM: no element may carry a handler or a script URL.
  it('drops inline event handlers', () => {
    const el = dom(renderMarkdown('<img src=x onerror=alert(1)>'))
    expect(el.querySelector('img')).toBeNull()
    expect([...el.querySelectorAll('*')].some((n) => n.hasAttribute('onerror'))).toBe(false)
  })

  it('removes javascript: links', () => {
    const el = dom(renderMarkdown('[klik](javascript:alert(1)) dan [aman](https://contoh.id)'))
    expect([...el.querySelectorAll('a')].map((a) => a.getAttribute('href'))).toEqual(['https://contoh.id'])
  })

  it('opens external links safely in a new tab', () => {
    const a = dom(renderMarkdown('Cek https://cekrekening.id dulu.')).querySelector('a')
    expect(a.getAttribute('href')).toBe('https://cekrekening.id')
    expect(a.getAttribute('target')).toBe('_blank')
    expect(a.getAttribute('rel')).toBe('noopener noreferrer')
  })
})
