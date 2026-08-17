<template>
    <section>
        <p class="title is-1">Reporte de apartados</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Apartados</b-breadcrumb-item>
        </b-breadcrumb>

        <busqueda-en-fecha @seleccionada="onBusquedaEnFecha" />
        <mensaje-inicial class="mt-2" :titulo="'No se han encontrado apartados :('"
            :subtitulo="'Aquí aparecerán los apartados registrados'" v-if="apartados.length < 1 && !cargando" />

        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-4" v-for="i in 6" :key="'card-' + i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div class="mt-2" v-if="apartados.length > 0 && !cargando">
            <cartas-totales :totales="totalesGenerales" />
            <tabla-cuentas-apartados :datos="apartados" @abonar="onAbonar" @liquidar="onLiquidar"
                @imprimir="onGenerarComprobante" />
            <br>
            <b-button type="is-danger" @click="generarPDF">
                <b-icon icon="file-pdf-box" class="mr-2"></b-icon> Reporte Apartados PDF
            </b-button>
            <b-button type="is-success" @click="generarExcel">
                <b-icon icon="file-excel" class="mr-2"></b-icon> Reporte Apartados Excel
            </b-button>


        </div>
        <br>
        <comprobante-compra :venta="this.apartadoSeleccionado" :tipo="'apartado'" @impreso="onImpreso"
            v-if="mostrarComprobante" />
    </section>
</template>

<script>
import BusquedaEnFecha from '../Extras/BusquedaEnFecha'
import MensajeInicial from '../Extras/MensajeInicial'
import CartasTotales from '../Extras/CartasTotales'
import TablaCuentasApartados from './TablaCuentasApartados'
import ComprobanteCompra from './ComprobanteCompra'
import HttpService from '../../Servicios/HttpService'
import Utiles from '../../Servicios/Utiles'
import jsPDF from 'jspdf'
import 'jspdf-autotable'
import * as XLSX from 'xlsx';

