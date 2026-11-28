import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'

async function fresh() {
  vi.resetModules()
  return (await import('@/composables/useCekTokoDraft')).useCekTokoDraft()
}

beforeEach(() => sessionStorage.clear())
afterEach(() => vi.restoreAllMocks())

describe('useCekTokoDraft', () => {
  it('survives a page refresh', async () => {
    const first = await fresh()
    first.draft.value.platform_id = 2
    first.draft.value.answers[4] = 13
    await nextTick()

    const second = await fresh()
    expect(second.draft.value.platform_id).toBe(2)
    expect(second.draft.value.answers[4]).toBe(13)
  })

  it('reset clears the stored draft', async () => {
    const d = await fresh()
    d.draft.value.store_name = 'Toko A'
    await nextTick()
    d.reset()
    await nextTick()
    expect(d.draft.value.store_name).toBe('')
    expect((await fresh()).draft.value.store_name).toBe('')
  })

  it('keeps working when storage is blocked', async () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new Error('blocked')
    })
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new Error('blocked')
    })
    const d = await fresh()
    d.draft.value.platform_id = 1
    await nextTick()
    expect(d.draft.value.platform_id).toBe(1)
  })
})
