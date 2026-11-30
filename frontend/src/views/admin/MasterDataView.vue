<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Pencil, Plus, Trash2 } from 'lucide-vue-next'
import BaseButton from '@/components/BaseButton.vue'
import BaseInput from '@/components/BaseInput.vue'
import EmptyState from '@/components/EmptyState.vue'
import Skeleton from '@/components/Skeleton.vue'
import { createMaster, deleteMaster, getMaster, updateMaster } from '@/api/adminMaster'
import { useToast } from '@/composables/useToast'

const KINDS = {
  platforms: { label: 'Platform', described: false },
  'product-categories': { label: 'Kategori produk', described: false },
  'fraud-modes': { label: 'Modus penipuan', described: true },
}

const route = useRoute()
const router = useRouter()
const { show } = useToast()
const kind = computed(() => (KINDS[route.query.jenis] ? route.query.jenis : 'platforms'))
const described = computed(() => KINDS[kind.value].described)

const rows = ref([])
const loading = ref(true)
const busy = ref(false)
const newName = ref('')
const newDescription = ref('')
const newError = ref('')
const editing = ref(null) // { id, name, description }
const editError = ref('')
const confirming = ref(null)

const body = (name, description) => ({ name: name.trim(), ...(described.value ? { description: description?.trim() || null } : {}) })

async function load() {
  loading.value = true
  editing.value = null
  confirming.value = null
  try {
    rows.value = (await getMaster(kind.value)).data
  } catch (e) {
    rows.value = []
    show({ type: 'error', message: e?.message ?? 'Data gagal dimuat.' })
  } finally {
    loading.value = false
  }
}
watch(kind, load, { immediate: true })

function setKind(k) {
  router.replace({ query: { ...route.query, jenis: k } })
}

async function add() {
  newError.value = newName.value.trim() ? '' : 'Nama wajib diisi.'
  if (newError.value) return
  busy.value = true
  try {
    rows.value = [...rows.value, await createMaster(kind.value, body(newName.value, newDescription.value))]
    newName.value = ''
    newDescription.value = ''
    show({ type: 'success', message: 'Data ditambahkan.' })
  } catch (e) {
    newError.value = e?.errors?.name?.[0] ?? e?.message ?? 'Data gagal ditambahkan.'
  } finally {
    busy.value = false
  }
}

async function save() {
  editError.value = editing.value.name.trim() ? '' : 'Nama wajib diisi.'
  if (editError.value) return
  busy.value = true
  try {
    const saved = await updateMaster(kind.value, editing.value.id, body(editing.value.name, editing.value.description))
    rows.value = rows.value.map((r) => (r.id === saved.id ? saved : r))
    editing.value = null
    show({ type: 'success', message: 'Perubahan disimpan.' })
  } catch (e) {
    editError.value = e?.errors?.name?.[0] ?? e?.message ?? 'Perubahan gagal disimpan.'
  } finally {
    busy.value = false
  }
}

async function remove(id) {
  busy.value = true
  try {
    await deleteMaster(kind.value, id)
    rows.value = rows.value.filter((r) => r.id !== id)
    confirming.value = null
    show({ type: 'success', message: 'Data dihapus.' })
  } catch (e) {
    show({ type: 'error', message: e?.message ?? 'Data gagal dihapus.' })
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="flex max-w-[880px] flex-col gap-6">
    <h1 class="text-2xl font-extrabold lg:text-[32px] lg:leading-10">Data master</h1>
    <p class="text-sm text-text-muted">Pilihan yang muncul di Cek Toko dan form laporan. Data yang sudah dipakai penilaian atau laporan tidak bisa dihapus, tetapi namanya bisa diubah.</p>

    <div class="flex flex-col gap-1.5 self-start">
      <label for="master-kind" class="text-sm font-semibold">Jenis data</label>
      <select id="master-kind" :value="kind" class="min-h-11 rounded-md border border-border bg-surface px-3 text-text" @change="setKind($event.target.value)">
        <option v-for="(k, value) in KINDS" :key="value" :value="value">{{ k.label }}</option>
      </select>
    </div>

    <form class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border" novalidate @submit.prevent="add">
      <BaseInput id="master-new-name" v-model="newName" :label="`${KINDS[kind].label} baru`" maxlength="100" autocomplete="off" :error="newError" />
      <BaseInput v-if="described" id="master-new-description" v-model="newDescription" label="Penjelasan singkat" hint="Tidak wajib. Tampil di bawah pilihan pada form laporan." maxlength="500" autocomplete="off" />
      <BaseButton type="submit" class="self-start" :loading="busy && !editing"><Plus :size="18" aria-hidden="true" />Tambah</BaseButton>
    </form>

    <Skeleton v-if="loading" shape="card" />
    <EmptyState v-else-if="!rows.length" title="Belum ada data." />

    <ol v-else class="flex flex-col gap-3">
      <li v-for="r in rows" :key="r.id" class="flex flex-col gap-3 rounded-lg bg-surface p-4 shadow-card dark:border dark:border-border">
        <div v-if="editing?.id === r.id" class="flex flex-col gap-3">
          <BaseInput :id="`master-edit-${r.id}`" v-model="editing.name" label="Nama" maxlength="100" autocomplete="off" :error="editError" />
          <BaseInput v-if="described" :id="`master-edit-desc-${r.id}`" v-model="editing.description" label="Penjelasan singkat" maxlength="500" autocomplete="off" />
          <div class="flex flex-wrap gap-2">
            <BaseButton data-action="save" :loading="busy" @click="save">Simpan</BaseButton>
            <BaseButton variant="ghost" @click="editing = null">Batal</BaseButton>
          </div>
        </div>
        <template v-else>
          <div class="flex flex-col gap-1">
            <span class="font-bold [overflow-wrap:anywhere]">{{ r.name }}</span>
            <span v-if="r.description" class="text-sm text-text-muted">{{ r.description }}</span>
            <span class="text-xs text-text-muted">{{ r.in_use ? 'Dipakai penilaian atau laporan' : 'Belum dipakai' }}</span>
          </div>
          <div v-if="confirming === r.id" role="alert" class="flex flex-wrap items-center gap-2 rounded-md bg-surface-muted p-3 text-sm">
            <span>Hapus "{{ r.name }}"?</span>
            <BaseButton data-action="delete-confirm" variant="danger" :loading="busy" @click="remove(r.id)">Ya, hapus</BaseButton>
            <BaseButton variant="ghost" @click="confirming = null">Batal</BaseButton>
          </div>
          <div v-else class="flex flex-wrap gap-2">
            <BaseButton data-action="edit" variant="secondary" @click="editing = { id: r.id, name: r.name, description: r.description ?? '' }; editError = ''">
              <Pencil :size="16" aria-hidden="true" />Ubah
            </BaseButton>
            <BaseButton v-if="!r.in_use" data-action="delete" variant="danger-ghost" @click="confirming = r.id"><Trash2 :size="16" aria-hidden="true" />Hapus</BaseButton>
          </div>
        </template>
      </li>
    </ol>
  </div>
</template>