export default {
    name: "ReporteApartados",
    components: { BusquedaEnFecha, TablaCuentasApartados, MensajeInicial, CartasTotales, ComprobanteCompra },

    data: () => ({
        filtros: {
            fechaInicio: "",
            fechaFin: ""
        },
        cargando: false,
        apartados: [],
        totalesGenerales: [],
        apartadoSeleccionado: null,
        mostrarComprobante: false
    }),

    mounted() {
        this.obtenerApartados()
    },

    methods: {
        onImpreso(resultado) {
            this.mostrarComprobante = resultado
        },

        onGenerarComprobante(apartado) {
            this.apartadoSeleccionado = apartado
            this.mostrarComprobante = true
        },

        onLiquidar(apartado) {
            this.$buefy.dialog.confirm({
                message: '¿Liquidar apartado? El cliente debe pagar: Bs.' + apartado.porPagar,
                cancelText: 'Cancelar',
                confirmText: 'Liquidar',
                onConfirm: () => {
                    this.cargando = true
                    HttpService.registrar('vender.php', {
                        accion: 'abonar',
                        total: apartado.porPagar,
                        id: apartado.id
                    })
                        .then(resultado => {
                            if (resultado) {
                                this.cargando = false
                                this.$buefy.toast.open(`Apartado liquidado`)
                                this.obtenerApartados()
                            }
                        })
                }
            })
        },

        onAbonar(apartado) {
            this.$buefy.dialog.prompt({
                message: `Escribe el total del abono. Restan: Bs.` + apartado.porPagar,
                cancelText: 'Cancelar',
                confirmText: 'Abonar',
                inputAttrs: {
                    type: 'number',
                    placeholder: 'Abono',
                    value: '',
                    min: 1,
                    max: apartado.porPagar
                },
                trapFocus: true,
                onConfirm: (value) => {
                    this.cargando = true
                    HttpService.registrar('vender.php', {
                        accion: 'abonar',
                        total: value,
                        id: apartado.id
                    })
                        .then(resultado => {
                            if (resultado) {
                                this.cargando = false
                                this.$buefy.toast.open(`Abono registrado`)
                                this.obtenerApartados()
                            }
                        })
                }
            })
        },

        onBusquedaEnFecha(fechas) {
            this.filtros.fechaInicio = fechas[0].toISOString().split('T')[0]
            this.filtros.fechaFin = fechas[1].toISOString().split('T')[0]
            this.obtenerApartados()
        },

        obtenerApartados() {
            this.cargando = true;
            console.log("Iniciando búsqueda con filtros:", this.filtros);

            let payload = {
                filtros: this.filtros,
                accion: 'obtener_apartados'
            };

            HttpService.obtenerConConsultas('vender.php', payload)
                .then(resultado => {
                    console.log("Resultado de la consulta:", resultado);
                    this.apartados = resultado.apartados;

                    this.totalesGenerales = [
                        { nombre: "# Apartados", total: this.apartados.length, icono: "wallet-travel", clase: "has-text-primary" },
                        { nombre: "Total ", total: 'Bs.' + resultado.totalApartados, icono: "cash-fast", clase: "has-text-success" },
                        { nombre: "Por pagar", total: 'Bs.' + resultado.totalPorPagar, icono: "alert", clase: "has-text-danger" },
                        { nombre: "Pagos", total: 'Bs.' + resultado.totalPagos, icono: "account-cash", clase: "has-text-grey-light" },
                        { nombre: "# Productos", total: Utiles.calcularProductosVendidos(this.apartados), icono: "package-variant", clase: "has-text-warning" },
                        { nombre: "Ganancia", total: 'Bs.' + Utiles.calcularTotalGanancia(this.apartados), icono: "currency-usd", clase: "has-text-info" }
                    ];
                    this.cargando = false;
                })
                .catch(error => {
                    console.error("Error en obtenerConConsultas:", error);
                    this.cargando = false;
                    this.$buefy.toast.open({
                        message: 'Error al obtener datos',
                        type: 'is-danger'
                    });
                });
        },


        generarPDF() {
            const doc = new jsPDF();

            doc.setFontSize(18);
            doc.setFont('helvetica', 'bold');
            doc.text('Reporte de Apartados', 14, 22);

            // Datos de Apartados
            const apartadosData = this.apartados.map(apartado => [
                apartado.id, apartado.nombreCliente, apartado.fecha, `$${apartado.porPagar}`
            ]);

            doc.autoTable({
                head: [['ID', 'Cliente', 'Fecha', 'Por Pagar']],
                body: apartadosData,
                startY: 30,
                styles: { fontSize: 10 },
                margin: { horizontal: 14 },
                theme: 'striped',
                headStyles: { fillColor: [22, 160, 133] }
            });

            // Totales
            const totalY = doc.autoTable.previous.finalY + 10;
            doc.setFontSize(12);
            this.totalesGenerales.forEach((total, index) => {
                doc.text(`${total.nombre}: ${total.total}`, 14, totalY + (10 * index));
            });

            doc.save('reporte_apartados.pdf');
        },
        generarExcel() {
            // Datos de Apartados
            const apartadosData = this.apartados.map(apartado => [
                apartado.id,
                apartado.nombreCliente,
                apartado.fecha,
                `$${Number(apartado.porPagar).toFixed(2)}`  // Convertir a número
            ]);

            // Cabecera de las columnas
            const cabecera = ['ID', 'Cliente', 'Fecha', 'Por Pagar'];

            // Crear la hoja de datos (worksheet)
            const ws = XLSX.utils.aoa_to_sheet([cabecera, ...apartadosData]);

            // Crear el libro de trabajo (workbook)
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Apartados');

            // Exportar el archivo Excel
            XLSX.writeFile(wb, 'reporte_apartados.xlsx');
        }

    }
}
</script>
