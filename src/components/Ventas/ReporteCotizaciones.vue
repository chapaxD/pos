<template>
    <section>
        
        <p class="title is-1">Reporte de cotizaciones</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Cotizaciones</b-breadcrumb-item>
        </b-breadcrumb>
        <busqueda-en-fecha @seleccionada="onBusquedaEnFecha"/>
        <mensaje-inicial class="mt-2" :titulo="'No se han encontrado cotizaciones :('" :subtitulo="'Aquí aparecerán las cotizaciones registradas'" v-if="cotizaciones.length < 1 && !cargando"/>
        
        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-4" v-for="i in 1" :key="'card-'+i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div class="mt-2" v-if="cotizaciones.length > 0 && !cargando">
            <cartas-totales :totales="totalesGenerales" />
            <b-select v-model="perPage">
                <option value="5">5 por página</option>
                <option value="10">10 por página</option>
                <option value="15">15 por página</option>
                <option value="20">20 por página</option>
            </b-select>

            <b-table
                class="box"
                :data="cotizaciones"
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
                aria-current-label="Current page">
                <b-table-column field="fecha" label="Fecha" sortable searchable v-slot="props">
                    {{ props.row.fecha }}
                </b-table-column>

                <b-table-column field="nombreCliente" label="Cliente" sortable searchable v-slot="props">
                    {{ props.row.nombreCliente }}
                </b-table-column>

                <b-table-column field="nombreUsuario" label="Usuario" sortable searchable v-slot="props">
                    {{ props.row.nombreUsuario }}
                </b-table-column>

                <b-table-column field="total" label="Total" sortable v-slot="props">
                    <b>${{ props.row.total }}</b>
                </b-table-column>

                <b-table-column field="productos" label="Productos" sortable v-slot="props">
                    <tabla-productos-vendidos :productos="props.row.productos" />
                </b-table-column>

                <b-table-column field="ticket" label="Ticket" v-slot="props">
                    <b-button type="is-info" @click="generarComprobante(props.row)">
                        <b-icon icon="ticket-outline"></b-icon> 
                    </b-button>
                </b-table-column>

                <b-table-column field="pdf" label="PDF" v-slot="props">
                    <b-button type="is-danger" @click="generarPDF(props.row)">
                        <b-icon icon="file-pdf-box" ></b-icon>
                    </b-button>
                </b-table-column>

                <b-table-column field="eliminar" label="Eliminar" v-slot="props">
                    <b-button type="is-danger" @click="eliminar(props.row.id)">
                        <b-icon icon="delete"></b-icon> 
                    </b-button>
                </b-table-column>
                
                <!-- Change the label of one button to something like 'Convertir' -->
                <b-table-column field="convertir" label="Convertir a Venta" v-slot="props">
                    <b-button 
                        :class="{'is-danger': props.row.convertida, 'is-success': !props.row.convertida}" 
                        :disabled="props.row.convertida" 
                        @click="convertirCotizacion(props.row)">
                        {{ props.row.convertida ? 'Ya Convertida' : 'Convertir a Venta' }}
                    </b-button>
                </b-table-column>

            </b-table>
            

                   
                    <!-- Botón para generar reporte PDF -->
            <b-button type="is-danger" @click="generarPDF1">
                <b-icon icon="file-pdf-box" class="mr-2"></b-icon>Reporte PDF
            </b-button>

            <b-button type="is-success" @click="generarExcel">
                <b-icon icon="file-excel-outline" class="mr-2"></b-icon>Reporte Excel
            </b-button>
        </div>
        <comprobante-compra :venta="cotizacionSeleccionada" :tipo="'cotiza'" ref="comprobante" @impreso="onImpreso" v-if="mostrarComprobante" />
    </section>
</template>

