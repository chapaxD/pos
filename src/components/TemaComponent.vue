<template>
  <div class="theme-toggle-container">
    <button 
      class="theme-toggle-btn" 
      @click="$emit('toggle')"
      :title="mode === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
    >
      <div class="toggle-icon-wrapper" :class="mode">
        <b-icon 
          :icon="mode === 'dark' ? 'weather-sunny' : 'weather-night'" 
          :type="mode === 'dark' ? 'is-warning' : 'is-primary'"
          size="is-small"
        ></b-icon>
      </div>
      <span class="is-size-7 has-text-weight-bold is-hidden-mobile ml-2">
        {{ mode === 'dark' ? 'MODO CLARO' : 'MODO OSCURO' }}
      </span>
    </button>
  </div>
</template>

<script>
export default {
  name: "TemaComponent",
  props: ['mode']
}
</script>

<style scoped>
.theme-toggle-container {
  display: flex;
  align-items: center;
}

.theme-toggle-btn {
  background: var(--border);
  border: none;
  padding: 4px 12px 4px 4px;
  border-radius: 99px;
  cursor: pointer;
  display: flex;
  align-items: center;
  transition: all 0.3s ease;
  border: 1px solid transparent;
}

.theme-toggle-btn:hover {
  background: var(--primary);
  color: white !important;
}

.theme-toggle-btn:hover span {
  color: white !important;
}

.toggle-icon-wrapper {
  width: 28px;
  height: 28px;
  background: var(--surface);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.theme-toggle-btn:active .toggle-icon-wrapper {
  transform: scale(0.9);
}

.dark .toggle-icon-wrapper {
  background: #1e293b;
}

.dark .theme-toggle-btn {
  background: #334155;
}

/* Animación de rotación al cambiar */
.theme-toggle-btn .icon {
  transition: transform 0.5s ease;
}

.theme-toggle-btn:hover .icon {
  transform: rotate(15deg);
}
</style>