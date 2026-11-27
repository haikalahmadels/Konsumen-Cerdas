<script setup>
import { ref } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'
import BaseInput from './BaseInput.vue'

defineOptions({ inheritAttrs: false })
defineProps({ modelValue: { type: String, default: '' } })
defineEmits(['update:modelValue', 'blur'])

const visible = ref(false)
</script>

<template>
  <!-- paste and password managers stay allowed (WCAG accessible authentication) -->
  <BaseInput
    v-bind="$attrs"
    :model-value="modelValue"
    :type="visible ? 'text' : 'password'"
    @update:model-value="$emit('update:modelValue', $event)"
    @blur="$emit('blur', $event)"
  >
    <template #trailing>
      <button
        type="button"
        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-text-muted hover:text-text"
        :aria-label="visible ? 'Sembunyikan password' : 'Tampilkan password'"
        :aria-pressed="visible ? 'true' : 'false'"
        @click="visible = !visible"
      >
        <component :is="visible ? EyeOff : Eye" :size="20" aria-hidden="true" />
      </button>
    </template>
  </BaseInput>
</template>
