<script setup>
import { ref, computed, onMounted } from "vue"
import api from '../api'
import { 
  Search, Plus, UserPlus, Edit3, Trash2, 
  Droplets, Phone, Calendar, X, Save, User
} from "lucide-vue-next"

// --- CONFIGURATION API ---
// uses src/api.js

// --- ÉTAT (STATE) ---
const search = ref("")
const showModal = ref(false)
const isEditing = ref(false)
const loading = ref(false)
const patients = ref([])

const defaultForm = { id: null, nom: "", prenom: "", date_naissance: "", telephone: "", adresse: "" }
const form = ref({ ...defaultForm })

// --- LOGIQUE API (MÉTHODES) ---

// 1. Récupérer la liste (GET)
const fetchPatients = async () => {
  loading.value = true
  try {
    const response = await api.getPatients()
    patients.value = response.data
  } catch (error) {
    console.error("Erreur API:", error)
    alert("Impossible de charger les données du serveur.")
  } finally {
    loading.value = false
  }
}

// 2. Ajouter ou Modifier (POST/PUT)
const submitForm = async () => {
  try {
    if (isEditing.value) {
      const response = await api.updatePatient(form.value.id, form.value)
      const index = patients.value.findIndex(p => p.id === form.value.id)
      patients.value[index] = response.data
    } else {
      const response = await api.createPatient(form.value)
      patients.value.push(response.data)
    }
    closeModal()
  } catch (error) {
    console.error("Erreur lors de l'enregistrement:", error)
    alert("Erreur de validation ou serveur.")
  }
}

// 3. Supprimer (DELETE)
const deletePatient = async (id) => {
  if (confirm("Supprimer définitivement ce dossier patient ?")) {
    try {
      await api.deletePatient(id)
      patients.value = patients.value.filter(p => p.id !== id)
    } catch (error) {
      console.error(error)
      alert("Erreur lors de la suppression.")
    }
  }
}

// --- LOGIQUE UI ---
const filteredPatients = computed(() =>
  patients.value.filter(p =>
    `${p.nom} ${p.prenom}`.toLowerCase().includes(search.value.toLowerCase())
  )
)

const openModal = (patient = null) => {
  isEditing.value = !!patient
  form.value = patient ? { ...patient } : { ...defaultForm }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  form.value = { ...defaultForm }
}

// Charger les données au démarrage
onMounted(fetchPatients)
</script>

