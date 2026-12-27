<?php
declare(strict_types=1);

// Retain the editorial title for small samples, filters, errors and guide pages.
// Prices belong in descriptions, so one inexpensive listing cannot churn titles.
function market_metadata(array $page, array $stats, bool $reliable, array $pages): array
{
    if (!$reliable || !empty($page['not_found']) || !empty($page['efficiency_url'])
        || !$stats['priced'] || $stats['priced'] !== $stats['count']) return $page;

    $es = $page['lang'] === 'es';
    $n = $stats['priced'];
    $subject = explode(' | ', $page['title'])[0];
    if (isset($page['community']) && stripos($subject, 'Doral') === false) $subject .= $es ? ', Doral' : ' in Doral';
    $range = money($stats['price_min']);
    if ($stats['price_min'] !== $stats['price_max']) $range .= '–' . money($stats['price_max']);
    $label = $es ? ($n === 1 ? 'anuncio' : 'anuncios') : ($n === 1 ? 'listing' : 'listings');
    $sentence = $es ? "$n $label con rentas de $range al mes." : "$n $label at $range per month.";
    if ($n >= 3) {
        $median = money($stats['median']);
        $sentence .= $es ? " La mediana de la muestra es de $median." : " Median asking rent in this sample is $median.";
    }
    $page['description'] = "$subject. $sentence";
    $page['market_summary'] = $sentence;
    if ($n >= 3 && empty($page['report']) && empty($page['areas']) && $page['key'] !== 'doral-rental-communities') {
        if (isset($page['community'])) {
            $name = $page['community']['name'];
            $type = count($stats['types']) === 1 ? array_key_first($stats['types']) : 'mixed';
            $noun = match ($type) {
                'condo'=>$es ? 'Condominios' : 'Condos',
                'apartment'=>$es ? 'Apartamentos' : 'Apartments',
                'townhome'=>'Townhouses',
                'house'=>$es ? 'Casas' : 'Homes',
                default=>$es ? 'Alquileres' : 'Rentals',
            };
            if ($type === 'townhome' && stripos($name, 'townhome') !== false) $noun = $es ? 'Alquileres' : 'Rentals';
            $subject = $es ? "$noun en $name" : "$name $noun";
            if (!$es && $noun !== 'Rentals') $subject .= ' for Rent';
            if (stripos($name, 'Doral') === false) $subject .= $es ? ', Doral' : ' in Doral';
        }
        $page['title'] = "$subject | $n $label";
    }
    if ($n >= 3) {
        $features = $es
            ? ['garage'=>'garaje', 'pool'=>'piscina', 'parking'=>'estacionamiento asignado', 'pets'=>'mascotas permitidas', 'furnished'=>'vivienda amueblada']
            : ['garage'=>'garage', 'pool'=>'pool', 'parking'=>'assigned parking', 'pets'=>'pets allowed', 'furnished'=>'furnished'];
        $counts = [];
        foreach ($features as $key=>$name) {
            $total = $stats['features'][$key];
            if ($total) $counts[] = "$name ($total)";
        }
        if ($counts) {
            $list = implode(', ', $counts);
            $page['faqs'][] = [
                'question'=>$es ? '¿Qué características se mencionan en estos anuncios?' : 'Which features do these listings mention?',
                'answer'=>$es
                    ? "En los $n anuncios de esta muestra se mencionan $list. Confirma las condiciones y los cargos con cada anunciante."
                    : "Across the $n listings shown, advertised features include $list. Confirm restrictions and fees with each advertiser.",
            ];
        }
        // Only link to an amenity search when the sample has the corresponding property type.
        $kind = array_key_first($stats['types']);
        if (count($stats['types']) === 1) {
            foreach ($pages as $target) {
                $feature = $target['query']['feature'] ?? null;
                if (!$feature || !$stats['features'][$feature] || $target['query']['kind'] !== $kind
                    || $target['path'] === $page['path']
                    || in_array($target['path'], array_column($page['related_links'] ?? [], 'path'), true)) continue;
                $page['related_links'][] = ['path'=>$target['path'], 'label'=>$target['h1']];
            }
        }
    }
    return $page;
}
