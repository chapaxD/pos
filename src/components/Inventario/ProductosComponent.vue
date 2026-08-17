<template>

    
    <section>
        <nav-component :titulo="'Inventario'" :link="{ path: '/agregar-producto' }" :texto="'Agregar producto'"/>
        <b-breadcrumb
            align="is-left"
        >
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item active>Inventario</b-breadcrumb-item>
        </b-breadcrumb>     
        <mensaje-inicial :titulo="'No se han encontrado productos :('" :subtitulo="'Agrega productos pulsando el botón de Agregar productos'" v-if="productos.length < 1 && !cargando"/>
        
        <!-- Skeleton Loading State -->
        <div v-if="cargando" class="box mt-5">
            <div class="columns is-multiline">
                <div class="column is-3" v-for="i in 4" :key="'card-'+i">
                    <b-skeleton height="80px" animated></b-skeleton>
                </div>
            </div>
            <b-skeleton height="40px" animated :count="5" class="mt-4"></b-skeleton>
        </div>

        <div v-if="productos.length > 0 && !cargando">
            <cartas-totales :totales="cartasTotales" />
            <b-select v-model="perPage">
                <option value="5">5 por página</option>
                <option value="10">10 por página</option>
                <option value="15">15 por página</option>
                <option value="20">20 por página</option>
            </b-select>

            <b-table
            class="box"
            :data="productos"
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
              <b-table-column field="codigo" label="Código" sortable searchable v-slot="props">
                    {{ props.row.codigo }}
                </b-table-column>

                <b-table-column field="nombre" label="Nombre" sortable searchable v-slot="props">
                    {{ props.row.nombre }}
                </b-table-column>

                <b-table-column field="precioCompra" label="Precio compra" sortable v-slot="props">
                    Bs.{{ props.row.precioCompra }}
                </b-table-column>

                <b-table-column field="precioVenta" label="Precio venta" sortable v-slot="props">
                    Bs.{{ props.row.precioVenta }}
                </b-table-column>

                <b-table-column field="ganancia" label="Ganacia" sortable v-slot="props">
                    <b>Bs.{{ props.row.precioVenta - props.row.precioCompra }}</b>
                </b-table-column>

                <b-table-column field="vendidoMayoreo" label="¿Mayoreo?" sortable v-slot="props">
                    <b-tag type="is-danger" v-if="!props.row.vendidoMayoreo">No</b-tag>

                    <div v-if="props.row.vendidoMayoreo">
                        <b>Precio: </b>Bs.{{ props.row.precioMayoreo}}<br>
                        <b>A partir: </b>{{ props.row.cantidadMayoreo}}
                    </div>
                </b-table-column>

                <b-table-column field="existencia" label="Existencia" sortable v-slot="props">
                    {{ props.row.existencia }}
                </b-table-column>

                <b-table-column field="nombreMarca" label="Marca" sortable searchable v-slot="props">
                    {{ props.row.nombreMarca }}
                </b-table-column>

                <b-table-column field="nombreCategoria" label="Categoría" sortable searchable v-slot="props">
                    {{ props.row.nombreCategoria }}
                </b-table-column>

                <b-table-column field="eliminar" label="Eliminar" v-slot="props">
                    <b-button type="is-danger" @click="eliminar(props.row.id)">
                        <b-icon icon="delete" />
                    </b-button>
                </b-table-column>

                <b-table-column field="editar" label="Editar" v-slot="props">
                    <b-button type="is-info" @click="editar(props.row.id)">
                        <b-icon icon="pen" />
                    </b-button>
                </b-table-column>

                <b-table-column field="editar" label="Agregar" v-slot="props">
                    <b-button type="is-primary" @click="agregarExistencia(props.row)">
                        <b-icon icon="plus" />
                    </b-button>
                </b-table-column>

                <b-table-column field="editar" label="Quitar" v-slot="props">
                    <b-button type="is-warning" @click="quitarExistencia(props.row)">
                        <b-icon icon="minus" />
                    </b-button>
                </b-table-column>
            </b-table>
            <br>
            <b-button type="is-danger" @click="generarPDF">
                <b-icon icon="file-pdf-box" class="mr-2"></b-icon> Reporte Inventario PDF
            </b-button>
            <b-button type="is-success" @click="generarExcel">
                <b-icon icon="file-excel-outline" class="mr-2"></b-icon>Reporte Inventario Excel
            </b-button>
        </div>
    </section>
