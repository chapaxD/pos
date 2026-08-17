<template>
    <section>
        <p class="title is-1">Reporte de Cuentas</p> 
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Cuentas</b-breadcrumb-item>
        </b-breadcrumb>
        <busqueda-en-fecha @seleccionada="onBusquedaEnFecha"/>
        <mensaje-inicial class="mt-2" :titulo="'No se han encontrado cuentas :('" :subtitulo="'Aquí aparecerán las cuentas registradas'" v-if="cuentas.length < 1 && !cargando"/>
        
        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-4" v-for="i in 6" :key="'card-'+i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div class="mt-2" v-if="cuentas.length > 0 && !cargando">
            <cartas-totales :totales="totalesGenerales" />
            <tabla-cuentas-apartados :datos="cuentas" @abonar="onAbonar" @liquidar="onLiquidar" @imprimir="onGenerarComprobante"/>
            <br>
            <b-button type="is-danger" @click="generarPDF">
                <b-icon icon="file-pdf-box" class="mr-2"></b-icon> Reporte Cuentas PDF
            </b-button>
            <b-button type="is-success" @click="generarExcel">
                <b-icon icon="file-excel-outline" class="mr-2"></b-icon> Reporte Cuentas Excel
            </b-button>

        </div>
        <br>
        <comprobante-compra :venta="this.cuentaSeleccionada" :tipo="'cuenta'" @impreso="onImpreso" v-if="mostrarComprobante" />
    </section>
</template>

