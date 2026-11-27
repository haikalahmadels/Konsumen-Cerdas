<script setup>
import { CircleAlert } from 'lucide-vue-next'

defineProps({
  modelValue: { type: Boolean, default: false },
  id: { type: String, required: true },
  error: { type: String, default: '' },
})
defineEmits(['update:modelValue', 'blur'])
</script>

<template>
  <div class="flex flex-col gap-1.5">
    <div class="flex items-start gap-3">
      <!-- 44px tap area around a 20px box -->
      <span class="-m-3 inline-flex size-11 shrink-0 items-center justify-center">
        <input
          :id="id"
          type="checkbox"
          :checked="modelValue"
          :aria-invalid="error ? 'true' : undefined"
          :aria-describedby="error ? `${id}-error` : undefined"
          class="size-5 cursor-pointer accent-[var(--primary)]"
          @change="$emit('update:modelValue', $event.target.checked)"
          @blur="$emit('blur', $event)"
        />
      </span>
      <label :for="id" class="text-sm leading-6"><slot /></label>
    </div>
    <p v-if="error" :id="`${id}-error`" class="flex items-start gap-1.5 text-[13px] font-semibold text-error">
      <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" /><span>{{ error }}</span>
    </p>
  </div>
</template>
