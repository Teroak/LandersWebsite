<?php
/**
 * Landers Online - Branch Routing Logic
 * 
 * This helper function automatically determines the best branch
 * for an order based on the specific address information provided.
 */

function assignBranchByAddress($address) {
    // Normalize the address for searching
    $address = strtolower($address);

    // CEBU CITY: Landers Cebu (Cardinal Rosales Ave, Minore Park)
    $cebuKeywords = ['cebu city', 'cardinal rosales', 'minore park', 'lahug', 'mandaue'];
    foreach ($cebuKeywords as $key) {
        if (strpos($address, $key) !== false) {
            return 1; // ID for Landers Cebu (Matches Database)
        }
    }

    // DAVAO CITY: Landers Davao (Torres St, Poblacion District)
    $davaoKeywords = ['davao city', 'torres st', 'poblacion', 'district'];
    foreach ($davaoKeywords as $key) {
        if (strpos($address, $key) !== false) {
            return 3; // ID for Landers Davao
        }
    }

    // METRO MANILA: Landers Alabang (Daang Hari Road, Las Pinas)
    $manilaKeywords = ['metro manila', 'alabang', 'daang hari', 'las pinas', 'manila'];
    foreach ($manilaKeywords as $key) {
        if (strpos($address, $key) !== false) {
            return 2; // ID for Landers Alabang (Matches Database)
        }
    }

    // DEFAULT FALLBACK (Alabang)
    return 2; 
}
?>
