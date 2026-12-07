<?php
namespace App\Service\Reclamation;
/** Closed formatting grammar: all user text is escaped, no HTML, URLs or attributes accepted. */
final class TexteEnrichiV87 {
 public function rendu(string $texte,string $format='TEXTE'): string {
  if($format!=='MARKDOWN')return '<p>'.nl2br(htmlspecialchars($texte,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')).'</p>';
  $html='';$liste=null;
  foreach(explode("\n",str_replace(["\r\n","\r"],"\n",$texte)) as $ligne){
   $type=preg_match('/^\s*-\s+(.+)$/u',$ligne,$m)?'ul':(preg_match('/^\s*\d+\.\s+(.+)$/u',$ligne,$m)?'ol':null);
   if($liste!==$type){if($liste)$html.='</'.$liste.'>';if($type)$html.='<'.$type.'>';$liste=$type;}
   if($type){$html.='<li>'.$this->inline($m[1]).'</li>';continue;}
   if(preg_match('/^##\s+(.+)$/u',$ligne,$m))$html.='<h3>'.$this->inline($m[1]).'</h3>';
   elseif(preg_match('/^>\s?(.*)$/u',$ligne,$m))$html.='<blockquote>'.$this->inline($m[1]).'</blockquote>';
   elseif(trim($ligne)!=='')$html.='<p>'.$this->inline($ligne).'</p>';
   else $html.='<br>';
  }
  if($liste)$html.='</'.$liste.'>';return $html;
 }
 private function inline(string $texte): string {
  $tokens=preg_split('/(\*\*[^*\n]+\*\*|\*[^*\n]+\*|\+\+[^+\n]+\+\+|`[^`\n]+`)/u',$texte,-1,PREG_SPLIT_DELIM_CAPTURE) ?: [$texte];$html='';
  foreach($tokens as $token){$tag=null;$n=0;
   if(str_starts_with($token,'**')&&str_ends_with($token,'**')){$tag='strong';$n=2;}
   elseif(str_starts_with($token,'++')&&str_ends_with($token,'++')){$tag='u';$n=2;}
   elseif(str_starts_with($token,'*')&&str_ends_with($token,'*')&&strlen($token)>2){$tag='em';$n=1;}
   elseif(str_starts_with($token,'`')&&str_ends_with($token,'`')&&strlen($token)>2){$tag='code';$n=1;}
   $contenu=htmlspecialchars($n?substr($token,$n,-$n):$token,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$html.=$tag?'<'.$tag.'>'.$contenu.'</'.$tag.'>':$contenu;
  }return $html;
 }
}
