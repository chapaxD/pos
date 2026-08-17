<template>
    <section>
        <p class="title is-1">Reporte de Ventas</p> 
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Ventas</b-breadcrumb-item>
        </b-breadcrumb>
        <busqueda-en-fecha @seleccionada="onBusquedaEnFecha"/>
        <mensaje-inicial class="mt-2" :titulo="'No se han encontrado ventas :('" :subtitulo="'Aquí aparecerán las ventas registradas'" v-if="ventas.length < 1 && !cargando"/>
        
        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-3" v-for="i in 4" :key="'card-'+i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div class="mt-2" v-if="ventas.length > 0 && !cargando">
            <cartas-totales :totales="totalesGenerales" />
            <b-select v-model="perPage">
                <option value="5">5 por página</option>
                <option value="10">10 por página</option>
                <option value="15">15 por página</option>
                <option value="20">20 por página</option>
            </b-select>

            <b-table
                class="box"
                :data="ventas"
                :paginated="isPaginated"
                :per-page="perPage"
                :current-page.sync="currentPage"
                :pagination-simple="isPaginationSimple"
                :pagination-position="paginationPosition"
                :default-sort-direction="defaultSortDirection"
                :pagination-rounded="isPaginationRounded"
                :sort-icon="sortIcon"
                :sort-icon-size="sortIconSize"
                default-sort="user.first_name"
                aria-next-label="Next page"
                aria-previous-label="Previous page"
                aria-page-label="Page"
                aria-current-label="Current page"
            >
                <b-table-column field="fecha" label="Fecha" sortable searchable v-slot="props">
                    {{ props.row.fecha }}
                </b-table-column>

                <b-table-column field="nombreCliente" label="Cliente" sortable searchable v-slot="props">
                    {{ props.row.nombreCliente }}
                </b-table-column>

                <b-table-column field="nombreUsuario" label="Usuario" sortable searchable v-slot="props">
                    {{ props.row.nombreUsuario }}
                </b-table-column>

                <b-table-column field="metodoPago" label="Método" sortable v-slot="props">
                    <span class="tag is-info is-light">{{ props.row.metodoPago }}</span>
                </b-table-column>

                <b-table-column field="pagado" label="Pago" sortable v-slot="props">
                    ${{ props.row.pagado }}
                </b-table-column>

                <b-table-column field="Cambio" label="Cambio" sortable v-slot="props">
                    ${{ props.row.pagado - props.row.total }}
                </b-table-column>

                <b-table-column field="total" label="Total" sortable v-slot="props">
                    <b>${{ props.row.total }}</b>
                </b-table-column>

                <b-table-column field="productos" label="Productos" sortable v-slot="props">
                    <tabla-productos-vendidos :productos="props.row.productos" />
                </b-table-column>

                <b-table-column field="ticket" label="Comprobante" v-slot="props">
                    <b-button type="is-info" icon-left="ticket-outline" @click="generarComprobante(props.row)">Comprobante</b-button>
                </b-table-column>
            </b-table>

            <!-- Botón para Generar PDF -->
            <b-button type="is-danger" @click="generarPDF">
                <b-icon icon="file-pdf-box" class="mr-2"></b-icon> Reporte de Ventas PDF
            </b-button>
            <b-button type="is-success" @click="generarExcel">
                <b-icon icon="file-excel" class="mr-2"></b-icon> Reporte Ventas Excel
            </b-button>

        </div>
        <br>
        <comprobante-compra :venta="this.ventaSeleccionada" :tipo="'venta'" v-if="mostrarComprobante" @impreso="onImpreso"/>
    </section>
</template>

