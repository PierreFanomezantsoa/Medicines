<script setup>
import { ref } from 'vue'
import { 
  Users, UserCog, Calendar, FileText, 
  ArrowUpRight, MoreVertical, Search 
} from 'lucide-vue-next'

const stats = [
  { label: 'Patients', value: '125', icon: Users, color: 'text-blue-600', bg: 'bg-blue-100', trend: '+12%' },
  { label: 'Médecins', value: '15', icon: UserCog, color: 'text-emerald-600', bg: 'bg-emerald-100', trend: 'Stable' },
  { label: 'Rendez-vous', value: '42', icon: Calendar, color: 'text-amber-600', bg: 'bg-amber-100', trend: '+5' },
  { label: 'Factures', value: '$12,340', icon: FileText, color: 'text-rose-600', bg: 'bg-rose-100', trend: '+18%' },
]

const patients = ref([
  { id: 1, nom: 'Rafanomezantso', prenom: 'Pierre', date_naissance: '12 Mar 1995', telephone: '+261 34 12 345 67', groupe_sanguin: 'O+', status: 'Suivi' },
  { id: 2, nom: 'Rakoto', prenom: 'Hery', date_naissance: '21 Juil 1988', telephone: '+261 34 23 456 78', groupe_sanguin: 'A-', status: 'Urgent' },
  { id: 3, nom: 'Andrianina', prenom: 'Lala', date_naissance: '05 Nov 2000', telephone: '+261 33 12 987 65', groupe_sanguin: 'B+', status: 'Nouveau' },
])
</script>

<template>
  <div class="space-y-8">
    
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Tableau de bord</h1>
        <p class="text-slate-500 mt-1">Aperçu global de l'activité de la clinique.</p>
      </div>
      
      <div class="relative group">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-blue-500 transition-colors" />
        <input 
          type="text" 
          placeholder="Rechercher un dossier..." 
          class="pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl w-full md:w-72 focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none transition-all shadow-sm"
        >
      </div>
    </header>

    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div 
        v-for="stat in stats" 
        :key="stat.label"
        class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition-all duration-300 group"
      >
        <div class="flex justify-between items-start mb-4">
          <div :class="['p-3 rounded-xl transition-colors', stat.bg]">
            <component :is="stat.icon" :class="['w-6 h-6', stat.color]" />
          </div>
          <span class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg">
            {{ stat.trend }}
          </span>
        </div>
        <div>
          <p class="text-slate-500 text-sm font-medium">{{ stat.label }}</p>
          <p class="text-3xl font-bold text-slate-800 mt-1">{{ stat.value }}</p>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
      <div class="p-6 border-b border-slate-50 flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-800 tracking-tight">Derniers patients inscrits</h2>
        <button class="text-blue-600 hover:text-blue-700 text-sm font-semibold flex items-center gap-1">
          Voir tout <ArrowUpRight class="w-4 h-4" />
        </button>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left">
          <thead>
            <tr class="bg-slate-50/50">
              <th class="px-6 py-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Patient</th>
              <th class="px-6 py-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Naissance</th>
              <th class="px-6 py-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Contact</th>
              <th class="px-6 py-4 text-xs font-semibold text-slate-500 uppercase tracking-wider text-center">Groupe</th>
              <th class="px-6 py-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Statut</th>
              <th class="px-6 py-4"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="patient in patients" :key="patient.id" class="hover:bg-slate-50/80 transition-colors group">
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center font-bold text-slate-600 text-xs">
                    {{ patient.nom[0] }}{{ patient.prenom[0] }}
                  </div>
                  <div>
                    <p class="font-semibold text-slate-800">{{ patient.nom }} {{ patient.prenom }}</p>
                    <p class="text-xs text-slate-400">ID: #00{{ patient.id }}</p>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-slate-600 font-medium">{{ patient.date_naissance }}</td>
              <td class="px-6 py-4 text-sm text-slate-500 font-mono">{{ patient.telephone }}</td>
              <td class="px-6 py-4 text-center">
                <span class="px-2 py-1 bg-rose-50 text-rose-600 rounded text-xs font-bold">
                  {{ patient.groupe_sanguin }}
                </span>
              </td>
              <td class="px-6 py-4 text-sm">
                <span :class="[
                  'px-3 py-1 rounded-full text-xs font-medium',
                  patient.status === 'Urgent' ? 'bg-red-100 text-red-700' : 
                  patient.status === 'Nouveau' ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700'
                ]">
                  {{ patient.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-right">
                <button class="p-2 hover:bg-white rounded-lg transition-colors shadow-sm opacity-0 group-hover:opacity-100 border border-transparent hover:border-slate-200">
                  <MoreVertical class="w-4 h-4 text-slate-400" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

  </div>
</template>