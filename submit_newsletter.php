<?php
/* ==========================================================
   DIEF-RDC — Fonctions partagées de la newsletter
   Utilisé par submit_newsletter.php et confirm_newsletter.php
   ========================================================== */

// À adapter si l'adresse du site change
const SITE_URL        = 'https://dief-rdc.org';
const EXPEDITEUR      = 'info@dief-rdc.org';
const DOSSIER_DONNEES = __DIR__ . '/data';
const FICHIER_ABONNES = DOSSIER_DONNEES . '/abonnes-newsletter.csv';
const COLONNES        = ['date_inscription', 'email', 'prenom', 'statut', 'token', 'date_confirmation'];

function reponse(bool $succes, string $message): void {
    echo json_encode(['success' => $succes, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function nettoyer(string $valeur, int $max): string {
    $valeur = str_replace(["\r", "\n"], ' ', $valeur);
    $valeur = trim(strip_tags($valeur));
    return mb_substr($valeur, 0, $max, 'UTF-8');
}

// Empêche l'injection de formules dans un tableur (=, +, -, @)
function securiserCsv(string $valeur): string {
    return preg_match('/^[=+\-@]/', $valeur) ? "'" . $valeur : $valeur;
}

// Crée le dossier de données, protégé contre l'accès web
function preparerDossier(): void {
    if (!is_dir(DOSSIER_DONNEES)) {
        mkdir(DOSSIER_DONNEES, 0750, true);
    }
    if (!file_exists(DOSSIER_DONNEES . '/.htaccess')) {
        file_put_contents(DOSSIER_DONNEES . '/.htaccess', "Require all denied\n");
    }
}

// Exécute $action à l'intérieur d'un verrou exclusif (évite les écritures simultanées)
function avecVerrou(callable $action) {
    preparerDossier();
    $verrou = fopen(DOSSIER_DONNEES . '/.verrou', 'c');
    flock($verrou, LOCK_EX);
    try {
        return $action();
    } finally {
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
}

// Lit tous les abonnés. Gère aussi l'ancien format (sans en-tête, colonne « oui »)
function lireAbonnes(): array {
    if (!file_exists(FICHIER_ABONNES)) {
        return [];
    }
    $abonnes = [];
    $h = fopen(FICHIER_ABONNES, 'r');
    while (($l = fgetcsv($h)) !== false) {
        if ($l === [null] || ($l[0] ?? '') === 'date_inscription') {
            continue;
        }
        $l = array_pad($l, 6, '');
        $abonnes[] = [
            'date_inscription' => $l[0],
            'email'            => $l[1],
            'prenom'           => $l[2],
            // Ancien format : « oui » signifiait déjà inscrit
            'statut'           => $l[3] === 'oui' ? 'confirme' : $l[3],
            'token'            => $l[4],
            'date_confirmation' => $l[5],
        ];
    }
    fclose($h);
    return $abonnes;
}

// Réécrit le fichier complet via un fichier temporaire (écriture sans corruption)
function ecrireAbonnes(array $abonnes): bool {
    $temporaire = FICHIER_ABONNES . '.tmp';
    $h = fopen($temporaire, 'w');
    if ($h === false) {
        return false;
    }
    fputcsv($h, COLONNES);
    foreach ($abonnes as $a) {
        fputcsv($h, [
            $a['date_inscription'],
            securiserCsv($a['email']),
            securiserCsv($a['prenom']),
            $a['statut'],
            $a['token'],
            $a['date_confirmation'],
        ]);
    }
    fclose($h);
    return rename($temporaire, FICHIER_ABONNES);
}

// Envoie l'e-mail contenant le lien de confirmation
function envoyerConfirmation(string $email, string $prenom, string $token): bool {
    $lien   = SITE_URL . '/confirm_newsletter.php?token=' . $token;
    $salut  = $prenom !== '' ? "Bonjour $prenom," : 'Bonjour,';

    $corps  = "$salut\n\n";
    $corps .= "Merci de vous être inscrit(e) à la newsletter de DIEF-RDC.\n";
    $corps .= "Pour confirmer votre inscription, cliquez sur le lien suivant :\n\n";
    $corps .= "$lien\n\n";
    $corps .= "Si vous n'êtes pas à l'origine de cette demande, ignorez simplement ce message : aucune inscription ne sera activée.\n\n";
    $corps .= "DIEF-RDC\n";

    $sujet    = '=?UTF-8?B?' . base64_encode('Confirmez votre inscription à la newsletter DIEF-RDC') . '?=';
    $entetes  = "From: DIEF-RDC <" . EXPEDITEUR . ">\r\n";
    $entetes .= "Reply-To: " . EXPEDITEUR . "\r\n";
    $entetes .= "MIME-Version: 1.0\r\n";
    $entetes .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $entetes .= "Content-Transfer-Encoding: 8bit\r\n";
    $entetes .= "X-Mailer: PHP/" . phpversion();

    return mail($email, $sujet, $corps, $entetes);
}

// Active un abonnement à partir de son jeton. Renvoie : ok, deja, invalide ou erreur
function confirmerAbonnement(string $token): string {
    return avecVerrou(function () use ($token) {
        $abonnes = lireAbonnes();
        foreach ($abonnes as $i => $a) {
            if (hash_equals((string) $a['token'], $token)) {
                if ($a['statut'] === 'confirme') {
                    return 'deja';
                }
                $abonnes[$i]['statut']            = 'confirme';
                $abonnes[$i]['date_confirmation'] = date('Y-m-d H:i:s');
                return ecrireAbonnes($abonnes) ? 'ok' : 'erreur';
            }
        }
        return 'invalide';
    });
}