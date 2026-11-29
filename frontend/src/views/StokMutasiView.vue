<template>
  <div>
    <header class="topbar">
      <h1>Mutasi Stok Barang</h1>
      <div class="row">
        <a class="btn" :href="$route('dashboard')">← Kembali ke Dashboard</a>
      </div>
    </header>

    <div v-if="flash.success" class="alert alert-success">{{ flash.success }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <div class="card mt-4">
      <h2>Catat Mutasi Stok</h2>

      <div v-if="loading" class="text-muted">Memuat data barang...</div>

      <form v-else @submit.prevent="handleSubmit" class="mt-4">
        <div class="field">
          <label for="barang_id">Pilih Barang</label>
          <select id="barang_id" v-model="form.barang_id" required>
            <option value="">-- Pilih Barang --</option>
            <option v-for="b in daftarBarang" :key="b.id" :value="b.id">
              {{ b.kode_barang }} - {{ b.nama_barang }} (Stok: {{ b.stok }})
            </option>
          </select>
        </div>

        <div class="field">
          <label for="tipe">Tipe Mutasi</label>
          <select id="tipe" v-model="form.tipe" required @change="tipeChanged">
            <option value="masuk">Masuk</option>
            <option value="keluar">Keluar</option>
          </select>
          <p v-if="form.tipe === 'keluar' && selectedBarang" class="text-muted">
            Stok tersedia: {{ selectedBarang.stok }} unit
          </p>
        </div>

        <div class="field">
          <label for="jumlah">Jumlah</label>
          <input id="jumlah" v-model.number="form.jumlah" type="number" min="1" step="1" required />
        </div>

        <div class="field">
          <label for="keterangan">Keterangan</label>
          <input id="keterangan" v-model.trim="form.keterangan" placeholder="Alasan mutasi..." />
        </div>

        <button class="btn" type="submit" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan Mutasi' }}</button>
      </form>
    </div>

    <div class="card mt-4">
      <h2>Riwayat Mutasi Stok</h2>

      <div v-if="mutasiLoading" class="text-muted">Memuat riwayat...</div>

      <table v-else-if="mutasi.length === 0" class="mt-4">
        <tbody>
          <tr><td class="text-muted">Belum ada data mutasi stok.</td></tr>
        </tbody>
      </table>

      <table v-else class="mt-4">
        <thead>
          <tr>
            <th>ID</th>
            <th>Barang</th>
            <th>Tipe</th>
            <th>Jumlah</th>
            <th>Keterangan</th>
            <th>Waktu</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="m in mutasi" :key="m.id">
            <td>{{ m.id }}</td>
            <td>{{ m.barang.kode_barang }} - {{ m.barang.nama_barang }}</td>
            <td>
              <span :class="{'text-success': m.tipe === 'masuk', 'text-danger': m.tipe === 'keluar'}">
                {{ m.tipe === 'masuk' ? 'Masuk' : 'Keluar' }}
              </span>
            </td>
            <td>{{ m.jumlah }}</td>
            <td>{{ m.keterangan || '-' }}</td>
            <td>{{ new Date(m.created_at).toLocaleString('id-ID') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import api from '@/services/api'

const form = reactive({ barang_id: '', tipe: 'masuk', jumlah: 1, keterangan: '' })
const daftarBarang = ref([])
const mutasi = ref([])
const loading = ref(true)
const mutasiLoading = ref(true)
const saving = ref(false)
const errorMessage = ref('')
const flash = reactive({ success: '' })
const selectedBarang = ref(null)

async function loadBarang() {
  loading.value = true
  try {
    const { data } = await api.get('/barang')
    daftarBarang.value = data.data
  } catch {
    errorMessage.value = 'Gagal memuat daftar barang.'
  } finally {
    loading.value = false
  }
}

async function loadMutasi() {
  mutasiLoading.value = true
  try {
    const { data } = await api.get('/stok-mutasi')
    mutasi.value = data.data
  } catch {
    errorMessage.value = 'Gagal memuat riwayat mutasi.'
  } finally {
    mutasiLoading.value = false
  }
}

function tipeChanged() {
  if (form.barang_id) {
    selectedBarang.value = daftarBarang.value.find(b => b.id === parseInt(form.barang_id))
  }
}

async function handleSubmit() {
  errorMessage.value = ''
  saving.value = true
  try {
    const payload = {
      barang_id: parseInt(form.barang_id),
      tipe: form.tipe,
      jumlah: parseInt(form.jumlah),
      keterangan: form.keterangan,
    }
    await api.post('/stok-mutasi', payload)
    flash.success = `Mutasi stok ${form.tipe} sebanyak ${form.jumlah} unit berhasil dicatat.`
    form.jumlah = 1
    form.keterangan = ''
    await loadBarang()
    await loadMutasi()
  } catch (e) {
    if (e.response?.status === 422) {
      errorMessage.value = Object.values(e.response.data.errors || {}).flat().join('. ')
    } else {
      errorMessage.value = 'Gagal mencatat mutasi stok.'
    }
  } finally {
    saving.value = false
  }
}

watch(form, () => {
  if (form.barang_id) {
    selectedBarang.value = daftarBarang.value.find(b => b.id === parseInt(form.barang_id))
  }
}, { deep: true })

onMounted(() => {
  loadBarang()
  loadMutasi()
})
</script>

<style scoped>
.text-success { color: #16a34a; font-weight: 600; }
.text-danger { color: #dc2626; font-weight: 600; }
</style>