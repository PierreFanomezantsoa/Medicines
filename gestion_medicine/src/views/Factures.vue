<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../api'
import {
  Search, Plus, FileText, Download, TrendingUp,
  Clock, CheckCircle, XCircle, MoreVertical,
  Trash2, Edit3, Save, X, DollarSign
} from 'lucide-vue-next'
import jsPDF from 'jspdf'
import 'jspdf-autotable'

// --- ÉTAT ---
const search = ref('')
const showModal = ref(false)
const isEditing = ref(false)
const loading = ref(false)
const submitLoading = ref(false)

const factures = ref([])
const patients = ref([])

const defaultForm = {
  id: null,
  patient_id: null,
  montant: 0,
  date: new Date().toISOString().split('T')[0],
  statut: 'En attente',
  description: ''
}
const form = ref({ ...defaultForm })
const file = ref(null)
const API_HOST = (import.meta.env.VITE_API_URL || 'http://localhost:8000/api').replace(/\/api\/?$/,'')

// --- LOGIQUE API ---
const fetchFactures = async () => {
  loading.value = true
  try {
    const res = await api.getFactures()
    factures.value = res.data
  } catch (err) {
    console.error('Erreur chargement factures', err)
    alert('Impossible de charger les factures depuis le serveur.')
  } finally {
    loading.value = false
  }
}

const fetchPatients = async () => {
  try {
    const res = await api.getPatients()
    patients.value = res.data
  } catch (err) {
    console.error('Erreur chargement patients', err)
  }
}

const submitForm = async () => {
  // validation minimale
  if (!form.value.patient_id) return alert('Sélectionnez un patient.')
  if (!form.value.montant || form.value.montant <= 0) return alert('Saisissez un montant valide.')
  if (!form.value.date) return alert('Saisissez une date.')

  submitLoading.value = true
  try {
    // build FormData if a file is selected
    let dataToSend
    if (file.value) {
      const fd = new FormData()
      fd.append('patient_id', form.value.patient_id)
      fd.append('montant', form.value.montant)
      fd.append('date_emission', form.value.date)
      fd.append('statut', form.value.statut)
      if (form.value.description) fd.append('description', form.value.description)
      fd.append('file', file.value)
      dataToSend = fd
    } else {
      dataToSend = {
        patient_id: form.value.patient_id,
        montant: form.value.montant,
        date_emission: form.value.date,
        statut: form.value.statut,
        description: form.value.description || null,
      }
    }

    if (isEditing.value) {
      const res = await api.updateFacture(form.value.id, dataToSend)
      const idx = factures.value.findIndex(f => f.id === form.value.id)
      factures.value[idx] = res.data
    } else {
      const res = await api.createFacture(dataToSend)
      factures.value.unshift(res.data)
    }

    showModal.value = false
  } catch (err) {
    console.error('Erreur enregistrement facture', err)
    alert('Erreur lors de l\'enregistrement.')
  } finally {
    submitLoading.value = false
  }
}

const deleteFacture = async (id) => {
  if (!confirm('Supprimer cette facture ?')) return
  try {
    await api.deleteFacture(id)
    factures.value = factures.value.filter(f => f.id !== id)
  } catch (err) {
    console.error(err)
    alert('Erreur lors de la suppression.')
  }
}

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

const exportPDF = () => {
  const doc = new jsPDF()
  doc.setFontSize(18)
  doc.text('Rapport de Facturation - Clinique', 14, 20)
  try {
    if (typeof doc.autoTable === 'function') {
      doc.autoTable({
        startY: 30,
        head: [['Patient', 'Montant', 'Date', 'Statut']],
        body: factures.value.map(f => [f.patient?.nom || f.description || '—', `${f.montant} $`, f.date_emission || f.date || '-', f.statut]),
        headStyles: { fillColor: [79, 70, 229], fontStyle: 'bold' },
        theme: 'grid'
      })
      doc.save('rapport-factures.pdf')
      return
    }
  } catch (e) {
    console.warn('autoTable unavailable:', e)
  }

  // Fallback: generate CSV if autoTable isn't available
  const rows = factures.value.map(f => [f.patient?.nom || f.description || '', f.montant, f.date_emission || f.date || '', f.statut])
  const csvContent = ['Patient,Montant,Date,Statut', ...rows.map(r => r.map(c => `"${String(c).replace(/"/g, '""')}"`).join(','))].join('\n')
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = 'rapport-factures.csv'
  a.click()
  URL.revokeObjectURL(url)
}

const filteredFactures = computed(() =>
  factures.value.filter(f => {
    const patientName = (f.patient?.nom || f.description || '').toLowerCase()
    const idStr = `fac-${1000 + (f.id || 0)}`.toLowerCase()
    return patientName.includes(search.value.toLowerCase()) || idStr.includes(search.value.toLowerCase())
  })
)

