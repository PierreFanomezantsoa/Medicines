<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '../api'
import { 
  Plus, Search, Edit2, Trash2, Mail, Phone, 
  Stethoscope, UserPlus, X, Save, CheckCircle2
} from 'lucide-vue-next'

// --- CONFIGURATION ---
// uses src/api.js

// --- ÉTAT ---
const search = ref("")
const showModal = ref(false)
const isEditing = ref(false)
const loading = ref(false)
const medecins = ref([])

const specialites = ["Cardiologue", "Pédiatre", "Dermatologue", "Généraliste", "Gynécologue", "Neurologue"]

// Structure basée sur votre JSON (nom, spécialité, téléphone)
const defaultForm = { id: null, nom: "", specialite: "Généraliste", telephone: "" }
const form = ref({ ...defaultForm })

// --- LOGIQUE API ---

// Charger les médecins
const fetchMedecins = async () => {
  loading.value = true
  try {
    const response = await api.getMedecins()
    medecins.value = response.data
  } catch (error) {
    console.error("Erreur de chargement:", error)
    alert('Impossible de charger les médecins.')
  } finally {
    loading.value = false
  }
}

// Ajouter ou Modifier
const submitForm = async () => {
  try {
    if (isEditing.value) {
      const response = await api.updateMedecin(form.value.id, form.value)
      const index = medecins.value.findIndex(m => m.id === form.value.id)
      medecins.value[index] = response.data
    } else {
      const response = await api.createMedecin(form.value)
      medecins.value.push(response.data)
    }
    closeModal()
  } catch (error) {
    console.error(error)
    alert("Erreur lors de la sauvegarde. Vérifiez les données.")
  }
}

// Supprimer
const deleteMedecin = async (id) => {
  if (confirm("Supprimer ce médecin ? Cette action est irréversible.")) {
    try {
      await api.deleteMedecin(id)
      medecins.value = medecins.value.filter(m => m.id !== id)
    } catch (error) {
      console.error(error)
      alert("Erreur lors de la suppression.")
    }
  }
}

// --- LOGIQUE UI ---
const filteredMedecins = computed(() =>
  medecins.value.filter(m =>
    `${m.nom} ${m.specialite}`.toLowerCase().includes(search.value.toLowerCase())
  )
)

const openModal = (m = null) => {
  isEditing.value = !!m
  form.value = m ? { ...m } : { ...defaultForm }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  form.value = { ...defaultForm }
}

onMounted(fetchMedecins)
</script>

<template>
  <div class="max-w-7xl mx-auto space-y-8 p-4 md:p-8">
    
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-6">
      <div class="space-y-1">
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight flex items-center gap-3">
          Équipe Médicale
          <span class="text-sm font-medium bg-blue-100 text-blue-600 px-3 py-1 rounded-full">
            {{ medecins.length }} membres
          </span>
        </h1>
        <p class="text-slate-500 text-lg">Gestion du personnel via API REST.</p>
      </div>
      
      <button @click="openModal()" class="btn-primary group">
        <Plus class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" />
        <span>Nouveau médecin</span>
      </button>
    </header>

    <div class="relative group">
      <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400" />
      <input
        v-model="search"
        type="text"
        placeholder="Rechercher par nom ou spécialité..."
        class="w-full pl-12 pr-4 py-4 bg-white border border-slate-200 rounded-2xl shadow-sm focus:ring-4 focus:ring-blue-500/10 outline-none transition-all"
      />
    </div>

    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-xl overflow-hidden">
      <div v-if="loading" class="p-20 text-center font-bold text-slate-400">Chargement des données...</div>
      
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left">
          <thead class="bg-slate-50/50">
            <tr>
              <th class="px-8 py-5 table-head">Médecin</th>
              <th class="px-8 py-5 table-head">Spécialité</th>
              <th class="px-8 py-5 table-head">Contact</th>
              <th class="px-8 py-5 table-head text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="medecin in filteredMedecins" :key="medecin.id" class="group hover:bg-blue-50/40 transition-all">
              <td class="px-8 py-5">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-blue-600 flex items-center justify-center text-white font-bold">
                    {{ medecin.nom[0].toUpperCase() }}
                  </div>
                  <div>
                    <p class="font-bold text-slate-800">Dr. {{ medecin.nom }}</p>
                    <p class="text-[10px] text-slate-400 font-bold uppercase">ID: {{ medecin.id }}</p>
                  </div>
                </div>
              </td>
              <td class="px-8 py-5">
                <span class="badge-indigo">
                  <Stethoscope class="w-3.5 h-3.5" />
                  {{ medecin.specialite }}
                </span>
              </td>
              <td class="px-8 py-5">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                  <Phone class="w-3.5 h-3.5 text-blue-500" />
                  {{ medecin.telephone }}
                </div>
              </td>
              <td class="px-8 py-5 text-right">
                <div class="flex items-center justify-end gap-2">
                  <button @click="openModal(medecin)" class="action-btn text-blue-600"><Edit2 class="w-4 h-4" /></button>
                  <button @click="deleteMedecin(medecin.id)" class="action-btn text-rose-600"><Trash2 class="w-4 h-4" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <Transition name="modal-bounce">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md" @click="closeModal"></div>
        <div class="relative bg-white w-full max-w-xl rounded-[2.5rem] p-10 shadow-2xl">
          <header class="mb-8 flex justify-between">
            <h2 class="text-3xl font-black text-slate-800 uppercase italic">
              {{ isEditing ? 'Édition' : 'Ajout' }}
            </h2>
            <button @click="closeModal" class="p-2 hover:bg-slate-100 rounded-xl"><X /></button>
          </header>

          <form @submit.prevent="submitForm" class="space-y-6">
            <div class="space-y-2">
              <label class="label">Nom complet</label>
              <input v-model="form.nom" type="text" required class="form-input" />
            </div>

            <div class="space-y-2">
              <label class="label">Spécialité</label>
              <select v-model="form.specialite" class="form-input">
                <option v-for="s in specialites" :key="s" :value="s">{{ s }}</option>
              </select>
            </div>

            <div class="space-y-2">
              <label class="label">Téléphone</label>
              <input v-model="form.telephone" type="tel" required class="form-input" />
            </div>

            <div class="pt-6 flex gap-4">
              <button type="button" @click="closeModal" class="btn-secondary">Annuler</button>
              <button type="submit" class="btn-save">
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
.btn-primary { @apply flex items-center gap-3 bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl shadow-xl transition-all font-bold; }
.btn-secondary { @apply flex-1 py-4 rounded-2xl border-2 border-slate-100 font-bold text-slate-500; }
.btn-save { @apply flex-[2] py-4 rounded-2xl bg-slate-900 text-white font-bold flex items-center justify-center gap-2; }
.form-input { @apply w-full px-5 py-4 bg-slate-50 border-2 border-transparent rounded-2xl focus:bg-white focus:border-blue-500 outline-none transition-all; }
.label { @apply text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2; }
.table-head { @apply text-[11px] font-black text-slate-400 uppercase tracking-widest; }
.badge-indigo { @apply inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100; }
.action-btn { @apply p-2 hover:bg-white rounded-lg transition-all; }

.modal-bounce-enter-active { animation: modal-show 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
.modal-bounce-leave-active { animation: modal-show 0.3s reverse; }
@keyframes modal-show { from { opacity: 0; transform: scale(0.9) translateY(20px); } to { opacity: 1; transform: scale(1) translateY(0); } }
</style>