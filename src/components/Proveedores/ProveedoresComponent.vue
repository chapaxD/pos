<template>
    <section>
        <p class="title is-1">Proveedores</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Proveedores</b-breadcrumb-item>
        </b-breadcrumb>

        <div v-if="cargando" class="box mt-5">
            <b-skeleton height="40px" animated :count="5"></b-skeleton>
        </div>

        <div v-if="!cargando">
            <div class="level mb-4">
                <div class="level-left"></div>
                <div class="level-right">
                    <b-button type="is-primary" icon-left="plus" rounded tag="router-link" to="/agregar-proveedor">
                        Agregar Proveedor
                    </b-button>
                </div>
            </div>

            <div v-if="proveedores.length > 0">
                <b-table :data="proveedores" paginated :per-page="10" pagination-rounded hoverable mobile-cards class="box"
                    default-sort="nombre">
                    <b-table-column field="id" label="#" width="60" sortable v-slot="props">{{ props.row.id }}</b-table-column>
                    <b-table-column field="nombre" label="Nombre" sortable v-slot="props">
                        <span class="has-text-weight-bold">
                            <b-icon icon="store" size="is-small" class="mr-1 has-text-primary"></b-icon>
                            {{ props.row.nombre }}
                        </span>
                    </b-table-column>
                    <b-table-column field="contacto" label="Contacto" sortable v-slot="props">{{ props.row.contacto }}</b-table-column>
                    <b-table-column field="telefono" label="Telefono" v-slot="props">
                        <span v-if="props.row.telefono">
                            <b-icon icon="phone" size="is-small" class="mr-1"></b-icon>{{ props.row.telefono }}
                        </span>
                        <span v-else class="has-text-grey-light">-</span>
                    </b-table-column>
                    <b-table-column field="email" label="Email" v-slot="props">
                        <span v-if="props.row.email">{{ props.row.email }}</span>
                        <span v-else class="has-text-grey-light">-</span>
                    </b-table-column>
                    <b-table-column label="Editar" v-slot="props">
                        <b-button type="is-warning" size="is-small" icon-left="pencil"
                            tag="router-link" :to="'/editar-proveedor/' + props.row.id">
                        </b-button>
                    </b-table-column>
                    <b-table-column label="Eliminar" v-slot="props">
                        <b-button type="is-danger" size="is-small" icon-left="delete"
                            @click="eliminarProveedor(props.row.id)">
                        </b-button>
                    </b-table-column>
                </b-table>
            </div>

            <mensaje-inicial v-else class="mt-2"
                :titulo="'No hay proveedores registrados'"
                :subtitulo="'Aqui apareceran los proveedores que registres'"/>
        </div>
    </section>
</template>
<script>
    import MensajeInicial from '../Extras/MensajeInicial'
    import HttpService from '../../Servicios/HttpService'

    export default {
        name: "ProveedoresComponent",
        components: { MensajeInicial },
        data: () => ({
            cargando: false,
            proveedores: []
        }),
        mounted() {
            this.obtenerProveedores()
        },
        methods: {
            obtenerProveedores() {
                this.cargando = true
                HttpService.obtenerConConsultas('proveedores.php', { accion: 'obtener' })
                .then(resultado => {
                    this.proveedores = Array.isArray(resultado) ? resultado : []
                    this.cargando = false
                })
                .catch(() => this.cargando = false)
            },
            eliminarProveedor(id) {
                this.$buefy.dialog.confirm({
                    title: 'Eliminar proveedor',
                    message: 'Esta seguro de eliminar este proveedor?',
                    confirmText: 'Eliminar',
                    type: 'is-danger',
                    hasIcon: true,
                    onConfirm: () => {
                        HttpService.eliminar('proveedores.php', { accion: 'eliminar', id: id })
                        .then(() => {
                            this.$buefy.toast.open({ type: 'is-success', message: 'Proveedor eliminado.' })
                            this.obtenerProveedores()
                        })
                        .catch(() => {
                            this.$buefy.toast.open({ type: 'is-danger', message: 'Error al eliminar el proveedor.' })
                        })
                    }
                })
            }
        }
    }
</script>
