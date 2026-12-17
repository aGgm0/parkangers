<?php
// Mentions légales, politique de confidentialité et déclaration d'accessibilité.

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/gabarit.php';

debutPage('Informations légales');
?>
        <section class="bloc" id="mentions">
            <h2 class="titre-parking">Mentions légales</h2>
            <p><strong>Éditeur :</strong> Alexandre PELAPRAT FLORE, développeur freelance, pour un projet partiel.<br>
               <strong>Contact :</strong> alex.pelapratflore@gmail.com</p>
            <p><strong>Hébergement :</strong> serveur du client, situé en France.</p>
            <p><strong>Données :</strong> disponibilités et caractéristiques des parkings issues de l'open data d'Angers Loire Métropole (licence ODbL). Adresses et fond de carte : Géoplateforme de l'IGN (Plan IGN). Recherche de lieux : Photon (Komoot), données © contributeurs OpenStreetMap (ODbL).</p>
        </section>

        <section class="bloc" id="confidentialite">
            <h2 class="titre-parking">Politique de confidentialité</h2>
            <p>ParkAngers s'utilise <strong>sans compte</strong>. Le compte est facultatif et sert seulement à garder des parkings favoris.</p>
            <ul>
                <li><strong>Avec un compte :</strong> nous conservons votre e-mail, votre mot de passe sous forme chiffrée (illisible, même pour nous) et vos favoris. Ils sont conservés jusqu'à la suppression de votre compte, ou 2 ans après votre dernière connexion.</li>
                <li><strong>Sécurité :</strong> les tentatives de connexion (adresse IP, date) sont conservées 6 mois pour bloquer les attaques.</li>
                <li><strong>Recherche et position :</strong> l'adresse que vous tapez et votre position GPS servent uniquement à trouver les parkings proches. Elles ne sont <strong>jamais enregistrées</strong>. La distance « depuis vous » est calculée directement sur votre téléphone : votre position n'est pas envoyée à notre serveur pour cela. Le texte tapé est transmis à l'IGN et à Photon (Komoot, Allemagne) par notre serveur : votre adresse IP ne leur est pas communiquée. Le fond de carte est chargé directement depuis l'IGN, qui voit donc votre adresse IP, comme pour tout site affichant une carte.</li>
                <li><strong>Itinéraire :</strong> le bouton « Y aller » ouvre Waze, Google Maps ou Plans. Ces services ont leur propre politique de confidentialité.</li>
                <li><strong>Recherches récentes :</strong> les 4 dernières destinations sont gardées <strong>uniquement sur votre téléphone</strong> (stockage local du navigateur), jamais envoyées à notre serveur. Le bouton « Effacer » de l'accueil les supprime.</li>
                <li><strong>Cookies :</strong> un seul cookie, strictement nécessaire à la connexion. Aucun cookie publicitaire ni de mesure d'audience.</li>
            </ul>
            <p><strong>Vos droits :</strong> dans « Mon compte », vous pouvez télécharger vos données ou supprimer votre compte à tout moment. Pour toute autre demande : <a href="mailto:alex.pelapratflore@gmail.com">alex.pelapratflore@gmail.com</a>. Vous pouvez aussi saisir la CNIL (cnil.fr).</p>
        </section>

        <section class="bloc" id="accessibilite">
            <h2 class="titre-parking">Déclaration d'accessibilité</h2>
            <p>ParkAngers a été conçu en suivant le <strong>RGAA 4</strong> : contrastes vérifiés (4,5:1 minimum), navigation complète au clavier, textes alternatifs, information jamais transmise par la couleur seule, zones tactiles d'au moins 44 px, compatibilité avec les lecteurs d'écran.</p>
            <p><strong>État de conformité :</strong> partiellement conforme. Aucun audit externe n'a encore été réalisé.</p>
            <p>Si vous rencontrez une difficulté, écrivez-nous : <a href="mailto:alex.pelapratflore@gmail.com">alex.pelapratflore@gmail.com</a>.</p>
        </section>
<?php finPage();
