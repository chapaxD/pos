<template>
    <section>
        <p class="title is-1">Agregar Proveedor</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item tag='router-link' to="/proveedores">Proveedores</b-breadcrumb-item>
            <b-breadcrumb-item active>Agregar proveedor</b-breadcrumb-item>
        </b-breadcrumb>
        <form-proveedor @registrado="onRegistrado" :proveedorProp="{}"/>
        <b-loading :is-full-page="true" v-model="cargando" :can-cancel="false"></b-loading>
    </section>
</template>
<script>
    import FormProveedor from './FormProveedor.vue'
    import HttpService from '../../Servicios/HttpService'

    export default {
        name: "AgregarProveedor",
        components: { FormProveedor },
        data:()=>({
            cargando: false
        }),
        methods: {
            onRegistrado(proveedor) {
                this.cargando = true
                HttpService.registrar("proveedores.php", {
                    accion: 'registrar',
                    proveedor: proveedor
                })
                .then(registrado => {
                    this.cargando = false
                    if(registrado) {
                        this.$buefy.toast.open({
                            type: 'is-success',
                            message: 'Proveedor registrado con éxito.'
                        })
                        this.$router.push('/proveedores')
                    }
                })
                .catch(() => {
                    this.cargando = false
                    this.$buefy.toast.open({
                        type: 'is-danger',
                        message: 'Error al registrar el proveedor.'
                    })
                })
            }
        }
    }
</script>
