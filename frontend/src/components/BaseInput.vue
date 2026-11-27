<script setup>
import { computed } from 'vue'
import { CircleAlert } from 'lucide-vue-next'

defineOptions({ inheritAttrs: false }) // extra attrs (autocomplete, inputmode…) go to the <input>

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  id: { type: String, required: true },
  label: { type: String, required: true },
  type: { type: String, default: 'text' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  required: { type: Boolean, default: false },
})
defineEmits(['update:modelValue', 'blur'])

const describedBy = computed(() => [props.error && `${props.id}-error`, props.hint && `${props.id}-hint`].filter(Boolean).join(' ') || undefined)
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <label :for="id" class="text-sm font-semibold">
      {{ label }}<span v-if="required" class="text-text-muted" aria-hidden="true"> *</span>
    </label>
    <div class="relative">
      <input
        v-bind="$attrs"
        :id="id"
        :type="type"
        :value="modelValue"
        :required="required || undefined"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="describedBy"
        class="min-h-11 w-full rounded-md border bg-surface px-3 py-2 text-base text-text transition-colors duration-[var(--dur-micro)] placeholder:text-text-muted"
        :class="[error ? 'border-error' : 'border-border hover:border-primary-soft', $slots.trailing ? 'pr-12' : '']"
        @input="$emit('update:modelValue', $event.target.value)"
        @blur="$emit('blur', $event)"
      />
      <div v-if="$slots.trailing" class="absolute inset-y-0 right-0 flex items-center"><slot name="trailing" /></div>
    </div>
    <p v-if="hint" :id="`${id}-hint`" class="text-[13px] text-text-muted">{{ hint }}</p>
    <p v-if="error" :id="`${id}-error`" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
      <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" /><span>{{ error }}</span>
    </p>
  </div>
</template>
