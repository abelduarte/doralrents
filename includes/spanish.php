<?php
// English keys identify the inventory query. Only the public URL and copy change.
function spanish_landing_pages(array $pages): array
{
    $copy = [
        '' => ['', 'Alquileres en Doral, FL', 'Busca apartamentos, casas y townhouses en renta en Doral. Filtra por comunidad, habitaciones y precio o consulta anuncios de dueños directos.'],
        'doral-apartments-for-rent' => ['apartamentos-en-renta-en-doral', 'Apartamentos en renta en Doral', 'Compara el alquiler mensual, las habitaciones y el estacionamiento. Pregunta si la administración o una asociación debe aprobar tu solicitud.'],
        'efficiencies-in-doral' => ['efficiency-en-renta-en-doral', 'Efficiency en renta en Doral', 'Consulta fotos y precios en Efficiency Miami con Doral ya seleccionado. Confirma si el baño, la cocina y la entrada son privados.'],
        'doral-condos-for-rent' => ['condominios-en-alquiler-en-doral', 'Condominios en alquiler en Doral', 'Compara las unidades por edificio y número de habitaciones. Antes de solicitar, pide el reglamento y el costo de la mudanza.'],
        'doral-townhomes-for-rent' => ['townhouses-en-renta-en-doral', 'Townhouses en renta en Doral', 'Compara casas adosadas en Landmark, Downtown Doral e Islands at Doral. Revisa el garaje y cuántos vehículos puedes estacionar.'],
        'doral-houses-for-rent' => ['casas-en-renta-en-doral', 'Casas en renta en Doral', 'Busca casas independientes y compara el espacio interior. Confirma quién paga el mantenimiento del jardín y de la piscina.'],
        'luxury-apartments-doral' => ['apartamentos-de-lujo-en-doral', 'Apartamentos de lujo en Doral', 'Compara apartamentos desde $3,000 al mes. Suma el estacionamiento y los cargos por áreas comunes para calcular el costo anual.'],
        'luxury-condos-doral' => ['condominios-de-lujo-en-doral', 'Condominios de lujo en Doral', 'Consulta alquileres desde $3,500 al mes y pregunta qué servicios del edificio incluye la renta de cada unidad.'],
        'luxury-townhomes-doral' => ['townhouses-de-lujo-en-doral', 'Townhouses de lujo en Doral', 'Explora casas adosadas desde $3,500 al mes. Compara los pies cuadrados interiores, el patio y el espacio real del garaje.'],
        'pet-friendly-apartments-doral' => ['apartamentos-que-aceptan-mascotas-en-doral', 'Apartamentos que aceptan mascotas en Doral', 'Estos anuncios indican que se permiten mascotas. Confirma el peso, la raza, la cantidad permitida y cualquier cargo antes de pagar.'],
        'furnished-apartments-doral' => ['apartamentos-amueblados-en-doral', 'Apartamentos amueblados en Doral', 'Revisa anuncios de apartamentos amueblados. Pide un inventario de muebles y equipos y confirma la duración mínima del contrato.'],
        'furnished-condos-doral' => ['condominios-amueblados-en-doral', 'Condominios amueblados en Doral', 'Compara unidades amuebladas y verifica qué muebles se quedan, las fechas de acceso y las normas del edificio.'],
        'doral-rentals-under-2500' => ['alquileres-en-doral-por-menos-de-2500', 'Alquileres en Doral por menos de $2,500', 'Explora viviendas con una renta mensual inferior a $2,500. El límite se aplica al precio anunciado antes de servicios y otros cargos.'],
        'doral-rentals-under-3000' => ['alquileres-en-doral-por-menos-de-3000', 'Alquileres en Doral por menos de $3,000', 'Compara apartamentos, condominios y casas adosadas por debajo de $3,000 al mes. Revisa qué gastos se cobran aparte.'],
        'apartments-under-2500-doral' => ['apartamentos-baratos-en-doral', 'Apartamentos baratos en Doral por menos de $2,500', '¿Buscas apartamentos baratos en renta en Doral? Compara anuncios por debajo de $2,500 y suma los servicios para saber cuánto pagarías al mes.'],
        'doral-rental-communities' => ['comunidades-de-doral', 'Alquileres por comunidad en Doral', 'Busca por nombre de comunidad y compara alquileres, estacionamiento y requisitos de mudanza en distintos sectores de Doral.'],
        'doral-townhomes-with-garage' => ['townhouses-con-garaje-en-doral', 'Townhouses con garaje en Doral', 'Consulta casas adosadas que anuncian garaje. Pregunta cuántos vehículos caben y si se permite estacionar frente a la entrada.'],
        'doral-rent-report' => ['precios-de-alquiler-en-doral', 'Precios de alquiler en Doral', 'Consulta la mediana y el rango de rentas por tipo de vivienda y habitaciones. La muestra refleja precios anunciados, no contratos firmados.'],
        '2-bedroom-condos-under-2500-doral' => ['condominios-de-2-habitaciones-por-menos-de-2500', 'Condominios de 2 habitaciones por menos de $2,500 en Doral', 'Busca unidades de dos habitaciones por debajo de $2,500 mensuales y comprueba si incluyen un segundo estacionamiento.'],
        '3-bedroom-2-bath-houses-doral' => ['casas-de-3-habitaciones-y-2-banos-en-doral', 'Casas de 3 habitaciones y 2 baños en Doral', 'Compara casas con tres habitaciones y dos baños completos, sin medio baño adicional. Verifica la distribución durante la visita.'],
        'downtown-doral-vs-midtown-doral-rentals' => ['alquileres-downtown-doral-o-midtown-doral', 'Alquileres en Downtown Doral y Midtown Doral', 'Compara las rentas de ambas zonas, el estacionamiento y las piscinas anunciadas. Prueba el recorrido a tu trabajo en hora pico.'],
        'for-rent-by-owner-doral' => ['alquileres-por-dueno-en-doral', 'Alquileres en Doral por dueño directo', 'Busca apartamentos en alquiler y casas en renta en Doral por dueño. Contacta al propietario y confirma el costo de entrada antes de pagar.'],
    ];
    foreach (['apartment'=>'Apartamentos', 'condo'=>'Condominios', 'townhome'=>'Townhouses', 'home'=>'Casas'] as $kind=>$type) {
        foreach ($pages as $key=>$page) {
            $q = $page['query'];
            if (isset($copy[$key]) || ($q['kind'] ?? '') !== $kind || empty($q['beds'])) continue;
            $beds = $q['beds'];
            $label = $beds === 1 ? 'habitación' : 'habitaciones';
            $heading = "$type de $beds $label en Doral";
            $copy[$key] = [strtolower($type)."-de-$beds-".($beds === 1 ? 'habitacion' : 'habitaciones').'-en-doral',
                $heading, "$heading en alquiler. Compara precios mensuales, baños y superficie. La selección incluye exactamente $beds $label."];
        }
    }
    foreach ([3500,4000] as $limit) {
        $amount = '$'.number_format($limit);
        $copy["doral-townhomes-under-$limit"] = ["townhouses-en-doral-por-menos-de-$limit", "Townhouses en Doral por menos de $amount",
            "Compara casas adosadas con renta inferior a $amount al mes. Revisa los baños, el garaje y los cargos de la asociación."];
    }
    foreach (['downtown-doral'=>'Downtown Doral','islands-at-doral'=>'Islands at Doral','landmark-doral'=>'Landmark at Doral'] as $slug=>$name) {
        $copy["townhomes-for-rent-in-$slug"] = ["townhouses-en-renta-en-$slug", "Townhouses en renta en $name",
            "Compara casas adosadas en $name por habitaciones, renta y garaje. Confirma la fecha de entrega y los requisitos de la comunidad."];
    }
    $guides = require __DIR__ . '/spanish-guides.php';
    $result = [];
    foreach ($pages as $key=>$page) {
        if (isset($page['community'])) {
            $name = $page['community']['name'];
            $slug = 'comunidades/'.$page['community']['slug'];
            $heading = "Alquileres en $name";
            $intro = "Compara viviendas en renta en $name, Doral. Revisa precios, habitaciones y estacionamiento antes de coordinar una visita.";
        } else {
            if (!isset($copy[$key])) throw new LogicException("Missing Spanish page: $key");
            [$slug,$heading,$intro] = $copy[$key];
        }
        $page['path'] = rtrim('/es/'.$slug, '/');
        $page['lang'] = 'es';
        $page['title'] = $heading.' | Doral Rents';
        $page['h1'] = $heading;
        $page['description'] = $page['intro'] = $intro;
        unset($page['search_tip'], $page['faqs'], $page['content_blocks']);
        if (isset($guides[$key])) {
            [$heading, $body] = $guides[$key];
            $page['content_blocks'][] = compact('heading', 'body');
        }
        if (isset($page['community'])) {
            $page['search_tip'] = "Indica tu presupuesto y fecha de mudanza para consultar próximas unidades en $name.";
            $page['faqs'][] = ['question'=>"¿Qué debo confirmar antes de alquilar en $name?",
                'answer'=>'Pide el número de unidad, la fecha disponible y el desglose de pagos al propietario y a la asociación. Confirma por escrito los plazos de aprobación y las reglas para mascotas y vehículos.'];
        }
        $result[$key] = $page;
    }
    foreach ($result as $key=>$page) {
        foreach (['related_links','alternatives'] as $group) {
            foreach ($page[$group] ?? [] as $i=>$link) {
                $target = $result[ltrim($link['path'],'/')];
                $result[$key][$group][$i] = ['path'=>$target['path'], 'label'=>$target['h1']];
            }
        }
    }
    $result['doral-apartments-for-rent']['faqs'] = [
        ['question'=>'¿Cómo buscar apartamentos en Doral sin asociación?', 'answer'=>'Pregunta si basta la aprobación del propietario o si hay una solicitud adicional para la asociación. Los anuncios de esta página no están filtrados por ese requisito.'],
        ['question'=>'¿Hay apartamentos en Doral con un solo depósito?', 'answer'=>'Depende de la unidad. Solicita una cotización que separe el depósito de seguridad, el primer y último mes y cualquier depósito del edificio. Confirma el total antes de solicitar.'],
    ];
    $result['for-rent-by-owner-doral']['content_blocks'] = [
        ['heading'=>'Apartamentos en alquiler en Doral con dueño directo','body'=>'Pregunta al dueño si el edificio requiere otra solicitud y si hay que reservar el ascensor de carga. Verifica el número del apartamento en el contrato.'],
        ['heading'=>'Casas en renta en Doral por dueño','body'=>'Pide que el contrato indique quién cubre el jardín, el control de plagas y las reparaciones. Acuerda cómo avisar al propietario en una emergencia.'],
    ];
    return $result;
}
