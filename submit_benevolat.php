<?php
header('Content-Type: application/json; charset=utf-8');

// ---------- Fonctions utilitaires ----------

function reponse(bool $succes, string $message): void {
    echo json_encode(['success' => $succes, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// Supprime les balises HTML, les retours à la ligne (anti-injection d'en-têtes) et limite la longueur
function nettoyer(string $valeur, int $max): string {
    $valeur = str_replace(["\r", "\n"], ' ', $valeur);
    $valeur = trim(strip_tags($valeur));
    return mb_substr($valeur, 0, $max, 'UTF-8');
}

// ---------- Méthode HTTP ----------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    reponse(false, 'Méthode non autorisée.');
}

// ---------- Anti-spam (champ honeypot) ----------

if (!empty($_POST['website'])) {
    reponse(false, 'Requête rejetée.');
}

// ---------- Lecture et nettoyage ----------

$nom          = nettoyer($_POST['fullName'] ?? '', 100);
$email        = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$telephone    = nettoyer($_POST['phone'] ?? '', 30);
$ville        = nettoyer($_POST['city'] ?? '', 100);
$disponibilite = nettoyer($_POST['availability'] ?? '', 60);
$motivation   = mb_substr(trim(strip_tags($_POST['motivation'] ?? '')), 0, 2000, 'UTF-8');

// Liste blanche des domaines : on ne garde que les valeurs connues
$domainesConnus = [
    'protection'  => "Protection de l'enfant",
    'education'   => 'Éducation et sensibilisation',
    'economie'    => 'Appui aux femmes entrepreneures',
    'sante'       => 'Santé, hygiène et eau',
    'plaidoyer'   => 'Plaidoyer et communication',
    'logistique'  => 'Logistique et administration',
];
$domainesSaisis = isset($_POST['domaines']) && is_array($_POST['domaines']) ? $_POST['domaines'] : [];
$domaines = [];
foreach ($domainesSaisis as $cle) {
    if (isset($domainesConnus[$cle])) {
        $domaines[] = $domainesConnus[$cle];
    }
}

// Liste blanche des disponibilités
$disponibilitesConnues = [
    'quelques_heures' => 'Quelques heures par semaine',
    'week_end'        => 'Un week-end par mois',
    'ponctuel'        => 'Ponctuel (lors d\'événements)',
    'temps_plein'     => 'Temps plein pour une période donnée',
];

// ---------- Validation ----------

if ($nom === '' || $telephone === '' || $motivation === '') {
    reponse(false, 'Veuillez remplir tous les champs obligatoires.');
}
if (!$email) {
    reponse(false, 'Adresse e-mail invalide.');
}
if (!isset($disponibilitesConnues[$disponibilite])) {
    reponse(false, 'Veuillez indiquer votre disponibilité.');
}
if (empty($domaines)) {
    reponse(false, 'Veuillez choisir au moins un domaine d\'engagement.');
}
if (mb_strlen($motivation, 'UTF-8') < 20) {
    reponse(false, 'Merci de détailler un peu plus votre motivation (20 caractères minimum).');
}
if (!isset($_POST['majeur'])) {
    reponse(false, 'Le bénévolat est ouvert aux personnes âgées d\'au moins 18 ans.');
}
if (!isset($_POST['consentement'])) {
    reponse(false, 'Veuillez accepter l\'utilisation de vos données pour traiter votre candidature.');
}

// ---------- Préparation de l'e-mail ----------

$destinataire = 'info@dief-rdc.org';

// Sujet encodé en UTF-8 pour conserver les accents
$sujet = '=?UTF-8?B?' . base64_encode('Nouvelle candidature bénévole : ' . $nom) . '?=';

$contenu  = "Nouvelle candidature bénévole reçue depuis le site DIEF-RDC\n";
$contenu .= str_repeat('-', 50) . "\n\n";
$contenu .= "Nom : $nom\n";
$contenu .= "E-mail : $email\n";
$contenu .= "Téléphone : $telephone\n";
$contenu .= "Ville / quartier : " . ($ville !== '' ? $ville : 'Non précisé') . "\n";
$contenu .= "Disponibilité : {$disponibilitesConnues[$disponibilite]}\n";
$contenu .= "Domaines : " . implode(', ', $domaines) . "\n\n";
$contenu .= "Motivation :\n$motivation\n\n";
$contenu .= str_repeat('-', 50) . "\n";
$contenu .= "Répondre directement à ce message écrit au candidat.\n";

// L'expéditeur reste un domaine DIEF (évite le rejet anti-spam) ; le candidat est en Reply-To
$entetes  = "From: Site DIEF-RDC <info@dief-rdc.org>\r\n";
$entetes .= "Reply-To: $nom <$email>\r\n";
$entetes .= "MIME-Version: 1.0\r\n";
$entetes .= "Content-Type: text/plain; charset=UTF-8\r\n";
$entetes .= "Content-Transfer-Encoding: 8bit\r\n";
$entetes .= "X-Mailer: PHP/" . phpversion();

// ---------- Envoi ----------

if (mail($destinataire, $sujet, $contenu, $entetes)) {
    reponse(true, 'Merci ! Votre candidature a bien été envoyée. Notre équipe vous contactera prochainement.');
} else {
    error_log('Erreur envoi candidature bénévole DIEF : ' . (error_get_last()['message'] ?? 'inconnue'));
    reponse(false, 'Erreur lors de l\'envoi. Veuillez réessayer ou écrire à info@dief-rdc.org.');
}