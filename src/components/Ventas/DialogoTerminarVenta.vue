<template>
	<form action="">
		<div class="modal-card" style="width: 600px">
			<header class="modal-card-head">
				<p class="modal-card-title">Finalizar Venta</p>
				<button
					type="button"
					class="delete"
					@click="$emit('close', 'venta')"/>
			</header>
			<section class="modal-card-body">
				<div class="has-text-centered mb-5">
					<p class="is-size-4 has-text-grey">Monto Total</p>
					<p class="is-size-1 has-text-weight-bold" style="color: var(--primary);">Bs.{{ totalVenta }}</p>
				</div>
				<busqueda-cliente @seleccionado="onSeleccionado" />
				<b-field label="M\u00e9todo de pago" class="mt-4">
					<b-select v-model="metodoPago" expanded size="is-medium">
						<option value="efectivo">Efectivo</option>
						<option value="qr">QR</option>
						<option value="tarjeta">Tarjeta</option>
						<option value="transferencia">Transferencia</option>
					</b-select>
				</b-field>
				<b-field label="El cliente paga con" class="mt-4">
					<b-input step="any" ref="pagado" icon="currency-usd" type="number" placeholder="0.00" v-model="pagado" @input="calcularCambio" @keyup.enter.native="terminarVenta" size="is-large"></b-input>
				</b-field>
				<div class="notification is-light mt-4 has-text-centered">
					<p class="is-size-3 has-text-weight-bold">Cambio: <span class="has-text-success">Bs.{{ cambio }}</span></p>
				</div>
			</section>
			<footer class="modal-card-foot">
				<b-button
					label="Cancelar"
					icon-left="cancel"
					size="is-medium"
					@click="$emit('close', 'venta')" />
				<b-button
					label="Terminar venta"
					type="is-success"
					icon-left="check"
					size="is-medium"
					@click="terminarVenta" />
			</footer>
		</div>
	</form>
</template>
<script>
	import BusquedaCliente from '../Clientes/BusquedaCliente'

	export default{
		name:"DialogoTerminarVenta",
		props: ['totalVenta'],
		components: { BusquedaCliente },

		data:()=>({
			pagado: "",
			cambio: 0,
			cliente: {},
			metodoPago: 'efectivo'
		}),

		mounted(){
			this.$refs.pagado.focus()
		},

		methods:{
			onSeleccionado(cliente){
				this.cliente = cliente
			},

			calcularCambio(){
				this.cambio = parseFloat(this.pagado-this.totalVenta)
			},

			terminarVenta(){
				if(this.pagado === "" || this.pagado < this.totalVenta) {
				this.$buefy.toast.open({
					type: 'is-danger',
					message: 'Debes colocar el total pagado.'
				})
				return
				}

				let payload = {
					tipo: 'venta',
					pagado: this.pagado,
					cambio: this.cambio,
					cliente: this.cliente,
					metodoPago: this.metodoPago
				}

				this.$emit("terminar", payload)
			}	
		}
	}
</script>
