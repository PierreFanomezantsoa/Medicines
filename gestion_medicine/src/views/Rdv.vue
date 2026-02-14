<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../api'
import { 
  Plus, Search, Calendar, Clock, User, Stethoscope, 
  X, Save, Trash2, Edit3, CheckCircle2, AlertCircle, Loader2
} from 'lucide-vue-next'

// --- CONFIGURATION API ---
// uses src/api.js

// --- ÉTAT ---
const search = ref("")
const showModal = ref(false)
const isEditing = ref(false)
const loading = ref(false)
const rdvs = ref([])

// Pour le formulaire (on stocke les IDs pour Laravel)
const defaultForm = { id: null, patient_id: "", medecin_id: "", date_rdv: "", statut: "En attente" }
const form = ref({ ...defaultForm })

// --- LOGIQUE API ---

const fetchRdvs = async () => {
  loading.value = true
  try {
    const response = await api.getRdvs()
    rdvs.value = response.data
  } catch (error) {
    console.error("Erreur chargement RDV:", error)
    alert('Impossible de charger les rendez-vous.')
  } finally {
    loading.value = false
  }
}

const submitForm = async () => {
  try {
    if (isEditing.value) {
      const response = await api.updateRdv(form.value.id, form.value)
      const index = rdvs.value.findIndex(r => r.id === form.value.id)
      rdvs.value[index] = response.data
    } else {
      const response = await api.createRdv(form.value)
      rdvs.value.push(response.data)
    }
    closeModal()
    fetchRdvs()
  } catch (error) {
    console.error('Erreur RDV:', error)
    if (error.response && error.response.data) {
      // show validation messages if present
      const data = error.response.data
      const msg = typeof data === 'string' ? data : (data.message || JSON.stringify(data))
      alert('Erreur API: ' + msg)
    } else {
      alert('Erreur lors de l\'enregistrement.')
    }
  }
}

const deleteRdv = async (id) => {
    if (confirm("Supprimer ce rendez-vous ?")) {
    try {
      await api.deleteRdv(id)
      rdvs.value = rdvs.value.filter(r => r.id !== id)
    } catch (error) {
      console.error(error)
      alert("Erreur suppression.")
    }
  }
}

// --- LOGIQUE UI ---
const filteredRdv = computed(() =>
  rdvs.value.filter(r => {
    const patientName = `${r.patient?.nom || ''} ${r.patient?.prenom || ''}`.toLowerCase()
    const medecinName = r.medecin?.nom?.toLowerCase() || ""
    return patientName.includes(search.value.toLowerCase()) || medecinName.includes(search.value.toLowerCase())
  })
)

