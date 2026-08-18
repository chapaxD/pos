<template>
    <section>
        <p class="title is-1">Compras y Gastos</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Compras</b-breadcrumb-item>
        </b-breadcrumb>

        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-3" v-for="i in 4" :key="'card-'+i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div v-if="!cargando">
            <busqueda-en-fecha @seleccionada="onBusquedaEnFecha"/>

            <div v-if="compras.length > 0" class="mt-2">
                <cartas-totales :totales="totalesGenerales" />
                <b-button type="is-primary" icon-left="plus" rounded class="mb-3" tag="router-link" to="/registrar-compra">
                    Nueva Compra
                </b-button>

                <b-table :data="compras" paginated :per-page="10" pagination-rounded hoverable mobile-cards class="box"
                    default-sort="fecha" default-sort-direction="desc">
                    <b-table-column field="id" label="#" width="60" sortable v-slot="props">{{ props.row.id }}</b-table-column>
                    <b-table-column field="fecha" label="Fecha" sortable v-slot="props"><span class="has-text-weight-bold">{{ props.row.fecha }}</span></b-table-column>
                    <b-table-column field="nombre_proveedor" label="Proveedor" sortable v-slot="props">
                        <b-icon icon="store" size="is-small" class="mr-1 has-text-primary"></b-icon>{{ props.row.nombre_proveedor }}
                    </b-table-column>
                    <b-table-column field="nombre_usuario" label="Registrado por" v-slot="props">{{ props.row.nombre_usuario }}</b-table-column>
                    <b-table-column field="total" label="Total" sortable v-slot="props">
                        <span class="has-text-weight-bold has-text-success">Bs. {{ props.row.total }}</span>
                    </b-table-column>
                    <b-table-column label="Productos" v-slot="props">
                        <b-button type="is-info" size="is-small" icon-left="eye" @click="verDetalle(props.row)">Ver</b-button>
                    </b-table-column>
                    <b-table-column label="Eliminar" v-slot="props">
                        <b-button type="is-danger" size="is-small" icon-left="delete" @click="eliminarCompra(props.row.id)"></b-button>
                    </b-table-column>
                </b-table>
            </div>

            <mensaje-inicial v-else class="mt-2"
                :titulo="'No se han encontrado compras :('"
                :subtitulo="'Aquí aparecerán las compras registradas a proveedores'"/>
        </div>

        <b-modal v-model="modalDetalle" has-modal-card trap-focus :destroy-on-hide="false" aria-role="dialog" aria-modal>
            <div class="modal-card" style="width: 700px">
                <header class="modal-card-head">
                    <p class="modal-card-title">Compra #{{ detalleCompra ? detalleCompra.id : '' }}</p>
                    <button type="button" class="delete" @click="modalDetalle = false"/>
                </header>
                <section class="modal-card-body">
                    <div class="mb-4">
                        <p><strong>Proveedor:</strong> {{ detalleCompra ? detalleCompra.nombre_proveedor : '' }}</p>
                        <p><strong>Fecha:</strong> {{ detalleCompra ? detalleCompra.fecha : '' }}</p>
                        <p><strong>Usuario:</strong> {{ detalleCompra ? detalleCompra.nombre_usuario : '' }}</p>
                        <p v-if="detalleCompra && detalleCompra.observacion"><strong>Observación:</strong> {{ detalleCompra.observacion }}</p>
                    </div>
                    <b-table :data="detalleCompra && detalleCompra.productos ? detalleCompra.productos : []" hoverable>
                        <b-table-column label="Producto" v-slot="props">
                            <span class="has-text-weight-bold">{{ props.row.nombre_producto }}</span>
                            <p class="is-size-7 has-text-grey">{{ props.row.codigo_producto }}</p>
                        </b-table-column>
                        <b-table-column label="Cantidad" v-slot="props">{{ props.row.cantidad }}</b-table-column>
                        <b-table-column label="Precio Compra" v-slot="props">Bs. {{ props.row.precio_compra }}</b-table-column>
                        <b-table-column label="Subtotal" v-slot="props">
                            <span class="has-text-weight-bold">Bs. {{ (props.row.cantidad * props.row.precio_compra).toFixed(2) }}</span>
                        </b-table-column>
                    </b-table>
                    <p class="title is-4 has-text-right mt-4 has-text-success">Total: Bs. {{ detalleCompra ? detalleCompra.total : '' }}</p>
                </section>
                <footer class="modal-card-foot">
                    <b-button @click="modalDetalle = false">Cerrar</b-button>
                </footer>
            </div>
        </b-modal>
    </section>
</template>
<script>
    import BusquedaEnFecha from '../Extras/BusquedaEnFecha'
    import MensajeInicial from '../Extras/MensajeInicial'
    import CartasTotales from '../Extras/CartasTotales'
    import HttpService from '../../Servicios/HttpService'

    export default {
        name: "ReporteCompras",
        components: { BusquedaEnFecha, MensajeInicial, CartasTotales },
        data:()=>({
            cargando: false,
            compras: [],
            filtros: { fechaInicio: '', fechaFin: '' },
            modalDetalle: false,
            detalleCompra: null
        }),
        computed: {
            totalesGenerales() {
                const totalGastado = this.compras.reduce((sum, c) => sum + parseFloat(c.total), 0)
                return [
                    { nombre: "Total compras", total: 'Bs. ' + totalGastado.toFixed(2), icono: "cash", clase: "has-text-danger" },
                    { nombre: "Compras registradas", total: this.compras.length, icono: "file-document", clase: "has-text-info" }
                ]
            }
        },
        mounted(){
            this.obtenerCompras()
        },
        methods: {
            obtenerCompras() {
                this.cargando = true
                HttpService.obtenerConConsultas('compras.php', {
                    accion: 'obtener_por_filtros', filtros: this.filtros
                })
                .then(resultado => {
                    this.compras = resultado.compras || []
                    this.cargando = false
                })
                .catch(() => this.cargando = false)
            },
            onBusquedaEnFecha(fechas) {
                if(fechas && fechas.length === 2) {
                    const d1 = new Date(fechas[0]), d2 = new Date(fechas[1])
                    this.filtros.fechaInicio = d1.getFullYear()+'-'+String(d1.getMonth()+1).padStart(2,'0')+'-'+String(d1.getDate()).padStart(2,'0')
                    this.filtros.fechaFin = d2.getFullYear()+'-'+String(d2.getMonth()+1).padStart(2,'0')+'-'+String(d2.getDate()).padStart(2,'0')
                } else {
                    this.filtros.fechaInicio = ''
                    this.filtros.fechaFin = ''
                }
                this.obtenerCompras()
            },
            verDetalle(compra) {
                this.detalleCompra = compra
                this.modalDetalle = true
            },
            eliminarCompra(id) {
                this.$buefy.dialog.confirm({
                    title: 'Eliminar compra',
                    message: '¿Eliminar esta compra?<br><small>Se revertirá el stock y se recalculará el costo promedio de cada producto.</small>',
                    confirmText: 'Eliminar', type: 'is-danger', hasIcon: true,
                    onConfirm: () => {
                        HttpService.eliminar('compras.php', { accion: 'eliminar', id: id })
                        .then(resultado => {
                            if (resultado && resultado.ok) {
                                this.$buefy.toast.open({ type: 'is-success', message: resultado.mensaje || 'Compra eliminada.' })
                                this.obtenerCompras()
                                return
                            }
                            this.$buefy.toast.open({
                                type: 'is-danger',
                                message: (resultado && resultado.mensaje) || 'No se pudo eliminar la compra.'
                            })
                        })
                    }
                })
            }
        }
    }
</script>
