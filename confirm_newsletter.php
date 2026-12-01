<?php
require_once __DIR__ . '/newsletter-lib.php';
header('Content-Type: text/html; charset=utf-8');

$token  = $_GET['token'] ?? '';
$statut = preg_match('/^[a-f0-9]{64}$/', $token) ? confirmerAbonnement($token) : 'invalide';

$textes = [
    'ok'       => ['Inscription confirmée', 'Merci ! Vous recevrez désormais la newsletter de DIEF-RDC.'],
    'deja'     => ['Déjà confirmée', 'Votre inscription était déjà active. Merci pour votre fidélité.'],
    'invalide' => ['Lien invalide', "Ce lien de confirmation n'est pas valide. Vous pouvez vous réinscrire depuis la page newsletter."],
    'erreur'   => ['Erreur technique', "Nous n'avons pas pu enregistrer votre confirmation. Réessayez plus tard ou écrivez-nous à info@dief-rdc.org."],
];
[$titre, $texte] = $textes[$statut];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= htmlspecialchars($titre) ?> · DIEF-RDC</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="Images/logo blanc.png" type="image/png">
</head>
<body>

    <header>
        <div class="container">
            <div class="logo">
                <a href="index.html" aria-label="Accueil DIEF">
                    <img src="Images/logo blanc.png" alt="Logo DIEF-RDC : Développement Intégral de l'Enfant et de la Femme">
                </a>
            </div>
        </div>
    </header>

    <main id="contenu">
        <section class="error-404-container">
            <h1 class="error-404-title" style="font-size:clamp(2rem,5vw,3rem);"><?= htmlspecialchars($titre) ?></h1>
            <p class="error-404-message"><?= htmlspecialchars($texte) ?></p>
            <div class="error-404-actions">
                <a href="index.html" class="btn primary-btn">Retour à l'accueil</a>
                <a href="newsletter.html" class="btn">Page newsletter</a>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <div class="footer-bottom">
                &copy; 2026 DIEF-RDC. Tous droits réservés. Développé par Jaka Dev.
            </div>
        </div>
    </footer>

</body>
</html>