<template>
  <div id="app" :class="mode">
    <inicio-sesion @login="onLogin" v-if="!logeado"/>
    <div v-if="logeado">
    <div>
      <encabezado-component 
        :mode="mode" 
        @toggle="toggle" 
      />
      
    </div>
      <div class="container is-fluid main-content-area">
        <router-view :mode="mode"/>
      </div>
      <pie-pagina-component v-if="logeado" />
    </div> 
    <a
            class="whatsapp-float"
            href="https://wa.me/1234567890?text=¡Hola!%20Me%20gustaría%20más%20información%20sobre%20sus%20servicios."
            target="_blank"
            title="Contactar vía WhatsApp"
        >
            <span class="icon">
                <i class="mdi mdi-whatsapp"></i>
            </span>
        </a>   
  </div>
  
</template>

<script>
import EncabezadoComponent from './components/EncabezadoComponent';
import InicioSesion from './components/Usuarios/InicioSesion';
import PiePaginaComponent from './components/Extras/PiePaginaComponent';
import AyudanteSesion from './Servicios/AyudanteSesion';


export default {
  name: "App", 
  components: {
    EncabezadoComponent,
    InicioSesion,
    PiePaginaComponent
  },
  data: () => ({
    logeado: false,
    mode: 'light', // Por defecto en modo claro
  }),
  created() {
  this.loadTheme(); // Cargar el tema desde localStorage
  this.verificarSesion(); // Comprobar si hay sesión activa
},
methods: {
  toggle() {
    this.mode = this.mode === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', this.mode);
    this.applyTheme();
  },
  loadTheme() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
      this.mode = savedTheme;
    }
    this.applyTheme();
  },
  applyTheme() {
    document.documentElement.className = this.mode;
  },
  verificarSesion() {
    const sesionActiva = AyudanteSesion.verificarSesion(); // Verifica si hay sesión activa
    if (sesionActiva) {
      this.logeado = true; // Mantener usuario logeado
    } else {
      this.logeado = false; // Redirigir al inicio de sesión si no hay sesión
    }
  },
  onLogin(resultado) {
    if (resultado.estado) {
      AyudanteSesion.establecerSesion(resultado.usuario); // Guarda la sesión
      this.logeado = AyudanteSesion.verificarSesion(); // Actualiza el estado logeado
    }
  },
},
}

</script>

<style>
/* 
  SISTEMA DE DISEÑO PREMIUM - POS
  Paleta: Indigo/Slate/Emerald
*/
:root {
  --primary: #6366f1;
  --primary-hover: #4f46e5;
  --success: #10b981;
  --danger: #ef4444;
  --warning: #f59e0b;
  --info: #3b82f6;
  
  /* Light Mode */
  --bg-app: #f1f5f9;
  --surface: #ffffff;
  --text-main: #1e293b;
  --text-muted: #64748b;
  --border: #e2e8f0;
  --glass-bg: rgba(255, 255, 255, 0.7);
  --glass-border: rgba(255, 255, 255, 0.3);
  --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
}

.dark {
  --bg-app: #0f172a;
  --surface: #1e293b;
  --text-main: #f8fafc;
  --text-muted: #94a3b8;
  --border: #334155;
  --glass-bg: rgba(15, 23, 42, 0.7);
  --glass-border: rgba(255, 255, 255, 0.1);
  --shadow: 0 10px 15px -3px rgb(0 0 0 / 0.5);
}

/* Transiciones globales */
* {
  transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
}

html, body {
  margin: 0;
  padding: 0;
  min-height: 100vh;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  background-color: var(--bg-app);
  color: var(--text-main);
  transition: background-color 0.3s ease, color 0.3s ease;
}

body {
  background-color: var(--bg-app);
  color: var(--text-main);
}

#app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content-area {
  flex: 1;
  padding-top: 5rem; /* Aumentado para navbar fija */
  padding-bottom: 2rem;
  padding-left: 1.5rem !important;
  padding-right: 1.5rem !important;
}

@media screen and (max-width: 768px) {
  .main-content-area {
    padding-left: 0.75rem !important;
    padding-right: 0.75rem !important;
    padding-top: 5.5rem; /* Un poco más en móvil */
  }
}

/* Utilidades de Diseño */
.glass {
  background: var(--glass-bg);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid var(--glass-border);
  box-shadow: var(--shadow);
}

.box, .card {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
  border-radius: 16px !important;
  border: 1px solid var(--border) !important;
  box-shadow: var(--shadow) !important;
  padding: 1.5rem !important;
}

