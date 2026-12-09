<style>
/* =========================================
   AJAMAT IMMOBILIER - CARTE
========================================= */

.ajamat-map-card {
    width: 100%;
    background: #ffffff;
    border: 1px solid rgba(20, 33, 58, .10);
    border-radius: 18px;
    padding: 18px;
    box-shadow: 0 8px 28px rgba(20, 33, 58, .07);
    overflow: hidden;
}

/* En-tête */

.ajamat-map-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 17px;
}

.ajamat-map-icon {
    width: 48px;
    height: 48px;
    min-width: 48px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(184, 68, 31, .10);
    color: #B8441F;
    font-size: 20px;
}

.ajamat-map-heading {
    flex: 1;
}

.ajamat-map-heading h3 {
    margin: 0 0 5px;
    color: #14213A;
    font-size: 19px;
    font-weight: 800;
}

.ajamat-map-heading p {
    margin: 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.5;
}

.ajamat-map-count {
    background: #14213A;
    color: #ffffff;
    border-radius: 30px;
    padding: 9px 14px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.ajamat-map-count i {
    color: #F4A261;
    margin-right: 5px;
}

/* Carte */

.ajamat-map-wrapper {
    width: 100%;
    height: 480px;
    position: relative;
    overflow: hidden;
    border-radius: 14px;
    border: 1px solid rgba(20, 33, 58, .10);
    background: #F1F5F9;
}

#carte_annonces {
    width: 100%;
    height: 100%;
    z-index: 1;
}

/* Petit indicateur sur la carte */

.ajamat-map-overlay {
    position: absolute;
    z-index: 400;
    top: 14px;
    left: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 13px;
    background: #ffffff;
    color: #14213A;
    border-radius: 8px;
    box-shadow: 0 3px 12px rgba(20, 33, 58, .15);
    font-size: 12px;
    font-weight: 700;
    pointer-events: none;
}

.ajamat-map-overlay i {
    color: #B8441F;
}

/* Pied de carte */

.ajamat-map-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 14px 3px 0;
}

.ajamat-map-legend,
.ajamat-map-provider {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #64748B;
    font-size: 12px;
}

.ajamat-map-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #B8441F;
    box-shadow: 0 0 0 4px rgba(184, 68, 31, .12);
}

.ajamat-map-provider i {
    color: #14213A;
}

/* Fenêtres des marqueurs */

.leaflet-popup-content-wrapper {
    border-radius: 12px !important;
    box-shadow: 0 5px 20px rgba(20, 33, 58, .16) !important;
}

.leaflet-popup-content {
    min-width: 190px;
    margin: 14px !important;
    font-family: inherit;
}

.popup-titre {
    color: #14213A;
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 7px;
}

.popup-lieu {
    color: #64748B;
    font-size: 12px;
    margin-bottom: 8px;
}

.popup-prix {
    color: #B8441F;
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 12px;
}

.popup-btn {
    display: block;
    width: 100%;
    background: #B8441F;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    padding: 10px 12px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.popup-btn:hover {
    background: #14213A;
    color: #ffffff;
}

/* Responsive */

@media (max-width: 768px) {
    .ajamat-map-card {
        padding: 12px;
        border-radius: 14px;
    }

    .ajamat-map-header {
        flex-wrap: wrap;
    }

    .ajamat-map-heading h3 {
        font-size: 16px;
    }

    .ajamat-map-heading p {
        font-size: 12px;
    }

    .ajamat-map-count {
        margin-left: 60px;
    }

    .ajamat-map-wrapper {
        height: 380px;
    }
}

@media (max-width: 480px) {
    .ajamat-map-wrapper {
        height: 330px;
    }

    .ajamat-map-footer {
        flex-wrap: wrap;
    }
}
</style>

<?php
/**
 * carte_openstreetmap.php
 * AJAMAT IMMOBILIER
 * Leaflet + OpenStreetMap
 */

$biens = $biens ?? [];

$biensCarte = array_values(array_map(static function ($b) {

    $latitude  = $b['lat'] ?? $b['latitude'] ?? null;
    $longitude = $b['lng'] ?? $b['longitude'] ?? null;

    $image = $b['image'] ?? '';

    return [
        'id'        => (int) ($b['id'] ?? 0),
        'titre'     => (string) ($b['titre'] ?? 'Annonce'),
        'secteur'   => strtolower((string) ($b['secteur'] ?? $b['categorie'] ?? 'immobilier')),
        'ville'     => (string) ($b['ville'] ?? ''),
        'lieu'      => (string) ($b['lieu'] ?? $b['adresse'] ?? ''),
        'lat'       => ($latitude !== null && $latitude !== '')
            ? (float) $latitude : null,
        'lng'       => ($longitude !== null && $longitude !== '')
            ? (float) $longitude : null,
        'approx'    => !empty($b['approx']),
        'prixTexte' => (string) (
            $b['prixTexte'] ??
            (number_format((float) ($b['prix'] ?? 0), 0, ',', ' ') . ' FCFA')
        ),
        'image'     => (string) $image,
        'type_offre' => (string) ($b['type_offre'] ?? ''),
        'statut'     => (string) ($b['statut'] ?? ''),
    ];

}, $biens));

