<?php
$ok = mail(
    'info@dief-rdc.org',
    'Test envoi DIEF',
    "Ceci est un test depuis le serveur LWS.",
    "From: DIEF-RDC <info@dief-rdc.org>\r\nContent-Type: text/plain; charset=UTF-8"
);
echo $ok ? 'Envoi accepté par le serveur' : 'Échec de l\'envoi';