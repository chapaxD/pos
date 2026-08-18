<template>
  <section class="box">
    <p class="title is-2">Análisis y predicción de ventas</p>
    <p class="subtitle is-6">Ventas mensuales en Bs. El pronóstico se muestra separado de los datos reales.</p>
    <b-button type="is-primary" size="is-medium" class="is-rounded" icon-left="chart-line" @click="cargarDatos" :loading="cargando">Generar predicción</b-button>
    <div v-if="modelo" class="notification is-info is-light mt-4">Modelo utilizado: <strong>{{ modelo }}</strong>. Horizonte: {{ mesesPronostico }} meses.</div>
    <apexchart v-if="series.length" class="mt-4" type="line" height="500" :options="chartOptions" :series="series" />
    <p v-if="!cargando && !series.length" class="mt-4">No hay ventas suficientes para generar el análisis.</p>
  </section>
</template>

<script>
import VueApexCharts from 'vue-apexcharts'
import HttpService from '../../Servicios/HttpService'

export default {
  name: 'AnalisisVentasComponent',
  props: ['mode'],
  components: { apexchart: VueApexCharts },
  data() {
    return {
      cargando: false,
      mesesPronostico: 6,
      modelo: '',
      series: [],
      chartOptions: {
        chart: { id: 'pronostico-ventas', toolbar: { show: true } },
        stroke: { curve: 'smooth', width: [3, 3], dashArray: [0, 6] },
        xaxis: { categories: [] },
        yaxis: { title: { text: 'Ventas (Bs.)' }, labels: { formatter: valor => `Bs. ${Number(valor).toFixed(0)}` } },
        tooltip: { y: { formatter: valor => valor === null ? '' : `Bs. ${Number(valor).toFixed(2)}` } },
        colors: ['#10b981', '#6366f1'],
        theme: { mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light') },
        legend: { position: 'top' }
      }
    }
  },
  watch: {
    mode(nuevoModo) {
      this.chartOptions = { ...this.chartOptions, theme: { mode: nuevoModo } }
    }
  },
  methods: {
    async cargarDatos() {
      this.cargando = true
      try {
        const resultado = await HttpService.obtenerConConsultas('obtener_ventas_productos.php', { accion: 'obtener_ventas' })
        if (!Array.isArray(resultado) || !resultado.length) {
          this.series = []
          return
        }
        const historial = this.completarMeses(resultado)
        const valores = historial.map(item => item.total)
        const usarHoltWinters = valores.length >= 24
        const pronostico = usarHoltWinters ? this.holtWintersAditivo(valores, this.mesesPronostico, 12) : this.mediaMovilPonderada(valores, this.mesesPronostico)
        this.modelo = usarHoltWinters ? 'Holt-Winters (tendencia y estacionalidad anual)' : 'Media móvil ponderada (historial insuficiente para estacionalidad)'
        const etiquetasFuturas = this.siguientesMeses(historial[historial.length - 1].mes, this.mesesPronostico)
        this.chartOptions = { ...this.chartOptions, xaxis: { categories: [...historial.map(item => item.mes), ...etiquetasFuturas] } }
        this.series = [
          { name: 'Ventas reales', data: [...valores, ...Array(this.mesesPronostico).fill(null)] },
          { name: 'Pronóstico', data: [...Array(Math.max(valores.length - 1, 0)).fill(null), valores[valores.length - 1], ...pronostico] }
        ]
      } catch (error) {
        this.series = []
        this.$buefy.toast.open({ type: 'is-danger', message: 'No se pudieron obtener las ventas para el análisis.' })
      } finally {
        this.cargando = false
      }
    },

    completarMeses(registros) {
      const totales = Object.fromEntries(registros.map(item => [item.mes, Number(item.total_ventas) || 0]))
      const meses = Object.keys(totales).sort()
      const inicio = this.fechaMes(meses[0])
      const fin = this.fechaMes(meses[meses.length - 1])
      const resultado = []
      for (let fecha = new Date(inicio); fecha <= fin; fecha.setMonth(fecha.getMonth() + 1)) {
        const mes = this.etiquetaMes(fecha)
        resultado.push({ mes, total: totales[mes] || 0 })
      }
      return resultado
    },

    mediaMovilPonderada(valores, pasos) {
      const datos = [...valores]
      const predicciones = []
      for (let i = 0; i < pasos; i += 1) {
        const recientes = datos.slice(-3)
        const pesos = recientes.length === 1 ? [1] : recientes.length === 2 ? [0.4, 0.6] : [0.2, 0.3, 0.5]
        const prediccion = recientes.reduce((suma, valor, indice) => suma + valor * pesos[indice], 0)
        const valor = Math.max(0, Math.round(prediccion * 100) / 100)
        predicciones.push(valor)
        datos.push(valor)
      }
      return predicciones
    },

    holtWintersAditivo(valores, pasos, periodo) {
      const nivelInicial = valores.slice(0, periodo).reduce((suma, valor) => suma + valor, 0) / periodo
      let nivel = nivelInicial
      let tendencia = (valores.slice(periodo, periodo * 2).reduce((suma, valor) => suma + valor, 0) / periodo - nivelInicial) / periodo
      const estacionalidad = valores.slice(0, periodo).map(valor => valor - nivelInicial)
      const alpha = 0.35
      const beta = 0.15
      const gamma = 0.2
      for (let t = periodo; t < valores.length; t += 1) {
        const indice = t % periodo
        const nivelAnterior = nivel
        nivel = alpha * (valores[t] - estacionalidad[indice]) + (1 - alpha) * (nivel + tendencia)
        tendencia = beta * (nivel - nivelAnterior) + (1 - beta) * tendencia
        estacionalidad[indice] = gamma * (valores[t] - nivel) + (1 - gamma) * estacionalidad[indice]
      }
      return Array.from({ length: pasos }, (_, indice) => Math.max(0, Math.round((nivel + (indice + 1) * tendencia + estacionalidad[(valores.length + indice) % periodo]) * 100) / 100))
    },

    siguientesMeses(ultimoMes, cantidad) {
      const fecha = this.fechaMes(ultimoMes)
      return Array.from({ length: cantidad }, () => {
        fecha.setMonth(fecha.getMonth() + 1)
        return this.etiquetaMes(fecha)
      })
    },

    fechaMes(mes) {
      const [anio, numeroMes] = mes.split('-').map(Number)
      return new Date(anio, numeroMes - 1, 1)
    },

    etiquetaMes(fecha) {
      return `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}`
    }
  }
}
</script>
