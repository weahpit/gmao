<?php
declare(strict_types=1);
namespace App\Service\Administration;
final class PolitiqueMotDePasse
{
    /** Limite octets compatible avec les anciens comptes bcrypt. Aucun trim du secret. */
    public static function verifier(string $secret,string $confirmation): void
    {
        if(mb_strlen($secret)<12||strlen($secret)>72)throw new \InvalidArgumentException('Utilisez au moins 12 caractères et au maximum 72 octets (les caractères accentués peuvent compter pour plusieurs octets).');
        if(preg_match('/[\x00-\x1F\x7F]/',$secret)||trim($secret)==='')throw new \InvalidArgumentException('Le mot de passe ne doit pas contenir de caractères de contrôle ni être composé uniquement d’espaces.');
        if(!hash_equals($secret,$confirmation))throw new \InvalidArgumentException('Les deux nouveaux mots de passe ne correspondent pas.');
    }
}
