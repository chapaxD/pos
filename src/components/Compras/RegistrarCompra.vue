<template>
    <section>
        <p class="title is-1">Registrar Compra</p>
        <b-breadcrumb align="is-left">
            <b-breadcrumb-item tag='router-link' to="/">Inicio</b-breadcrumb-item>
            <b-breadcrumb-item tag='router-link' to="/compras">Compras</b-breadcrumb-item>
            <b-breadcrumb-item active>Nueva compra</b-breadcrumb-item>
        </b-breadcrumb>

        <div class="box">
            <!-- Selección de proveedor -->
            <b-field label="Proveedor" expanded>
                <b-autocomplete
                    v-model="proveedorNombre"
                    placeholder="Buscar proveedor por nombre..."
                    :data="proveedoresFiltrados"
                    field="nombre"
                    @input="buscarProveedor"
                    @select="seleccionarProveedor"
                    size="is-medium"
                    icon="store"
                    rounded
                >
                </b-autocomplete>
            </b-field>

            <!-- Productos a agregar -->
            <b-field label="Buscar producto" expanded class="mt-4">
                <b-autocomplete
                    v-model="productoBusqueda"
                    placeholder="Escribe el nombre o código del producto..."
                    :data="productosFiltrados"
                    field="nombre"
                    @input="buscarProductos"
                    @select="agregarProducto"
                    size="is-medium"
                    icon="barcode"
                    rounded
                >
                </b-autocomplete>
            </b-field>

            <mensaje-inicial :titulo="'No has agregado productos'" 
                :subtitulo="'Busca y selecciona productos para registrar la compra'"
                v-if="productos.length < 1" />

            <!-- Tabla de productos agregados -->
            <div v-if="productos.length > 0">
                <b-table :data="productos" hoverable class="mt-4">
                    <b-table-column field="codigo" label="Código" v-slot="props">
                        {{ props.row.codigo }}
                    </b-table-column>
                    <b-table-column field="nombre" label="Producto" v-slot="props">
                        <span class="has-text-weight-bold">{{ props.row.nombre }}</span>
                    </b-table-column>
                    <b-table-column field="precioCompra" label="Precio Compra" v-slot="props">
                        <b-input type="number" step="any" v-model="props.row.precioCompra" min="0" size="is-small" style="width: 120px"></b-input>
                    </b-table-column>
                    <b-table-column field="cantidad" label="Cantidad" v-slot="props">
                        <b-numberinput min="1" v-model="props.row.cantidad" size="is-small" style="width: 130px"></b-numberinput>
                    </b-table-column>
                    <b-table-column field="subtotal" label="Subtotal" v-slot="props">
                        <span class="has-text-weight-bold">Bs. {{ (props.row.precioCompra * props.row.cantidad).toFixed(2) }}</span>
                    </b-table-column>
                    <b-table-column label="Quitar" v-slot="props">
                        <b-button type="is-danger" icon-left="delete" size="is-small" @click="quitarProducto(props.row.id)"></b-button>
                    </b-table-column>
                </b-table>

                <!-- Total y observación -->
                <div class="box glass mt-4">
                    <b-field label="Observación">
                        <b-input type="textarea" v-model="observacion" placeholder="Notas sobre esta compra (opcional)"></b-input>
                    </b-field>
                    <div class="is-flex is-justify-content-space-between is-align-items-center mt-3">
                        <p class="title is-3 mb-0">Total: <span class="has-text-success">Bs. {{ totalCompra.toFixed(2) }}</span></p>
                        <div class="buttons">
                            <b-button type="is-success" size="is-large" icon-left="check" @click="registrarCompra" :disabled="!proveedorSeleccionado || productos.length === 0">
                                Registrar Compra
                            </b-button>
                            <b-button type="is-danger" size="is-large" icon-left="cancel" @click="cancelar">Cancelar</b-button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <b-loading :is-full-page="true" v-model="cargando" :can-cancel="false"></b-loading>
    </section>