</template>
<script>
    import HttpService from '../../Servicios/HttpService'
    import NavComponent from '../Extras/NavComponent'
    import MensajeInicial from '../Extras/MensajeInicial'
    import CartasTotales from '../Extras/CartasTotales'
    import jsPDF from 'jspdf'
    import 'jspdf-autotable'
    import * as XLSX from 'xlsx';


    export default {
        name: "ProductosComponent",
        components: { NavComponent, MensajeInicial, CartasTotales },

        data: ()=>({
            productos: [],
            cargando: false,
            isPaginated: true,
            isPaginationSimple: false,
            isPaginationRounded: true,
            paginationPosition: 'bottom',
            defaultSortDirection: 'asc',
            sortIcon: 'arrow-up',
            sortIconSize: 'is-medium',
            currentPage: 1,
            perPage: 5,
            cartasTotales: [],
            stockMinimo:10
        }),

        mounted(){
            this.obtenerProductos()
        },

        methods: {
            agregarExistencia(producto){
               this.$buefy.dialog.prompt({
                   message: '¿Cuántas piezas vas a agregar de ' + producto.nombre + '?',
                   cancelText: 'Cancelar',
                   confirmText: 'Agregar',
                   inputAttrs: {
                       type: 'number',
                       placeholder: 'Escribe la cantidad de productos',
                       value: '',
                       min: 1
                   },
                   trapFocus: true,
                   onConfirm: (value) =>{ 
                     this.cargando = true
                     HttpService.registrar('productos.php', {
                        accion: 'agregar_existencia',
                        cantidad: value,
                        id: producto.id
                     })
                     .then(registrado => {
                        if(registrado){
                           this.cargando = false
                           this.$buefy.toast.open(value + ' Productos agregados a ' + producto.nombre)
                           this.obtenerProductos()
                        }
                     })
                    
                  }
               })
            },

            quitarExistencia(producto){
               this.$buefy.dialog.prompt({
                   message: '¿Cuántas piezas vas a quitar de ' + producto.nombre + '?',
                   cancelText: 'Cancelar',
                   confirmText: 'Quitar',
                   inputAttrs: {
                       type: 'number',
                       placeholder: 'Escribe la cantidad de productos',
                       value: '',
                       min: 1
                   },
                   trapFocus: true,
                   onConfirm: (value) =>{ 
                     if(value > producto.existencia){
                        this.$buefy.toast.open('No puedes quitar más de ' + producto.existencia + ' productos')
                        return
                     }
                     this.cargando = true
                     HttpService.registrar('productos.php', {
                        accion: 'restar_existencia',
                        cantidad: value,
                        id: producto.id
                     })
                     .then(registrado => {
                        if(registrado){
                           this.cargando = false
                           this.$buefy.toast.open(value + ' Productos quitados a ' + producto.nombre)
                           this.obtenerProductos()
                        }
                     })
                    
                  }
               })
            },

            async eliminar(idProducto){
                this.$buefy.dialog.confirm({
                    title: 'Eliminar producto',
                    message: 'Seguro que quieres <b>eliminar</b> este producto? Esta acción no se puede revertir.',
                    confirmText: 'Sí, eliminar',
                    cancelText: 'Cancelar',
                    type: 'is-danger',
                    hasIcon: true,
                    onConfirm: () => {
                        this.cargando = true
                        HttpService.eliminar('productos.php',{
                            accion: 'eliminar',
                            id: idProducto
                        })
                        .then(resultado => {
                            if(!resultado) {
                                this.$buefy.toast.open('Error al eliminar')
                                this.cargando = false
                                return
                            }

                            if(resultado){
                                this.cargando = false
                                this.$buefy.toast.open({
                                    type: 'is-info',
                                    message: 'Producto eliminado.'
                                })
                                this.obtenerProductos()
                            }
                        })
                    }
                })
            },

            editar(idProducto){
                this.$router.push({
                    name: "EditarProducto",
                    params: { id: idProducto}
                })
            },

            obtenerProductos(){
                this.cargando = true
                let payload = {
                    accion: 'obtener'
                }
                HttpService.obtenerConConsultas('productos.php', payload)
                .then(respuesta => {
                    this.productos = respuesta.productos

                    this.cartasTotales = [
                        {nombre: "Número Productos", total: this.productos.length, icono: "package-variant-closed", clase: "has-text-danger"},
                        {nombre: "Total productos", total: respuesta.totalProductos, icono: "chart-bar-stacked", clase: "has-text-primary"},
                        {nombre: "Total inventario", total: '$' + respuesta.totalInventario, icono: "currency-usd", clase: "has-text-success"},
                        {nombre: "Ganancia", total: '$' + respuesta.gananciaInventario, icono: "currency-usd", clase: "has-text-info"},
                    ];
                       // Verificar productos con stock bajo usando stockMinimo del frontend
                    const productosConStockBajo = this.productos.filter(producto => producto.existencia <= this.stockMinimo);
                    if (productosConStockBajo.length > 0) {
                        this.notificarStockBajo(productosConStockBajo);
                    }
                    this.cargando = false
                })
            },
            notificarStockBajo(productos) {
                productos.forEach(producto => {
                    this.$buefy.toast.open({
                        duration: 5000,
                        message: `El producto "${producto.nombre}" tiene un stock bajo (${producto.existencia}/${this.stockMinimo})`,
                        type: 'is-danger',
                        position: 'is-top',
                    });
                });
            },

            
            generarPDF() {
            console.log('Generando PDF...');  // Esto te permitirá ver si la función se está ejecutando
            const doc = new jsPDF();

            // Título del documento
            doc.setFontSize(18);
            doc.setFont('helvetica', 'bold');
            doc.text('Reporte de Inventario', 14, 22);

            // Datos del inventario
            const inventarioData = this.productos.map(producto => [
                producto.codigo,
                producto.nombre,
                `$${Number(producto.precioCompra).toFixed(2)}`,  // Asegúrate de que sea un número
                `$${Number(producto.precioVenta).toFixed(2)}`,
                `$${(Number(producto.precioVenta) - Number(producto.precioCompra)).toFixed(2)}`,
                producto.existencia,
                producto.nombreMarca,
                producto.nombreCategoria,
            ]);

          

            // Generar tabla con los datos de los productos
            doc.autoTable({
                head: [['Código', 'Nombre', 'Precio Compra', 'Precio Venta', 'Ganancia', 'Existencia', 'Marca', 'Categoría']],
                body: inventarioData,
                startY: 30,
                styles: { fontSize: 10 },
                margin: { horizontal: 14 },
                theme: 'striped',
                headStyles: { fillColor: [41, 128, 185] }, // Color azul para los encabezados
                columnStyles: {
                    0: { cellWidth: 20 }, // Ajustar el ancho de la primera columna (Código)
                    1: { cellWidth: 50 }, // Ajustar el ancho de la columna Nombre
                    // Puedes ajustar el ancho de otras columnas aquí también, si es necesario
                },
            });

            // Totales (opcional)
            const totalY = doc.autoTable.previous.finalY + 10; // Posicionar los totales después de la tabla
            doc.setFontSize(12);
            const totales = [
                { nombre: 'Total de Productos', valor: this.cartasTotales[0]?.total || 0 },
                { nombre: 'Total Inventario', valor: this.cartasTotales[2]?.total || '$0.00' },
                { nombre: 'Ganancia Total Estimada', valor: this.cartasTotales[3]?.total || '$0.00' }
            ];

            // Agregar los totales al PDF
            totales.forEach((total, index) => {
                doc.text(`${total.nombre}: ${total.valor}`, 14, totalY + (10 * index));
            });

            // Guardar el PDF
            doc.save('reporte_inventario.pdf');
        },
        generarExcel() {
            // Datos de Inventario
            const inventarioData = this.productos.map(producto => [
                producto.codigo,
                producto.nombre,
                producto.precioCompra,
                producto.precioVenta,
                (producto.precioVenta - producto.precioCompra).toFixed(2),
                producto.existencia,
                producto.nombreMarca,
                producto.nombreCategoria,
            ]);

            // Cabecera de las columnas
            const cabecera = ['Código', 'Nombre', 'Precio Compra', 'Precio Venta', 'Ganancia', 'Existencia', 'Marca', 'Categoría'];

            // Crear la hoja de datos (worksheet)
            const ws = XLSX.utils.aoa_to_sheet([cabecera, ...inventarioData]);

            // Crear el libro de trabajo (workbook)
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Inventario');

            // Exportar el archivo Excel
            XLSX.writeFile(wb, 'reporte_inventario.xlsx');
        }
    }
} 
    

</script>
