<template>
    <section class="box">
        <b-field label="Nombre del proveedor" expanded>
            <b-input placeholder="Nombre del proveedor" v-model="proveedor.nombre"></b-input>
        </b-field>

        <b-field grouped group-multiline>
            <b-field label="Persona de contacto" expanded>
                <b-input placeholder="Nombre del contacto" v-model="proveedor.contacto"></b-input>
            </b-field>
            <b-field label="Teléfono" expanded>
                <b-input type="tel" icon="phone" placeholder="Teléfono" v-model="proveedor.telefono"></b-input>
            </b-field>
            <b-field label="Email" expanded>
                <b-input type="email" icon="email" placeholder="correo@ejemplo.com" v-model="proveedor.email"></b-input>
            </b-field>
        </b-field>

        <b-field label="Dirección">
            <b-input type="textarea" placeholder="Dirección del proveedor" v-model="proveedor.direccion"></b-input>
        </b-field>

        <div class="buttons has-text-centered">
            <b-button type="is-primary" size="is-large" icon-left="check" @click="registrar">Guardar</b-button>
            <b-button type="is-dark" size="is-large" icon-left="cancel" tag="router-link"
                to="/proveedores">Cancelar</b-button>
        </div>

        <errores-component :errores="mensajesError" v-if="mensajesError.length > 0"></errores-component>
    </section>
</template>
<script>
import ErroresComponent from '../Extras/ErroresComponent'
export default {
    name: "FormProveedor",
    props: ['proveedorProp'],
    components: { ErroresComponent },

    data: () => ({
        proveedor: {
            nombre: "",
            contacto: "",
            telefono: "",
            email: "",
            direccion: ""
        },
        mensajesError: []
    }),

    mounted() {
        if (this.proveedorProp && this.proveedorProp.id) {
            this.proveedor = { ...this.proveedorProp }
        }
    },

    methods: {
        validar() {
            this.mensajesError = []
            if (!this.proveedor.nombre.trim()) {
                this.mensajesError.push("Debes colocar el nombre del proveedor")
            }
            return this.mensajesError.length === 0
        },

        registrar() {
            if (!this.validar()) return
            this.$emit("registrado", this.proveedor)
        }
    }
}
</script>
