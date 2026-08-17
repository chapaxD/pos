<template>
  <div>
  <div class = "box">
    <p class="title is-2">Análisis y predicción de ventas </p>

    <!-- Botón para cargar los datos -->
    <b-button type="is-primary" size="is-medium" class="is-rounded" icon-left="plus" @click="cargarTotalesPorMes">
			Generar Prediccion
		</b-button>
    <br>
     <!-- Selector para el tipo de gráfico -->
     <div class="field mt-4">
        <label class="label">Selecciona el tipo de gráfico:</label>
        <div class="control">
          <div class="select">
            <select v-model="chartType">
              <option value="line">Línea</option>
              <option value="bar">Barras</option>
              <option value="area">Área</option>
              <option value="radar">Radar</option>
              <option value="heatmap">Mapa de Calor</option>
              <option value="scatter">dispersión</option>
            </select>
          </div>
        </div>
      </div>
    <!-- Componente de gráfico de ApexCharts -->
    <apexchart
      v-if="totalesMeses.length > 0"
      :type="chartType"
      height="600"
      :options="chartOptions"
      :series="chartSeries"
    ></apexchart>

    <!-- Mensaje cuando no hay datos -->
     <h1 class="b">En este módulo verificamos la variación de las ventas realizadas en meses anteriores y, de igual modo, tenemos los datos de los próximos meses. La cantidad predicha nos permite calcular si alcanzaremos buenos niveles de venta o no.</h1>
    <p v-if="totalesMeses.length === 0">No se encontraron datos de ventas para mostrar.</p>
  </div>
</div>
</template>

<script>
import VueApexCharts from "vue-apexcharts";  // Para Vue 3.x
import * as tf from '@tensorflow/tfjs';  // Importar TensorFlow.js
import HttpService from '../../Servicios/HttpService';