<template>
  <div class="max-w-7xl mx-auto space-y-8 p-4 md:p-8">
    
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-6">
      <div class="space-y-1">
        <h1 class="text-4xl font-extrabold text-slate-900 tracking-tight flex items-center gap-3">
          Patients
          <span class="text-sm font-medium bg-rose-100 text-rose-600 px-3 py-1 rounded-full">
            {{ patients.length }} inscrits
          </span>
        </h1>
        <p class="text-slate-500 text-lg font-medium">Gestion du répertoire médical via API Laravel.</p>
      </div>
      
      <button @click="openModal()" class="btn-primary group">
        <Plus class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" />
        <span>Nouveau Patient</span>
      </button>
    </header>

    <div class="flex flex-col md:flex-row gap-4 items-center">
      <div class="relative flex-1 w-full group">
        <Search class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-400 group-focus-within:text-blue-500 transition-colors" />
        <input
          v-model="search"
          type="text"
          placeholder="Rechercher un dossier par nom..."
          class="w-full pl-12 pr-4 py-4 bg-white border border-slate-200 rounded-2xl shadow-sm focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all text-base font-medium"
        />
      </div>
    </div>

    <div class="bg-white rounded-[2rem] border border-slate-200 shadow-xl shadow-slate-200/50 overflow-hidden">
      <div v-if="loading" class="py-20 text-center text-slate-400 font-bold">Chargement...</div>
      
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50/50 border-b border-slate-100">
              <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Identité</th>
              <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] text-center">Adresse</th>
              <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">Contact</th>
              <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="patient in filteredPatients" :key="patient.id" class="group hover:bg-slate-50/80 transition-all duration-300">
              <td class="px-8 py-5">
                <div class="flex items-center gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold shadow-sm ring-2 ring-white group-hover:from-blue-500 group-hover:to-indigo-600 group-hover:text-white transition-all duration-300">
                    {{ patient.nom[0] }}{{ patient.prenom ? patient.prenom[0] : '' }}
                  </div>
                  <div>
                    <p class="font-bold text-slate-800 text-lg">{{ patient.nom }} {{ patient.prenom }}</p>
                    <div class="flex items-center gap-1 text-sm text-slate-400 font-medium italic">
                      <Calendar class="w-3.5 h-3.5" /> {{ patient.date_naissance }}
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-8 py-5 text-center">
                <span class="badge-blood">
                  <Droplets class="w-3.5 h-3.5" />
                  {{ patient.adresse || 'N/A' }}
                </span>
              </td>
              <td class="px-8 py-5">
                <div class="flex items-center gap-3 text-sm text-slate-600 font-bold">
                  <div class="p-2 bg-blue-50 rounded-lg text-blue-500">
                    <Phone class="w-3.5 h-3.5" />
                  </div>
                  {{ patient.telephone }}
                </div>
              </td>
              <td class="px-8 py-5 text-right">
                <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-all">
                  <button @click="openModal(patient)" class="p-3 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-xl">
                    <Edit3 class="w-5 h-5" />
                  </button>
                  <button @click="deletePatient(patient.id)" class="p-3 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl">
                    <Trash2 class="w-5 h-5" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="filteredPatients.length === 0 && !loading" class="py-24 text-center">
        <UserPlus class="w-16 h-16 text-slate-200 mx-auto mb-4" />
        <h3 class="text-2xl font-bold text-slate-800">Aucun patient</h3>
      </div>
    </div>

    <Transition name="modal-bounce">
      <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-md" @click="closeModal"></div>
        
        <div class="relative bg-white w-full max-w-xl rounded-[2.5rem] shadow-2xl overflow-hidden">
          <header class="p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <div class="flex items-center gap-4">
              <div class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center text-white">
                <User class="w-6 h-6" />
              </div>
              <div>
                <h2 class="text-2xl font-black text-slate-800 uppercase tracking-tight">
                  {{ isEditing ? 'Modifier' : 'Nouveau' }}
                </h2>
              </div>
            </div>
            <button @click="closeModal" class="p-3 hover:bg-slate-100 rounded-2xl transition-all">
              <X class="w-6 h-6 text-slate-400" />
            </button>
          </header>

          <form @submit.prevent="submitForm" class="p-8 space-y-6">
            <div class="grid grid-cols-2 gap-6">
              <div class="space-y-2">
                <label class="label">Nom</label>
                <input v-model="form.nom" type="text" required class="form-input" />
              </div>
              <div class="space-y-2">
                <label class="label">Prénom</label>
                <input v-model="form.prenom" type="text" required class="form-input" />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-6">
              <div class="space-y-2">
                <label class="label">Date de Naissance</label>
                <input v-model="form.date_naissance" type="text" placeholder="JJ/MM/AAAA" required class="form-input" />
              </div>
              <div class="space-y-2">
                <label class="label">Groupe Sanguin</label>
                <select v-model="form.groupe_sanguin" class="form-input">
                  <option v-for="gs in ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']" :key="gs">{{ gs }}</option>
                </select>
              </div>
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
/* Recopie exacte de vos styles pour garder le design */
.btn-primary { @apply flex items-center justify-center gap-3 bg-blue-600 hover:bg-blue-700 text-white px-8 py-4 rounded-2xl shadow-xl shadow-blue-200 transition-all active:scale-95 font-bold; }
.btn-secondary { @apply flex-1 px-4 py-4 rounded-2xl border-2 border-slate-100 font-bold text-slate-500 hover:bg-slate-50 transition-all uppercase tracking-widest text-[10px]; }
.btn-save { @apply flex-[2] px-4 py-4 rounded-2xl bg-slate-900 text-white font-bold hover:bg-blue-700 shadow-xl transition-all flex items-center justify-center gap-2 uppercase tracking-widest text-[10px]; }
.form-input { @apply w-full px-5 py-4 bg-slate-50 border-2 border-transparent rounded-2xl focus:bg-white focus:border-blue-500 outline-none transition-all text-sm font-semibold text-slate-700; }
.label { @apply text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2; }
.badge-blood { @apply inline-flex items-center gap-2 px-4 py-1.5 bg-rose-50 text-rose-600 rounded-xl text-xs font-black border border-rose-100 uppercase; }

.modal-bounce-enter-active { animation: modal-show 0.4s cubic-bezier(0.34, 1.56, 0.64, 1); }
.modal-bounce-leave-active { animation: modal-show 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) reverse; }
@keyframes modal-show {
  from { opacity: 0; transform: scale(0.9) translateY(30px); }
  to { opacity: 1; transform: scale(1) translateY(0); }
}
</style>