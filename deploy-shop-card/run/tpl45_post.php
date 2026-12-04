$DRY=%DRY%; $d=$_SERVER['DOCUMENT_ROOT']; CModule::IncludeModule('iblock');
$eg=$d.'/bitrix/templates/aspro-premier/components/bitrix/catalog/main/page_blocks/element_gm.php'; $s=file_get_contents($eg);
$a="['gm_card_1', 'gm_card_2', 'gm_card_3']"; echo 'whitelist matches '.substr_count($s,$a)."\n";
if(!$DRY && substr_count($s,$a)===1){ $bk=$d.'/upload/gm_deploy/fix-20261204-tpl45'.str_replace($d,'',$eg); @mkdir(dirname($bk),0755,true); copy($eg,$bk); file_put_contents($eg,str_replace($a,"['gm_card_1', 'gm_card_2', 'gm_card_3', 'gm_card_4', 'gm_card_5']",$s)); echo "element_gm patched\n"; }
$want=['license'=>['Лицензии (как Allsoft)',25],'soft1c'=>['Прайс-лист (как 1С)',26],'config'=>['Конфигуратор (как Huawei)',27]];
foreach($want as $x=>$v){ $e=CIBlockPropertyEnum::GetList([],['PROPERTY_ID'=>4350,'XML_ID'=>$x])->Fetch(); echo 'prop '.$x.' '.($e?$e['ID']:'add')."\n";
 if(!$DRY){ $pe=new CIBlockPropertyEnum; if($e) $pe->Update($e['ID'],['VALUE'=>$v[0],'SORT'=>$v[1]]); else $pe->Add(['PROPERTY_ID'=>4350,'VALUE'=>$v[0],'XML_ID'=>$x,'SORT'=>$v[1]]); }
 $u=CUserFieldEnum::GetList([],['USER_FIELD_ID'=>310,'XML_ID'=>$x])->Fetch(); echo 'uf '.$x.' '.($u?$u['ID']:'add')."\n";
 if(!$DRY){ $ue=new CUserFieldEnum; $ue->SetEnumValues(310,[$u?$u['ID']:'n0'=>['VALUE'=>$v[0],'XML_ID'=>$x,'SORT'=>$v[1]]]); } }
if(!$DRY){ BXClearCache(true,'/gm_card_resolve'); BXClearCache(true,'/bitrix/catalog.element'); CIBlock::clearIblockTagCache(53); }
echo $DRY?'DRY':'DONE';
