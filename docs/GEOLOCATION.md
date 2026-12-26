# Geolocalización

**Mapas:** Leaflet con mosaicos de OpenStreetMap, gratis y sin clave. En producción, con mucho tráfico, conviene usar un proveedor de mosaicos con acuerdo de uso, porque los servidores públicos de OSM tienen límites.

## Datos

| Dato | Dónde | Notas |
|---|---|---|
| Ubicación del cliente | `users.location_lat/lng/label` | Punto de partida para buscar y para las solicitudes (F5) |
| Zonas de atención | `service_areas` (centro + `radius_km`) | Máx. `service_areas_max` (3) zonas y `service_area_max_radius_km` (50 km), configurables |
| Horario | `professional_availabilities` (día ISO 1–7, desde y hasta) | Sin franjas invertidas ni superpuestas |

Solo se aceptan coordenadas dentro del recuadro de Bolivia (`config/marketplace.php`).

## Búsqueda (`GeoService::professionalsCovering`)

Devuelve a los profesionales cuya zona cubre el punto, es decir, cuya distancia de haversine al centro de la zona es menor o igual al radio. Además deben estar disponibles (`is_available`), no estar suspendidos y, si se filtra, tener la especialidad pedida. Se ordenan por distancia: la distancia se calcula en SQL y, si el profesional tiene varias zonas que cubren el punto, se usa la menor.

La Fase 10 agregará el motor de posicionamiento (calificaciones, verificación, Premium, promociones) sobre este resultado. Ese motor reordena, pero nunca agrega profesionales que no cubran el punto.

## Privacidad

- **Ubicaciones aproximadas:** a nadie se le muestra el punto exacto de otra persona. `GeoService::approximate` lleva el punto al centro de una celda de 0,01° (~1,1 km). Es determinístico, así que repetir consultas no permite promediar y deducir el punto exacto.
- **Distancias redondeadas:** se muestran redondeadas a 0,5 km, para que no se pueda triangular.
- **Dirección exacta del cliente:** solo se compartirá con el profesional después de confirmar la contratación (F6).

## Ver a todos en el mapa (2026-12-26)

- En **Cerca de mí** el cliente elige **Me atienden** (profesionales cuya zona cubre su ubicación, con el orden del motor de posicionamiento) o **Todos en el mapa** (`?alcance=todos`): todos los profesionales disponibles, no suspendidos y con al menos una zona, de toda la aplicación.
- En **Todos**, si el cliente tiene ubicación, se ordenan por la distancia a su zona más cercana; si no, por nombre, sin distancia. Se puede filtrar por categoría. Muestra hasta 200.
- La privacidad es la misma: marcadores aproximados a la grilla de 0,01° y distancias redondeadas a 0,5 km. El mapa se ajusta para que se vean todos, y al tocar un punto se abre el perfil público.
- **Radio de búsqueda:** botones **Sin límite / 1 / 3 / 5 / 15 / 30 km** (lista en `config/marketplace.php`, `geo.search_radii_km`). Funcionan en ambos modos y requieren que el cliente tenga ubicación guardada. El filtro usa la misma distancia redondeada a 0,5 km que se muestra. Un valor que no está en la lista se ignora. En el mapa se dibuja el círculo del radio y la vista se ajusta para mostrarlo completo.
