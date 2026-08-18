<template>
  <section class="box">
    <p class="title is-3">Rentabilidad por producto</p>
    <p class="subtitle is-6">La utilidad usa el costo promedio ponderado de las compras registradas antes de cada venta.</p>

    <b-field label="Producto">
      <b-select v-model="selectedProduct" expanded @input="actualizarGrafico">
        <option value="todos">Todos los productos</option>
        <option v-for="(name, id) in articleNames" :key="id" :value="String(id)">{{ name }}</option>
      </b-select>
    </b-field>

    <apexchart v-if="chartSeries.length" type="scatter" height="560" :options="chartOptions" :series="chartSeries" />
    <p v-else>No hay ventas suficientes para calcular la rentabilidad.</p>
  </section>
</template>

<script>
import VueApexCharts from 'vue-apexcharts'
import axios from 'axios'

export default {
  name: 'MesesComponent',
  props: ['mode'],
  components: { apexchart: VueApexCharts },
  data() {
    return {
      inventoryDuration: {},
      profitData: {},
      articleNames: {},
      selectedProduct: 'todos',
      chartSeries: [],
      chartOptions: {
        chart: { type: 'scatter', toolbar: { show: true }, zoom: { enabled: true } },
        title: { text: 'Duración en inventario vs. utilidad', align: 'center' },
        xaxis: { title: { text: 'Duración promedio en inventario (días)' } },
        yaxis: { title: { text: 'Utilidad bruta (Bs.)' }, labels: { formatter: value => `Bs. ${Number(value).toFixed(0)}` } },
        markers: { size: 8 },
        colors: ['#10b981'],
        theme: { mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light') },
        tooltip: {
          custom: ({ seriesIndex, dataPointIndex, w }) => {
            const data = w.config.series[seriesIndex].data[dataPointIndex]
            return `<div style="padding:10px"><strong>${data.productName}</strong><br>
              Duración: ${Math.round(data.x)} días<br>
              Ingresos: Bs. ${data.ingresoTotal.toFixed(2)}<br>
              Costo histórico: Bs. ${data.costoTotal.toFixed(2)}<br>
              Utilidad bruta: Bs. ${data.y.toFixed(2)}<br>
              Margen bruto: ${data.margenRentabilidad.toFixed(2)}%</div>`
          }
        },
        legend: { show: false }
      }
    }
  },
  watch: {
    mode(nuevoModo) {
      this.chartOptions = { ...this.chartOptions, theme: { mode: nuevoModo } }
    }
  },
  mounted() {
    this.obtenerDatos()
  },
  methods: {
    async obtenerDatos() {
      try {
        const respuesta = await axios.post('http://localhost/pos/api/get_inventory_data.php')
        if (respuesta.data.error) return
        this.inventoryDuration = respuesta.data.inventoryDuration || {}
        this.profitData = respuesta.data.profitData || {}
        this.articleNames = respuesta.data.articleNames || {}
        this.actualizarGrafico()
      } catch (error) {
        this.$buefy.toast.open({ type: 'is-danger', message: 'No se pudieron cargar los datos de rentabilidad.' })
      }
    },

    actualizarGrafico() {
      const datos = Object.keys(this.profitData)
        .filter(id => this.selectedProduct === 'todos' || String(id) === this.selectedProduct)
        .map(id => {
          const producto = this.profitData[id]
          const duraciones = this.inventoryDuration[id]?.duraciones || []
          const duracionPromedio = duraciones.length ? duraciones.reduce((suma, valor) => suma + valor, 0) / duraciones.length : 0
          const ingresoTotal = Number(producto.ingresoTotal) || 0
          const costoTotal = Number(producto.costoTotal) || 0
          const utilidad = Number(producto.gananciaTotal) || 0
          return {
            x: duracionPromedio,
            y: utilidad,
            productName: this.articleNames[id] || `Producto #${id}`,
            ingresoTotal,
            costoTotal,
            margenRentabilidad: ingresoTotal > 0 ? (utilidad / ingresoTotal) * 100 : 0
          }
        })
      this.chartSeries = datos.length ? [{ name: 'Productos', data: datos }] : []
    }
  }
}
</script>
