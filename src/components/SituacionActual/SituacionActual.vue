<template>
    <section>
        <br>
        <div class="columns is-desktop">
            <div class="column">
                <div class="box">
                    <b-button type="is-primary" size="is-medium" class="is-rounded">
                        Situacion Actual de Ventas y Compras
                    </b-button> 
                    <br>
                    <!-- Selector de año -->
                    <select-anio :anio="anioSeleccionado" @seleccionado="busquedaAnio" />
                    <div>
                        <label for="chartType">Selecciona el tipo de gráfico:</label>
                        <select v-model="chartType" @change="renderChart">
                            <option value="bar">Gráfico de Barras</option>
                            <option value="line">Gráfico de Líneas</option>
                            <option value="area">Gráfico de Área</option>
                        </select>
                        <!-- Componente del gráfico -->
                        <apexchart 
                            ref="chart" 
                            :type="chartType" 
                            :height="600" 
                            :options="chartOptions" 
                            :series="chartOptions.series" 
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script>
import VueApexCharts from "vue-apexcharts";
import HttpService from '../../Servicios/HttpService';
import SelectAnio from '../Extras/SelectAnio';

export default {
    name: "InicioComponent",
    props: ['mode'],
    components: {
        SelectAnio,
        apexchart: VueApexCharts,
    },
    data() {
        return {
            chartType: 'bar', // Tipo inicial
            chartOptions: {
                chart: {
                    type: 'bar', // Tipo inicial
                },
                xaxis: {
                    categories: [], // Etiquetas en el eje X
                },
                yaxis: {
                    title: {
                        text: 'Cantidad'
                    }
                },
                legend: {
                    position: 'top'
                },
                theme: {
                    mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
                },
                grid: {
                    borderColor: '#444'
                },
                series: [
                    {
                        name: "Ventas",
                        data: [], // Datos de ventas
                    },
                    {
                        name: "Compras",
                        data: [], // Datos de compras
                    },
                    {
                        name: "Ganancia (Utilidad)",
                        data: [], // Datos de utilidades
                    },
                ],
            },
            anioSeleccionado: new Date().getFullYear(), // Año por defecto
        };
    },
    watch: {
        mode(newVal) {
            this.chartOptions.theme.mode = newVal;
            this.chartOptions = { ...this.chartOptions };
        }
    },
    mounted() {
        this.obtenerTotalesMeses(this.anioSeleccionado);
    },
    methods: {
        obtenerTotalesMeses(anio) {
            HttpService.obtenerConConsultas("inicio.php", {
                accion: "obtener_totales_meses",
                anioSeleccionado: anio,
            }).then((resultado) => {
                console.log("Datos obtenidos:", resultado); // Debugging
                const ventas = resultado.ventas || [];
                const compras = resultado.compras || [];
                const utilidades = resultado.utilidades || [];
                this.actualizarGraficaVentasYCompras(ventas, compras, utilidades);
            });
        },
        actualizarGraficaVentasYCompras(ventas, compras, utilidades) {
    const meses = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    // Crear un mapa de meses con datos de ventas y compras
    const datosMeses = {};

    // Agregar datos de ventas
    ventas.forEach((item) => {
        const mesIndex = item.mes - 1;
        datosMeses[mesIndex] = datosMeses[mesIndex] || { ventas: 0, compras: 0, utilidad: 0 };
        datosMeses[mesIndex].ventas = parseFloat(item.totalVentas);
    });

    // Agregar datos de compras
    compras.forEach((item) => {
        const mesIndex = item.mes - 1;
        datosMeses[mesIndex] = datosMeses[mesIndex] || { ventas: 0, compras: 0, utilidad: 0 };
        datosMeses[mesIndex].compras = parseFloat(item.totalCompras);
    });

    // Agregar datos de utilidad
    utilidades.forEach((item) => {
        const mesIndex = item.mes - 1;
        datosMeses[mesIndex] = datosMeses[mesIndex] || { ventas: 0, compras: 0, utilidad: 0 };
        datosMeses[mesIndex].utilidad = parseFloat(item.utilidad);
    });

    // Filtrar solo los meses donde haya ventas o compras o utilidad
    const mesesFiltrados = Object.keys(datosMeses).sort((a, b) => a - b);

    // Preparar los datos para el gráfico
    const categorias = mesesFiltrados.map((mesIndex) => meses[mesIndex]);
    const ventasData = mesesFiltrados.map((mesIndex) => datosMeses[mesIndex].ventas || 0);
    const comprasData = mesesFiltrados.map((mesIndex) => datosMeses[mesIndex].compras || 0);
    const utilidadData = mesesFiltrados.map((mesIndex) => datosMeses[mesIndex].utilidad || 0);

    // Actualizar las categorías y las series
    this.chartOptions.xaxis.categories = categorias;
    this.chartOptions.series = [
        {
            name: "Ventas",
            data: ventasData,
            color: '#6366f1' // Indigo
        },
        {
            name: "Compras",
            data: comprasData,
            color: '#ef4444' // Rojo
        },
        {
            name: "Ganancia (Utilidad)",
            data: utilidadData,
            color: '#10b981' // Esmeralda
        }
    ];
    this.chartOptions = { ...this.chartOptions }; // Forzar reactividad
},

        renderChart() {
            // Cambiar el tipo de gráfico al valor seleccionado
            this.chartOptions.chart.type = this.chartType;

            // Actualizar los datos de la gráfica
            this.chartOptions = { ...this.chartOptions };
        },
        busquedaAnio(anio) {
            this.anioSeleccionado = anio;
            this.obtenerTotalesMeses(anio); // Refrescar los datos cuando se cambia el año
        }
    },
};
</script>

<style scoped>
  .container {
    max-width: 800px;
    margin: auto;
  }
</style>
