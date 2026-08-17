const  RUTA_GLOBAL = "http://localhost/pos/api/"
const HttpService =  {
	async registrar(ruta, datos) {
		try {
			let respuesta = await fetch(RUTA_GLOBAL + ruta, {
				method: "post",                
				body: JSON.stringify(datos),
				credentials: 'include',
			});
			
			// Verificar si la respuesta es válida (no HTML)
			const contentType = respuesta.headers.get("content-type");
			if (contentType && contentType.includes("application/json")) {
				let resultado = await respuesta.json();
				return resultado;
			} else {
				throw new Error("La respuesta no es JSON: " + await respuesta.text());
			}
		} catch (error) {
			console.error("Error en la solicitud:", error);
			throw error;
		}
	},
	

	async obtener(ruta) {
		let respuesta = await fetch(RUTA_GLOBAL + ruta, {
			credentials: 'include',
		})
		let resultado = await respuesta.json()
		return resultado
	},

	async editar(ruta, datos) {
		let respuesta = await fetch(RUTA_GLOBAL + ruta, {
			method: "post",				
			body: JSON.stringify(datos),
			credentials: 'include',
		});
		let resultado = await respuesta.json()
		return resultado
	},

	async eliminar(ruta, datos) {
		let respuesta = await fetch(RUTA_GLOBAL + ruta, {
			method: "post",				
			body: JSON.stringify(datos),
			credentials: 'include',
		});
		let resultado = await respuesta.json()
		return resultado
	},

	async obtenerConConsultas(ruta, payload){
		let respuesta = await fetch(RUTA_GLOBAL + ruta, {
			method: "post",				
			body: JSON.stringify(payload),
			credentials: 'include',
		});
		let resultado = await respuesta.json()
		return resultado
	},

	obtenerDatosNegocio(){
		return this.obtener("configuracion/obtener_datos.php")
	},
	async iniciarSesion(datos) {
		let respuesta = await fetch(RUTA_GLOBAL + 'auth/iniciar_sesion.php', {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
			},
			body: JSON.stringify(datos),
			credentials: 'include',
		});
		let resultado = await respuesta.json();
		return resultado;
	}
	
}

export default HttpService