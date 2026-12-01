<?php
header('Content-Type: application/json; charset=utf-8');

function reponse(bool $succes, string $message): void {
    echo json_encode(['success' => $succes, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function nettoyer(string $valeur, int $max): string {
    $valeur = str_replace(["\r", "\n"], ' ', $valeur);
    $valeur = trim(strip_tags($valeur));
    return mb_substr($valeur, 0, $max, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    reponse(false, 'Méthode non autorisée.');
}

// Données envoyées en JSON par dief.js (repli sur les données de formulaire)
$brut = file_get_contents('php://input');
$data = json_decode($brut, true);
if (!is_array($data)) {
    $data = $_POST;
}

// Anti-spam : le champ caché doit rester vide
if (!empty($data['website'])) {
    reponse(false, 'Requête rejetée.');
}

$montant       = filter_var($data['customAmount'] ?? null, FILTER_VALIDATE_FLOAT);
$nom           = nettoyer($data['fullName'] ?? '', 100);
$email         = filter_var(trim($data['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$modePaiement  = nettoyer($data['paymentMethod'] ?? '', 40);

$modesConnus = ['bank_transfer', 'mobile_money', 'paypal'];

if ($montant === false || $montant <= 0) {
    reponse(false, 'Veuillez choisir ou saisir un montant valide.');
}
if ($nom === '' || !$email) {
    reponse(false, 'Veuillez renseigner votre nom et une adresse e-mail valide.');
}
if (!in_array($modePaiement, $modesConnus, true)) {
    reponse(false, 'Veuillez choisir une méthode de paiement.');
}

// Le paiement en ligne n'est pas encore branché : on ne prétend pas avoir débité
reponse(
    false,
    "Merci pour votre intention de don de {$montant} $. Le paiement en ligne n'est pas encore disponible : aucun montant n'a été débité. Pour donner dès maintenant, écrivez-nous à info@dief-rdc.org."
);