import { onBeforeUnmount, onMounted, ref } from 'vue'

// 0 when the article's top is at the top of the viewport, 1 when its end reaches the bottom.
// Information, not decoration, so it also updates under reduced motion (the bar just has no transition).
export function useReadingProgress(el) {
  const progress = ref(0)
  let frame = 0

  function measure() {
    frame = 0
    const node = el.value
    if (!node) return
    const { top, height } = node.getBoundingClientRect()
    const readable = height - window.innerHeight
    progress.value = readable <= 0 ? 1 : Math.min(Math.max(-top / readable, 0), 1)
  }

  const onScroll = () => {
    if (!frame) frame = requestAnimationFrame(measure)
  }

  onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', onScroll, { passive: true })
    measure()
  })
  onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll)
    window.removeEventListener('resize', onScroll)
    if (frame) cancelAnimationFrame(frame)
  })

  return progress
}
