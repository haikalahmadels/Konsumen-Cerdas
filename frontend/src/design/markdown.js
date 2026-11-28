import MarkdownIt from 'markdown-it'
import DOMPurify from 'dompurify'

// html:false escapes raw HTML in the source; DOMPurify is the second line of defence before v-html.
const md = new MarkdownIt({ html: false, linkify: true, typographer: true })

DOMPurify.addHook('afterSanitizeAttributes', (node) => {
  if (node.tagName !== 'A') return
  const href = node.getAttribute('href') ?? ''
  if (/^https?:\/\//i.test(href)) {
    node.setAttribute('target', '_blank')
    node.setAttribute('rel', 'noopener noreferrer')
  }
})

export function renderMarkdown(source) {
  return DOMPurify.sanitize(md.render(source ?? ''), { ADD_ATTR: ['target'] })
}