<script>
    import BusquedaEnFecha from '../Extras/BusquedaEnFecha'
    import MensajeInicial from '../Extras/MensajeInicial'
    import CartasTotales from '../Extras/CartasTotales'
    import TablaProductosVendidos from './TablaProductosVendidos'
    import ComprobanteCompra from './ComprobanteCompra'
    import HttpService from '../../Servicios/HttpService'
    import Utiles from '../../Servicios/Utiles'
    import jsPDF from 'jspdf'
    import 'jspdf-autotable'
    import * as XLSX from 'xlsx';

    export default {
        name: "ReporteVentas",
        components: { BusquedaEnFecha, TablaProductosVendidos, MensajeInicial, CartasTotales, ComprobanteCompra },

        data: () => ({
            filtros: {
                fechaInicio: "",
                fechaFin: ""
            },
            cargando: false,
            ventas: [],
            isPaginated: true,
            isPaginationSimple: false,
            isPaginationRounded: true,
            paginationPosition: 'bottom',
            defaultSortDirection: 'asc',
            sortIcon: 'arrow-up',
            sortIconSize: 'is-medium',
            currentPage: 1,
            perPage: 5,
            totalesGenerales: [],
            mostrarComprobante: false,
            ventaSeleccionada: null
        }),

        mounted() {
            this.obtenerVentas()
        },

        methods: {
            onImpreso(resultado) {
                this.mostrarComprobante = resultado
            },

            generarComprobante(venta) {
                this.mostrarComprobante = true
                this.ventaSeleccionada = venta
            },

            onBusquedaEnFecha(fechas) {
                this.filtros.fechaInicio = fechas[0].toISOString().split('T')[0]
                this.filtros.fechaFin = fechas[1].toISOString().split('T')[0]
                this.obtenerVentas()
            },

            obtenerVentas() {
                this.cargando = true
                let payload = {
                    filtros: this.filtros,
                    accion: 'obtener_ventas'
                }
                HttpService.obtenerConConsultas('vender.php', payload)
                .then(resultado => {
                    this.ventas = resultado.ventas

                    this.totalesGenerales = [
                        { nombre: "No. Ventas", total: this.ventas.length, icono: "cart", clase: "has-text-primary" },
                        { nombre: "Total ventas", total: '$' + resultado.totalVentas, icono: "cash-fast", clase: "has-text-success" },
                        { nombre: "Ganancia", total: '$' + Utiles.calcularTotalGanancia(this.ventas), icono: "currency-usd", clase: "has-text-info" },
                        { nombre: "Productos vendidos", total: Utiles.calcularProductosVendidos(this.ventas), icono: "package-variant", clase: "has-text-danger" },
                    ]
                    this.cargando = false
                })
            },

            generarPDF() {
                const doc = new jsPDF();

                doc.setFontSize(18);
                doc.setFont('helvetica', 'bold');
                doc.text('Reporte de Ventas', 14, 22);

                // Datos de Ventas
                const ventasData = this.ventas.map(venta => [
                    venta.fecha, venta.nombreCliente, venta.nombreUsuario, venta.metodoPago, `$${venta.pagado}`, `$${venta.pagado - venta.total}`, `$${venta.total}`
                ]);

                doc.autoTable({
                    head: [['Fecha', 'Cliente', 'Usuario', 'Método', 'Pago', 'Cambio', 'Total']],
                    body: ventasData,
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

                doc.save('reporte_ventas.pdf');
            },
            

            generarExcel() {
                // Crear un arreglo con los datos de ventas
                const ventasData = this.ventas.map(venta => {
                    const pagado = isNaN(venta.pagado) ? 0 : Number(venta.pagado); // Asegurarse de que `pagado` es un número
                    const total = isNaN(venta.total) ? 0 : Number(venta.total); // Asegurarse de que `total` es un número
                    return [
                        venta.fecha,
                        venta.nombreCliente,
                        venta.nombreUsuario,
                        venta.metodoPago,
                        `$${pagado.toFixed(2)}`, 
                        `$${(pagado - total).toFixed(2)}`, // Cambio
                        `$${total.toFixed(2)}`
                    ];
                });

                // Agregar encabezados
                const encabezados = ['Fecha', 'Cliente', 'Usuario', 'Método', 'Pago', 'Cambio', 'Total'];

                // Crear una hoja de trabajo
                const ws = XLSX.utils.aoa_to_sheet([encabezados, ...ventasData]);

                // Crear un libro de trabajo con la hoja de trabajo
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Ventas');

                // Guardar el archivo Excel
                XLSX.writeFile(wb, 'reporte_ventas.xlsx');
            }


        }
    }
</script>
