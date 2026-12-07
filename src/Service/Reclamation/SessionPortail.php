<?php
namespace App\Service\Reclamation;
use App\Entity\Reclamation\CompteClient;
use App\Security\LoginThrottler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Uid\Uuid;
final class SessionPortail
{
    private const KEY='citrac_portail_client';
    public function __construct(private EntityManagerInterface $em,private LoginThrottler $throttler) {}
    public function compte(Request $request): ?CompteClient {
        $s=$request->getSession()->get(self::KEY);if(!is_array($s)||!is_string($s['id']??null)||!Uuid::isValid($s['id']))return null;
        if(time()-($s['last']??0)>3600||time()-($s['start']??0)>28800){$this->deconnexion($request);return null;}
        $c=$this->em->find(CompteClient::class,Uuid::fromString($s['id']));
        if(!$c||!$c->isActif()||$c->getVersionAcces()!==($s['version']??null)){$this->deconnexion($request);return null;}
        $s['last']=time();$request->getSession()->set(self::KEY,$s);return $c;
    }
    public function connexion(Request $request,string $email,string $password): bool {
        $email=mb_strtolower(trim($email));$key=$this->throttler->buildKey('portail:'.$email,$request->getClientIp());
        if($this->throttler->getLockState($key)['locked'])return false;
        $c=$this->em->getRepository(CompteClient::class)->findOneBy(['email'=>$email]);
        // Hash témoin pour ne pas supprimer le coût de vérification sur un compte inconnu.
        $hash=$c?->getPassword()??'$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi';
        $ok=password_verify($password,$hash);
        if(!$c||!$c->isActif()||!$ok){$this->throttler->registerFailure($key,'portail:'.$email,$request->getClientIp());return false;}
        $this->throttler->reset($key);$request->getSession()->migrate(true);
        $request->getSession()->set(self::KEY,['id'=>(string)$c->getId(),'version'=>$c->getVersionAcces(),'start'=>time(),'last'=>time()]);return true;
    }
    public function deconnexion(Request $request): void { $request->getSession()->remove(self::KEY);$request->getSession()->migrate(true); }
    public function motDePasse(string $password): string {
        if(strlen($password)<12||strlen($password)>72||str_contains($password,chr(0)))throw new \InvalidArgumentException('Mot de passe : entre 12 et 72 octets, sans caractère nul.');
        return password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);
    }
}
