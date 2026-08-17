<template>
    <section>
        <div class="is-flex is-justify-content-between is-align-items-center mb-5">
            <div>
                <p class="title is-2">Centro de Auditoría</p>
                <p class="subtitle is-6">Historial de acciones y movimientos del sistema</p>
            </div>
            <b-button 
                type="is-primary" 
                icon-left="refresh" 
                @click="obtenerLogs" 
                :loading="cargando"
                rounded
            >
                Actualizar
            </b-button>
        </div>

        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Auditoría</b-breadcrumb-item>
        </b-breadcrumb>

        <!-- Skeleton Loading -->
        <div v-if="cargando && logs.length === 0" class="box glass mt-5">
            <b-skeleton :count="5" height="40px" class="mt-2"></b-skeleton>
        </div>

        <div class="box glass mt-5" v-else>
            <b-table
                :data="logs"
                :loading="cargando"
                paginated
                :total="logs.length"
                per-page="15"
                hoverable
                mobile-cards
                default-sort="fecha"
                default-sort-direction="desc"
                rounded
            >
                <b-table-column field="fecha" label="Fecha y Hora" sortable v-slot="props">
                    <span class="has-text-weight-bold has-text-primary">
                        {{ formatearFecha(props.row.fecha) }}
                    </span>
                </b-table-column>

                <b-table-column field="usuario" label="Usuario" v-slot="props">
                    <div class="is-flex is-align-items-center">
                        <b-icon icon="account-circle" size="is-small" class="mr-2"></b-icon>
                        <span>{{ props.row.usuario }}</span>
                    </div>
                </b-table-column>

                <b-table-column field="accion" label="Acción" v-slot="props">
                    <b-tag :type="generarColorAccion(props.row.accion)" rounded class="has-text-weight-bold">
                        {{ props.row.accion }}
                    </b-tag>
                </b-table-column>

                <b-table-column field="detalles" label="Detalles del Movimiento" v-slot="props">
                    <span class="is-size-7">{{ props.row.detalles }}</span>
                </b-table-column>

                <template #empty>
                    <div class="has-text-centered py-6">
                        <b-icon icon="history" size="is-large" class="mb-4 has-text-grey-light"></b-icon>
                        <p class="has-text-grey">No hay registros de auditoría disponibles.</p>
                    </div>
                </template>
            </b-table>
        </div>
    </section>
</template>

<script>
import HttpService from '../../Servicios/HttpService'

export default {
    name: 'LogAuditoriaComponent',
    data() {
        return {
            logs: [],
            cargando: false,
            limite: 100
        }
    },
    mounted() {
        this.obtenerLogs()
    },
    methods: {
        obtenerLogs() {
            this.cargando = true
            HttpService.obtenerConConsultas('auditoria.php', {
                accion: 'obtener',
                limite: this.limite
            })
            .then(resultado => {
                this.logs = Array.isArray(resultado) ? resultado : []
                this.cargando = false
            })
            .catch(error => {
                console.error("Error al obtener logs:", error)
                this.cargando = false
                this.$buefy.toast.open({
                    message: 'No se pudieron cargar los registros de auditoría',
                    type: 'is-danger'
                })
            })
        },
        formatearFecha(fechaStr) {
            if (!fechaStr) return ''
            const fecha = new Date(fechaStr)
            return fecha.toLocaleString('es-ES', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })
        },
        generarColorAccion(accion) {
            const a = accion.toUpperCase()
            if (a.includes('ELIMINAR') || a.includes('QUITAR')) return 'is-danger'
            if (a.includes('NUEVO') || a.includes('REGISTRAR')) return 'is-success'
            if (a.includes('EDITAR') || a.includes('ACTUALIZAR')) return 'is-warning'
            if (a.includes('SESIÓN') || a.includes('ENTRADA')) return 'is-info'
            return 'is-light'
        }
    }
}
</script>

<style scoped>
.box.glass {
    min-height: 400px;
}
</style>
