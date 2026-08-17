<template>
    <section>
        <p class="title is-1">Editar Proveedor</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item tag='router-link' to="/proveedores">Proveedores</b-breadcrumb-item>
            <b-breadcrumb-item active>Editar proveedor</b-breadcrumb-item>
        </b-breadcrumb>
        <form-proveedor @registrado="onEditado" v-if="proveedor" :proveedorProp="proveedor"/>
        <b-loading :is-full-page="true" v-model="cargando" :can-cancel="false"></b-loading>
    </section>
</template>
<script>
    import FormProveedor from './FormProveedor.vue'
    import HttpService from '../../Servicios/HttpService'

    export default {
        name: "EditarProveedor",
        components: { FormProveedor },
        data:()=>({
            cargando: false,
            proveedor: null
        }),
        mounted(){
            this.obtenerProveedor()
        },
        methods: {
            obtenerProveedor(){
                this.cargando = true
                HttpService.obtenerConConsultas("proveedores.php", {
                    accion: 'obtener_por_id',
                    id: this.$route.params.id
                })
                .then(proveedor => {
                    this.proveedor = proveedor
                    this.cargando = false
                })
                .catch(() => this.cargando = false)
            },
            onEditado(proveedor) {
                this.cargando = true
                proveedor.id = this.$route.params.id
                HttpService.editar("proveedores.php", {
                    accion: 'editar',
                    proveedor: proveedor
                })
                .then(resultado => {
                    this.cargando = false
                    if(resultado) {
                        this.$buefy.toast.open({
                            type: 'is-success',
                            message: 'Proveedor actualizado con éxito.'
                        })
                        this.$router.push('/proveedores')
                    }
                })
                .catch(() => {
                    this.cargando = false
                    this.$buefy.toast.open({
                        type: 'is-danger',
                        message: 'Error al actualizar el proveedor.'
                    })
                })
            }
        }
    }
</script>