</template>
<script>
    import MensajeInicial from '../Extras/MensajeInicial'
    import HttpService from '../../Servicios/HttpService'

    export default {
        name: "RegistrarCompra",
        components: { MensajeInicial },

        data:()=>({
            cargando: false,
            proveedorNombre: '',
            proveedorSeleccionado: null,
            proveedores: [],
            productoBusqueda: '',
            productosEncontrados: [],
            productos: [],
            observacion: ''
        }),

        computed: {
            proveedoresFiltrados() {
                return this.proveedores.filter(p => 
                    p.nombre.toLowerCase().indexOf(this.proveedorNombre.toLowerCase()) >= 0
                )
            },
            productosFiltrados() {
                return this.productosEncontrados.filter(p => 
                    p.nombre.toLowerCase().indexOf(this.productoBusqueda.toLowerCase()) >= 0 ||
                    p.codigo.indexOf(this.productoBusqueda) >= 0
                )
            },
            totalCompra() {
                return this.productos.reduce((sum, p) => sum + (parseFloat(p.precioCompra) * parseInt(p.cantidad)), 0)
            }
        },

        methods: {
            buscarProveedor() {
                if(this.proveedorNombre.length < 1) return
                HttpService.obtenerConConsultas('proveedores.php', {
                    accion: 'buscar',
                    nombre: this.proveedorNombre
                })
                .then(proveedores => {
                    this.proveedores = proveedores
                })
            },

            seleccionarProveedor(proveedor) {
                if(!proveedor) return
                this.proveedorSeleccionado = proveedor
                this.proveedorNombre = proveedor.nombre
            },

            buscarProductos() {
                if(this.productoBusqueda.length < 1) return
                HttpService.obtenerConConsultas('productos.php', {
                    accion: 'obtener_nombre_codigo',
                    producto: this.productoBusqueda
                })
                .then(productos => {
                    this.productosEncontrados = productos
                })
            },

            agregarProducto(producto) {
                if(!producto) return
                const existe = this.productos.find(p => p.id === producto.id)
                if(existe) {
                    this.$buefy.toast.open({
                        type: 'is-warning',
                        message: 'El producto ya está en la lista.'
                    })
                    return
                }
                this.productos.push({
                    id: producto.id,
                    codigo: producto.codigo,
                    nombre: producto.nombre,
                    precioCompra: parseFloat(producto.precioCompra) || 0,
                    cantidad: 1
                })
                this.productoBusqueda = ''
            },

            quitarProducto(id) {
                this.productos = this.productos.filter(p => p.id !== id)
            },

            registrarCompra() {
                if(!this.proveedorSeleccionado) {
                    this.$buefy.toast.open({ type: 'is-danger', message: 'Debes seleccionar un proveedor.' })
                    return
                }
                if(this.productos.length === 0) {
                    this.$buefy.toast.open({ type: 'is-danger', message: 'Debes agregar al menos un producto.' })
                    return
                }

                const idUsuario = parseInt(localStorage.getItem('id')) || 1

                this.cargando = true
                HttpService.registrar('compras.php', {
                    accion: 'registrar',
                    compra: {
                        total: this.totalCompra,
                        idProveedor: this.proveedorSeleccionado.id,
                        idUsuario: idUsuario,
                        observacion: this.observacion,
                        productos: this.productos.map(p => ({
                            id: p.id,
                            cantidad: p.cantidad,
                            precioCompra: p.precioCompra
                        }))
                    }
                })
                .then(resultado => {
                    this.cargando = false
                    if(resultado) {
                        this.$buefy.toast.open({
                            type: 'is-success',
                            message: 'Compra registrada. Stock y costo promedio actualizados.'
                        })
                        this.$router.push('/compras')
                    }
                })
                .catch(() => {
                    this.cargando = false
                    this.$buefy.toast.open({
                        type: 'is-danger',
                        message: 'Error al registrar la compra.'
                    })
                })
            },

            cancelar() {
                this.$router.push('/compras')
            }
        }
    }
</script>