$biensAvecCoordonnees = array_filter($biensCarte, static function ($b) {
    return $b['lat'] !== null && $b['lng'] !== null
        && $b['lat'] >= -90 && $b['lat'] <= 90
        && $b['lng'] >= -180 && $b['lng'] <= 180;
});

?>

<div class="ajamat-map-card">

    <div class="ajamat-map-header">
        <div class="ajamat-map-icon">
            <i class="fas fa-map-marked-alt"></i>
        </div>

        <div class="ajamat-map-heading">
            <h3>Nos biens sur la carte</h3>
            <p>
                Découvrez la localisation de nos annonces immobilières
                partout au Sénégal.
            </p>
        </div>

        <div class="ajamat-map-count">
            <i class="fas fa-map-pin"></i>
            <span id="nombre_biens_carte">0 bien(s)</span>
        </div>
    </div>

    <div class="ajamat-map-wrapper">
        <div id="carte_annonces"></div>

        <div class="ajamat-map-overlay">
            <i class="fas fa-location-dot"></i>
            <span>Explorez les annonces</span>
        </div>
    </div>

    <div class="ajamat-map-footer">
        <div class="ajamat-map-legend">
            <span class="ajamat-map-dot"></span>
            <span>Biens immobiliers disponibles</span>
        </div>

        <span class="ajamat-map-provider">
            <i class="fas fa-globe-africa"></i>
            OpenStreetMap
        </span>
    </div>

</div>


<script>
(function () {

    const biens = <?= json_encode(
        $biensCarte,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    ) ?>;

    const element = document.getElementById('carte_annonces');

    if (!element) return;

    function initialiserCarte() {

        if (typeof L === 'undefined') {
            console.error('Leaflet non chargé.');
            return;
        }

        if (element._leaflet_id) return;

        const carte = L.map(element).setView([14.4974, -14.4524], 7);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(carte);

        const groupe = L.featureGroup().addTo(carte);

        const couleurs = {
            immobilier: '#B8441F',
            hotel: '#0C6B62',
            voiture: '#14213A'
        };

        let nombre = 0;

        function echapper(texte) {
            return String(texte ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[c]));
        }

        biens.forEach(function (bien) {

            if (bien.lat === null || bien.lng === null) return;

            const lat = Number(bien.lat);
            const lng = Number(bien.lng);

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
            if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return;

            const couleur = couleurs[bien.secteur] || '#B8441F';

            const marqueur = L.circleMarker([lat, lng], {
                radius: 10,
                color: '#ffffff',
                weight: 3,
                fillColor: couleur,
                fillOpacity: 1
            }).addTo(groupe);

            const image = bien.image
                ? `<img src="${echapper(bien.image)}"
                        style="width:100%;height:110px;object-fit:cover;border-radius:8px;margin-bottom:8px"
                        onerror="this.style.display='none'">`
                : '';

            const itineraire =
                'https://www.google.com/maps/dir/?api=1&destination=' +
                encodeURIComponent(lat + ',' + lng);

            const contenu = `
                <div style="min-width:190px;max-width:230px">
                    ${image}

                    <div class="popup-titre">
                        ${echapper(bien.titre)}
                    </div>

                    <div class="popup-lieu">
                        📍 ${echapper([bien.lieu, bien.ville].filter(Boolean).join(', '))}
                    </div>

                    ${bien.approx
                        ? '<div class="popup-lieu">⚠️ Position approximative</div>'
                        : ''
                    }

                    <div class="popup-prix">
                        ${echapper(bien.prixTexte)}
                    </div>

                    <button class="popup-btn"
                        type="button"
                        data-bien-id="${Number(bien.id)}">
                        Voir la fiche
                    </button>

                    <a href="${itineraire}"
                       target="_blank"
                       rel="noopener"
                       style="display:block;text-align:center;margin-top:8px;color:#14213A;font-size:12px">
                       Voir l'itinéraire
                    </a>
                </div>
            `;

            marqueur.bindPopup(contenu);

            marqueur.on('click', function () {
                marqueur.openPopup();
            });

            nombre++;
        });

        const compteur = document.getElementById('nombre_biens_carte');

        if (compteur) {
            compteur.textContent = nombre + ' bien(s)';
        }

        if (nombre > 1) {
            carte.fitBounds(groupe.getBounds(), {
                padding: [30, 30],
                maxZoom: 13
            });
        } else if (nombre === 1) {
            carte.setView(groupe.getBounds().getCenter(), 14);
        }

        carte.on('popupopen', function (e) {
            const bouton = e.popup.getElement()?.querySelector('[data-bien-id]');

            if (bouton) {
                bouton.addEventListener('click', function () {
                    const id = Number(this.dataset.bienId);

                    if (typeof window.surChoixBien === 'function') {
                        window.surChoixBien(id);
                    } else {
                        console.warn('La fonction surChoixBien est introuvable.');
                    }
                });
            }
        });

        setTimeout(function () {
            carte.invalidateSize();
        }, 300);

        console.log('AJAMAT : ' + nombre + ' bien(s) affiché(s).');
    }

    function attendreLeaflet() {

        if (typeof L !== 'undefined') {
            initialiserCarte();
        } else {
            setTimeout(attendreLeaflet, 200);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attendreLeaflet);
    } else {
        attendreLeaflet();
    }

})();
</script>
