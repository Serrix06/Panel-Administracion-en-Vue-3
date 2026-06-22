<template>
  <div class="bg-gray-50 text-gray-800 font-sans p-6 min-h-screen">
    
    <div v-if="hasUnsavedChanges" class="fixed top-0 left-0 w-full bg-yellow-400 text-yellow-900 px-6 py-3 flex justify-between items-center z-40 shadow-md">
      <span class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-2"></i> Tenés cambios sin guardar. No te olvides de sincronizar la base de datos.</span>
      <button @click="syncWithServer" :disabled="isSaving" class="bg-yellow-900 text-white px-4 py-2 rounded-lg font-medium hover:bg-yellow-800 transition-colors">
        <i class="fa-solid fa-cloud-arrow-up mr-2"></i> {{ isSaving ? 'Guardando...' : 'Guardar en Servidor' }}
      </button>
    </div>

    <div class="max-w-6xl mx-auto" :class="{'mt-12': hasUnsavedChanges}">
      <div class="flex justify-between items-center mb-8">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">
            {{ viewingDeleted ? 'Papelera de Paquetes' : 'Panel de Paquetes LST' }}
          </h1>
          <p class="text-sm text-gray-500">
            {{ viewingDeleted ? 'Paquetes archivados en anteriores.json' : 'Gestión de base de datos JSON principal' }}
          </p>
        </div>
        <div class="flex items-center gap-3">
          <button @click="toggleView" class="font-medium py-2 px-4 rounded-lg shadow-sm transition-colors flex items-center gap-2" :class="viewingDeleted ? 'bg-gray-200 hover:bg-gray-300 text-gray-800' : 'bg-red-100 hover:bg-red-200 text-red-700'">
            <i class="fa-solid" :class="viewingDeleted ? 'fa-arrow-left' : 'fa-trash'"></i> 
            {{ viewingDeleted ? 'Volver a Activos' : 'Ver Eliminados' }}
          </button>
          
          <button v-show="!viewingDeleted" @click="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg shadow-sm transition-colors flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Nuevo Paquete
          </button>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-gray-50 border-b border-gray-200 text-sm select-none">
              <th class="p-4 w-10"></th>
              <th @click="sortBy('title')" class="p-4 font-semibold text-gray-600 cursor-pointer hover:bg-gray-100">
                Paquete <i v-if="sortCol === 'title'" class="fa-solid text-xs ml-1" :class="sortAsc ? 'fa-arrow-up' : 'fa-arrow-down'"></i>
              </th>
              <th @click="sortBy('categoria')" class="p-4 font-semibold text-gray-600 cursor-pointer hover:bg-gray-100">
                Categoría <i v-if="sortCol === 'categoria'" class="fa-solid text-xs ml-1" :class="sortAsc ? 'fa-arrow-up' : 'fa-arrow-down'"></i>
              </th>
              <th class="p-4 font-semibold text-gray-600">Precio / Base</th>
              <th class="p-4 font-semibold text-gray-600 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody ref="sortableTbody">
            <tr v-if="currentList.length === 0">
              <td colspan="5" class="p-8 text-center text-gray-500">No hay paquetes en esta lista.</td>
            </tr>
            <tr v-for="(evento, index) in currentList" :key="evento.url + index" class="border-b border-gray-100 hover:bg-gray-50 transition-colors" :class="{'opacity-75': viewingDeleted}">
              <td class="p-4 w-10">
                <div v-if="!viewingDeleted" class="flex flex-col items-center gap-1">
                  <span class="drag-handle text-gray-300 hover:text-gray-500 cursor-grab active:cursor-grabbing">
                    <i class="fa-solid fa-grip-vertical"></i>
                  </span>
                </div>
              </td>
              <td class="p-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded bg-gray-200 overflow-hidden flex-shrink-0" :class="{'grayscale': viewingDeleted}">
                    <img :src="getImageUrl(evento.img)" class="w-full h-full object-cover" alt="">
                  </div>
                  <div class="max-w-[240px]">
                    <p class="font-bold text-sm truncate" :title="evento.title">{{ evento.title }}</p>
                    <p class="text-xs text-gray-500 truncate" :title="evento.subtitle">{{ evento.subtitle }}</p>
                  </div>
                </div>
              </td>
              <td class="p-4 text-sm">{{ evento.categoria }}</td>
              <td class="p-4 text-sm">
                <div v-if="evento.precio_desde">
                  <p class="font-bold text-emerald-600 text-xs">{{ evento.precio_desde }}</p>
                  <p class="text-[10px] text-gray-400 truncate max-w-[120px]" :title="evento.base">{{ evento.base || 'Sin descripción' }}</p>
                </div>
                <div v-else>
                  <span class="text-gray-400 text-xs italic">No configurado</span>
                </div>
              </td>
              <td class="p-4 text-right">
                <div v-if="!viewingDeleted" class="flex justify-end items-center gap-3">
                  <button @click="openModal(evento, index)" class="text-blue-500 hover:text-blue-700"><i class="fa-solid fa-pen-to-square"></i></button>
                  <button @click="moveToTrash(index)" class="text-red-500 hover:text-red-700"><i class="fa-solid fa-trash"></i></button>
                </div>
                <div v-else class="flex justify-end items-center gap-3">
                  <button @click="restoreEvent(index)" class="text-green-600 bg-green-50 px-3 py-1 rounded-md text-sm font-medium"><i class="fa-solid fa-rotate-left mr-1"></i> Restaurar</button>
                  <button @click="hardDeleteEvent(index)" class="text-red-500 hover:text-red-700"><i class="fa-solid fa-xmark"></i></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="isModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-gray-500 bg-opacity-75 flex justify-center items-center">
      <div class="bg-white rounded-2xl text-left overflow-hidden shadow-xl sm:max-w-2xl w-full max-h-[90vh] flex flex-col">
        <form @submit.prevent="saveLocalEvent" class="flex flex-col h-full">
          <div class="px-6 pt-5 pb-4 overflow-y-auto flex-grow">
            <h3 class="text-xl font-bold text-gray-900 mb-4">{{ editIndex === -1 ? 'Crear Nuevo Paquete' : 'Editar Paquete' }}</h3>
            
            <div class="grid grid-cols-2 gap-4">
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Título</label>
                <input type="text" v-model="form.title" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Subtítulo</label>
                <input type="text" v-model="form.subtitle" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Precio Desde</label>
                <input type="text" v-model="form.precio_desde" placeholder="Ej: US$ 1.250" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Base / Tarifa</label>
                <input type="text" v-model="form.base" placeholder="Ej: Por persona en base doble" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Fecha de Finalización</label>
                <input type="date" v-model="form.fecha_finalizacion" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Categoría</label>
                <select v-model="form.categoria" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                  <option value="Mundial 2026">Mundial 2026</option>
                  <option value="Conciertos y Espectáculos">Conciertos y Espectáculos</option>
                  <option value="Eventos Deportivos">Eventos Deportivos</option>
                  <option value="Eventos Corporativos">Eventos Corporativos</option>
                  <option value="Experiencias Múltiples">Experiencias Múltiples</option>
                </select>
              </div>
              
              <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700">Descripción</label>
                <textarea v-model="form.descripcion" required rows="2" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm"></textarea>
              </div>

              <div class="col-span-2 border border-slate-200 rounded-lg p-3 bg-slate-50">
                <label class="block text-sm font-semibold text-slate-700 mb-2">Icono Representativo</label>
                <div class="flex items-center gap-4 mb-3">
                  <div class="w-12 h-12 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xl shadow-inner shrink-0">
                    <i class="fas" :class="form.icon || 'fa-star'"></i>
                  </div>
                  <div class="flex-grow">
                    <input type="text" v-model="form.icon" required placeholder="Clase de FontAwesome (ej: fa-futbol)" class="w-full rounded border border-gray-300 bg-white text-gray-900 px-2 py-1 text-sm focus:ring-blue-500 focus:border-blue-500">
                  </div>
                </div>
                <div class="grid grid-cols-6 sm:grid-cols-10 gap-2 max-h-24 overflow-y-auto border bg-white rounded p-2">
                  <button v-for="item in selectListIcons" :key="item.value" type="button" @click="form.icon = item.value"
                          class="flex flex-col items-center justify-center p-2 rounded hover:bg-blue-100 transition-colors border"
                          :class="form.icon === item.value ? 'bg-blue-50 border-blue-400 text-blue-600' : 'border-transparent'">
                    <i class="fas text-lg" :class="item.value"></i>
                  </button>
                </div>
              </div>

              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">URL Destino</label>
                <input type="text" v-model="form.url" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-sm font-medium text-gray-700">Nivel Destacado (0 = Oculto)</label>
                <input type="number" min="0" v-model="form.destacado" class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-900 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700">Ruta Imagen Hero</label>
                <input type="text" v-model="form.img" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white text-gray-500 p-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
              </div>
              <div class="col-span-2 flex items-center mt-2">
                <input type="checkbox" v-model="form.vip" class="h-4 w-4 text-blue-600 border-gray-300 bg-white rounded focus:ring-blue-500">
                <label class="ml-2 block text-sm text-gray-900">Marcar como VIP</label>
              </div>
            </div>
          </div>
          
          <div class="bg-gray-50 px-6 py-4 flex justify-end gap-3 border-t">
            <button type="button" @click="closeModal" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 shadow-sm">Cancelar</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm">Aplicar Cambios</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';
