<script setup>
import { ref, computed } from "vue"
import {
  LayoutDashboard, Users, UserCog, CalendarDays, 
  FileText, Menu, X, LogOut, Settings, ChevronLeft, ChevronRight
} from "lucide-vue-next"

const props = defineProps({
  isCollapsed: Boolean
})

const emit = defineEmits(['toggle'])
const mobileOpen = ref(false)

// Navigation segmentée pour une meilleure ergonomie
const menuGroups = [
  {
    title: 'Principal',
    items: [
      { name: 'Dashboard', icon: LayoutDashboard, path: '/', badge: null },
      { name: 'Patients', icon: Users, path: '/patients', badge: null },
      { name: 'Médecins', icon: UserCog, path: '/medecins', badge: null },
      { name: 'Rendez-vous', icon: CalendarDays, path: '/rdv', badge: '12' },
    ]
  },
  {
    title: 'Gestion',
    items: [
      { name: 'Factures', icon: FileText, path: '/factures', badge: null },
    ]
  }
]

const toggleMobile = () => { mobileOpen.value = !mobileOpen.value }
</script>

<template>
  <Transition name="fade">
    <div v-if="mobileOpen" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-40 md:hidden" @click="toggleMobile"></div>
  </Transition>

  <aside
    :class="[
      'fixed top-0 left-0 h-screen bg-[#0f172a] text-slate-300 transition-all duration-300 ease-[cubic-bezier(0.4,0,0.2,1)] z-50 flex flex-col border-r border-slate-800',
      isCollapsed ? 'w-20' : 'w-64',
      mobileOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'
    ]"
  >
    <div class="h-20 flex items-center px-4 relative">
      <div class="flex items-center gap-3 overflow-hidden transition-all duration-300" :class="isCollapsed ? 'opacity-0 w-0' : 'opacity-100 w-full'">
        <div class="flex-shrink-0 w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-600/30">
          <span class="text-white font-bold text-xl">M</span>
        </div>
        <span class="text-xl font-bold text-white tracking-tight">Med<span class="text-blue-500">Sys</span></span>
      </div>

      <button 
        @click="emit('toggle')" 
        class="hidden md:flex absolute -right-3 top-7 w-6 h-6 bg-blue-600 rounded-full items-center justify-center text-white border-2 border-[#0f172a] hover:scale-110 transition-transform"
      >
        <ChevronLeft v-if="!isCollapsed" class="w-4 h-4" />
        <ChevronRight v-else class="w-4 h-4" />
      </button>
    </div>

    <nav class="flex-1 px-3 py-4 space-y-6 overflow-y-auto custom-scrollbar">
      <div v-for="group in menuGroups" :key="group.title">
        <p v-if="!isCollapsed" class="px-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">
          {{ group.title }}
        </p>
        <div class="space-y-1">
          <router-link 
            v-for="item in group.items" 
            :key="item.name"
            :to="item.path" 
            class="sidebar-item group"
          >
            <div class="flex items-center gap-4">
              <component :is="item.icon" class="icon" />
              <span v-if="!isCollapsed" class="font-medium text-sm">{{ item.name }}</span>
            </div>
            
            <span v-if="!isCollapsed && item.badge" class="badge">
              {{ item.badge }}
            </span>

            <div v-if="isCollapsed" class="tooltip">
              {{ item.name }}
            </div>
          </router-link>
        </div>
      </div>
    </nav>

    <div class="p-3 border-t border-slate-800">
      <router-link to="/settings" class="sidebar-item group mb-2">
        <Settings class="icon group-hover:rotate-45 transition-transform" />
        <span v-if="!isCollapsed">Paramètres</span>
      </router-link>

      <div 
        class="flex items-center gap-3 p-2 rounded-xl transition-colors"
        :class="!isCollapsed ? 'bg-slate-800/40' : 'justify-center'"
      >
        <img 
          src="https://ui-avatars.com/api/?name=Dr+Smith&background=2563eb&color=fff" 
          class="w-10 h-10 rounded-lg object-cover" 
          alt="Avatar"
        />
        <div v-if="!isCollapsed" class="flex-1 min-w-0">
          <p class="text-xs font-bold text-white truncate">Dr. Smith</p>
          <p class="text-[10px] text-slate-500 truncate">Cardiologue</p>
        </div>
        <button v-if="!isCollapsed" class="p-1.5 text-slate-500 hover:text-red-400">
          <LogOut class="w-4 h-4" />
        </button>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar-item {
  @apply flex items-center justify-between px-4 py-2.5 rounded-lg cursor-pointer
  transition-all duration-200 relative text-slate-400 hover:text-white hover:bg-slate-800/50;
}

.icon {
  @apply w-5 h-5 flex-shrink-0;
}

.badge {
  @apply bg-blue-600 text-[10px] font-bold text-white px-1.5 py-0.5 rounded-md;
}

.tooltip {
  @apply absolute left-14 bg-slate-800 text-white px-3 py-1.5 rounded-md text-xs font-medium 
  shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible 
  transition-all duration-200 pointer-events-none translate-x-2 group-hover:translate-x-0;
}

.router-link-active {
  @apply bg-blue-600/10 text-blue-400 border-r-2 border-blue-500 rounded-none -mr-3;
}

/* On change le style actif pour le mode replié */
.isCollapsed .router-link-active {
  @apply rounded-lg mr-0 border-none bg-blue-600 text-white;
}

.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { @apply bg-slate-800 rounded-full; }
</style>