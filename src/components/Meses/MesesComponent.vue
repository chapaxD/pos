<template>
   
  <div class="box">
    <!-- Dropdown para seleccionar un producto -->
    <label for="productSelect" class="select-label">Selecciona un Producto</label>
    <select v-model="selectedProduct" @change="updateChartWithSelectedProduct" id="productSelect" class="custom-select">
      <option v-for="(name, index) in articleNames" :key="index" :value="index">
        {{ name }}
      </option>
    </select>
    
    <!-- Gráfico -->
    <apexchart 
      type="scatter" 
      :width="1300" 
      :height="700" 
      :options="chartOptions" 
      :series="chartSeries" 
    />

    <!-- Botón para mostrar/ocultar las predicciones -->
    <b-button type="is-primary" size="is-medium" class="is-rounded" icon-left="plus" @click="togglePredictions">
      {{ predictionsVisible ? "Ocultar Predicciones" : "Mostrar Predicciones" }}
		</b-button>
    
  </div>

</template>

<script>
import VueApexCharts from 'vue-apexcharts';
import * as tf from '@tensorflow/tfjs';
import axios from 'axios';

export default {
  props: ['mode'],
  components: {
    apexchart: VueApexCharts,
  },
  data() {
    return {
      inventoryDuration: {},
      profitData: {},
      salesData: {},
      articleNames: [], // Lista de nombres de productos
      predictionsVisible: false,
      chartSeries: [], // Series de datos para el gráfico
      chartOptions: {
        chart: {
          type: 'scatter',
          height: 600,
          width: '100%',
          align: 'center',
          style: {
            fontSize: '50px', // Aumentamos el tamaño del título
            fontWeight: 'bold',
          },
        },
        theme: {
          mode: this.mode || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light')
        },
        title: {
          text: 'Duración en Inventario vs Rentabilidad',
          align: 'center',
          style: {
            fontSize: '24px', // Aumentamos el tamaño del título
            fontWeight: 'bold',
          },
        },
    xaxis: {
    title: {
      text: 'Duración Promedio en Inventario (días)',
      style: {
        fontSize: '18px', // Aumentamos el tamaño de la fuente del título del eje X
        fontWeight: 'bold',
      },
    },
    labels: {
      style: {
        fontSize: '14px', // Aumentamos el tamaño de las etiquetas del eje X
      },
    },
  }, 
  yaxis: {
    title: {
      text: 'Rentabilidad (Profit)',
      style: {
        fontSize: '18px', // Aumentamos el tamaño de la fuente del título del eje Y
        fontWeight: 'bold',
      },
    },
    markers: {
  size: 10,
  colors: ['#008FFB'],
  shape: "circle",
  hover: {
    size: 15,
  },
  discrete: [
    {
      seriesIndex: 0,
      dataPointIndex: 0,
      fillColor: "#00E396",
      strokeColor: "#00E396",
      size: 12,
    },
  ],
},

    labels: {
      style: {
        fontSize: '14px', // Aumentamos el tamaño de las etiquetas del eje Y
      },
    },
  },
  tooltip: {
  custom: function({ seriesIndex, dataPointIndex, w }) {
    const data = w.config.series[seriesIndex].data[dataPointIndex];
    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#f8fafc' : '#1e293b';
    const bgColor = isDark ? '#1e293b' : '#ffffff';
    return `
      <div style="font-size: 14px; padding: 10px; border: 1px solid var(--border); background-color: ${bgColor}; color: ${textColor}; border-radius: 8px;">
        <strong style="font-size: 16px;">Producto: ${data.productName || "Sin Nombre"}</strong><br>
        <strong>Duración:</strong> ${Math.round(data.x)} días<br>
        <strong>Margen Rentabilidad Bruta:</strong> ${data.margenRentabilidad}%<br>
        <strong>Rentabilidad Ajustada:</strong> ${data.rentabilidadAjustada}%<br>
        <strong>Estado:</strong> <span style="color: ${data.rentability === "Rentable" ? "green" : "red"};">${data.rentability}</span><br>
        <strong>Beneficio Total:</strong> $${Math.round(data.y)}
      </div>
    `;
    },
  },
  legend: {
    position: 'top',
    horizontalAlign: 'center',
    fontSize: '16px', // Aumentamos el tamaño de la fuente de la leyenda
  },
  markers: {
    size: 12, // Aumentamos el tamaño de los puntos en el gráfico
  },
      },
      selectedProduct: null, // Producto seleccionado
    };
  },
  watch: {
    mode(newVal) {
      this.chartOptions.theme.mode = newVal;
      this.chartOptions = { ...this.chartOptions };
    }
  },
  methods: {
    async fetchData() {
      try {
        const response = await axios.post("http://localhost/pos/api/get_inventory_data.php");
        const { inventoryDuration, profitData, salesData, articleNames } = response.data;
        this.inventoryDuration = inventoryDuration;
        this.profitData = profitData;
        this.salesData = salesData;
        this.articleNames = articleNames;
        this.selectedProduct = Object.keys(articleNames)[0]; // Selecciona el primer producto por defecto
        this.main(true); // Inicializa el gráfico con predicciones
      } catch (error) {
        console.error("Error al obtener los datos de la API:", error);
      }
    },

    calculateAverageDuration(data) {
      const result = {};
      for (const article in data) {
        const durations = data[article]?.duraciones || [];
        result[article] = durations.length
          ? durations.reduce((a, b) => a + b, 0) / durations.length
          : 0;
      }
      return result;
    },

    prepareCombinedData(inventoryDuration, profitData, selectedProduct) {
    const avgDurations = this.calculateAverageDuration(inventoryDuration);
    const rentabilityThreshold = 10; // Umbral de rentabilidad mínima en porcentaje
    const dailyCostFactor = 0.005; // Define el costo diario como % del precio de compra 

    return Object.keys(avgDurations).map(article => {
      const price = profitData[article]?.price || 0; // Precio unitario de venta
      const quantity = profitData[article]?.quantity || 0; // Cantidad vendida
      const costoTotal = profitData[article]?.costoTotal || 0; // Costo total de adquisición
      const avgDuration = avgDurations[article] || 0; // Duración promedio en inventario

      const unitCost = costoTotal / (quantity || 1); // Costo unitario
      const totalProfit = (price - unitCost) * quantity; // Beneficio real (ganancia)

      // Calcular margen de rentabilidad bruta (%)
      const margenRentabilidad = price > 0
        ? ((totalProfit) / (price * quantity)) * 100
        : 0;

      // Calcular impacto del tiempo en inventario
      const tiempoImpacto = avgDuration * dailyCostFactor * costoTotal;

      // Calcular rentabilidad ajustada
      const rentabilidadAjustada = margenRentabilidad - tiempoImpacto;

      // Determinar si es rentable
      const isRentable = rentabilidadAjustada > rentabilityThreshold ? "Rentable" : "No Rentable";

      return {
        x: avgDuration, // Tiempo promedio en inventario (días)
        y: totalProfit, // Beneficio real
        rentability: isRentable,
        productName: this.articleNames[article],
        margenRentabilidad: margenRentabilidad.toFixed(2), // Margen bruto
        rentabilidadAjustada: rentabilidadAjustada.toFixed(2), // Rentabilidad ajustada
      };
    }).filter(data => data.productName === this.articleNames[selectedProduct]); // Filtra por el producto seleccionado
  },

  async predictData(inventoryDuration, profitData, selectedProduct) {
  const avgDurations = this.calculateAverageDuration(inventoryDuration);
  const articles = selectedProduct ? [selectedProduct] : Object.keys(avgDurations);

  const xData = articles.map(article => avgDurations[article] || 0);
  const yData = articles.map(article => {
    const price = profitData[article]?.price || 0;
    const quantity = profitData[article]?.quantity || 0;
    const costoTotal = profitData[article]?.costoTotal || 0;
    const unitCost = costoTotal / (quantity || 1);
    return (price - unitCost) * quantity;
  });

  if (xData.length === 0) return [];

  // 1. Normalización de Datos
  const xMax = Math.max(...xData, 1);
  const yMax = Math.max(...yData.map(Math.abs), 1);
  
  const xTensor = tf.tensor2d(xData.map(x => x / xMax), [xData.length, 1]);
  const yTensor = tf.tensor2d(yData.map(y => y / yMax), [yData.length, 1]);

  // 2. Arquitectura de Red Neuronal Profunda (No lineal)
  const model = tf.sequential();
  model.add(tf.layers.dense({ inputShape: [1], units: 32, activation: 'relu' }));
  model.add(tf.layers.dense({ units: 16, activation: 'relu' }));
  model.add(tf.layers.dense({ units: 1 })); // Salida lineal para permitir beneficios negativos si existen
  
  model.compile({ optimizer: tf.train.adam(0.01), loss: 'meanSquaredError' });

  // 3. Entrenamiento Intensivo
  await model.fit(xTensor, yTensor, { epochs: 200, verbose: 0 });

  const predictions = [];
  const currentDate = new Date();
  
  // 4. Generar Predicciones para duraciones de 30 a 180 días
  for (let i = 1; i <= 6; i++) {
    const futureDays = i * 30;
    const futureDate = new Date(currentDate);
    futureDate.setMonth(currentDate.getMonth() + i);
    
    // Predicción normalizada
    const predictionTensor = model.predict(tf.tensor2d([futureDays / xMax], [1, 1]));
    const predArray = await predictionTensor.array();
    
    // Des-normalización
    const adjustedProfit = predArray[0][0] * yMax;

    // Umbral de rentabilidad lógica
    const isRentable = adjustedProfit > 100;

    predictions.push({
      x: futureDays,
      y: adjustedProfit,
      date: futureDate.toISOString().split('T')[0],
      productName: selectedProduct,
      rentability: isRentable ? 'Rentable' : 'No Rentable',
      margenRentabilidad: ((adjustedProfit / yMax) * 100).toFixed(2), // Valor relativo
      rentabilidadAjustada: (adjustedProfit / 10).toFixed(2)
    });
    
    predictionTensor.dispose();
  }

  // Limpieza de tensores
  tf.dispose([xTensor, yTensor]);
  
  return predictions;
},

    async main(predict = false) {
      const combinedData = this.prepareCombinedData(this.inventoryDuration, this.profitData, this.selectedProduct);

      this.chartSeries = [
        {
          name: this.articleNames[this.selectedProduct],
          data: combinedData,
        },
      ];

      if (predict && this.predictionsVisible) {
        const predictions = await this.predictData(this.inventoryDuration, this.profitData, this.selectedProduct);
        if (predictions.length) {
          this.chartSeries.push({
            name: `Predicciones para ${this.articleNames[this.selectedProduct]}`,
            data: predictions,
          });
        }
      }
    },

    togglePredictions() {
      this.predictionsVisible = !this.predictionsVisible;
      this.main(true); // Refresca el gráfico con/ sin predicciones
    },

    updateChartWithSelectedProduct() {
      this.main(true); // Refresca el gráfico con predicciones para el producto seleccionado
    },
  },
  mounted() {
    this.fetchData();
  },
};
</script>
<style scoped>
.custom-select {
  width: 250px;
  padding: 10px;
  font-size: 16px;
  background-color: #f4f4f4;
  border: 1px solid #ddd;
  border-radius: 5px;
  outline: none;
  transition: all 0.3s ease;
}