import Sortable from 'sortablejs';

const eventos = ref([]);
const eliminados = ref([]);
const viewingDeleted = ref(false);
const hasUnsavedChanges = ref(false);
const isSaving = ref(false);

const isModalOpen = ref(false);
const editIndex = ref(-1);
const form = ref({});

const sortCol = ref(null);
const sortAsc = ref(true);
const sortableTbody = ref(null);
let sortableInstance = null;

const selectListIcons = [
  { label: 'Fútbol', value: 'fa-futbol' }, { label: 'Rugby', value: 'fa-rugby-ball' },
  { label: 'Fútbol Americano', value: 'fa-football' }, { label: 'Música', value: 'fa-music' },
  { label: 'Micrófono', value: 'fa-microphone' }, { label: 'Auriculares', value: 'fa-headphones' },
  { label: 'Bandera cuadros', value: 'fa-flag-checkered' }, { label: 'Corredor', value: 'fa-person-running' },
  { label: 'Auto', value: 'fa-car' }, { label: 'Motocicleta', value: 'fa-motorcycle' },
  { label: 'Tenis', value: 'fa-table-tennis' }, { label: 'Trofeo', value: 'fa-trophy' },
  { label: 'Ticket', value: 'fa-ticket' }, { label: 'Estrella', value: 'fa-star' },
  { label: 'Hotel', value: 'fa-hotel' }, { label: 'Mapa', value: 'fa-map-pin' }
];

