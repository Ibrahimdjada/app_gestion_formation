<?php
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;

require __DIR__ . '/vendor/autoload.php';

$dsn = 'smtp://72a7c8a1c097d5:d2d00e2c682af8@smtp.mailtrap.io:587';
$transport = Transport::fromDsn($dsn);
$mailer = new Mailer($transport);

// Récupère le lien depuis l'argument
$link = $argv[1] ?? 'Lien non fourni';


$to = $argv[2] ?? 'test@recipient.com';
$email = (new Email())
    ->from('ibrahim.djada68@gmail.com')
    ->to($to)
    ->subject('Réinitialisation de votre mot de passe')
    ->text("Bonjour,\n\nPour réinitialiser votre mot de passe, cliquez sur le lien suivant :\n$link\n\nCe lien expirera dans 1 heure.");

try {
    $mailer->send($email);
    echo "Email envoyé !";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}