<?php
// Calcul de distance entre deux points GPS : formule de Haversine.
// La Terre est (presque) une sphère : on ne peut pas faire Pythagore sur des latitudes/longitudes.

function distanceMetres(float $lat1, float $lon1, float $lat2, float $lon2): int
{
    $rayonTerre = 6371000; // en mètres

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

    return (int) round($rayonTerre * 2 * atan2(sqrt($a), sqrt(1 - $a)));
}

// Vérifie qu'une position est bien dans la zone d'Angers et alentours (évite les valeurs absurdes)
function estDansZoneAngers(float $lat, float $lon): bool
{
    return $lat > 47.30 && $lat < 47.65 && $lon > -0.80 && $lon < -0.30;
}
