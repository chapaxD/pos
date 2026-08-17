<template>
   
 <b-navbar class="premium-navbar is-transparent" :fixed-top="true" :spaced="true">
        <template #brand>
            <b-navbar-item tag="router-link" :to="{ path: '/' }" class="brand-container">
                <img src="@/assets/logo1.png" class="nav-logo">
            </b-navbar-item>
        </template>
        <template #start>
            <!-- Dashboard -->
            <b-navbar-item tag="router-link" :to="{ path: '/' }" active-class="is-active">
                <b-icon icon="view-dashboard-outline" size="is-small" class="mr-1"></b-icon>
                <span>Inicio</span>
            </b-navbar-item>

            <!-- Inventario Group -->
            <b-navbar-dropdown collapsible>
                <template #label>
                    <b-icon icon="package-variant-closed" size="is-small" class="mr-1"></b-icon>
                    <span>Inventario</span>
                </template>
                <b-navbar-item tag="router-link" :to="{ path: '/inventario' }">
                    <b-icon icon="format-list-bulleted" size="is-small" class="mr-2"></b-icon>
                    <span>Ver Stock</span>
                </b-navbar-item>
                <b-navbar-item v-if="usuario.rol === 'admin' || usuario.rol === 'vendedor'" tag="router-link" :to="{ path: '/marcas-y-categorias' }">
                    <b-icon icon="tag-multiple-outline" size="is-small" class="mr-2"></b-icon>
                    <span>Categorías y Marcas</span>
                </b-navbar-item>
            </b-navbar-dropdown>

            <!-- Ventas Group -->
            <b-navbar-dropdown collapsible>
                <template #label>
                    <b-icon icon="cart-outline" size="is-small" class="mr-1"></b-icon>
                    <span>Operaciones</span>
                </template>
                <b-navbar-item tag="router-link" :to="{ path: '/realizar-venta' }" class="has-text-primary has-text-weight-bold">
                    <b-icon icon="plus-circle" size="is-small" class="mr-2"></b-icon>
                    <span>Nueva Venta</span>
                </b-navbar-item>
                <hr class="navbar-divider">
                <b-navbar-item tag="router-link" :to="{ path: '/reporte-ventas' }">
                    <b-icon icon="cash-register" size="is-small" class="mr-2"></b-icon>
                    <span>Reporte Ventas</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/reporte-cuentas' }">
                    <b-icon icon="wallet-outline" size="is-small" class="mr-2"></b-icon>
                    <span>Cuentas por Cobrar</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/reporte-apartados' }">
                    <b-icon icon="clock-outline" size="is-small" class="mr-2"></b-icon>
                    <span>Apartados</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/reporte-cotizaciones' }">
                    <b-icon icon="file-document-outline" size="is-small" class="mr-2"></b-icon>
                    <span>Cotizaciones</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/cajas' }">
                    <b-icon icon="cash-multiple" size="is-small" class="mr-2"></b-icon>
                    <span>Cajas</span>
                </b-navbar-item>
            </b-navbar-dropdown>

            <!-- Compras y Proveedores -->
            <b-navbar-dropdown collapsible>
                <template #label>
                    <b-icon icon="truck" size="is-small" class="mr-1"></b-icon>
                    <span>Compras</span>
                </template>
                <b-navbar-item tag="router-link" :to="{ path: '/registrar-compra' }" class="has-text-success has-text-weight-bold">
                    <b-icon icon="plus-circle" size="is-small" class="mr-2"></b-icon>
                    <span>Nueva Compra</span>
                </b-navbar-item>
                <hr class="navbar-divider">
                <b-navbar-item tag="router-link" :to="{ path: '/compras' }">
                    <b-icon icon="clipboard-list" size="is-small" class="mr-2"></b-icon>
                    <span>Reporte Compras</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/proveedores' }">
                    <b-icon icon="store" size="is-small" class="mr-2"></b-icon>
                    <span>Proveedores</span>
                </b-navbar-item>
            </b-navbar-dropdown>

            <!-- Analítica (Admin only) -->
            <b-navbar-dropdown v-if="usuario.rol === 'admin'" collapsible>
                <template #label>
                    <b-icon icon="brain" size="is-small" class="mr-1"></b-icon>
                    <span>IA Análisis</span>
                </template>
                <b-navbar-item tag="router-link" :to="{ path: '/analisis-ventas' }">
                    <b-icon icon="chart-line" size="is-small" class="mr-2"></b-icon>
                    <span>Análisis Ventas</span>
                </b-navbar-item> 
                <b-navbar-item tag="router-link" :to="{ path: '/meses' }">
                    <b-icon icon="finance" size="is-small" class="mr-2"></b-icon>
                    <span>Rentabilidad</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/SituacionActual' }">
                    <b-icon icon="lightning-bolt-outline" size="is-small" class="mr-2"></b-icon>
                    <span>Estado Actual</span>
                </b-navbar-item>
            </b-navbar-dropdown>

            <!-- Gestión (Admin/Vendedor) -->
            <b-navbar-dropdown collapsible>
                <template #label>
                    <b-icon icon="account-group-outline" size="is-small" class="mr-1"></b-icon>
                    <span>Gestión</span>
                </template>
                <b-navbar-item v-if="usuario.rol === 'admin'" tag="router-link" :to="{ path: '/usuarios' }">
                    <b-icon icon="account-key" size="is-small" class="mr-2"></b-icon>
                    <span>Usuarios</span>
                </b-navbar-item>
                <b-navbar-item tag="router-link" :to="{ path: '/clientes' }">
                    <b-icon icon="account-supervisor" size="is-small" class="mr-2"></b-icon>
                    <span>Clientes</span>
                </b-navbar-item>
                <hr class="navbar-divider" v-if="usuario.rol === 'admin'">
                <b-navbar-item v-if="usuario.rol === 'admin'" tag="router-link" :to="{ path: '/auditoria' }">
                    <b-icon icon="history" size="is-small" class="mr-2"></b-icon>
                    <span>Auditoría de Logs</span>
                </b-navbar-item>
            </b-navbar-dropdown>

            <b-navbar-item class="theme-switcher-mobile is-hidden-desktop">    
                <tema-component :mode="mode" @toggle="$emit('toggle')" />
            </b-navbar-item>
        </template>

        <template #end>
            <b-navbar-item class="theme-switcher is-hidden-touch">    
                <tema-component :mode="mode" @toggle="$emit('toggle')" />
            </b-navbar-item>

            <b-navbar-item v-if="usuario.rol === 'admin'"  tag="router-link" :to="{ path: '/configurar' }">
                <b-icon icon="cogs" size="is-small" class="mr-2"></b-icon>
                <span>Ajustes</span>
            </b-navbar-item>

            <b-navbar-item tag="router-link" :to="{ path: '/perfil' }">
                <div class="user-profile-nav">
                    <b-icon icon="account" size="is-small" class="mr-2"></b-icon>
                    <span>{{ usuario ? usuario.usuario : 'Invitado' }}</span>
                </div>
            </b-navbar-item>

            <b-navbar-item>
                <div class="buttons">
                    <a class="button is-danger is-light is-small" @click="salir">
                        <b-icon icon="logout" size="is-small"></b-icon>
                        <span class="is-hidden-mobile ml-1">Salir</span>
                    </a>
                </div>
            </b-navbar-item>
        </template>
    </b-navbar>

