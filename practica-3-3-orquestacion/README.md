# Práctica 3.3 · Orquestación y composición de capacidades

**Autor:** Víctor Hugo Zambrano Martínez  
**Asignatura:** Integración de Sistemas  
**Implementación:** aplicación de solicitudes académicas con React Native, Expo y React Context.

## Objetivo

Componer una pantalla con un formulario, una lista y un resumen que compartan el mismo estado. Registrar una solicitud o cambiar su estado actualiza los tres componentes sin recargar la aplicación.

## Funcionalidades y alcance

- Registrar solicitudes con descripción, identificador y estado inicial pendiente.
- Rechazar descripciones vacías o formadas solo por espacios.
- Limitar la entrada del formulario a 300 caracteres.
- Alternar una solicitud entre pendiente y atendida.
- Calcular el total, las pendientes y las atendidas desde la misma lista.

La información se conserva en memoria. Al recargar la página se inicia una lista vacía. Esta implementación compone capacidades de la interfaz; no incorpora servicios remotos, persistencia en base de datos ni sincronización entre dispositivos.

## Requisitos y ejecución

Se necesita Node.js compatible con las dependencias fijadas en `package-lock.json`, npm y un navegador web. La aplicación utiliza Expo 58 y React 19.

Desde la raíz de este repositorio, en PowerShell:

```powershell
cd .\practica-3-3-orquestacion
npm ci
npm run web -- --port 8081
```

Abrir http://localhost:8081 y mantener la terminal en ejecución. Para detener el servidor, presionar `Ctrl+C`.

En ejecuciones posteriores basta con iniciar el servidor desde esta carpeta. Repetir `npm ci` si cambian las dependencias.

## Organización de la implementación

| Archivo | Responsabilidad |
|---|---|
| [App.js](App.js) | Compone la pantalla y coloca los componentes dentro de SolicitudesProvider. |
| [SolicitudesContext.jsx](context/SolicitudesContext.jsx) | Conserva las solicitudes y expone las operaciones para agregarlas y cambiar su estado. |
| [FormularioSolicitud.jsx](components/FormularioSolicitud.jsx) | Valida la descripción y registra solicitudes pendientes. |
| [ListaSolicitudes.jsx](components/ListaSolicitudes.jsx) | Presenta las solicitudes y permite alternar su estado. |
| [ResumenSolicitudes.jsx](components/ResumenSolicitudes.jsx) | Calcula los contadores desde la lista compartida. |

`SolicitudesProvider` utiliza `useState` para conservar la lista y `useRef` para generar identificadores durante la sesión. El hook `useSolicitudes` da acceso al contexto y comprueba que el componente se encuentre dentro del proveedor.

El formulario llama a `agregarSolicitud`; la lista utiliza `cambiarEstado`; el resumen consume la lista actualizada. Los componentes mantienen responsabilidades distintas y utilizan una única fuente de información.

## Verificación funcional

Realizar las acciones sin recargar entre ellas:

| Acción | Total | Pendientes | Atendidas |
|---|---:|---:|---:|
| Abrir la aplicación con la lista vacía | 0 | 0 | 0 |
| Agregar una solicitud | 1 | 1 | 0 |
| Agregar una segunda solicitud | 2 | 2 | 0 |
| Marcar una como atendida | 2 | 1 | 1 |
| Devolver esa solicitud a pendiente | 2 | 2 | 0 |

También se comprueba que una descripción vacía o con espacios muestre el mensaje de validación sin agregar elementos.

## Evidencias de la aplicación

### Estado inicial

![Lista vacía y contadores en cero](evidencias/01_estado_inicial.png)

### Registro de solicitudes

![Dos solicitudes pendientes y resumen actualizado](evidencias/02_solicitudes_agregadas.png)

### Actualización del estado

![Una solicitud atendida y contadores actualizados](evidencias/03_cambio_estado.png)

## Resultado

La composición permite que registrar y atender solicitudes se refleje en la lista y en sus contadores durante la misma sesión. El estado compartido evita mantener copias independientes de la información en cada componente.

[Consultar esta práctica en main](https://github.com/VictorZ1111/PRACTICAS_INTEGRACION/tree/main/practica-3-3-orquestacion)
