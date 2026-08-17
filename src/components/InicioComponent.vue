<template>

    <section>
        
        <cartas-totales :totales="ingresos" class="mb-6" />
        
        <div class="columns is-multiline">
            <div class="column is-6">
                <div class="box glass chart-card">
                    <div class="is-flex is-justify-content-between is-align-items-center mb-4">
                        <h2 class="title is-5 mb-0">Ventas por meses</h2>
                        <select-anio :grafica="'1'" @seleccionado="busquedaAnio"/>
                    </div>
                    <div id="contenedor-meses" class="chart-container">
                        <canvas id="grafica-meses"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="column is-6">
                <div class="box glass chart-card">
                    <div class="is-flex is-justify-content-between is-align-items-center mb-4">
                        <h2 class="title is-5 mb-0">Ventas por día</h2>
                        <div class="is-flex">
                            <select-mes @seleccionado="busquedaMes" class="mr-2"/>
                            <select-anio :grafica="'2'" @seleccionado="busquedaAnio"/>
                        </div>
                    </div>
                    <div id="contenedor-dias" class="chart-container">
                        <canvas id="grafica-dias"></canvas>
                    </div>
                </div>
            </div>

            <div class="column is-6">
                <div class="box glass chart-card">
                    <h2 class="title is-5 mb-4">Ventas por usuarios</h2>
                    <div id="contenedor-usuarios" class="chart-container">
                        <canvas id="grafica-usuarios"></canvas>
                    </div>
                </div>
            </div>

            <div class="column is-6">
                <div class="box glass chart-card">
                    <h2 class="title is-5 mb-4">Ventas por clientes</h2>
                    <div id="contenedor-clientes" class="chart-container">
                        <canvas id="grafica-clientes"></canvas>
                    </div>
                </div>
            </div>

            <div class="column is-6">
                <div class="box glass chart-card">
                    <h2 class="title is-5 mb-4">Ventas por categorías</h2>
                    <div id="contenedor-categorias" class="chart-container">
                        <canvas id="grafica-categorias"></canvas>
                    </div>
                </div>
            </div>

            <div class="column is-6">
                <div class="box glass chart-card">
                    <h2 class="title is-5 mb-4">Ventas por marcas</h2>
                    <div id="contenedor-marcas" class="chart-container">
                        <canvas id="grafica-marcas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="box glass mt-6">
            <div class="is-flex is-justify-content-between is-align-items-center mb-5">
                <h2 class="title is-4 mb-0">Productos más vendidos</h2>
                <b-field>
                    <b-select v-model="limite" @change.native="seleccionarLimite" rounded>
                        <option value="5">Top 5</option>
                        <option value="10">Top 10</option>
                        <option value="15">Top 15</option>
                        <option value="20">Top 20</option>
                    </b-select>
                </b-field>
            </div>
            
            <b-table :data="productosMayoresVentas" hoverable rounded>
                <b-table-column field="nombre" label="Producto" v-slot="props">
                    <div class="is-flex is-align-items-center">
                        <b-icon 
                            v-if="props.index < 3" 
                            icon="medal" 
                            :type="props.index === 0 ? 'is-warning' : (props.index === 1 ? 'is-light' : 'is-dark')" 
                            class="mr-2"
                        ></b-icon>
                        <span class="has-text-weight-bold">{{ props.row.nombre }}</span>
                    </div>
                </b-table-column>

                <b-table-column field="unidades" label="Unidades" centered v-slot="props">
                    <b-tag type="is-primary is-light" rounded class="has-text-weight-bold px-4">{{ props.row.unidades }}</b-tag>
                </b-table-column>

                <b-table-column field="total" label="Ingresos" v-slot="props">
                    <span class="has-text-weight-black is-size-5 has-text-success">${{ props.row.total }}</span>
                </b-table-column>

                <b-table-column field="progreso" label="Rendimiento" v-slot="props">
                    <b-progress 
                        :type="generarColorPorcentaje(props.row.total)" 
                        :value="calcularPorcentajeProducto(props.row.total)" 
                        show-value
                        size="is-small"
                    ></b-progress>
                </b-table-column>
            </b-table>
        </div>

    </section>
    
