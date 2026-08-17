<template>
    <form>
        <b-field label="Nombre de usuario" >
            <b-input icon="shield-account" type="text" placeholder="Ej. paco" v-model="datosUsuario.usuario"></b-input>
        </b-field>
        <b-field label="Nombre completo" >
            <b-input icon="account" type="text" placeholder="Ej. Francisco Perez" v-model="datosUsuario.nombre"></b-input>
        </b-field>
        <b-field label="Teléfono del usuario" >
            <b-input step="any" icon="phone" type="number" placeholder="Ej. 2311459874" v-model="datosUsuario.telefono"></b-input>
        </b-field>
        <b-field label="Selecciona un Rol" >
            <b-select placeholder="Rol" icon="tag-multiple" v-model="datosUsuario.rol_id">
                <option v-for="rol in rolesLocal" :key="rol.id" :value="rol.id">
                    {{ rol.nombre }}
                </option>
            </b-select>
        </b-field>

        <div class="buttons has-text-centered">
            <b-button type="is-primary" size="is-large" icon-left="check" @click="registrar">Registrar</b-button>
            <b-button type="is-dark" size="is-large" icon-left="cancel" tag="router-link" to="/usuarios">Cancelar</b-button>
        </div>
        <errores-component :errores="mensajesError" v-if="mensajesError.length > 0" />
    </form>
</template>

<script>
import HttpService from '../../Servicios/HttpService';
import Utiles from '../../Servicios/Utiles';
import ErroresComponent from '../Extras/ErroresComponent';

export default {
    name: "FormUsuario",
    props: ["usuario"],  // Ya no necesitas "roles" como prop
    components: { ErroresComponent },

    data() {
        return {
            datosUsuario: {
                usuario: "",
                nombre: "",
                telefono: "",
                rol_id: ""  // inicialización del rol_id
            },
            rolesLocal: [],  // Utiliza rolesLocal como variable local
            mensajesError: []
        };
    },

    mounted() {
        this.obtenerRoles();  // Obtener los roles de la API
        if (this.usuario) {
            this.datosUsuario = this.usuario;  // Rellenar el formulario si hay datos de usuario
        }
    },

    methods: {
        registrar() {
            this.mensajesError = Utiles.validarDatos(this.datosUsuario);
            if (this.mensajesError.length > 0) return;
            this.$emit("registrar", this.datosUsuario);  // Emitir el evento con los datos
            this.datosUsuario = {  // Limpiar los datos después del registro
                usuario: "",
                nombre: "",
                telefono: "",
                rol_id: ""
            };
        },

        obtenerRoles() {
            let payload = {
                accion: 'obtener'  // Acción para obtener los roles
            };
            HttpService.obtenerConConsultas('roles.php', payload)
                .then(roles => {
                    this.rolesLocal = roles;  // Asignar los roles a rolesLocal
                })
                .catch(error => {
                    console.error("Error al obtener roles:", error);
                });
        }
    }
};
</script>
