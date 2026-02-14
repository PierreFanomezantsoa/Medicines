<script setup>
import { ref } from "vue"
import Sidebar from "./components/Sidebar.vue"

// On déplace l'état ici pour piloter la marge du contenu principal
const isCollapsed = ref(false)
</script>

<template>
  <div class="flex min-h-screen bg-slate-50 text-slate-900">
    <Sidebar :is-collapsed="isCollapsed" @toggle="isCollapsed = !isCollapsed" />

    <main 
      :class="[
        'flex-1 transition-all duration-300 ease-in-out min-h-screen',
        isCollapsed ? 'md:ml-20' : 'md:ml-64'
      ]"
    >
      <header class="h-16 border-b border-slate-200 bg-white/80 backdrop-blur-md sticky top-0 z-30 px-8 flex items-center justify-between">
        <h1 class="font-semibold text-lg text-slate-700">Espace de travail</h1>
        <div class="flex items-center gap-4">
          <div class="h-8 w-8 rounded-full bg-slate-200"></div>
        </div>
      </header>

      <div class="p-8">
        <router-view />
      </div>
    </main>
  </div>
</template>