<template>
    <footer class="footer premium-footer glass mt-4">
        <div class="container">
            <div class="columns is-vcentered is-multiline">
                <div class="column is-12-tablet is-4-desktop">
                    <div class="footer-section has-text-centered-mobile">
                        <p class="title is-6 mb-1">{{ negocio.nombre || 'Mi Negocio' }}</p>
                        <p class="is-size-7 has-text-grey-light footer-contact">
                            <b-icon icon="phone" size="is-small" class="mr-1"></b-icon>
                            <span>{{ negocio.telefono || 'Sin teléfono' }}</span>
                        </p>
                    </div>
                </div>
                <div class="column is-12-tablet is-4-desktop has-text-centered">
                    <div class="brand-signature mt-2-mobile">
                        <span class="has-text-grey-light is-size-7 is-uppercase letter-spacing-1" style="font-size: 0.65rem !important;">Desarrollado por</span>
                        <p class="is-size-6 has-text-weight-bold gradient-text">RogerAndiaDev</p>
                    </div>
                </div>
                <div class="column is-12-tablet is-4-desktop">
                    <div class="has-text-right-desktop has-text-centered-mobile mt-4-mobile">
                        <p class="is-size-7 has-text-grey-light mb-2">
                            &copy; {{ currentYear }} Todos los derechos reservados.
                        </p>
                        <div class="tags-container">
                            <span class="tag is-primary is-light has-text-weight-bold">v2.0 Premium</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
</template>

<script>
import AyudanteSesion from '../../Servicios/AyudanteSesion'

export default {
    name: 'PiePaginaComponent',
    data: () => ({
        negocio: {
            nombre: '',
            telefono: ''
        },
        currentYear: new Date().getFullYear()
    }),
    mounted() {
        this.cargarDatosNegocio();
    },
    methods: {
        cargarDatosNegocio() {
            const datos = AyudanteSesion.obtenerDatosNegocio();
            if (datos) {
                this.negocio = datos;
            }
        }
    }
}
</script>

<style scoped>
.premium-footer {
    padding: 1rem 1.5rem;
    margin-top: auto;
    border-top: 1px solid var(--glass-border);
}

.brand-signature {
    padding: 0.5rem;
}

.gradient-text {
    background: linear-gradient(135deg, var(--primary) 0%, #a855f7 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* Glassmorphism adjustment for footer */
.glass.premium-footer {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
}

@media screen and (max-width: 768px) {
    .premium-footer {
        padding-bottom: 5rem; /* Space for mobile floating buttons if any */
    }
}
</style>
