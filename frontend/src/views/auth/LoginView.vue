<script setup>
import AuthShell from '@/components/AuthShell.vue'
import { nextTick, reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import { safeRedirect } from '@/router/guards'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const { show } = useToast()

const form = reactive({ email: '', password: '' })
const errors = ref({})
const busy = ref(false)
const summary = ref(null)
const fieldIds = { email: 'login-email', password: 'login-password' }
const REQUIRED = { email: 'Email wajib diisi.', password: 'Password wajib diisi.' }

function checkField(field) {
  const next = { ...errors.value }
  if (!String(form[field]).trim()) next[field] = [REQUIRED[field]]
  else delete next[field]
  errors.value = next
}

async function showErrors(errs) {
  errors.value = errs
  await nextTick()
  summary.value?.focus()
}

async function submit() {
  if (busy.value) return
  Object.keys(REQUIRED).forEach(checkField)
  if (Object.keys(errors.value).length) return showErrors(errors.value)

  busy.value = true
  try {
    const user = await auth.login({ email: form.email, password: form.password })
    show({ type: 'success', message: `Selamat datang, ${user.name}.` })
    router.replace(safeRedirect(route.query.redirect))
  } catch (err) {
    if (err?.status === 422) await showErrors(err.errors)
    else show({ type: 'error', message: err?.message ?? 'Terjadi kesalahan di server.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <AuthShell>
  <div class="w-full rounded-[22px] border border-border bg-surface/80 p-6 shadow-raised backdrop-blur-xl md:p-8">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Masuk</h1>
    <p class="mt-1 text-text-muted">Masuk untuk menyimpan riwayat dan mengikuti tes.</p>

    <form class="mt-6 flex flex-col gap-4" novalidate @submit.prevent="submit">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />
      <BaseInput
        id="login-email"
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="email"
        inputmode="email"
        required
        :error="errors.email?.[0]"
        @blur="checkField('email')"
      />
      <PasswordInput
        id="login-password"
        v-model="form.password"
        label="Password"
        autocomplete="current-password"
        required
        :error="errors.password?.[0]"
        @blur="checkField('password')"
      />
      <BaseButton type="submit" size="lg" block :loading="busy">Masuk</BaseButton>
    </form>

    <p class="mt-6 text-center text-sm">
      Belum punya akun?
      <RouterLink to="/daftar" class="-my-3 inline-block py-3 font-semibold text-primary underline underline-offset-2">Daftar</RouterLink>
    </p>
  </div>
  </AuthShell>
</template>