/* Títulos y Textos (MODO MAESTRO) */
.title, .label, label, strong, b, .has-text-dark, .breadcrumb li.is-active a {
  color: var(--text-main) !important;
  transition: color 0.3s ease;
}

.dark .title, 
.dark .subtitle,
.dark .label, 
.dark label, 
.dark strong, 
.dark b, 
.dark p, 
.dark td, 
.dark th, 
.dark span:not(.tag), 
.dark div:not(.navbar-brand):not(.navbar-burger):not(.navbar-menu), 
.dark a:not(.button):not(.navbar-item) {
  color: var(--text-main) !important;
}

/* Datepicker Dark Patch */
.dark .datepicker .datepicker-table,
.dark .datepicker .datepicker-header,
.dark .dropdown-content {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
}

.dark .datepicker .datepicker-table .is-today {
  border-color: var(--primary) !important;
}

.dark .datepicker .datepicker-table .is-selected {
  background-color: var(--primary) !important;
}

/* ApexCharts Dark Overrides */
.dark .apexcharts-tooltip,
.dark .apexcharts-menu {
  background: var(--surface) !important;
  border-color: var(--border) !important;
  color: var(--text-main) !important;
  box-shadow: var(--shadow) !important;
}

.dark .apexcharts-tooltip-title {
  background: var(--border) !important;
  border-bottom: 1px solid var(--border) !important;
  color: var(--text-main) !important;
}

.dark .apexcharts-legend-text {
  color: var(--text-main) !important;
}

/* ApexCharts Data Table (AI Analysis Tables) */
.dark .apexcharts-canvas .apexcharts-data-table {
  background-color: var(--surface) !important;
  border: 1px solid var(--border) !important;
  color: var(--text-main) !important;
}

.dark .apexcharts-canvas .apexcharts-data-table td,
.dark .apexcharts-canvas .apexcharts-data-table th {
  border: 1px solid var(--border) !important;
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
  padding: 8px !important;
}

.title {
  font-weight: 800 !important;
  letter-spacing: -0.025em;
}

.subtitle {
  color: var(--text-muted) !important;
}

/* Tablas */
.b-table .table {
  background-color: transparent !important;
  color: var(--text-main) !important;
}

.table thead th {
  background-color: var(--border) !important;
  color: var(--text-main) !important;
  text-transform: uppercase;
  font-size: 0.75rem;
  letter-spacing: 0.05em;
  border: none !important;
}

.table td {
  border-color: var(--border) !important;
  color: var(--text-main) !important;
  vertical-align: middle !important;
  padding: 1rem 0.75rem !important;
  background-color: transparent !important;
}

.dark .table {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
}

.table.is-hoverable tbody tr:hover {
  background-color: rgba(99, 102, 241, 0.05) !important;
}

.dark .table.is-hoverable tbody tr:hover {
  background-color: rgba(255, 255, 255, 0.05) !important;
}

.dark .table.is-hoverable.is-striped tbody tr:hover {
  background-color: rgba(255, 255, 255, 0.08) !important;
}

/* Botones Premium */
.button {
  border-radius: 10px !important;
  font-weight: 600 !important;
  box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
}

.button.is-primary {
  background-color: var(--primary) !important;
  border-color: transparent !important;
  color: white !important;
}

.button.is-primary:hover {
  background-color: var(--primary-hover) !important;
  transform: translateY(-1px);
}

.button.is-light {
  background-color: var(--border) !important;
  color: var(--text-main) !important;
}

.dark .button.is-light,
.dark .button:not(.is-primary):not(.is-success):not(.is-danger):not(.is-warning):not(.is-info) {
  background-color: #334155 !important;
  color: #f1f5f9 !important;
  border-color: #475569 !important;
}

.dark .button.is-light:hover,
.dark .button:not(.is-primary):not(.is-success):not(.is-danger):not(.is-warning):not(.is-info):hover {
  background-color: #475569 !important;
  color: #ffffff !important;
  border-color: #64748b !important;
}

/* Inputs */
.input, .select select, .textarea {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
  border-color: var(--border) !important;
  border-radius: 10px !important;
  box-shadow: none !important;
}

.input:focus, .select select:focus {
  border-color: var(--primary) !important;
  box-shadow: 0 0 0 0.125em rgba(99, 102, 241, 0.25) !important;
}

