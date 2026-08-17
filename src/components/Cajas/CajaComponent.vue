<template>
    <section>
        <p class="title is-1">Módulo de Cajas</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Cajas</b-breadcrumb-item>
        </b-breadcrumb>

        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-4" v-for="i in 4" :key="'card-' + i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div v-if="!cargando">
            <!-- Tarjetas de totales -->
            <cartas-totales :totales="totalesResumen" />

            <!-- Acciones principales -->
            <div class="box mt-4">
                <div class="is-flex is-justify-content-space-between is-align-items-center is-flex-wrap-wrap gap-2">
                    <div>
                        <p class="title is-5 mb-1">Control de caja</p>
                        <div class="mt-2">
                            <p class="subtitle is-6 mb-0">
                                <span v-if="cajaAbierta">
                                    Caja <strong>#{{ cajaActual && cajaActual.id }}</strong> abierta
                                </span>
                                <span v-else>
                                    Sin caja abierta actualmente
                                </span>
                            </p>
                        </div>
                    </div>
                    <div class="buttons">
                        <b-button type="is-primary" icon-left="cash-register" @click="abrirCaja"
                            :disabled="cajaAbierta">
                            Abrir caja
                        </b-button>
                        <b-button type="is-danger" outlined icon-left="lock" @click="cerrarCaja"
                            :disabled="!cajaAbierta">
                            Cerrar caja
                        </b-button>
                        <b-button type="is-info" outlined icon-left="bank-transfer-in" @click="registrarMovimiento('deposito')"
                            :disabled="!cajaAbierta">
                            Depósito
                        </b-button>
                        <b-button type="is-warning" outlined icon-left="bank-transfer-out" @click="registrarMovimiento('retiro')"
                            :disabled="!cajaAbierta">
                            Retiro
                        </b-button>
                    </div>
                </div>
            </div>

            <!-- Registrar gasto -->
            <div class="columns is-multiline mt-4">
                <div class="column is-4">
                    <div class="box">
                        <p class="title is-5 mb-4">
                            <b-icon icon="currency-usd" class="mr-1"></b-icon>
                            Registrar gasto
                        </p>
                        <b-field label="Concepto">
                            <b-input v-model="gasto.concepto" placeholder="Ej. Pago de luz"
                                :disabled="!cajaAbierta"></b-input>
                        </b-field>
                        <b-field label="Monto">
                            <b-input v-model="gasto.monto" type="number" min="0" :disabled="!cajaAbierta"></b-input>
                        </b-field>
                        <b-field label="Observación">
                            <b-input v-model="gasto.observacion" type="textarea" rows="2"
                                :disabled="!cajaAbierta"></b-input>
                        </b-field>
                        <b-button type="is-warning" icon-left="content-save" @click="registrarGasto"
                            :disabled="!cajaAbierta" expanded>
                            Guardar gasto
                        </b-button>
                    </div>
                </div>

                <!-- Gastos registrados -->
                <div class="column is-8">
                    <div class="box">
                        <p class="title is-5 mb-4">
                            <b-icon icon="format-list-bulleted" class="mr-1"></b-icon>
                            Gastos del día
                        </p>
                        <mensaje-inicial :titulo="'Sin gastos registrados'"
                            :subtitulo="'Los gastos de la caja aparecerán aquí'" v-if="gastos.length < 1" />
                        <b-table v-if="gastos.length > 0" :data="gastos" hoverable class="box">
                            <b-table-column field="concepto" label="Concepto" v-slot="props">
                                {{ props.row.concepto }}
                            </b-table-column>
                            <b-table-column field="monto" label="Monto" v-slot="props">
                                <strong>Bs.{{ props.row.monto }}</strong>
                            </b-table-column>
                            <b-table-column field="observacion" label="Observación" v-slot="props">
                                {{ props.row.observacion || 'Sin observación' }}
                            </b-table-column>
                            <b-table-column field="fecha" label="Fecha" v-slot="props">
                                {{ props.row.fecha }}
                            </b-table-column>
                        </b-table>
                    </div>
                </div>
            </div>

            <!-- Historial de cajas -->
            <div class="box mt-4">
                <p class="title is-5 mb-4">
                    <b-icon icon="history" class="mr-1"></b-icon>
                    Historial de cajas
                </p>
                <mensaje-inicial :titulo="'Sin historial de cajas'" :subtitulo="'El historial de cajas aparecerá aquí'"
                    v-if="historialCajas.length < 1" />
                <b-table v-if="historialCajas.length > 0" :data="historialCajas" hoverable paginated :per-page="5"
                    class="box">
                    <b-table-column field="id" label="ID" width="40" sortable numeric v-slot="props">
                        {{ props.row.id }}
                    </b-table-column>
                    <b-table-column field="usuario_apertura_nombre" label="Cajero" sortable v-slot="props">
                        {{ props.row.usuario_apertura_nombre }}
                    </b-table-column>
                    <b-table-column field="fecha_apertura" label="Apertura" sortable v-slot="props">
                        {{ props.row.fecha_apertura }}
                    </b-table-column>
                    <b-table-column field="fecha_cierre" label="Cierre" sortable v-slot="props">
                        {{ props.row.fecha_cierre || 'Abierta' }}
                    </b-table-column>
                    <b-table-column field="monto_inicial" label="Monto Inicial" v-slot="props">
                        Bs.{{ props.row.monto_inicial }}
                    </b-table-column>
                    <b-table-column field="total_ventas" label="Ventas" v-slot="props">
                        Bs.{{ props.row.total_ventas }}
                    </b-table-column>
                    <b-table-column field="total_gastos" label="Gastos" v-slot="props">
                        Bs.{{ props.row.total_gastos }}
                    </b-table-column>
                    <b-table-column field="monto_final" label="Monto Final" v-slot="props">
                        {{ props.row.monto_final !== null ? 'Bs.' + props.row.monto_final : '-' }}
                    </b-table-column>
                    <b-table-column field="estado" label="Estado" v-slot="props">
                        <span :class="['tag', props.row.estado === 'abierta' ? 'is-success' : 'is-dark']">
                            {{ props.row.estado }}
                        </span>
                    </b-table-column>
                </b-table>
            </div>
        </div>
    </section>