const API_URL = import.meta.env.VITE_API_URL;
const IMG_BASE_PATH = import.meta.env.VITE_IMG_BASE_PATH || '../imagenes/';

const currentList = computed(() => viewingDeleted.value ? eliminados.value : eventos.value);

onMounted(async () => {
  await fetchFromServer();
  initSortable();
});

const fetchFromServer = async () => {
  try {
    const res = await fetch(API_URL);
    const data = await res.json();
    eventos.value = data.eventos || [];
    eliminados.value = data.eliminados || [];
    hasUnsavedChanges.value = false;
  } catch (error) {
    console.error("Error cargando datos:", error);
  }
};

const syncWithServer = async () => {
  isSaving.value = true;
  try {
    const res = await fetch(API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ eventos: eventos.value, eliminados: eliminados.value })
    });
    if (res.ok) hasUnsavedChanges.value = false;
  } catch (error) {
    alert('Error al guardar en el servidor');
  } finally {
    isSaving.value = false;
  }
};

const markAsChanged = () => hasUnsavedChanges.value = true;

const moveToTrash = (index) => {
  eliminados.value.unshift(eventos.value.splice(index, 1)[0]);
  markAsChanged();
};

const restoreEvent = (index) => {
  eventos.value.unshift(eliminados.value.splice(index, 1)[0]);
  markAsChanged();
};

const hardDeleteEvent = (index) => {
  if(confirm('¿Eliminar definitivamente?')) {
    eliminados.value.splice(index, 1);
    markAsChanged();
  }
};

const openModal = (evento = null, index = -1) => {
  editIndex.value = index;
  form.value = evento ? { ...evento } : { 
    title: '', subtitle: '', precio_desde: '', base: '', fecha_finalizacion: '', 
    categoria: 'Eventos Deportivos', descripcion: '', icon: 'fa-ticket', 
    url: 'paquete-.php', destacado: 0, img: './imagenes/', vip: false 
  };
  isModalOpen.value = true;
};

const closeModal = () => isModalOpen.value = false;

const saveLocalEvent = () => {
  form.value.destacado = parseInt(form.value.destacado) || 0;
  form.value.vip = Boolean(form.value.vip);
  
  if (editIndex.value > -1) eventos.value[editIndex.value] = { ...form.value };
  else eventos.value.unshift({ ...form.value });
  
  markAsChanged();
  closeModal();
};

const toggleView = async () => {
  viewingDeleted.value = !viewingDeleted.value;
  sortCol.value = null;
  await nextTick();
  if (!viewingDeleted.value) initSortable();
  else if (sortableInstance) { sortableInstance.destroy(); sortableInstance = null; }
};

const initSortable = () => {
  if (sortableTbody.value && !viewingDeleted.value) {
    sortableInstance = Sortable.create(sortableTbody.value, {
      handle: '.drag-handle', animation: 150,
      onEnd: (evt) => {
        if (evt.oldIndex === evt.newIndex) return;
        eventos.value.splice(evt.newIndex, 0, eventos.value.splice(evt.oldIndex, 1)[0]);
        markAsChanged();
      }
    });
  }
};

const getImageUrl = (path) => {
  if (!path) return '';
  // Si la imagen ya es un link externo, la mostramos directo
  if (path.startsWith('http')) return path;
  
  // Si es un archivo local, armamos la ruta como antes
  const filename = path.split(/[\/\\]/).pop();
  return IMG_BASE_PATH + filename;
};

const sortBy = (col) => {
  if (sortCol.value === col) sortAsc.value = !sortAsc.value;
  else { sortCol.value = col; sortAsc.value = true; }
  
  const mod = sortAsc.value ? 1 : -1;
  currentList.value.sort((a, b) => {
    let valA = a[col] ? String(a[col]).toLowerCase() : '';
    let valB = b[col] ? String(b[col]).toLowerCase() : '';
    if (valA < valB) return -1 * mod;
    if (valA > valB) return 1 * mod;
    return 0;
  });
  markAsChanged();
};
</script>