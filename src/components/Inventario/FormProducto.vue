<template>
    <section class="box">
        <b-field grouped group-multiline>
            <b-field label="Código de barras" expanded>
                <b-input type="number" icon="barcode" placeholder="Código de barras" v-model="producto.codigo"></b-input>
            </b-field>
            <b-field label="Nombre" expanded>
                <b-input placeholder="Nombre o descripción del producto" v-model="producto.nombre"></b-input>
            </b-field>
        </b-field>

        <b-field grouped group-multiline>
            <b-field :label="soloCatalogo ? 'Costo de referencia' : 'Precio compra'" expanded>
                <b-input step="any" icon="currency-usd" type="number" placeholder="Precio de compra" v-model="producto.precioCompra" :disabled="producto.costoBloqueado"></b-input>
            </b-field>
            <p v-if="producto.costoBloqueado" class="help is-info mb-3">
                El costo se actualiza al registrar compras o carga inicial. No se puede editar manualmente.
            </p>

            <b-field label="Precio venta" expanded>
                <b-input step="any" icon="currency-usd" type="number" placeholder="Precio de venta" v-model="producto.precioVenta" :min="producto.precioCompra"></b-input>
            </b-field>
            
            <b-field v-if="!soloCatalogo" label="Existencia" expanded>
                <b-numberinput min="1" type="is-info" placeholder="Existencia" v-model="producto.existencia">
                </b-numberinput>
            </b-field>

            <b-field label="Fecha" expanded>
                <b-input type="datetime-local" placeholder="Fecha de entrada" v-model="producto.fecha_entrada">
                </b-input>
            </b-field>

        </b-field>
        <br>
        <b-field grouped group-multiline>
            <b-field>
                <b-switch v-model="producto.vendidoMayoreo"
                type="is-info">
                    ¿Vendido al mayoreo?
                </b-switch>
            </b-field>

            <b-field label="Precio mayoreo" expanded v-if="producto.vendidoMayoreo">
                <b-input step="any" icon="currency-usd" type="number" placeholder="Precio de venta al mayoreo" v-model="producto.precioMayoreo" :min="producto.precioCompra"></b-input>
            </b-field>
            
            <b-field label="Cantidad mayoreo" expanded v-if="producto.vendidoMayoreo">
                <b-numberinput min="1" type="is-info" placeholder="Cantidad para aplicar mayoreo" v-model="producto.cantidadMayoreo">
                </b-numberinput>
            </b-field>
        </b-field>
        <br>
        <b-field grouped group-multiline>
            <b-field label="Selecciona una marca" >
                <b-select placeholder="Marca" icon="tag-multiple" v-model="producto.marca">
                    <option v-for="marca in marcas" :key="marca.id" :value="marca.id">
                        {{ marca.nombreMarca }}
                    </option>
                </b-select>
            </b-field>

            <b-field label="Selecciona una categoría" >
                <b-select placeholder="Categoría" icon="archive" v-model="producto.categoria">
                    <option v-for="categoria in categorias" :key="categoria.id" :value="categoria.id">
                        {{ categoria.nombreCategoria }}
                    </option>
                </b-select>
            </b-field>
        </b-field>
        <br>
        <div class="buttons has-text-centered">
            <b-button type="is-primary" size="is-large" icon-left="check" @click="registrar">Registrar</b-button>
            <b-button type="is-dark" size="is-large" icon-left="cancel" tag="router-link" to="/inventario">Cancelar</b-button>
        </div>
        <!-- Campo oculto para fecha de entrada -->
        <input type="hidden" v-model="producto.fechaEntrada" />

        <errores-component :errores="mensajesError" v-if="mensajesError.length > 0"/>
    </section>
</template>
<script >
    import HttpService from '../../Servicios/HttpService'
    import Utiles from '../../Servicios/Utiles'
    import ErroresComponent from '../Extras/ErroresComponent'
    export default{
        name: "FormProducto",
        props: ['productoProp', 'soloCatalogo'],
        components: { ErroresComponent },

        data:()=>({
            categorias: [],
            marcas: [],
            producto: {
                codigo: "",
                nombre: "",
                precioCompra: "",
                precioVenta: "",
                existencia: 0,
                vendidoMayoreo: false,
                precioMayoreo: "",
                cantidadMayoreo: 0,
                categoria: "",
                marca:"",
                costoBloqueado: false,
                fecha_entrada: new Date().toISOString().slice(0, 16)  // Formato adecuado para datetime-local (YYYY-MM-DDTHH:mm)
            },
            mensajesError: []
        }),

        mounted(){
            this.obtenerCategorias()
            this.obtenerMarcas()
            this.producto = this.productoProp
            this.producto.vendidoMayoreo = (this.productoProp.vendidoMayoreo === 1) ? true : false
            this.producto.cantidadMayoreo = parseInt(this.productoProp.cantidadMayoreo)
            this.producto.costoBloqueado = !!this.productoProp.costoBloqueado
        },

        methods: {

        registrar() {
            let producto = {
                "Código": this.producto.codigo,
                "Nombre": this.producto.nombre,
                "Precio compra": this.producto.precioCompra,
                "Precio venta": this.producto.precioVenta,
                "Fecha Entrada": this.producto.fecha_entrada // Incluir fecha de entrada
            }
            this.mensajesError = Utiles.validarDatos(producto)
            if(parseFloat(this.producto.precioVenta) < parseFloat(this.producto.precioCompra)){
                this.mensajesError.push("El precio de venta debe ser mayor al precio compra")
            }
            if(this.mensajesError.length > 0) return
            this.$emit("registrado", this.producto)
            this.producto= {
                codigo: "",
                nombre: "",
                precioCompra: "",
                precioVenta: "",
                existencia: 0,
                vendidoMayoreo: false,
                precioMayoreo: "",
                cantidadMayoreo: 0,
                categoria: "",
                marca:"",
                fecha_entrada: new Date().toISOString().slice(0, 16)  // Formato adecuado para datetime-local (YYYY-MM-DDTHH:mm)
            }
        },

        obtenerMarcas(){
            let payload = {
              accion: 'obtener'
            }
            HttpService.obtenerConConsultas('marcas.php', payload)
            .then(marcas => {
              this.marcas = marcas
            })
          },

          obtenerCategorias(){
            let payload = {
              accion: 'obtener'
            }
            HttpService.obtenerConConsultas('categorias.php', payload)
            .then(categorias => {
              this.categorias = categorias
            })
          }
        }

    }
</script>