<script>
    import jsPDF from 'jspdf'
    import 'jspdf-autotable'
    import BusquedaEnFecha from '../Extras/BusquedaEnFecha'
    import MensajeInicial from '../Extras/MensajeInicial'
    import CartasTotales from '../Extras/CartasTotales'
    import TablaProductosVendidos from './TablaProductosVendidos'
    import ComprobanteCompra from './ComprobanteCompra'
    import HttpService from '../../Servicios/HttpService'
    
    
    export default {
        name: "ReporteCotizaciones",
        components: { BusquedaEnFecha, MensajeInicial, CartasTotales, TablaProductosVendidos, ComprobanteCompra },

        data: () => ({
            filtros: {
                fechaInicio: "",
                fechaFin: ""
            },
            cargando: false,
            cotizaciones: [],
            totalesGenerales: [],
            isPaginated: true,
            isPaginationSimple: false,
            isPaginationRounded: true,
            paginationPosition: 'bottom',
            defaultSortDirection: 'asc',
            sortIcon: 'arrow-up',
            sortIconSize: 'is-medium',
            currentPage: 1,
            perPage: 5,
            cotizacionSeleccionada: null,
            mostrarComprobante: false,
           
        }),

        mounted() {
            this.obtenerCotizaciones();
            
            
        },

        methods: {
            onImpreso(resultado) {
                this.mostrarComprobante = resultado
            },

            generarComprobante(cotizacion) {
                this.cotizacionSeleccionada = cotizacion
                this.mostrarComprobante = true
            },

            generarPDF(cotizacion) {
                const doc = new jsPDF();

                // Titulo
                doc.setFontSize(18);
                doc.setFont('helvetica', 'bold');
                doc.text('Reporte de Cotización', 14, 22);

                // Datos de Cotización
                doc.setFontSize(12);
                doc.setFont('helvetica', 'normal');
                doc.text(`Cliente: ${cotizacion.nombreCliente}`, 14, 32);
                doc.text(`Usuario: ${cotizacion.nombreUsuario}`, 14, 38);
                doc.text(`Fecha: ${cotizacion.fecha}`, 14, 44);

                // Tabla de Productos
                const productos = cotizacion.productos.map(producto => [
                    producto.nombre, `$${producto.precio}`, producto.cantidad, `$${producto.precio * producto.cantidad}`
                ]);

                doc.autoTable({
                    head: [['Producto', 'Precio', 'Cantidad', 'Total']],
                    body: productos,
                    startY: 50,
                    styles: { fontSize: 10 },
                    margin: { horizontal: 14 },
                    theme: 'striped',
                    headStyles: { fillColor: [22, 160, 133] },
                    columnStyles: { 0: { cellWidth: 50 } }
                });

                // Total
                doc.setFontSize(12);
                doc.text(`Total: $${cotizacion.total}`, 14, doc.autoTable.previous.finalY + 10);

                // Guardar PDF
                doc.save(`cotizacion_${cotizacion.id}.pdf`);
            },

            eliminar(id) {
                this.$buefy.dialog.confirm({
                    title: 'Eliminar cotización',
                    message: '¿Seguro que deseas eliminar esta cotizacion?',
                    confirmText: 'Sí, eliminar',
                    cancelText: 'Cancelar',
                    type: 'is-danger',
                    hasIcon: true,
                    onConfirm: () => {
                        this.cargando = true
                        HttpService.eliminar('vender.php', {
                            accion: 'eliminar_cotizacion',
                            id: id
                        })
                        .then(resultado => {
                            if (resultado) {
                                this.cargando = false
                                this.$buefy.toast.open('cotización eliminada')
                                this.obtenerCotizaciones()
                            }
                        })
                    }
                })
            },

            onBusquedaEnFecha(fechas) {
                this.filtros.fechaInicio = fechas[0].toISOString().split('T')[0]
                this.filtros.fechaFin = fechas[1].toISOString().split('T')[0]
                this.obtenerCotizaciones()
            },
            calcularTotal(cotizacion) {
                return cotizacion.productos.reduce((total, producto) => {
                    return total + producto.precio * producto.cantidad;
                }, 0);
            },

            obtenerCotizaciones() {
                this.cargando = true;
                let payload = {
                    filtros: this.filtros,
                    accion: 'obtener_cotizaciones'
                };
                
                HttpService.obtenerConConsultas('vender.php', payload)
                    .then(resultado => {
                        this.cotizaciones = resultado.cotizaciones.map(cotizacion => {
                            // Convertir 'convertida' a booleano
                            cotizacion.convertida = cotizacion.convertida === 1;  // 1 se convierte en true, 0 en false
                            return cotizacion;
                        });

                        this.totalesGenerales = [
                            { nombre: "Cotizaciones registradas", total: this.cotizaciones.length, icono: "ticket-outline", clase: "has-text-primary" },
                        ];
                        this.cargando = false;
                    });
            },

            generarExcel() {
                const XLSX = require('xlsx');

                // Estructurar datos
                const data = this.cotizaciones.map(cotizacion => ({
                    Fecha: cotizacion.fecha,
                    Cliente: cotizacion.nombreCliente,
                    Usuario: cotizacion.nombreUsuario,
                    Total: `$${cotizacion.total}`,
                    Productos: cotizacion.productos
                        .map(p => `- ${p.nombre} (Cantidad: ${p.cantidad}, Precio: $${p.precio})`)
                        .join('\n')
                }));

                // Crear libro y hoja
                const worksheet = XLSX.utils.json_to_sheet(data);

                // Ajustar el formato de las celdas (opcional)
                worksheet['!cols'] = [{ wch: 20 }, { wch: 30 }, { wch: 20 }, { wch: 15 }, { wch: 50 }];

                const workbook = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(workbook, worksheet, "Cotizaciones");

                // Guardar archivo
                XLSX.writeFile(workbook, `reporte_cotizaciones.xlsx`);
            },
            generarPDF1() {
                // Validación de cotizaciones
                if (!this.cotizaciones || this.cotizaciones.length === 0) {
                    console.error("No hay cotizaciones disponibles para generar el PDF.");
                    return;
                }

                const doc = new jsPDF();

                // Título del reporte
                doc.setFontSize(18);
                doc.setFont('helvetica', 'bold');
                doc.text('Reporte General de Cotizaciones', 14, 22);

                // Formato de las cotizaciones (como una tabla)
                const cotizaciones = this.cotizaciones.map(cotizacion => [
                    cotizacion.fecha,
                    cotizacion.nombreCliente,
                    cotizacion.nombreUsuario,
                    `$${cotizacion.total}`,
                    cotizacion.productos.map(p => `- ${p.nombre} (Cantidad: ${p.cantidad}, Precio: $${p.precio})`).join('\n')
                ]);

                // Agregar tabla de datos de cotizaciones
                doc.autoTable({
                    head: [['Fecha', 'Cliente', 'Usuario', 'Total', 'Productos']],
                    body: cotizaciones,
                    startY: 30,
                    theme: 'striped',
                    styles: { fontSize: 10 },
                    headStyles: { fillColor: [22, 160, 133] },
                    columnStyles: { 0: { cellWidth: 40 }, 1: { cellWidth: 50 }, 2: { cellWidth: 30 }, 3: { cellWidth: 20 }, 4: { cellWidth: 60 } }
                });

                // Guardar archivo PDF
                doc.save('reporte_general_cotizaciones.pdf');
            },
            
            convertirCotizacion(cotizacion) {
                if (cotizacion.convertida) {
                    this.$buefy.toast.open({
                        message: 'Esta cotización ya fue convertida a una venta.',
                        type: 'is-danger'
                    });
                    return;
                }
                // Si no está convertida, continuar con la lógica actual
                // Calculamos el total de la cotización
                const totalCotizacion = this.calcularTotal(cotizacion);

                // Mostrar un cuadro de diálogo de confirmación
                this.$buefy.dialog.confirm({
                    title: 'Convertir Cotización',
                    message: `¿Estás seguro de convertir esta cotización en una venta por un total de ${totalCotizacion}?`,
                    confirmText: 'Sí, convertir',  // Texto de confirmación
                    cancelText: 'Cancelar',  // Texto de cancelación
                    type: 'is-success',  // Estilo de confirmación
                    onConfirm: () => {
                        // Activar el indicador de carga
                        this.cargando = true;

                        // Crear el payload sin el 'idUsuario'
                        const payload = {
                            accion: 'convertir_cotizacion',  // Acción en la API
                            idCotizacion: cotizacion.id,  // ID de la cotización a convertir
                            datosVenta: {
                                pagado: totalCotizacion  // Total de la cotización
                            }
                        };

                        // Mostrar por consola el payload
                        console.log("Payload enviado:", payload);

                        // Enviar los datos al backend
                        HttpService.registrar('vender.php', payload)
                            .then(response => {
                                this.cargando = false;  // Desactivar el indicador de carga

                                // Manejar la respuesta del servidor
                                console.log("Respuesta del servidor:", response);

                                // Si la respuesta es exitosa
                                if (response.status === 'success') {
                                    // Actualiza el estado de la cotización localmente
                                    cotizacion.convertida = true;
                                    this.$buefy.toast.open({
                                        message: response.mensaje,
                                        type: 'is-success'
                                    });
                                    this.obtenerCotizaciones();  // Actualizar la lista de cotizaciones
                                } else {
                                    // Si hubo un error
                                    this.$buefy.toast.open({
                                        message: response.error || 'Error al convertiraaaa la cotización.',
                                        type: 'is-danger'
                                    });
                                }
                            })
                            .catch(error => {
                                this.cargando = false;  // Desactivar el indicador de carga
                                console.error("Error al realizar la solicitud:", error);

                                // Mostrar mensaje de error
                                this.$buefy.toast.open({
                                    message: 'Error al convertir la ddddcotización.',
                                    type: 'is-danger'
                                });
                            });
                    }
                });
            }

        }
    }
</script>
