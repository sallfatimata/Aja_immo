<?php
/**
 * diagnostic_images.php
 *
 * À PLACER : à la racine du projet, au même niveau que les dossiers
 * "app", "public", "writable" (là où se trouve normalement le dossier
 * racine de votre installation CodeIgniter).
 *
 * À OUVRIR : dans le navigateur, à l'URL correspondant à son emplacement,
 * par exemple http://localhost/AJA_IMM/diagnostic_images.php
 *
 * Ce script ne modifie rien. Il :
 *  1) Affiche où PHP situe ce script sur le disque (__DIR__).
 *  2) Vérifie l'existence du fichier recherché dans les emplacements
 *     les plus probables.
 *  3) Scanne tout le projet (en ignorant "vendor" et "node_modules"
 *     pour rester rapide) et liste TOUS les fichiers .webp/.jpg/.jpeg/.png
 *     trouvés, avec leur chemin complet.
 *
 * Supprimez ce fichier une fois le diagnostic terminé (il expose
 * l'arborescence de vos fichiers).
 */

// Nom du fichier qui pose problème (celui du message d'erreur 404)
$fichierRecherche = '1790429234_7dd73b2385b262d4be77.webp';

// Dossier où se trouve CE script = notre point de départ
$racineProjet = __DIR__;

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Diagnostic images</title>";
echo "<style>
body{font-family:monospace;background:#111;color:#ddd;padding:20px;line-height:1.6}
h2{color:#ffb347;border-bottom:1px solid #444;padding-bottom:6px;margin-top:30px}
.ok{color:#7CFC00;font-weight:bold}
.ko{color:#ff5555;font-weight:bold}
.path{color:#8ecfff}
table{border-collapse:collapse;width:100%;margin-top:10px}
td,th{border:1px solid #444;padding:6px 10px;text-align:left}
</style></head><body>";

echo "<h1>Diagnostic images — AJAMAT IMMOBILIER</h1>";

echo "<h2>1. Emplacement de ce script</h2>";
echo "__DIR__ = <span class='path'>" . htmlspecialchars($racineProjet) . "</span><br>";
echo "Cela correspond normalement à la racine de votre projet (là où se trouvent les dossiers app/, public/, writable/).";


echo "<h2>2. Vérification des emplacements probables pour :</h2>";
echo "<code>{$fichierRecherche}</code><br><br>";

$candidats = [
    'Racine/uploads/properties/'               => $racineProjet . '/uploads/properties/' . $fichierRecherche,
    'Racine/public/uploads/properties/'        => $racineProjet . '/public/uploads/properties/' . $fichierRecherche,
    'Racine/public/public/uploads/properties/' => $racineProjet . '/public/public/uploads/properties/' . $fichierRecherche,
    'Racine/writable/uploads/properties/'      => $racineProjet . '/writable/uploads/properties/' . $fichierRecherche,
];

echo "<table><tr><th>Emplacement testé</th><th>Résultat</th></tr>";

$trouveQuelquePart = false;

foreach ($candidats as $label => $chemin) {
    $existe = is_file($chemin);
    if ($existe) {
        $trouveQuelquePart = true;
    }
    echo "<tr><td>{$label}</td><td>"
        . ($existe
            ? "<span class='ok'>TROUVÉ ✔</span> — " . htmlspecialchars(realpath($chemin))
            : "<span class='ko'>absent</span>")
        . "</td></tr>";
}

echo "</table>";


echo "<h2>3. Recherche complète dans tout le projet</h2>";
echo "Scan de tous les fichiers .webp / .jpg / .jpeg / .png sous <span class='path'>{$racineProjet}</span> (hors vendor/node_modules)...<br><br>";

$extensions = ['webp', 'jpg', 'jpeg', 'png'];
$dossiersExclus = ['vendor', 'node_modules', '.git'];

$trouves = [];
$correspondanceExacte = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($racineProjet, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $fichierInfo) {

    // Ignore les dossiers exclus
    $cheminRelatif = str_replace($racineProjet, '', $fichierInfo->getPathname());
    $ignorer = false;
    foreach ($dossiersExclus as $dossierExclu) {
        if (strpos($cheminRelatif, DIRECTORY_SEPARATOR . $dossierExclu . DIRECTORY_SEPARATOR) !== false) {
            $ignorer = true;
            break;
        }
    }
    if ($ignorer) {
        continue;
    }

    if ($fichierInfo->isFile()) {
        $ext = strtolower($fichierInfo->getExtension());
        if (in_array($ext, $extensions, true)) {
            $trouves[] = $fichierInfo->getPathname();

            if ($fichierInfo->getFilename() === $fichierRecherche) {
                $correspondanceExacte[] = $fichierInfo->getPathname();
            }
        }
    }
}

if (!empty($correspondanceExacte)) {
    echo "<p class='ok'>Fichier exact trouvé à :</p><ul>";
    foreach ($correspondanceExacte as $chemin) {
        echo "<li class='path'>" . htmlspecialchars($chemin) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p class='ko'>Aucune correspondance exacte pour ce nom de fichier nulle part dans le projet.</p>";
    echo "<p>→ Cela signifie que ce fichier n'a jamais été physiquement enregistré sur ce serveur. La ligne en base de données pour ce bien pointe vers une image qui n'existe pas (donnée de test, ou upload qui a échoué silencieusement).</p>";
}

echo "<h3>Tous les fichiers images trouvés dans le projet (" . count($trouves) . ") :</h3>";

if (empty($trouves)) {
    echo "<p class='ko'>Aucun fichier image trouvé du tout dans le projet en dehors des assets front-end éventuels.</p>";
} else {
    echo "<ul>";
    foreach ($trouves as $chemin) {
        echo "<li class='path'>" . htmlspecialchars($chemin) . "</li>";
    }
    echo "</ul>";
}

echo "</body></html>";