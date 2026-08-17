<template>
    <section class="hero is-fullheight login-bg">
        <div class="hero-body">
            <div class="container">
                <div class="columns is-centered">
                    <div class="column is-5-tablet is-4-desktop is-3-widescreen">
                        <div class="box glass login-card">
                            <div class="has-text-centered mb-5">
                                <img src="@/assets/vida.png" width="180" class="login-logo">
                                <h1 class="title is-4 mt-4">Bienvenido</h1>
                                <p class="subtitle is-6">Ingresa tus credenciales</p>
                            </div>

                            <b-field label="Usuario">
                                <b-input 
                                    icon="account" 
                                    placeholder="Nombre de usuario" 
                                    v-model="usuario.usuario"
                                    size="is-medium"
                                ></b-input>
                            </b-field>

                            <b-field label="Contraseña">
                                <b-input 
                                    type="password"
                                    placeholder="••••••••"
                                    v-model="usuario.password"
                                    password-reveal
                                    size="is-medium"
                                    @keyup.native.enter="iniciarSesion"
                                ></b-input>
                            </b-field>

                            <b-button 
                                type="is-primary" 
                                size="is-medium" 
                                icon-left="login" 
                                expanded 
                                @click="iniciarSesion"
                                class="mt-4"
                                :loading="cargando"
                            >
                                Entrar al Sistema
                            </b-button>
                        </div>
                        
                        <div v-if="informacionNegocio" class="has-text-centered mt-6 business-info">
                            <h2 class="title is-5 has-text-white">{{ informacionNegocio.nombre }}</h2>
                            <p class="has-text-white-ter">Tel: {{ informacionNegocio.telefono }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script>
    import HttpService from '../../Servicios/HttpService'
    import AyudanteSesion from '../../Servicios/AyudanteSesion'

    export default {
        name: "InicioSesion",
        
        data:()=>({
            usuario: {
                usuario: "",
                password: ""
            },
            cargando: false,
            informacionNegocio: null
        }),

        mounted(){
            this.obtenerInformacionLocal()
            this.informacionNegocio = AyudanteSesion.obtenerDatosNegocio()
        },

        methods:{
            iniciarSesion(){
                if(!this.usuario.usuario || !this.usuario.password) {
                    this.$buefy.toast.open({
                        type: 'is-warning',
                        message: 'Completa todos los campos.'
                    });
                    return;
                }

                this.cargando = true;
                let payload = {
                    accion: 'iniciar_sesion',
                    usuario: this.usuario
                }

                HttpService.obtenerConConsultas('usuarios.php', payload)
                .then(resultado => {
                    this.cargando = false;
                    if (!resultado || !resultado.estado || !resultado.usuario.rol) {
                        this.$buefy.toast.open({
                            type: 'is-danger',
                            message: 'Usuario o contraseña incorrectos.'
                        });
                        return
                    }

                    localStorage.setItem('usuario', JSON.stringify(resultado.usuario));
                    this.$buefy.toast.open({
                        type: 'is-success',
                        message: 'Bienvenido, ' + resultado.usuario.usuario
                    });

                    if (this.$route.name !== 'InicioComponent') {
                        this.$router.push({ name: 'InicioComponent' }).catch(err => {
                            if (err.name !== 'NavigationDuplicated') throw err;
                        });
                    }
                    this.$emit("login", resultado);
                })
                .catch(error => {
                    this.cargando = false;
                    console.error('Error en la autenticación:', error);
                    this.$buefy.toast.open({
                        type: 'is-danger',
                        message: 'Error de conexión con el servidor.'
                    });
                });
            },

            obtenerInformacionLocal(){
                HttpService.obtenerConConsultas('ajustes.php',{
                    accion: 'obtener'
                })
                .then(resultado =>{
                    AyudanteSesion.establecerDatosNegocio(resultado)
                })
            }
        }
    }
</script>

<style scoped>
.login-bg {
    background: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #ec4899 100%);
    background-size: 400% 400%;
    animation: gradientBG 15s ease infinite;
}

@keyframes gradientBG {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

.login-card {
    padding: 2.5rem !important;
    border: none !important;
}

.login-logo {
    transition: transform 0.5s ease;
}

.login-logo:hover {
    transform: rotate(5deg) scale(1.05);
}

.business-info {
    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

/* Glassmorphism overrides for login */
.glass.login-card {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(20px);
}

.dark .glass.login-card {
    background: rgba(15, 23, 42, 0.8);
}
</style>