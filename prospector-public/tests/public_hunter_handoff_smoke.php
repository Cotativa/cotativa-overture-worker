<?php
declare(strict_types=1);

/** End-to-end synthetic Caçador → Peneira contract; no database, SMTP or API. */
function adm_prospector_normalize(string $s): string
{
    $s=mb_strtolower(trim($s),'UTF-8');
    $ascii=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
    if(is_string($ascii)&&$ascii!=='')$s=strtolower($ascii);
    return trim((string)preg_replace('/[^a-z0-9]+/',' ',$s));
}
$GLOBALS['screened']=[];
function adm_prospector_screening_enqueue_payload(array $payload,int $searchRunId=0): array
{
    $GLOBALS['screened'][]=['payload'=>$payload,'run_id'=>$searchRunId];
    return ['considered'=>count($payload['results']??[]),
        'screening_queued'=>count($payload['results']??[]),
        'screening_reused'=>0,'screening_invalid'=>0];
}
require dirname(__DIR__).'/admin/app/prospector_agents/qualifier.php';
$found=[
    ['name'=>'Solar Exemplo 1','category'=>'Solar Installer','email'=>'a@example.test'],
    ['name'=>'Sem E-mail Exemplo','category'=>'Empresa local','email'=>''],
    ['name'=>'Clima Exemplo','category'=>'Ar Condicionado','email'=>'b@example.test']
];
$r=adm_prospector_autopilot_process_payload([
    'segment'=>'Energia Solar','results'=>$found
],123);
if(($r['screening_queued']??0)!==3 || ($r['queued']??-1)!==0 || ($r['saved']??-1)!==0){
    throw new RuntimeException('Caçador must forward all results to Peneira, not SMTP or CRM');
}
if(count($GLOBALS['screened'])!==1 || $GLOBALS['screened'][0]['run_id']!==123){
    throw new RuntimeException('Search identity must be passed without side effects');
}
foreach(['a@example.test','b@example.test'] as $email){
    if(adm_prospector_autopilot_email_priority($email)!==0)
        throw new RuntimeException('Usable address must have neutral priority');
}
if(adm_prospector_autopilot_email_priority('')!==1)
    throw new RuntimeException('Missing email must not be treated as valid');

echo "PUBLIC_HUNTER_TO_SCREENING_OK\n";