</template>

<script>
import HttpService from '../../Servicios/HttpService'
import AyudanteSesion from '../../Servicios/AyudanteSesion'
import CartasTotales from '../Extras/CartasTotales'
import MensajeInicial from '../Extras/MensajeInicial'

export default {
    name: 'CajaComponent',
    components: { CartasTotales, MensajeInicial },

    data() {
        return {
            cajaActual: null,
            gastos: [],
            gasto: {
                concepto: '',
                monto: 0,
                observacion: ''
            },
            cajaAbierta: false,
            usuario: null,
            historialCajas: [],
            cargando: false,
            totalesResumen: []
        }
    },

    computed: {
        balanceEsperado() {
            if (!this.cajaActual) return 0
            return (
                Number(this.cajaActual.monto_inicial) +
                Number(this.cajaActual.total_efectivo) -
                Number(this.cajaActual.total_salidas_efectivo)
            ).toFixed(2)
        }
    },

    mounted() {
        this.usuario = AyudanteSesion.obtenerDatosSesion()
        this.cargarResumen()
    },

    methods: {
        actualizarTotales() {
            const caja = this.cajaActual
            this.totalesResumen = [
                {
                    nombre: 'Estado',
                    total: this.cajaAbierta ? 'Abierta' : 'Cerrada',
                    icono: 'cash-register',
                    clase: this.cajaAbierta ? 'has-text-success' : 'has-text-danger'
                },
                {
                    nombre: 'Monto Inicial',
                    total: 'Bs.' + (caja ? caja.monto_inicial : 0),
                    icono: 'cash',
                    clase: 'has-text-primary'
                },
                {
                    nombre: 'Ventas facturadas',
                    total: 'Bs.' + (caja ? caja.total_ventas : 0),
                    icono: 'cash-fast',
                    clase: 'has-text-success'
                },
                {
                    nombre: 'Ingresos en efectivo',
                    total: 'Bs.' + (caja ? caja.total_efectivo : 0),
                    icono: 'cash',
                    clase: 'has-text-success'
                },
                {
                    nombre: 'QR / tarjeta',
                    total: 'Bs.' + (caja ? caja.total_otros_medios : 0),
                    icono: 'credit-card',
                    clase: 'has-text-primary'
                },
                {
                    nombre: 'Gastos',
                    total: 'Bs.' + (caja ? caja.total_gastos : 0),
                    icono: 'trending-down',
                    clase: 'has-text-warning'
                },
                {
                    nombre: 'Salidas de efectivo',
                    total: 'Bs.' + (caja ? caja.total_salidas_efectivo : 0),
                    icono: 'cash-minus',
                    clase: 'has-text-warning'
                },
                {
                    nombre: 'Balance',
                    total: 'Bs.' + this.balanceEsperado,
                    icono: 'currency-usd',
                    clase: 'has-text-info'
                }
            ]
        },

        cargarResumen() {
            if (!this.usuario || !this.usuario.id) return
            this.cargando = true
            HttpService.obtenerConConsultas('cajas.php', {
                accion: 'resumen',
                usuarioId: this.usuario.id
            }).then(res => {
                this.cajaActual = res.caja
                this.gastos = res.gastos || []
                this.cajaAbierta = !!res.caja
                this.actualizarTotales()
                this.cargarHistorial()
            }).finally(() => {
                this.cargando = false
            })
        },

        cargarHistorial() {
            if (!this.usuario || !this.usuario.id) return
            HttpService.obtenerConConsultas('cajas.php', {
                accion: 'historial'
            }).then(res => {
                this.historialCajas = res || []
            })
        },

        abrirCaja() {
            if (!this.usuario || !this.usuario.id) return
            this.$buefy.dialog.prompt({
                title: 'Abrir caja',
                message: 'Ingrese el monto inicial en caja:',
                inputAttrs: {
                    type: 'number',
                    placeholder: '0.00',
                    min: '0',
                    step: '0.01',
                    value: '0'
                },
                trapFocus: true,
                onConfirm: (value) => {
                    const monto = parseFloat(value) || 0
                    HttpService.obtenerConConsultas('cajas.php', {
                        accion: 'abrir',
                        caja: {
                            usuarioId: this.usuario.id,
                            montoInicial: monto,
                            observacion: 'Apertura desde módulo de cajas'
                        }
                    }).then(() => {
                        this.$buefy.toast.open({ message: 'Caja abierta correctamente', type: 'is-success' })
                        this.cargarResumen()
                    })
                }
            })
        },

        registrarGasto() {
            if (!this.usuario || !this.usuario.id || !this.cajaAbierta) return
            HttpService.obtenerConConsultas('cajas.php', {
                accion: 'gasto',
                gasto: {
                    usuarioId: this.usuario.id,
                    concepto: this.gasto.concepto,
                    monto: this.gasto.monto,
                    observacion: this.gasto.observacion
                }
            }).then(() => {
                this.$buefy.toast.open({ message: 'Gasto registrado', type: 'is-success' })
                this.gasto = { concepto: '', monto: 0, observacion: '' }
                this.cargarResumen()
            })
        },

        registrarMovimiento(tipo) {
            if (!this.usuario || !this.usuario.id || !this.cajaAbierta) return
            const etiqueta = tipo === 'deposito' ? 'depósito' : 'retiro'
            this.$buefy.dialog.prompt({
                title: `Registrar ${etiqueta}`,
                message: `Ingrese el monto del ${etiqueta} de efectivo:`,
                inputAttrs: { type: 'number', min: '0.01', step: '0.01', placeholder: '0.00' },
                onConfirm: (value) => {
                    const monto = parseFloat(value)
                    if (!monto || monto <= 0) return
                    HttpService.obtenerConConsultas('cajas.php', {
                        accion: 'movimiento',
                        movimiento: {
                            usuarioId: this.usuario.id,
                            tipo,
                            monto,
                            concepto: tipo === 'deposito' ? 'Depósito de efectivo' : 'Retiro de efectivo'
                        }
                    }).then(() => {
                        this.$buefy.toast.open({ message: `${etiqueta[0].toUpperCase() + etiqueta.slice(1)} registrado`, type: 'is-success' })
                        this.cargarResumen()
                    })
                }
            })
        },

        cerrarCaja() {
            if (!this.usuario || !this.usuario.id) return
            this.$buefy.dialog.confirm({
                message: `¿Cerrar la caja? Balance esperado: Bs.${this.balanceEsperado}`,
                cancelText: 'Cancelar',
                confirmText: 'Cerrar caja',
                type: 'is-danger',
                onConfirm: () => {
                    HttpService.obtenerConConsultas('cajas.php', {
                        accion: 'cerrar',
                        caja: { usuarioId: this.usuario.id }
                    }).then(() => {
                        this.$buefy.toast.open({ message: 'Caja cerrada correctamente', type: 'is-success' })
                        this.cargarResumen()
                    })
                }
            })
        }
    }
}
</script>
