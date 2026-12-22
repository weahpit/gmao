<?php

namespace App\Service\Mobile;

use App\Entity\ApkVersion;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Gestion défensive des versions APK : la page de connexion reste utilisable
 * même si la migration n'a pas encore créé la table.
 */
final class ApkManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {
    }

    public function dernierePubliee(): ?ApkVersion
    {
        try {
            return $this->em->getRepository(ApkVersion::class)->findOneBy(['actif' => true], ['createdAt' => 'DESC']);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return ApkVersion[] */
    public function toutes(): array
    {
        return $this->em->getRepository(ApkVersion::class)->findBy([], ['createdAt' => 'DESC']);
    }

    public function dossier(): string
    {
        return $this->projectDir . '/public/uploads/apk';
    }

    public function chemin(ApkVersion $version): string
    {
        return $this->projectDir . '/public/' . ltrim($version->getFichier(), '/');
    }

    public function publier(ApkVersion $version): void
    {
        foreach ($this->toutes() as $autre) {
            if ($autre !== $version && $autre->isActif()) {
                $autre->setActif(false);
            }
        }
        $version->setActif(true);
        $this->em->persist($version);
        $this->em->flush();
    }
}
