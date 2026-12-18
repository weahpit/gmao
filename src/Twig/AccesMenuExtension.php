<?php

namespace App\Twig;

use App\Service\Administration\AccesMenu;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class AccesMenuExtension extends AbstractExtension
{
    public function __construct(private readonly AccesMenu $acces)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('acces_menu', [$this, 'accesMenu']),
            new TwigFunction('acces_droit', [$this, 'accesDroit']),
        ];
    }

    public function accesMenu(string $route, string $droit = 'consulter'): bool
    {
        return $this->acces->peut($droit, $route);
    }

    public function accesDroit(string $droit): bool
    {
        return $this->acces->peut($droit);
    }
}
