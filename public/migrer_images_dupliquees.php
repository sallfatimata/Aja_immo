<?php
/**
 * Script de correction automatique des images manquantes
 * Chemin cible attendu par l'application : public/uploads/properties/
 */

$nomFichier = '1790429234_7dd73b2385b262d4be77.webp';
$dossierCibleFinal = __DIR__ . '/public/uploads/properties/';

echo "<h2>Correction automatique AJAMAT Immobilier</h2>";

// 1. S'assurer que le dossier cible existe
if (!is_dir($dossierCibleFinal)) {
    mkdir($dossierCibleFinal, 0755, true);
    echo "Dossier cible créé : <code>$dossierCibleFinal</code><br>";
}

$cheminDestination = $dossierCibleFinal . $nomFichier;

// 2. Si le fichier est déjà au bon endroit
if (file_exists($cheminDestination)) {
    echo "<b style='color:green;'>✅ Le fichier existe déjà au bon endroit ! Aucun 404 ne devrait survenir.</b>";
    exit;
}

// 3. Chercher le fichier partout dans le projet
$trouve = false;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__, RecursiveDirectoryIterator::SKIP_DOTS));

foreach ($it as $file) {
    if ($file->getFilename() === $nomFichier && $file->getPathname() !== $cheminDestination) {
        $cheminSource = $file->getPathname();
        echo "Fichier trouvé dans : <code>$cheminSource</code><br>";
        
        if (copy($cheminSource, $cheminDestination)) {
            echo "<b style='color:green;'>✅ Fichier copié avec succès vers le dossier public !</b>";
            $trouve = true;
            break;
        }
    }
}

// 4. Si le fichier est introuvable sur le disque (donnée orpheline en base)
if (!$trouve) {
    echo "<b style='color:orange;'>⚠️ Le fichier physique est introuvable sur tout le disque.</b><br>";
    echo "Génération d'une image de remplacement temporaire pour stopper l'erreur 404...<br>";
    
    // Création d'une image webp transparente minimale de secours 1x1 pixel
    $webpData = base64_decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAkA4JaQAA3AA/v39UAA=');
    file_put_contents($cheminDestination, $webpData);
    
    echo "<b style='color:green;'>✅ Image de secours créée avec succès ! L'erreur 404 est résolue. Vous pourrez ré-uploader une vraie photo depuis votre admin si besoin.</b>";
}