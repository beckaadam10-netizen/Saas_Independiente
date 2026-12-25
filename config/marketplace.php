<?php

// Parámetros técnicos (no comerciales). Los precios y límites comerciales
// viven en platform_settings y los configura administración.
return [
    'geo' => [
        // Recuadro aproximado de Bolivia: se rechazan coordenadas fuera de él.
        'bounds' => ['min_lat' => -23.0, 'max_lat' => -9.6, 'min_lng' => -69.7, 'max_lng' => -57.4],
        // Tamaño de la cuadrícula para mostrar ubicaciones aproximadas (0,01° ≈ 1,1 km).
        'approx_grid' => 0.01,
    ],
];
