<?php
namespace App\Service\Reclamation;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;
final class TransportLwsV87 {
 public function creer(): TransportInterface {
  $motDePasse=NotificationsMessages::environnement('CITRAC_LWS_SMTP_PASSWORD');
  if($motDePasse==='')throw new \RuntimeException('Configurer CITRAC_LWS_SMTP_PASSWORD uniquement sur le serveur.');
  return Transport::fromDsn('smtps://'.rawurlencode('support.citrac@ndiasoft.com').':'.rawurlencode($motDePasse).'@mail.ndiasoft.com:465');
 }
 public function expediteur(): string {return NotificationsMessages::environnement('RECLAMATIONS_MAIL_FROM')?:'support.citrac@ndiasoft.com';}
}
