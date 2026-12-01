<?php
header('Content-Type: application/json; charset=utf-8');

function reponse(bool $succes, string $message): void {
    echo json_encode(['success' => $succes, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// Une seule ligne : supprime retours à la ligne et balises (anti-injection d'en-têtes)
function nettoyer(string $valeur, int $max): string {
    $valeur = str_replace(["\r", "\n"], ' ', $valeur);
    $valeur = trim(strip_tags($valeur));
    return mb_substr($valeur, 0, $max, 'UTF-8');
}

// Texte multiligne : on garde les sauts de ligne, on retire les balises
function texteLong(string $valeur, int $max): string {
    $valeur = str_replace("\r\n", "\n", trim(strip_tags($valeur)));
    return mb_substr($valeur, 0, $max, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    reponse(false, 'Méthode non autorisée.');
}

// Anti-spam : le champ caché doit rester vide
if (!empty($_POST['website'])) {
    reponse(false, 'Requête rejetée.');
}

$nom     = nettoyer($_POST['name'] ?? '', 100);
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$sujet   = nettoyer($_POST['subject'] ?? '', 100);
$message = texteLong($_POST['message'] ?? '', 2000);

if ($nom === '' || $sujet === '' || $message === '') {
    reponse(false, 'Veuillez remplir tous les champs obligatoires.');
}
if (!$email) {
    reponse(false, 'Adresse e-mail invalide.');
}
if (mb_strlen($message, 'UTF-8') < 5) {
    reponse(false, 'Votre message est trop court.');
}

$destinataire = 'info@dief-rdc.org';
$sujetMail    = '=?UTF-8?B?' . base64_encode('Contact site : ' . $sujet) . '?=';

$contenu  = "Nouveau message reçu depuis le site DIEF-RDC\n";
$contenu .= str_repeat('-', 50) . "\n\n";
$contenu .= "Nom : $nom\n";
$contenu .= "E-mail : $email\n";
$contenu .= "Sujet : $sujet\n\n";
$contenu .= "Message :\n$message\n\n";
$contenu .= str_repeat('-', 50) . "\n";
$contenu .= "Répondre directement à ce message écrit à l'expéditeur.\n";

$entetes  = "From: Site DIEF-RDC <info@dief-rdc.org>\r\n";
$entetes .= "Reply-To: $nom <$email>\r\n";
$entetes .= "MIME-Version: 1.0\r\n";
$entetes .= "Content-Type: text/plain; charset=UTF-8\r\n";
$entetes .= "Content-Transfer-Encoding: 8bit\r\n";
$entetes .= "X-Mailer: PHP/" . phpversion();

if (mail($destinataire, $sujetMail, $contenu, $entetes)) {
    reponse(true, 'Merci ! Votre message a bien été envoyé. Nous vous répondrons dans les meilleurs délais.');
}

error_log('Erreur envoi contact DIEF : ' . (error_get_last()['message'] ?? 'inconnue'));
reponse(false, "Erreur lors de l'envoi. Veuillez réessayer ou écrire à info@dief-rdc.org.");