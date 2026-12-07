<?php
namespace App\Twig;
use App\Service\Reclamation\TexteEnrichiV87;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
final class TexteEnrichiV87Extension extends AbstractExtension {
 public function __construct(private TexteEnrichiV87 $texte) {}
 public function getFilters(): array {return [new TwigFilter('rc_rich',[$this->texte,'rendu'],['is_safe'=>['html']])];}
}
