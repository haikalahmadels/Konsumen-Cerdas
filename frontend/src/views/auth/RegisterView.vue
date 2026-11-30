<script setup>
import AuthShell from '@/components/AuthShell.vue'
import { nextTick, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import PasswordInput from '@/components/PasswordInput.vue'
import BaseCheckbox from '@/components/BaseCheckbox.vue'
import FormErrorSummary from '@/components/FormErrorSummary.vue'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const auth = useAuthStore()
const router = useRouter()
const { show } = useToast()

const form = reactive({ name: '', email: '', password: '', password_confirmation: '', research_consent: false })
const errors = ref({})
const busy = ref(false)
const summary = ref(null)
const fieldIds = {
  name: 'register-name',
  email: 'register-email',
  password: 'register-password',
  password_confirmation: 'register-password-confirmation',
  research_consent: 'register-consent',
}
// Same wording as the API (backend RegisterRequest); the server stays the authority.
const REQUIRED = {
  name: 'Nama wajib diisi.',
  email: 'Email wajib diisi.',
  password: 'Password wajib diisi.',
  password_confirmation: 'Konfirmasi password wajib diisi.',
  research_consent: 'Persetujuan penelitian wajib dicentang.',
}

function checkField(field) {
  const next = { ...errors.value }
  const value = form[field]
  if (field === 'research_consent' ? !value : !String(value).trim()) next[field] = [REQUIRED[field]]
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
    const user = await auth.register({ ...form })
    show({ type: 'success', message: `Akun dibuat. Selamat datang, ${user.name}.` })
    router.replace('/akun')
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
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Daftar</h1>
    <p class="mt-1 text-text-muted">Buat akun untuk mengikuti pre-test, post-test, dan menyimpan riwayat.</p>

    <form class="mt-6 flex flex-col gap-4" novalidate @submit.prevent="submit">
      <FormErrorSummary ref="summary" :errors="errors" :field-ids="fieldIds" />
      <BaseInput id="register-name" v-model="form.name" label="Nama" autocomplete="name" required :error="errors.name?.[0]" @blur="checkField('name')" />
      <BaseInput
        id="register-email"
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
        id="register-password"
        v-model="form.password"
        label="Password"
        autocomplete="new-password"
        hint="Minimal 8 karakter."
        required
        :error="errors.password?.[0]"
        @blur="checkField('password')"
      />
      <PasswordInput
        id="register-password-confirmation"
        v-model="form.password_confirmation"
        label="Konfirmasi password"
        autocomplete="new-password"
        required
        :error="errors.password_confirmation?.[0]"
        @blur="checkField('password_confirmation')"
      />
      <BaseCheckbox id="register-consent" v-model="form.research_consent" :error="errors.research_consent?.[0]">
        Saya setuju data penggunaan saya dipakai untuk penelitian KonsumenCerdas. Nama dan email tidak ikut dalam data penelitian. Baca
        <RouterLink to="/kebijakan-privasi" class="-my-3 inline-block py-3 font-semibold text-primary underline underline-offset-2">Kebijakan Privasi</RouterLink>.
      </BaseCheckbox>
      <BaseButton type="submit" size="lg" block :loading="busy">Daftar</BaseButton>
    </form>

    <p class="mt-6 text-center text-sm">
      Sudah punya akun?
      <RouterLink to="/masuk" class="-my-3 inline-block py-3 font-semibold text-primary underline underline-offset-2">Masuk</RouterLink>
    </p>
  </div>
  </AuthShell>
</template>
