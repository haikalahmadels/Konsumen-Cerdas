import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

// Local calendar date as YYYY-MM-DD (not toISOString: that is UTC and shifts the day in WIB evenings).
export const isoDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

export const monthsBack = (n) => {
  const d = new Date()
  d.setMonth(d.getMonth() - n)
  return isoDate(d)
}

// Dashboard filter kept in the URL (?dari=&sampai=&asli=1) so links are shareable and Back restores it.
export function useRangeQuery() {
  const route = useRoute()
  const router = useRouter()
  return computed({
    get: () => ({
      from: route.query.dari || monthsBack(6), // || : an emptied date input means "default"
      to: route.query.sampai || isoDate(new Date()),
      realOnly: route.query.asli === '1',
    }),
    set: (v) => router.push({ query: { dari: v.from, sampai: v.to, ...(v.realOnly ? { asli: '1' } : {}) } }),
  })
}