</template>
<script>
    import HttpService from '../Servicios/HttpService'
    import Utiles from '../Servicios/Utiles'
    import CartasTotales from './Extras/CartasTotales'
    import SelectAnio from './Extras/SelectAnio'
    import SelectMes from './Extras/SelectMes'
    export default{
        name: "MesesComponent",
        components: { CartasTotales, SelectAnio, SelectMes },

        data:()=>({
            ingresos: [],
            totalesMeses: [],
            totalesUsuarios: [],
            totalesClientes: [],
            totalesDia: [],
            productosMayoresVentas: [],
            mesSeleccionado: new Date().getMonth()+1,
            anioSeleccionado: new Date().getFullYear(),
            limite: 5,
            numeroWhatsApp: "69249124", // Cambia por tu número
        }),

        mounted(){
            this.obtenerIngresos()
            this.obtenerTotalesMeses(this.anioSeleccionado)
            this.obtenerTotalesUsuarios()
            this.obtenerTotalesClientes()
            this.obtenerTotalesDiaMes(this.mesSeleccionado, this.anioSeleccionado)
            this.obtenerProductosMayoresVentas(this.limite)
            this.obtenerMarcasCategorias()
        },
        computed: {
            whatsappLink() {
            const message = "¡Hola! Me gustaría más información sobre sus servicios."; // Mensaje predeterminado
            return `https://wa.me/${this.numeroWhatsApp}?text=${encodeURIComponent(message)}`;
        },
        },

        methods: {
          


            seleccionarLimite(){
                this.obtenerProductosMayoresVentas(this.limite)
            },

            busquedaMes(mes){
                this.mesSeleccionado = mes
                this.obtenerTotalesDiaMes(this.mesSeleccionado, this.anioSeleccionado)
            },

            busquedaAnio(datos){
                switch(datos.noGrafica){
                    case "1":
                        this.obtenerTotalesMeses(datos.anio)
                        break

                    case "2":
                        this.anioSeleccionado = datos.anio
                        this.obtenerTotalesDiaMes(this.mesSeleccionado, this.anioSeleccionado)
                        break

                    default:
                        console.log("No reconocido")
                }
            },

            generarColorPorcentaje(total){
                let porcentaje = this.calcularPorcentajeProducto(total)
                return (porcentaje >= 90) ? 'is-success' :
                (porcentaje < 90 && porcentaje >= 80) ? 'is-info' :
                (porcentaje < 80 && porcentaje >= 60) ? 'is-warning' :
                'is-danger'
            },

            calcularPorcentajeProducto(valor){
                if(this.productosMayoresVentas.length > 0){
                    let totalMayor = this.productosMayoresVentas[0].total
                    return parseInt(valor * 100 / totalMayor)
                }
            },

            obtenerIngresos(){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_ingresos'
                })
                .then(resultado => {
                    this.crearCartas(resultado)
                })
            },

            obtenerMarcasCategorias(){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_marcas_categorias'
                })
                .then(resultado => {
                    this.crearGraficaVentasCategorias(resultado.categorias)
                    this.crearGraficaVentasMarcas(resultado.marcas)
                })
            },

            obtenerTotalesMeses(anio){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_totales_ventas',
                    anioSeleccionado: anio
                })
                .then(resultado => {
                    this.totalesMeses = Utiles.cambiarNumeroANombreMes(resultado)
                    this.crearGraficaVentasMeses(this.totalesMeses)
                }) 
            },

            obtenerTotalesDiaMes(mes, anio){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_totales_dia',
                    mesSeleccionado: mes,
                    anioSeleccionado: anio
                })
                .then(resultado => {
                    this.totalesDia = resultado
                    this.crearGraficaVentasDiasMes(this.totalesDia)
                }) 
            },

            obtenerTotalesUsuarios(){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_totales_usuarios'
                })
                .then(resultado => {
                    this.totalesUsuarios = resultado
                    this.crearGraficaVentasUsuarios(this.totalesUsuarios)
                }) 
            },

            obtenerTotalesClientes(){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_totales_clientes'
                })
                .then(resultado => {
                    this.totalesClientes = resultado
                    this.crearGraficaVentasClientes(this.totalesClientes)
                }) 
            },

            obtenerProductosMayoresVentas(limiteSeleccionado){
                HttpService.obtenerConConsultas('inicio.php',{
                    accion: 'obtener_productos_mayores', 
                    limite: limiteSeleccionado
                })
                .then(resultado => {
                    this.productosMayoresVentas = resultado
                }) 
            },

            crearCartas(ingresos){
                this.ingresos = [
                        {nombre: "Total ingresos", total: '$' + ingresos.totalIngresos, icono: "currency-usd", clase: "has-text-success"},
                        {nombre: "Ingresos hoy", total: '$' + ingresos.ingresosHoy, icono: "calendar", clase: "has-text-primary"},
                        {nombre: "Ingresos semana", total: '$' + ingresos.ingresosSemana, icono: "calendar-range", clase: "has-text-info"},
                        {nombre: "Ingresos mes", total: '$' + ingresos.ingresosMes, icono: "calendar-month", clase: "has-text-dark"},
                        {nombre: "Ingresos pendientes", total: '$' + ingresos.ingresosPendientes, icono: "alert", clase: "has-text-danger"},
                    ]
            },

            crearGraficaVentasMeses(array){
                Utiles.generarGrafica('bar', array, "#contenedor-meses", "#grafica-meses", "grafica-meses")
            },

            crearGraficaVentasUsuarios(array){
                Utiles.generarGrafica('pie', array, "#contenedor-usuarios", "#grafica-usuarios", "grafica-usuarios")
            },

            crearGraficaVentasClientes(array){
                Utiles.generarGrafica('pie', array, "#contenedor-clientes", "#grafica-clientes", "grafica-clientes")
            },

            crearGraficaVentasDiasMes(array){
                Utiles.generarGrafica('bar', array, "#contenedor-dias", "#grafica-dias", "grafica-dias")
            },

            crearGraficaVentasCategorias(array){
                Utiles.generarGrafica('line', array, "#contenedor-categorias", "#grafica-categorias", "grafica-categorias")
            },

            crearGraficaVentasMarcas(array){
                Utiles.generarGrafica('line', array, "#contenedor-marcas", "#grafica-marcas", "grafica-marcas")
            }
        }
    }
</script>