const stats = computed(() => {
  const total = factures.value.filter(f => f.statut === 'Payé').reduce((acc, f) => acc + Number(f.montant || 0), 0)
  const pending = factures.value.filter(f => f.statut === 'En attente').reduce((acc, f) => acc + Number(f.montant || 0), 0)
  return { total, pending, count: factures.value.length }
})

const openModal = (f = null) => {
  isEditing.value = !!f
  if (f) {
    form.value = {
      id: f.id,
      patient_id: f.patient?.id || f.patient_id || null,
      montant: f.montant,
      date: f.date_emission || f.date || new Date().toISOString().split('T')[0],
      statut: f.statut,
      description: f.description || ''
    }
    file.value = null
  } else {
    form.value = { ...defaultForm }
    file.value = null
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  form.value = { ...defaultForm }
}

const handleFileChange = (e) => {
  const f = e && e.target && e.target.files ? e.target.files[0] : null
  file.value = f || null
}

onMounted(() => { fetchPatients(); fetchFactures(); })
</script>

<template>
  <div class="max-w-7xl mx-auto space-y-8 p-4 md:p-8">
    
    <header class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
      <div class="space-y-1">
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight flex items-center gap-3">
          Facturation
          <FileText class="w-8 h-8 text-indigo-500" />
        </h1>
        <p class="text-slate-500 text-lg font-medium">Suivi des revenus et gestion des encaissements.</p>
      </div>
      
      <div class="flex items-center gap-3 w-full md:w-auto">
        <button @click="exportPDF" class="btn-secondary flex-1 md:flex-none">
          <Download class="w-4 h-4" /> PDF
        </button>
        <button @click="openModal()" class="btn-primary flex-1 md:flex-none group">
          <Plus class="w-5 h-5 group-hover:rotate-90 transition-transform" /> Nouveau
        </button>
      </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="kpi-card group">
        <div class="flex justify-between items-start">
          <div>
            <p class="text-slate-500 text-xs font-black uppercase tracking-widest">Encaissé</p>
            <h3 class="text-3xl font-black text-slate-900 mt-2">{{ stats.total }} $</h3>
          </div>
          <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl group-hover:bg-emerald-500 group-hover:text-white transition-all">
            <TrendingUp class="w-6 h-6" />
          </div>
        </div>
      </div>

      <div class="kpi-card group">
        <div class="flex justify-between items-start">
          <div>
            <p class="text-slate-500 text-xs font-black uppercase tracking-widest">En Attente</p>
            <h3 class="text-3xl font-black text-amber-600 mt-2">{{ stats.pending }} $</h3>
          </div>
          <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl group-hover:bg-amber-500 group-hover:text-white transition-all">
            <Clock class="w-6 h-6" />
          </div>
        </div>
      </div>

      <div class="kpi-card group">
        <div class="flex justify-between items-start">
          <div>
            <p class="text-slate-500 text-xs font-black uppercase tracking-widest">Volume Mensuel</p>
            <h3 class="text-3xl font-black text-indigo-600 mt-2">{{ stats.count }}</h3>
          </div>
          <div class="p-3 bg-indigo-50 text-indigo-600 rounded-2xl group-hover:bg-indigo-500 group-hover:text-white transition-all">
            <FileText class="w-6 h-6" />
          </div>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
      <div class="p-6 border-b border-slate-100 bg-slate-50/30">
        <div class="relative max-w-md group">
          <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-colors" />
          <input
            v-model="search"
            type="text"
            placeholder="Rechercher un patient ou #ID..."
            class="w-full pl-12 pr-4 py-3.5 bg-white border border-slate-200 rounded-2xl focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-500 outline-none transition-all font-medium text-sm"
          />
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr>
              <th class="px-8 py-5 table-head">Patient & ID</th>
              <th class="px-8 py-5 table-head">Montant</th>
              <th class="px-8 py-5 table-head">Émission</th>
              <th class="px-8 py-5 table-head">Statut</th>
              <th class="px-8 py-5 table-head text-right">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="facture in filteredFactures" :key="facture.id" class="group hover:bg-indigo-50/20 transition-all duration-300">
              <td class="px-8 py-5">
                <div>
                  <p class="font-bold text-slate-800 text-lg">{{ facture.patient?.nom || facture.patient || '—' }}{{ facture.patient?.prenom ? ' ' + facture.patient.prenom : '' }}</p>
                  <div class="flex items-center gap-3">
                    <p class="text-[10px] font-black text-slate-400 tracking-tighter">#FAC-{{ 1000 + facture.id }}</p>
                    <a v-if="facture.file_path" :href="API_HOST + '/storage/' + facture.file_path" target="_blank" class="text-indigo-600 text-xs underline">PDF</a>
                  </div>
                </div>
              </td>
              <td class="px-8 py-5">
                <span class="text-xl font-black text-slate-900">
                  {{ facture.montant.toLocaleString('fr-FR') }} <span class="text-sm font-medium text-slate-400">$</span>
                </span>
              </td>
              <td class="px-8 py-5 text-slate-500 font-medium italic">
                {{ formatDate(facture.date_emission || facture.date) }}
              </td>
              <td class="px-8 py-5">
                <span :class="[
                  'badge-status',
                  facture.statut === 'Payé' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 
                  facture.statut === 'En attente' ? 'bg-amber-50 text-amber-600 border-amber-100' : 'bg-rose-50 text-rose-600 border-rose-100'
                ]">
                  <div :class="['w-1.5 h-1.5 rounded-full', 
                    facture.statut === 'Payé' ? 'bg-emerald-500' : 
                    facture.statut === 'En attente' ? 'bg-amber-500' : 'bg-rose-500']"></div>
                  {{ facture.statut }}
                </span>
              </td>
              <td class="px-8 py-5 text-right">
                <div class="flex justify-end gap-1 opacity-0 group-hover:opacity-100 transition-all transform translate-x-2 group-hover:translate-x-0">
                  <button @click="openModal(facture)" class="p-3 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition">
                    <Edit3 class="w-5 h-5" />
                  </button>
                  <button @click="deleteFacture(facture.id)" class="p-3 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition">
                    <Trash2 class="w-5 h-5" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Transition name="modal-bounce">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-md" @click="showModal = false"></div>
        
        <div class="relative bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden border border-white">
          <header class="p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg">
                <DollarSign class="w-6 h-6" />
              </div>
              <h2 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
                {{ isEditing ? 'Éditer Facture' : 'Nouvelle Facture' }}
              </h2>
            </div>
            <button @click="showModal = false" class="p-3 hover:bg-white rounded-2xl transition-all">
              <X class="w-6 h-6 text-slate-400" />
            </button>
          </header>

          <form @submit.prevent="submitForm" class="p-8 space-y-5">
            <div class="space-y-2">
              <label class="label">Patient</label>
              <select v-model="form.patient_id" required class="form-input">
                <option value="" disabled>-- Sélectionnez un patient --</option>
                <option v-for="p in patients" :key="p.id" :value="p.id">{{ p.nom }}{{ p.prenom ? ' ' + p.prenom : '' }} (ID: {{ p.id }})</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <label class="label">Montant ($)</label>
                <input v-model.number="form.montant" type="number" required class="form-input" />
              </div>
              <div class="space-y-2">
                <label class="label">Date</label>
                <input v-model="form.date" type="date" required class="form-input" />
              </div>
            </div>

            <div class="space-y-2">
              <label class="label">Statut du Paiement</label>
              <select v-model="form.statut" class="form-input appearance-none">
                <option>En attente</option>
                <option>Payé</option>
                <option>Annulé</option>
              </select>
            </div>

            <div class="space-y-2">
              <label class="label">Fichier (PDF)</label>
              <input type="file" accept="application/pdf" @change="handleFileChange" class="form-input" />
              <div v-if="isEditing && form.id">
                <a v-if="factures.find(f => f.id === form.id)?.file_path" :href="API_HOST + '/storage/' + factures.find(f => f.id === form.id).file_path" target="_blank" class="text-indigo-600 underline text-sm">Télécharger le PDF existant</a>
              </div>
            </div>

            <div class="pt-6 flex gap-4">
              <button type="button" @click="showModal = false" class="btn-secondary flex-1">Annuler</button>
              <button type="submit" class="btn-save flex-[2] shadow-indigo-100">
                <Save class="w-5 h-5" /> Enregistrer
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.btn-primary {
  @apply flex items-center justify-center gap-3 bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3.5 rounded-2xl shadow-xl shadow-indigo-100 transition-all active:scale-95 font-bold;
}
.btn-secondary {
  @apply flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-white border-2 border-slate-100 font-bold text-slate-600 hover:bg-slate-50 transition-all;
}
.btn-save {
  @apply flex items-center justify-center gap-2 py-4 rounded-2xl bg-slate-900 text-white font-bold hover:bg-indigo-700 transition-all uppercase tracking-widest text-[10px];
}

.kpi-card {
  @apply bg-white p-6 rounded-[2rem] border border-slate-200 shadow-sm transition-all hover:shadow-xl hover:-translate-y-1;
}

.form-input {
  @apply w-full px-5 py-4 bg-slate-50 border-2 border-transparent rounded-2xl focus:bg-white focus:border-indigo-500 outline-none transition-all text-sm font-semibold text-slate-700;
}

.label {
  @apply text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2;
}

.table-head {
  @apply px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-[0.2em];
}

.badge-status {
  @apply inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider border;
}

/* Modal Animations */
.modal-bounce-enter-active { animation: modal-show 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
.modal-bounce-leave-active { animation: modal-show 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) reverse; }

@keyframes modal-show {
  from { opacity: 0; transform: scale(0.9) translateY(30px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}
</style>