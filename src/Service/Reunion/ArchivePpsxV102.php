<?php
namespace App\Service\Reunion;
/** ZIP OOXML limité au thème local livré ; secours lorsque PHP ZIP est absent. */
final class ArchivePpsxV102 {
 public const OVERWRITE=8;
 public int $numFiles=0;
 private array $entries=[];private ?string $destination=null;
 public function open(string $path,int $flags=0): bool {
  $this->entries=[];$this->numFiles=0;$this->destination=null;
  if($flags===self::OVERWRITE){$this->destination=$path;return true;}
  if(!is_file($path)||!is_readable($path)||filesize($path)>5242880)return false;
  $data=@file_get_contents($path);if($data===false)return false;
  $e=strrpos($data,"PK\x05\x06");if($e===false||strlen($data)<$e+22)return false;
  $end=unpack('vdisk/vstart/vcountDisk/vcount/Vsize/Voffset/vcomment',substr($data,$e+4,18));
  if($end['disk']!==0||$end['start']!==0||$end['count']>2000)return false;$pos=$end['offset'];$total=0;
  for($i=0;$i<$end['count'];$i++){
   if(substr($data,$pos,4)!=="PK\x01\x02"||strlen($data)<$pos+46)return false;
   $h=unpack('vcreated/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vname/vextra/vcomment/vdisk/vinternal/Vexternal/Voffset',substr($data,$pos+4,42));
   if(($h['flags']&1)||!in_array($h['method'],[0,8],true)||$h['size']>5242880)return false;
   $name=substr($data,$pos+46,$h['name']);$off=$h['offset'];if(substr($data,$off,4)!=="PK\x03\x04"||strlen($data)<$off+30)return false;
   $local=unpack('vname/vextra',substr($data,$off+26,4));$bytes=substr($data,$off+30+$local['name']+$local['extra'],$h['compressed']);
   if($h['method']===8){if(!function_exists('gzinflate'))return false;$bytes=@gzinflate($bytes,$h['size']+1);}
   if($bytes===false||strlen($bytes)!==$h['size']||sprintf('%u',crc32($bytes))!==sprintf('%u',$h['crc']))return false;
   $total+=strlen($bytes);if($total>20971520)return false;$this->entries[$name]=$bytes;$pos+=46+$h['name']+$h['extra']+$h['comment'];
  }$this->numFiles=count($this->entries);return true;
 }
 public function getNameIndex(int $i): string {return array_keys($this->entries)[$i];}
 public function getFromIndex(int $i): string {return $this->entries[$this->getNameIndex($i)];}
 public function getFromName(string $n): string|false {return $this->entries[$n]??false;}
 public function addFromString(string $n,string $s): bool {$this->entries[$n]=$s;$this->numFiles=count($this->entries);return true;}
 public function addFile(string $p,string $n): bool {$s=@file_get_contents($p);if($s===false)return false;return $this->addFromString($n,$s);}
 public function close(): bool {
  if($this->destination===null)return true;$body='';$central='';
  foreach($this->entries as $name=>$data){$offset=strlen($body);$size=strlen($data);$crc=crc32($data);$compressed=function_exists('gzdeflate')?gzdeflate($data,6):false;$method=$compressed===false?0:8;$bytes=$compressed===false?$data:$compressed;$len=strlen($name);$clen=strlen($bytes);
   $body.=pack('VvvvvvVVVvv',0x04034b50,20,0,$method,0,33,$crc,$clen,$size,$len,0).$name.$bytes;
   $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,$method,0,33,$crc,$clen,$size,$len,0,0,0,0,0,$offset).$name;
  }
  $out=$body.$central.pack('VvvvvVVv',0x06054b50,0,0,count($this->entries),count($this->entries),strlen($central),strlen($body),0);
  $written=@file_put_contents($this->destination,$out);return $written===strlen($out);
 }
}