<script>
    import BusquedaEnFecha from '../Extras/BusquedaEnFecha'
    import MensajeInicial from '../Extras/MensajeInicial'
    import CartasTotales from '../Extras/CartasTotales'
    import HttpService from '../../Servicios/HttpService'
    import Utiles from '../../Servicios/Utiles'
    import TablaCuentasApartados from './TablaCuentasApartados'
    import ComprobanteCompra from './ComprobanteCompra'
    import jsPDF from 'jspdf'
    import 'jspdf-autotable'
    import * as XLSX from 'xlsx';

    export default {
        name: "ReporteCuentas",
        components: { BusquedaEnFecha, TablaCuentasApartados, MensajeInicial, CartasTotales, ComprobanteCompra },

        data: () => ({
            filtros: {
                fechaInicio: "",
                fechaFin: ""
            },
            cargando: false,
            cuentas: [],
            totalesGenerales: [],
            cuentaSeleccionada: null,
            mostrarComprobante: false
        }),

        mounted() {
            this.obtenerCuentas()
        },

        methods: {
            onImpreso(resultado) {
                this.mostrarComprobante = resultado
            },
            
            onGenerarComprobante(cuenta) {
                this.cuentaSeleccionada = cuenta
                this.mostrarComprobante = true
            },

            onLiquidar(cuenta) {
                this.$buefy.dialog.confirm({
                    message: '¿Liquidar cuenta? El cliente debe pagar: $' + cuenta.porPagar,
                    cancelText: 'Cancelar',
                    confirmText: 'Liquidar',
                    onConfirm: () => {
                        this.cargando = true
                        HttpService.registrar('vender.php', {
                            accion: 'abonar',
                            total: cuenta.porPagar,
                            id: cuenta.id
                        })
                        .then(resultado => {
                            if (resultado) {
                                this.cargando = false
                                this.$buefy.toast.open(`Cuenta liquidada`)
                                this.obtenerCuentas()
                            }
                        })
                    }
                })
            },

            onAbonar(cuenta) {
                this.$buefy.dialog.prompt({
                    message: `Escribe el total del abono. Restan: $` + cuenta.porPagar,
                    cancelText: 'Cancelar',
                    confirmText: 'Abonar',
                    inputAttrs: {
                        type: 'number',
                        placeholder: 'Abono',
                        value: '',
                        min: 1,
                        max: cuenta.porPagar
                    },
                    trapFocus: true,
                    onConfirm: (value) => {
                        this.cargando = true
                        HttpService.registrar('vender.php', {
                            accion: 'abonar',
                            total: value,
                            id: cuenta.id
                        })
                        .then(resultado => {
                            if (resultado) {
                                this.cargando = false
                                this.$buefy.toast.open(`Abono registrado`)
                                this.obtenerCuentas()
                            }
                        })
                    }
                })
            },
            
            onBusquedaEnFecha(fechas) {
                this.filtros.fechaInicio = fechas[0].toISOString().split('T')[0]
                this.filtros.fechaFin = fechas[1].toISOString().split('T')[0]
                this.obtenerCuentas()
            },

            obtenerCuentas() {
    this.cargando = true;
    let payload = {
        filtros: this.filtros,
        accion: 'obtener_cuentas'
    };

    // Enviar solicitud
    HttpService.obtenerConConsultas('vender.php', payload)
        .then(resultado => {
            console.log("Resultado de la consulta de cuentas:", resultado); // Depuración
            if (resultado && resultado.cuentas) {
                this.cuentas = resultado.cuentas;

                // Actualizar los totales con los valores devueltos
                this.totalesGenerales = [
                    { nombre: "# Cuentas", total: this.cuentas.length, icono: "wallet", clase: "has-text-primary" },
                    { nombre: "Total", total: '$' + resultado.totalCuentas, icono: "cash-fast", clase: "has-text-success" },
                    { nombre: "Por pagar", total: '$' + resultado.totalPorPagar, icono: "alert", clase: "has-text-danger" },
                    { nombre: "Pagos", total: '$' + resultado.totalPagos, icono: "account-cash", clase: "has-text-grey-light" },
                    { nombre: "# Productos", total: Utiles.calcularProductosVendidos(this.cuentas), icono: "package-variant", clase: "has-text-warning" },
                    { nombre: "Ganancia", total: '$' + Utiles.calcularTotalGanancia(this.cuentas), icono: "currency-usd", clase: "has-text-info" }
                ];
            } else {
                console.warn("Resultado inesperado o vacío:", resultado);
                this.$buefy.toast.open({
                    message: 'No se recibieron datos válidos del servidor',
                    type: 'is-warning'
                });
            }
            this.cargando = false; // Desactivar el indicador de carga
        })
        .catch(error => {
            console.error("Error al obtener las cuentas:", error);
            this.$buefy.toast.open({
                message: 'Error al obtener datos de cuentas. Por favor, inténtalo de nuevo.',
                type: 'is-danger'
            });
            this.cargando = false; // Desactivar el indicador de carga en caso de error
        });
},


            generarPDF() {
                const doc = new jsPDF();

                doc.setFontSize(18);
                doc.setFont('helvetica', 'bold');
                doc.text('Reporte de Cuentas', 14, 22);

                // Datos de Cuentas
                const cuentasData = this.cuentas.map(cuenta => [
                    cuenta.id, cuenta.nombreCliente, cuenta.fecha, `$${cuenta.porPagar}`
                ]);

                doc.autoTable({
                    head: [['ID', 'Cliente', 'Fecha', 'Por Pagar']],
                    body: cuentasData,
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

                doc.save('reporte_cuentas.pdf');
            },
            generarExcel() {
                // Crear un arreglo con los datos de cuentas
                const cuentasData = this.cuentas.map(cuenta => {
                    const porPagar = isNaN(cuenta.porPagar) ? 0 : Number(cuenta.porPagar); // Verificar si porPagar es un número
                    return [
                        cuenta.id, 
                        cuenta.nombreCliente, 
                        cuenta.fecha, 
                        porPagar.toFixed(2) // Asegurarse de usar un número con dos decimales
                    ];
                });

                // Agregar encabezados
                const encabezados = ['ID', 'Cliente', 'Fecha', 'Por Pagar'];

                // Crear una hoja de trabajo
                const ws = XLSX.utils.aoa_to_sheet([encabezados, ...cuentasData]);

                // Crear un libro de trabajo con la hoja de trabajo
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Cuentas');

                // Guardar el archivo Excel
                XLSX.writeFile(wb, 'reporte_cuentas.xlsx');
            }
        }
    }
</script>
