<script setup>
import { computed, ref } from 'vue'
import { CircleAlert } from 'lucide-vue-next'

const props = defineProps({
  errors: { type: Object, default: () => ({}) }, // { field: string[] }
  fieldIds: { type: Object, default: () => ({}) }, // { field: input id }
})

const items = computed(() =>
  Object.entries(props.errors)
    .filter(([, msgs]) => msgs?.length)
    .map(([field, msgs]) => ({ field, href: `#${props.fieldIds[field] ?? field}`, message: msgs[0] })),
)

const root = ref(null)
// Called by the form after a failed submit (UI/UX Pro Max: focusable error summary).
defineExpose({ focus: () => root.value?.focus() })
</script>

<template>
  <div
    v-if="items.length"
    ref="root"
    tabindex="-1"
    role="region"
    aria-labelledby="form-error-summary-title"
    class="rounded-md border-2 border-error bg-surface p-4"
  >
    <p id="form-error-summary-title" class="flex items-center gap-2 font-bold text-error">
      <CircleAlert :size="18" aria-hidden="true" />Periksa lagi isian berikut:
    </p>
    <ul class="mt-2 list-disc pl-6 text-sm">
      <li v-for="item in items" :key="item.field">
        <a :href="item.href" class="text-error underline underline-offset-2">{{ item.message }}</a>
      </li>
    </ul>
  </div>
</template>
