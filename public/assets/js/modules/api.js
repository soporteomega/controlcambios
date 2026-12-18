/** Todas las peticiones pasan por aqui: CSRF, JSON y errores en un solo lugar. */
const csrf = () => document.querySelector('meta[name="csrf"]').content;

/** El tramite vive en dos zonas, /page y /administracion: se usa la de la pantalla abierta. */
export const zona = `/${location.pathname.split('/')[1]}`;

export async function enviar(url, datos, opciones = {}) {
  const cuerpo = datos instanceof FormData ? datos : new FormData();
  if (cuerpo !== datos) {
    Object.entries(datos).forEach(([clave, valor]) => cuerpo.append(clave, valor));
  }
  cuerpo.set('csrf', csrf());
  const respuesta = await fetch(url, { method: 'POST', body: cuerpo, headers: { 'X-Requested-With': 'fetch' }, ...opciones });
  const json = await respuesta.json().catch(() => null);
  if (!respuesta.ok || !json) {
    const error = new Error(json?.error ?? 'No se pudo completar la operación. Revise su conexión.');
    error.estado = respuesta.status;
    error.campos = json?.campos ?? {};
    throw error;
  }
  return json;
}