</template>

<script>
    import AyudanteSesion from '../Servicios/AyudanteSesion'
    import TemaComponent from '@/components/TemaComponent'

    export default {
        name: "EncabezadoComponent",
        props: ['mode'],
        components:{
            TemaComponent
        },
        data:()=>({
            usuario: ""
        }),

        mounted(){
            this.usuario = null; 
            const datosSesion = AyudanteSesion.obtenerDatosSesion();
            if (datosSesion) {
                this.usuario = datosSesion;
            }
        },

        methods: {
            salir(){
                AyudanteSesion.cerrarSesion()
            }
        }
    }
</script>

<style scoped>
.premium-navbar {
    border-bottom: 1px solid var(--border);
    backdrop-filter: blur(10px);
    background-color: var(--glass-bg) !important;
}

.nav-logo {
    max-height: 2.5rem;
    transition: transform 0.3s ease;
}

.brand-container:hover .nav-logo {
    transform: scale(1.05);
}

.navbar-item {
    font-size: 0.9rem;
    font-weight: 500;
}

.highlighted-nav-item {
    border-radius: 8px;
    margin: 5px;
}

.user-profile-nav {
    background: var(--border);
    padding: 0.4rem 0.8rem;
    border-radius: 99px;
    display: flex;
    align-items: center;
    font-weight: 600;
}

.theme-switcher {
    display: flex;
    align-items: center;
}

@media screen and (max-width: 1023px) {
    .navbar-menu {
        background-color: var(--surface) !important;
        box-shadow: 0 8px 16px rgba(0,0,0,0.1);
        padding: 1rem;
    }
    
    .navbar-item {
        padding: 0.75rem 1rem;
    }
}
</style>