export default {
  props: ['mode'],
  components: {
    apexchart: VueApexCharts,
  },
  data() {
    return {
      totalesMeses: [], // Aquí se guardarán los totales por mes recibidos de la API
      salesData: {},  // Aquí se guardarán los datos procesados para las predicciones
      chartType: "line", // Controla el tipo de gráfico
      chartOptions: {
        chart: {
          id: 'sales-chart',
        },
        theme: {
          mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
        },
        xaxis: {
          type: 'category',  // Usar tipo categoría para los meses
        },
        yaxis: {
          title: {
            text: 'Ventas',
          },
        },
      },
      chartSeries: [],  // Datos para las series del gráfico
    };
  },
  watch: {
    mode(newVal) {
      this.chartOptions.theme.mode = newVal;
      this.chartOptions = { ...this.chartOptions };
    }
  },
  methods: {
    // Método para cargar los totales por mes desde la API
    cargarTotalesPorMes() {
      // Llamada a la API con los parámetros adecuados
      HttpService.obtenerConConsultas('obtener_ventas_productos.php', {
        accion: 'obtener_ventas',
        anioSeleccionado: '2023', // Cambia esto por el año que necesitas
      }).then(resultado => {
        console.log('Resultado recibido de la API:', resultado); // Verifica qué datos se reciben

        // Verificar que los datos recibidos son válidos
        if (Array.isArray(resultado) && resultado.length > 0) {
          this.totalesMeses = resultado;  // Guardar los totales por mes
          this.salesData = this.formatearDatosParaPredicciones(resultado); // Formatear los datos para las predicciones
          this.mostrarGrafico();  // Mostrar el gráfico
          this.generarPredicciones();  // Generar las predicciones
        } else {
          console.error('Los datos recibidos no tienen el formato esperado o están vacíos');
        }
      }).catch(error => {
        console.error("Error al obtener los totales por mes:", error);
      });
    },

    // Método para formatear los datos recibidos de la API para predicciones y gráfico
    formatearDatosParaPredicciones(data) {
      let ventasPorMes = {};

      // Organizar los datos por mes y producto
      data.forEach((registro) => {
        const { mes, nombre_producto, cantidad_vendida } = registro;
        if (!ventasPorMes[mes]) {
          ventasPorMes[mes] = {};
        }
        ventasPorMes[mes][nombre_producto] = cantidad_vendida;
      });

      console.log("Datos formateados para las predicciones:", ventasPorMes);  // Verifica los datos formateados

      return ventasPorMes;
    },

    // Método para preparar los datos para el gráfico
    mostrarGrafico() {
      const { labels, dataset } = this.prepararDatos(this.salesData);

      console.log("Datos para el gráfico:", dataset);  // Verifica los datos para el gráfico

      this.chartSeries = dataset;  // Asignar los datos de las series al gráfico
      this.chartOptions = {
        chart: {
          id: "sales-chart",
        },
        xaxis: {
          categories: labels,  // Asignar las etiquetas del eje X (meses)
        },
        theme: {
          mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
        },
        yaxis: {
          title: {
            text: "Ventas",
          },
        },
      };
    },

    // Método para preparar los datos para el gráfico y las predicciones
    prepararDatos(data) {
      const labels = Object.keys(data).sort();  // Ordenar por mes
      const articles = [
        ...new Set(labels.flatMap((month) => Object.keys(data[month]))),
      ];

      const dataset = articles.map((article) => {
        return {
          name: article,
          data: labels.map((month) => data[month][article] || 0),
        };
      });

      return { labels, dataset };
    },

// Método para generar predicciones usando TensorFlow.js
  // Método para generar predicciones usando TensorFlow.js
 // Método para generar predicciones usando TensorFlow.js
async generarPredicciones() {
  const labels = Object.keys(this.salesData).sort();
  const dataset = this.prepararDatos(this.salesData).dataset;
  if (dataset.length === 0) return;

  // 1. Preparación y Normalización Profesional
  const labelsNumericos = labels.map((_, index) => index);
  const ysData = labelsNumericos.map((_, i) => dataset.map(d => Number(d.data[i]) || 0));
  
  // Encontrar el valor máximo para normalizar (evita que la red se sature)
  const maxVal = Math.max(...ysData.flat(), 1); 
  const ysDataNormalized = ysData.map(row => row.map(val => val / maxVal));

  // 2. Arquitectura de Red Optimizada
  const model = tf.sequential();
  model.add(tf.layers.dense({ units: 128, inputShape: [1], activation: "relu" }));
  model.add(tf.layers.dense({ units: 128, activation: "relu" }));
  model.add(tf.layers.dropout({ rate: 0.1 })); // Reducido para mejor ajuste en pocos datos
  model.add(tf.layers.dense({ units: 64, activation: "relu" }));
  // Capa de salida con activación 'relu' para asegurar resultados no negativos
  model.add(tf.layers.dense({ units: dataset.length, activation: 'relu' })); 
  
  model.compile({ optimizer: tf.train.adam(0.01), loss: "meanSquaredError" });

  const xs = tf.tensor2d(labelsNumericos.map((i) => [i]), [labelsNumericos.length, 1]);
  const ys = tf.tensor2d(ysDataNormalized, [labelsNumericos.length, dataset.length]);

  try {
    // 3. Entrenamiento con monitoreo
    await model.fit(xs, ys, {
      epochs: 800,
      callbacks: tf.callbacks.earlyStopping({ monitor: "loss", patience: 30 }),
    });

    // 4. Generación de Predicciones y Des-normalización
    const nextIndices = [...Array(6).keys()].map(i => [i + labelsNumericos.length]);
    const futureX = tf.tensor2d(nextIndices, [6, 1]);
    const predictionsNormalized = model.predict(futureX);
    const predsArrayNormalized = await predictionsNormalized.array();

    // Volver a la escala original (Des-normalización)
    const predsArray = predsArrayNormalized.map(row => row.map(val => Math.round(val * maxVal)));

    const futureLabels = Array.from({ length: 6 }, (_, i) => {
      const date = new Date();
      date.setMonth(date.getMonth() + i + 1); // Empezar en el mes siguiente
      return date.toISOString().substring(0, 7);
    });

    const futureDataset = dataset.map((d, index) => {
      const predData = predsArray.map((p) => p[index]);
      return {
        ...d,
        data: [...d.data, ...predData],
      };
    });

    // 5. Actualización Visual UI
    this.chartSeries = futureDataset;
    this.chartOptions = {
      ...this.chartOptions,
      xaxis: {
        ...this.chartOptions.xaxis,
        categories: [...labels, ...futureLabels],
      }
    };

  } catch (error) {
    console.error("Error en el motor de IA:", error);
  } finally {
    // Liberar memoria de tensores
    tf.dispose([xs, ys]);
  }
}

  },
};
</script>