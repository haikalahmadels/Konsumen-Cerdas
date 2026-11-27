<script setup>
import { computed, nextTick, ref } from 'vue'
import OptionCard from './OptionCard.vue'

const props = defineProps({
  modelValue: { type: [String, Number, Boolean, null], default: null },
  options: { type: Array, required: true }, // { value, label }[]
  name: { type: String, required: true },
  label: { type: String, default: '' }, // accessible group name
  state: { type: Object, default: () => ({}) }, // { [value]: 'correct' | 'incorrect' }
})
const emit = defineEmits(['update:modelValue'])

const items = ref([])
const selectedIndex = computed(() => props.options.findIndex((o) => o.value === props.modelValue))
const tabIndexOf = (i) => (i === (selectedIndex.value >= 0 ? selectedIndex.value : 0) ? 0 : -1)

async function select(i, focus = false) {
  emit('update:modelValue', props.options[i].value)
  if (focus) {
    await nextTick()
    items.value[i]?.$el.focus()
  }
}

function onKeydown(e, i) {
  const n = props.options.length
  if (['ArrowDown', 'ArrowRight'].includes(e.key)) {
    e.preventDefault()
    select((i + 1) % n, true)
  } else if (['ArrowUp', 'ArrowLeft'].includes(e.key)) {
    e.preventDefault()
    select((i - 1 + n) % n, true)
  } else if (e.key === ' ' || e.key === 'Enter') {
    e.preventDefault()
    select(i)
  }
}
</script>

<template>
  <div role="radiogroup" :aria-label="label || undefined" class="flex flex-col gap-2">
    <OptionCard
      v-for="(o, i) in options"
      :key="o.value"
      ref="items"
      :label="o.label"
      :selected="o.value === modelValue"
      :state="state[o.value] ?? ''"
      :tabindex="tabIndexOf(i)"
      @click="select(i)"
      @keydown="onKeydown($event, i)"
    />
  </div>
</template>
