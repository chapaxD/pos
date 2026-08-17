<template>
    <section>
        <div class="comprobante" id="comprobante" v-if="datosNegocio">
            <p><b>{{ titulo }}</b></p>
            <p>{{ datosNegocio.nombre }} Teléfono: {{ datosNegocio.telefono }}</p>
            <img :src="datosNegocio.logo" alt="Aqui el logo" width="30">
            <img src="@/assets/logo.png" alt="Aquí el logo" width="50">

            <p><b>Cliente:</b>{{ venta.nombreCliente }}</p>
            <p><b>Atiende:</b>{{ venta.nombreUsuario }}</p>
            <p><b>Fecha: </b>{{ venta.fecha }}</p>
            <p v-if="tipo === 'venta'"><b>Método de pago: </b>{{ formatoMetodoPago(venta.metodoPago) }}</p>
            <table>
                <thead>
                    <th>Producto</th>
                    <th></th>
                    <th>Total</th>
                </thead>
                <tbody>
                    <tr v-for="(producto, index) in venta.productos" :key="index">
                        <td>{{ producto.nombre }}</td>
                        <td>${{ producto.precio}} X {{ producto.cantidad }}</td>
                        <td>${{ producto.precio * producto.cantidad }}</td>
                    </tr>
                </tbody>
            </table>
            <p><b>Total:</b>${{ venta.total }}</p>
            <p v-if="tipo !== 'cotiza'"><b>Su pago:</b>${{ venta.pagado }}</p>
            <p v-if="tipo === 'venta'"><b>Cambio:</b>${{ venta.pagado - venta.total }}</p>
            <p v-if="tipo === 'cuenta' || tipo === 'apartado'"><b>Por pagar:</b>${{ venta.porPagar }}</p>
            <p><b>Gracias por su preferencia</b></p>
            <p>----------------------------</p>
            <p>Sistema de ventas por</p>
            <img src="@/assets/vida.png" width="120">
        </div>
    </section>
</template>
<script>
    import AyudanteSesion from '../../Servicios/AyudanteSesion'
    import Utiles from '../../Servicios/Utiles'
    import Printd from "printd";

    

    export default{
        name: "ComprobanteCompra",
        props: ["venta", "tipo"],

        data:()=>({
            titulo: "",
            datosNegocio: null,
            cssText: `
                @page {
                    size: 80mm auto;
                    margin: 0;
                }

                * { box-sizing: border-box; }

                .comprobante{
                    width: 80mm;
                    max-width: 80mm;
                    padding: 3mm 4mm;
                    font-family: monospace;
                    font-size: 12px;
                    color: #000;
                }

                .comprobante > p{
                    margin: 0!important;
                    padding: 0!important;
                    text-align: center;
                }

                .comprobante > img{
                    display: block;
                    margin: 0 auto;
                }

                .comprobante table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 2mm 0;
                }

                .comprobante th, .comprobante td {
                  border-bottom: 1px solid #ddd;
                  font-size: 11px !important;
                  margin: 0!important;
                  padding: 1px 0!important;
                }

                .comprobante th:first-child, .comprobante td:first-child { text-align: left; }
                .comprobante th:not(:first-child), .comprobante td:not(:first-child) { text-align: right; }
            `,

        }),

        beforeMount(){
            this.generarTitulo()
            this.obtenerDatosNegocio()
        },

        mounted(){
            

            this.d = new Printd();
            const { contentWindow } = this.d.getIFrame();
            contentWindow.addEventListener("beforeprint", () =>
              console.log("before print event!")
            );
            contentWindow.addEventListener("afterprint", () =>
              console.log("after print event!")
            );

            this.imprimir();
        },

        methods:{
            formatoMetodoPago(metodo) {
                const nombres = {
                    efectivo: 'Efectivo',
                    qr: 'QR',
                    tarjeta: 'Tarjeta',
                    transferencia: 'Transferencia'
                }
                return nombres[metodo] || 'Efectivo'
            },

            generarTitulo(){
                switch(this.tipo){
                    case "venta":
                        this.titulo = "COMPROBANTE DE COMPRA"
                        break
                    case "cuenta":
                        this.titulo = "COMPROBANTE DE CUENTA"
                        break

                    case "apartado":
                        this.titulo = "COMPROBANTE DE APARTADO"
                        break

                    case "cotiza":
                        this.titulo = "COTIZACIÓN"
                        break

                    default:
                        this.titulo = "COMPROBANTE"
                }
            },

            obtenerDatosNegocio(){
                this.datosNegocio = AyudanteSesion.obtenerDatosNegocio()
                this.datosNegocio.logo = Utiles.regresarRuta() + this.datosNegocio.logo
            },

            imprimir() {
              let zona = document.getElementById("comprobante");
              setTimeout(() => this.d.print(zona, [this.cssText]), 10);
              this.$emit("impreso", false);
            },
        }
    }
</script>
<style scoped>
    .comprobante{
        width: 80mm;
        max-width: 80mm;
        padding: 3mm 4mm;
        font-family: monospace;
        font-size: 12px;
    }

    .comprobante > p{
        margin: 0!important;
        padding: 0!important;
        text-align: center;
    }

    .comprobante > img{
        display: block;
        margin: 0 auto;
    }

    .comprobante table {
      width: 100%;
      border-collapse: collapse;
      margin: 2mm 0;
    }

    .comprobante th, .comprobante td {
      border-bottom: 1px solid #ddd;
      font-size: 11px !important;
      margin: 0!important;
      padding: 1px 0!important;
    }
    
</style>
