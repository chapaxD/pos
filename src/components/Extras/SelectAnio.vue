<template>
    <b-field>
        <b-select 
            placeholder="Selecciona el año" 
            v-model="anioActual"
            @change.native="seleccionar">
            <option v-for="anio in anios" :value="anio" :key="anio">
                {{ anio }}
            </option>
        </b-select>
    </b-field>
</template>

<script>
export default {
    name: "SelectAnio",
    props: ["grafica"],

    data() {
        return {
            anioActual: new Date().getFullYear(),
            anios: [],
        };
    },

    mounted() {
        for (let i = 2015; i <= this.anioActual; i++) {
            this.anios.push(i);
        }
    },

    methods: {
        seleccionar() {
            // Emite solo el año seleccionado
            this.$emit("seleccionado", this.anioActual);
        },
    },
};
</script>