const openModal = (rdv = null) => {
  isEditing.value = !!rdv
  if (rdv) {
    // On pré-remplit avec les IDs pour le formulaire
    form.value = { id: rdv.id, patient_id: rdv.patient_id, medecin_id: rdv.medecin_id, date_rdv: rdv.date_rdv, statut: rdv.statut }
  } else {
    form.value = { ...defaultForm }
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  form.value = { ...defaultForm }
}

// Helpers d'affichage
const getStatusStyles = (statut) => {
  const base = "inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest "
  if (statut === 'Confirmé' || statut === 'Maladie') return base + "bg-emerald-50 text-emerald-600 border border-emerald-100"
  if (statut === 'En attente') return base + "bg-amber-50 text-amber-600 border border-amber-100"
  return base + "bg-slate-50 text-slate-400 border border-slate-100"
}

onMounted(fetchRdvs)
</script>

<template>
  <div class="max-w-7xl mx-auto space-y-8 p-4 md:p-8">
    
    <header class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
      <div>
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight flex items-center gap-3">
          Planning
          <span class="text-sm font-medium bg-indigo-100 text-indigo-600 px-3 py-1 rounded-full">Agenda</span>
        </h1>
        <p class="text-slate-500 text-lg mt-1 font-medium">Gestion des consultations liées aux médecins.</p>
      </div>
      
      <button @click="openModal()" class="btn-primary group">
        <Plus class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" />
        <span>Nouveau RDV</span>
      </button>
    </header>

    <div class="relative group">
      <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-colors" />
      <input
        v-model="search"
        type="text"
        placeholder="Rechercher un patient ou un médecin..."
        class="w-full pl-12 pr-4 py-4 bg-white border border-slate-200 rounded-2xl shadow-sm focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-medium"
      />
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
      <div v-if="loading" class="py-20 flex flex-col items-center gap-4">
        <Loader2 class="w-10 h-10 text-indigo-600 animate-spin" />
        <p class="text-slate-400 font-bold uppercase tracking-widest text-xs">Chargement de l'agenda...</p>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50/50 border-b border-slate-100">
              <th class="px-8 py-5 table-head">Patient</th>
              <th class="px-8 py-5 table-head">Médecin</th>
              <th class="px-8 py-5 table-head">Date du RDV</th>
              <th class="px-8 py-5 table-head">Statut</th>
              <th class="px-8 py-5 table-head text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="rdv in filteredRdv" :key="rdv.id" class="group hover:bg-indigo-50/30 transition-all duration-300">
              <td class="px-8 py-5">
                <div class="flex items-center gap-4">
                  <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 font-bold">
                    <User class="w-5 h-5" />
                  </div>
                  <div class="flex flex-col">
                    <span class="font-bold text-slate-800">{{ rdv.patient?.nom }} {{ rdv.patient?.prenom }}</span>
                    <span class="text-[10px] text-slate-400 font-bold uppercase">ID: {{ rdv.patient_id }}</span>
                  </div>
                </div>
              </td>
              <td class="px-8 py-5">
                <div class="flex items-center gap-2 text-slate-600 font-semibold">
                  <Stethoscope class="w-4 h-4 text-indigo-400" />
                  Dr. {{ rdv.medecin?.nom || 'Inconnu' }}
                </div>
              </td>
              <td class="px-8 py-5">
                <div class="flex flex-col">
                  <span class="text-slate-900 font-bold">{{ rdv.date_rdv }}</span>
                </div>
              </td>
              <td class="px-8 py-5">
                <span :class="getStatusStyles(rdv.statut)">
                  <AlertCircle class="w-3 h-3" />
                  {{ rdv.statut }}
                </span>
              </td>
              <td class="px-8 py-5 text-right">
                <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-all">
                  <button @click="openModal(rdv)" class="p-3 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl">
                    <Edit3 class="w-5 h-5" />
                  </button>
                  <button @click="deleteRdv(rdv.id)" class="p-3 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl">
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
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-md" @click="closeModal"></div>
        
        <div class="relative bg-white w-full max-w-lg rounded-[2.5rem] shadow-2xl overflow-hidden border border-white">
          <header class="p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <h2 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
              {{ isEditing ? 'Éditer RDV' : 'Nouveau RDV' }}
            </h2>
            <button @click="closeModal" class="p-3 hover:bg-white rounded-2xl transition-all"><X /></button>
          </header>

          <form @submit.prevent="submitForm" class="p-8 space-y-5">
            <div class="space-y-2">
              <label class="label">ID Patient</label>
              <input v-model="form.patient_id" type="number" required class="form-input" placeholder="Ex: 8" />
            </div>

            <div class="space-y-2">
              <label class="label">ID Médecin</label>
              <input v-model="form.medicin_id" type="number" required class="form-input" placeholder="Ex: 25" />
            </div>

            <div class="space-y-2">
              <label class="label">Date & Heure (Format string API)</label>
              <input v-model="form.date_rdv" type="text" required class="form-input" placeholder="09/06/2004 00:00:00" />
            </div>

            <div class="space-y-2">
              <label class="label">Statut</label>
              <select v-model="form.statut" class="form-input">
                <option>En attente</option>
                <option>Maladie</option>
                <option>Confirmé</option>
              </select>
            </div>

            <div class="pt-6 flex gap-4">
              <button type="button" @click="closeModal" class="btn-secondary">Annuler</button>
              <button type="submit" class="btn-save">
                <Save class="w-5 h-5" /> Sauvegarder
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.btn-primary { @apply flex items-center justify-center gap-3 bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-4 rounded-2xl shadow-xl transition-all active:scale-95 font-bold; }
.btn-secondary { @apply flex-1 py-4 rounded-2xl border-2 border-slate-100 font-bold text-slate-500 hover:bg-slate-50 transition-all uppercase tracking-widest text-[10px]; }
.btn-save { @apply flex-[2] py-4 rounded-2xl bg-slate-900 text-white font-bold hover:bg-indigo-700 shadow-xl transition-all flex items-center justify-center gap-2 uppercase tracking-widest text-[10px]; }
.form-input { @apply w-full px-5 py-4 bg-slate-50 border-2 border-transparent rounded-2xl focus:bg-white focus:border-indigo-500 outline-none transition-all text-sm font-semibold text-slate-700; }
.label { @apply text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2; }
.table-head { @apply text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]; }

.modal-bounce-enter-active { animation: modal-show 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
.modal-bounce-leave-active { animation: modal-show 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) reverse; }
@keyframes modal-show {
  from { opacity: 0; transform: scale(0.9) translateY(30px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}
</style>