/* WhatsApp Float Enhancement */
.whatsapp-float {
    position: fixed;
    width: 60px;
    height: 60px;
    bottom: 32px;
    right: 32px;
    background-color: var(--success);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    z-index: 1000;
    box-shadow: 0 20px 25px -5px rgba(16, 185, 129, 0.4);
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.whatsapp-float:hover {
    transform: scale(1.1) translateY(-5px);
    filter: brightness(1.1);
}

/* Navbar Customization */
.navbar {
  background-color: var(--surface) !important;
  box-shadow: var(--shadow);
  border-bottom: 1px solid var(--border);
  padding: 0.5rem 1rem;
}

.navbar-item, .navbar-link {
  color: var(--text-main) !important;
  border-radius: 8px;
  margin: 0 2px;
}

.navbar-item:hover, .navbar-link:hover {
  background-color: var(--border) !important;
}

.navbar-dropdown {
  background-color: var(--surface) !important;
  border: 1px solid var(--border) !important;
  border-radius: 12px !important;
  box-shadow: var(--shadow) !important;
}

/* Mobile Navbar Dark Adjustments */
@media screen and (max-width: 1023px) {
  .dark .navbar-menu.is-active,
  .dark .navbar-dropdown {
    background-color: var(--surface) !important;
  }
  
  .dark .navbar-burger {
    color: var(--text-main) !important;
  }
  
  .dark .navbar-burger:hover {
    background-color: var(--border) !important;
  }
  
  .dark .navbar-item.has-dropdown .navbar-link {
    background-color: var(--surface) !important;
    color: var(--text-main) !important;
  }
}

/* Breadcrumbs */
.breadcrumb li a {
  color: var(--text-muted);
}

.breadcrumb li.is-active a {
  color: var(--primary);
  font-weight: 600;
}

/* Progress */
.progress {
  border-radius: 999px !important;
  height: 0.75rem !important;
}

.progress.is-primary::-webkit-progress-value { background-color: var(--primary); }
.progress.is-success::-webkit-progress-value { background-color: var(--success); }
.progress.is-warning::-webkit-progress-value { background-color: var(--warning); }
.progress.is-danger::-webkit-progress-value { background-color: var(--danger); }

/* Scrollbar */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
::-webkit-scrollbar-track {
    background: var(--bg-app);
}
::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: var(--text-muted);
}

/* Dashboard Cards */
.dashboard-card {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 1.25rem !important;
    transition: transform 0.3s ease !important;
}

.dashboard-card:hover {
    transform: translateY(-5px);
}

.card-icon-container {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
    background-color: var(--border);
}

.card-icon-container.has-text-success { background-color: rgba(16, 185, 129, 0.1); color: #10b981 !important; }
.card-icon-container.has-text-primary { background-color: rgba(99, 102, 241, 0.1); color: #6366f1 !important; }
.card-icon-container.has-text-info { background-color: rgba(59, 130, 246, 0.1); color: #3b82f6 !important; }
.card-icon-container.has-text-danger { background-color: rgba(239, 68, 68, 0.1); color: #ef4444 !important; }
.card-icon-container.has-text-dark { background-color: rgba(30, 41, 59, 0.1); color: #1e293b !important; }

.dark .card-icon-container.has-text-dark { background-color: rgba(248, 250, 252, 0.1); color: #f8fafc !important; }

/* MODAL & UI DARK PATCHES */
.dark .modal-card-body, 
.dark .modal-card-foot {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
}

.dark .modal-card-head {
  background-color: var(--border) !important;
  border-bottom: 1px solid var(--border) !important;
}

.dark .modal-card-title {
  color: var(--text-main) !important;
}

.dark .notification {
  background-color: var(--surface) !important;
  color: var(--text-main) !important;
  border: 1px solid var(--border);
}

/* Dropdown / Autocomplete Dark Fix */
.dark .dropdown-content {
  background-color: var(--surface) !important;
  border: 1px solid var(--border) !important;
  box-shadow: var(--shadow) !important;
}

.dark .dropdown-item {
  color: var(--text-main) !important;
}

.dark .dropdown-item:hover,
.dark .dropdown-item.is-hovered,
.dark .dropdown-item.is-active {
  background-color: var(--primary) !important;
  color: #ffffff !important;
}

/* NumberInput & Input Patches */
.dark .input, 
.dark .textarea, 
.dark .select select {
  background-color: rgba(255, 255, 255, 0.03) !important;
}

.dark .button.is-static {
  background-color: var(--border) !important;
  color: var(--text-main) !important;
  border-color: var(--border) !important;
}

/* Transitions */
.modal-card, .modal-content {
  border-radius: 20px !important;
  overflow: hidden;
}
</style>
