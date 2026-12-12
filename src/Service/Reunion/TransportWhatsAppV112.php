<?php
namespace App\Service\Reunion;
use Symfony\Contracts\HttpClient\HttpClientInterface;
/** API officielle Meta, modèle approuvé requis hors fenêtre de conversation. */
final class TransportWhatsAppV112 {
 public function __construct(private HttpClientInterface $http){}
 private function env(string $k): string {return trim((string)($_ENV[$k]??$_SERVER[$k]??getenv($k)?:''));}
 public function configure(): bool {return $this->env('CITRAC_WHATSAPP_TOKEN')!==''&&preg_match('/^[0-9]+$/D',$this->env('CITRAC_WHATSAPP_PHONE_ID'))===1&&preg_match('/^v[0-9]+\.[0-9]+$/D',$this->env('CITRAC_WHATSAPP_VERSION'))===1&&preg_match('/^[a-z0-9_]+$/D',$this->env('CITRAC_WHATSAPP_TEMPLATE'))===1;}
 public function envoyer(string $numero,string $invitation): string {
  if(!$this->configure())throw new \DomainException('WhatsApp automatique non configuré.');
  if(mb_strlen($invitation)>1024)throw new \DomainException('Invitation WhatsApp trop longue : 1 024 caractères maximum pour ce modèle.');
  $response=$this->http->request('POST','https://graph.facebook.com/'.$this->env('CITRAC_WHATSAPP_VERSION').'/'.$this->env('CITRAC_WHATSAPP_PHONE_ID').'/messages',[
   'auth_bearer'=>$this->env('CITRAC_WHATSAPP_TOKEN'),'timeout'=>20,'max_redirects'=>0,'json'=>['messaging_product'=>'whatsapp','to'=>DiffusionReunionV112::telephone($numero),'type'=>'template','template'=>['name'=>$this->env('CITRAC_WHATSAPP_TEMPLATE'),'language'=>['code'=>$this->env('CITRAC_WHATSAPP_LANGUAGE')?:'fr'],'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>$invitation]]]]]]]);
  $status=$response->getStatusCode();if($status>=500)throw new \RuntimeException('Acceptation Meta indéterminée.');$data=$response->toArray(false);if($status>=200&&$status<300&&empty($data['messages'][0]['id']))throw new \RuntimeException('Référence Meta absente, acceptation indéterminée.');if($status<200||$status>=300)throw new \DomainException('Le fournisseur WhatsApp a refusé le message. Vérifiez modèle, numéro et consentement.');return mb_substr((string)$data['messages'][0]['id'],0,180);
 }
}
