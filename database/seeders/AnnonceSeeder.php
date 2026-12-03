<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\Categorie;
use App\Models\Photo;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AnnonceSeeder extends Seeder
{
    /** Coordonnées réelles des villes (pour la carte Leaflet). */
    private const VILLES = [
        'Tétouan'     => [35.5785, -5.3684],
        'Martil'      => [35.6167, -5.2750],
        "M'diq"       => [35.6849, -5.3256],
        'Tanger'      => [35.7595, -5.8340],
        'Chefchaouen' => [35.1688, -5.2636],
        'Al Hoceïma'  => [35.2517, -3.9372],
        'Rabat'       => [34.0209, -6.8416],
        'Casablanca'  => [33.5731, -7.5898],
        'Fès'         => [34.0331, -5.0003],
        'Ifrane'      => [33.5228, -5.1106],
        'Marrakech'   => [31.6295, -7.9811],
        'Essaouira'   => [31.5085, -9.7595],
        'Agadir'      => [30.4278, -9.5981],
        'Ouarzazate'  => [30.9189, -6.8934],
        'Merzouga'    => [31.0802, -4.0133],
        'Oualidia'    => [32.7300, -9.0360],
    ];

    public function run(): void
    {
        // ---------- Partenaires ----------
        $profils = [
            ['Benali',     'Youssef', 'youssef.benali',  'Tétouan',    '+212 661 23 45 67'],
            ['El Idrissi', 'Salma',   'salma.elidrissi', 'Tanger',     '+212 662 34 56 78'],
            ['Amrani',     'Karim',   'karim.amrani',    'Casablanca', '+212 663 45 67 89'],
            ['Tazi',       'Imane',   'imane.tazi',      'Rabat',      '+212 664 56 78 90'],
            ['Berrada',    'Omar',    'omar.berrada',    'Marrakech',  '+212 665 67 89 01'],
            ['Alaoui',     'Khadija', 'khadija.alaoui',  'Fès',        '+212 666 78 90 12'],
        ];

        $partenaires = [];
        foreach ($profils as [$nom, $prenom, $surnom, $ville, $tel]) {
            $partenaires[] = Utilisateur::factory()->partenaire()->create([
                'nom'       => $nom,
                'prenom'    => $prenom,
                'surnom'    => $surnom,
                'email'     => $surnom . '@example.com',
                'telephone' => $tel,
                'adresse'   => 'Centre-ville, ' . $ville . ', Maroc',
            ]);
        }

        $cat = Categorie::pluck('id', 'nom');

        // [partenaire, catégorie, titre, description, prix DH/jour, ville,
        //  capacité, saison, poids kg, caution DH, livraison, frais livraison DH, premium]
        $annonces = [
            // ----- Tentes -----
            [0, 'Tentes', 'Tente Quechua 2 places - 2 Seconds Easy',
             "Tente à montage instantané, idéale pour un week-end à la plage de Martil ou en montagne. Étanche, avec double toit et sac de transport. Nettoyée après chaque location.",
             80, 'Tétouan', 2, 'toutes_saisons', 2.8, 300, true, 40, true],
            [1, 'Tentes', 'Tente familiale 6 places avec 2 chambres',
             "Grande tente tunnel avec deux chambres et un espace de vie central. Parfaite pour les familles et les sorties à Cap Spartel ou Achakar. Montage à deux personnes, environ 20 minutes.",
             180, 'Tanger', 6, 'ete', 14.5, 600, true, 80, false],
            [2, 'Tentes', 'Tente de bivouac légère 1 personne',
             "Tente ultralégère pour la randonnée et le bivouac, résiste au vent. Livrée avec sardines et tendeurs de rechange. Idéale pour le Toubkal ou le Rif.",
             70, 'Casablanca', 1, 'toutes_saisons', 1.6, 250, false, 0, false],
            [4, 'Couchage', 'Sac de couchage été léger (+10°C)',
             "Sac de couchage compact et léger, parfait pour les nuits douces de printemps et d'été, sur la côte ou en plaine. Se range dans un petit sac de compression. Lavé et désinfecté entre chaque location.",
              40, 'Marrakech', 1, 'ete', 0.9, 150, false, 0, true],

            // ----- Couchage -----
            [0, 'Couchage', 'Sac de couchage grand froid (-10°C)',
             "Sac de couchage momie, confort jusqu'à -5°C, pour les nuits d'hiver à Ifrane ou dans le Moyen Atlas. Lavé et désinfecté entre chaque location.",
             50, 'Tétouan', 1, 'hiver', 1.9, 200, false, 0, false],
            [3, 'Couchage', 'Matelas gonflable double avec pompe électrique',
             "Matelas gonflable deux places avec pompe électrique 12 V et 220 V. Très confortable, gonflage en deux minutes.",
             60, 'Rabat', 2, 'toutes_saisons', 4.2, 200, true, 30, false],
            [5, 'Couchage', 'Hamac double avec moustiquaire',
             "Hamac double en nylon parachute avec sangles d'accrochage et moustiquaire intégrée. Supporte 200 kg, idéal pour la forêt de Ifrane ou la côte.",
             35, 'Fès', 2, 'ete', 0.9, 100, false, 0, false],

            // ----- Cuisine -----
            [1, 'Cuisine', 'Réchaud à gaz 2 feux avec valise',
             "Réchaud à deux feux avec valise de transport, branchement sur cartouche butane. Cartouche non fournie. Parfait pour les séjours en camping.",
             45, 'Tanger', null, 'toutes_saisons', 3.5, 150, true, 30, false],
            [2, 'Cuisine', 'Glacière rigide 50 L - 48 h de fraîcheur',
             "Glacière rigide de 50 litres qui garde le froid jusqu'à 48 heures avec des pains de glace. Deux pains de glace fournis.",
             60, 'Casablanca', null, 'ete', 5.0, 200, true, 40, false],
            [4, 'Cuisine', 'Kit vaisselle de camping 4 personnes',
             "Assiettes, verres, couverts, casserole et poêle, le tout dans un sac. Aluminium anodisé, léger et facile à nettoyer.",
             40, 'Marrakech', 4, 'toutes_saisons', 2.2, 100, false, 0, false],

            // ----- Éclairage et énergie -----
            [3, 'Éclairage et énergie', 'Lampe frontale rechargeable 1000 lumens',
             "Lampe frontale puissante, autonomie de 10 heures, rechargeable par USB-C. Étanche, adaptée aux randonnées de nuit.",
             25, 'Rabat', null, 'toutes_saisons', 0.2, 100, false, 0, false],
            [5, 'Éclairage et énergie', 'Batterie portable 300 W (station d\'énergie)',
             "Station d'énergie portable avec prises 220 V, USB et 12 V. Permet de charger téléphones, ordinateur et mini-réfrigérateur pendant 2 jours.",
             200, 'Fès', null, 'toutes_saisons', 4.0, 1200, true, 50, true],
            [0, 'Éclairage et énergie', 'Lanterne LED de camping avec panneau solaire',
             "Lanterne rechargeable au soleil ou par USB, trois intensités et mode SOS. Éclaire une tente familiale sans problème.",
             30, 'Martil', null, 'ete', 0.5, 80, false, 0, false],

            // ----- Mobilier -----
            [2, 'Mobilier', 'Table pliante + 4 chaises de camping',
             "Table en aluminium pliable, avec quatre chaises assorties dans un sac. Légère, stable sur le sable et l'herbe.",
             90, 'Casablanca', 4, 'toutes_saisons', 11.0, 300, true, 50, false],
            [1, 'Mobilier', 'Fauteuil de camping rembourré avec porte-gobelet',
             "Fauteuil confortable pliant, dossier haut et accoudoirs. Idéal pour les longues soirées en bord de mer.",
             25, 'Tanger', 1, 'ete', 3.2, 100, false, 0, false],

            // ----- Caravaning -----
            [4, 'Caravaning', 'Caravane Hobby 4 couchages (attelage inclus)',
             "Caravane Hobby bien équipée avec cuisine, douche, WC et frigo. Attelage et barre de remorquage fournis, un véhicule avec crochet d'attelage est nécessaire. Contrôle technique à jour.",
             750, 'Marrakech', 4, 'toutes_saisons', 950.0, 5000, false, 0, true],
            [3, 'Caravaning', 'Caravane Adria 2 places, idéale pour la côte',
             "Petite caravane légère, facile à tracter avec une voiture familiale. Équipée d'un lit double, d'une kitchenette et d'un auvent. Parfaite pour Oualidia ou Essaouira.",
             550, 'Rabat', 2, 'ete', 650.0, 4000, false, 0, false],
            [0, 'Caravaning', 'Auvent de caravane 3 m x 2,5 m',
             "Auvent gonflable pour caravane, rapide à monter, avec sol et parois latérales. Ajoute un grand espace de vie à l'ombre.",
             120, 'Tétouan', 4, 'ete', 12.0, 500, true, 60, false],
            [5, 'Caravaning', 'Remorque bagagère pour matériel de camping',
             "Remorque fermée de 750 kg, avec feux homologués. Pratique pour transporter le matériel de camping et les vélos.",
             200, 'Fès', null, 'toutes_saisons', 180.0, 1500, false, 0, false],

            // ----- Randonnée et bivouac -----
            [2, 'Randonnée et bivouac', 'Sac à dos de randonnée 60 L',
             "Sac à dos avec dos réglable et housse de pluie. Parfait pour une randonnée de 2 à 3 jours dans le Haut Atlas.",
             55, 'Casablanca', null, 'toutes_saisons', 1.8, 200, false, 0, false],
            [4, 'Randonnée et bivouac', 'Bâtons de randonnée télescopiques (paire)',
             "Bâtons en carbone avec dragonnes, légers et réglables. Idéaux pour la montée du Toubkal.",
             30, 'Marrakech', null, 'toutes_saisons', 0.5, 100, false, 0, false],
            [1, 'Randonnée et bivouac', 'Bivy bag étanche Gore-Tex',
             "Housse de bivouac imperméable et respirante, pour les nuits à la belle étoile sans tente. Compacte et légère.",
             60, 'Chefchaouen', 1, 'toutes_saisons', 0.7, 250, false, 0, false],
            [3, 'Randonnée et bivouac', 'Kit bivouac complet 2 personnes (tente, sacs, réchaud)',
             "Tout le nécessaire pour deux personnes en un seul pack : tente, deux sacs de couchage, deux matelas et un réchaud. Idéal pour découvrir le bivouac sans investir.",
             220, 'Al Hoceïma', 2, 'toutes_saisons', 9.0, 800, true, 70, true],
        ];

        $debut = Carbon::today();

        foreach ($annonces as $idx => [$p, $catNom, $titre, $desc, $prix, $ville, $capacite, $saison, $poids,
                               $caution, $livraison, $frais, $premium]) {

            [$lat, $lng] = self::VILLES[$ville];

            $annonce = Annonce::factory()->create([
                'partenaire_id'      => $partenaires[$p]->id,
                'categorie_id'       => $cat[$catNom],
                'titre'              => $titre,
                'description'        => $desc,
                'prix_jour'          => $prix,
                'ville'              => $ville,
                'latitude'           => $lat + mt_rand(-40, 40) / 10000,
                'longitude'          => $lng + mt_rand(-40, 40) / 10000,
                'date_dispo'         => $debut,
                'date_fin_dispo'     => $debut->copy()->addMonths(6),
                'capacite'           => $capacite,
                'saison'             => $saison,
                'poids_kg'           => $poids,
                'caution'            => $caution,
                'livraison_possible' => $livraison,
                'frais_livraison'    => $frais,
                'premium_debut'      => $premium ? $debut : null,
                'premium_fin'        => $premium ? $debut->copy()->addDays(15) : null,
                'archivee'           => false,
            ]);

            // Photos de l'annonce n° $n : public/images/seed/{n}.jpg (photo principale),
            // puis {n}-2.jpg et {n}-3.jpg si ces fichiers existent.
            $n = $idx + 1;
            Photo::create(['annonce_id' => $annonce->id, 'chemin' => "images/seed/{$n}.jpg"]);

            foreach ([2, 3] as $k) {
                if (file_exists(public_path("images/seed/{$n}-{$k}.jpg"))) {
                    Photo::create(['annonce_id' => $annonce->id, 'chemin' => "images/seed/{$n}-{$k}.jpg"]);
                }
            }
        }
    }
}