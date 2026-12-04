<?php
declare(strict_types=1);
/**
 * Synthetic public QA for the exact public copy of Cotativa's free niche and
 * pre-validation priority logic. No real companies, emails, API keys or network.
 */
function public_check(bool $ok,string $why): void
{
    if(!$ok) throw new RuntimeException('PUBLIC_PROSPECTOR: '.$why);
}
function adm_prospector_normalize(string $value): string
{
    $value=trim(mb_strtolower($value,'UTF-8'));
    $ascii=@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value);
    if(is_string($ascii)&&$ascii!=='')$value=strtolower($ascii);
    return trim((string)preg_replace('/[^a-z0-9]+/',' ',$value));
}
require dirname(__DIR__).'/admin/app/prospector_niche_relevance.php';
require dirname(__DIR__).'/admin/app/prospector_agents/priority.php';

$testCases=[
    ['Ar Condicionado', ['name'=>'Ar Clima Serviços Fictícios','category'=>'Instalação de ar condicionado'], 'relevant'],
    ['Aquecedor a Gás', ['name'=>'Somente Refrigeração Exemplo','category'=>'Aquecedor a Gás'], 'relevant'],
    ['Energia Solar', ['name'=>'Loja de Roupas Fictícia','category'=>'Clothing Store'], 'off_topic'],
    ['Refrigeração Comercial', ['name'=>'Serviços Genéricos Exemplo','category'=>'Empresa local'], 'review'],
    ['Estacionamentos', ['name'=>'Estacionamento Fictício','category'=>'Parking'], 'not_evaluated'],
];
foreach($testCases as [$niche,$company,$expected]){
    $actual=adm_prospector_niche_relevance_assess($niche,$company);
    public_check($actual['status']===$expected,$niche.' relevance expected '.$expected.', got '.$actual['status']);
}
$hvac=['name'=>'Refrigeração Sem Aquecimento','category'=>'Aquecedor a Gás'];
$hybrid=['name'=>'Clima e Aquecedores (Exemplo)','category'=>'Aquecedor a Gás',
    'tags'=>['services'=>'Instalação de aquecedores a gás e ar-condicionado']];
$heater=['name'=>'Aquecedores Exemplo Ltda','category'=>'Aquecedor a Gás'];
public_check(!adm_prospector_niche_send_gate('Aquecedor a Gás',$hvac)['allowed'],
    'Cooling-only company must not get heating pitch');
public_check(adm_prospector_niche_send_gate('Aquecedor a Gás',$heater)['allowed'],
    'Verified-by-name heating niche remains viable');
public_check(adm_prospector_niche_send_gate('Aquecedor a Gás',$hybrid)['allowed'],
    'Documented hybrid business must remain eligible for manual downstream checks');

$makeJob=static function(int $id,string $email,int $screenScore=90,string $website='') : array {
    return [
        'id'=>$id,
        'segment'=>'Energia Solar',
        'company_json'=>json_encode([
            'name'=>'Energia Solar Exemplo '.$id,
            'category'=>'Solar Installer',
            'email'=>$email,
            'website'=>$website,
            'phone'=>'(00) 0000-0000',
            'city'=>'Cidade Fictícia',
        ],JSON_THROW_ON_ERROR),
        'screening_score'=>$screenScore,
        'diagnosis_result_json'=>'{}'
    ];
};
$gmail=adm_prospector_verification_priority($makeJob(1,'lead@example.test'));
$corp=adm_prospector_verification_priority($makeJob(1,'vendas@example.org'));
public_check($gmail['score']===$corp['score'],
    'Provider-neutral business score; free email domains must not be penalized');
public_check($gmail['eligible']===true,'strong fictional business meets minimum priority');
$invalid=adm_prospector_verification_priority($makeJob(2,'sem-email'));
public_check($invalid['eligible']===false && $invalid['score']===0,
    'Malformed email never passes prioritization');
$coolingJob=$makeJob(9,'abc@example.test');
$coolingJob['segment']='Aquecedor a Gás';
$coolingJob['company_json']=json_encode([
    'name'=>'Somente Refrigeração Exemplo','category'=>'Aquecedor a Gás',
    'email'=>'abc@example.test'
],JSON_THROW_ON_ERROR);
public_check(adm_prospector_verification_priority($coolingJob)['eligible']===false,
    'Niche mismatch veto before any paid verification');

$pending=$makeJob(3,'wait@example.test',65);
$pending['previous_result_json']=json_encode(['verification_reason'=>'verifalia_pending'],JSON_THROW_ON_ERROR);
$ranked=adm_prospector_verification_rank_jobs([$makeJob(5,'a@example.test'),$pending,$makeJob(4,'b@example.test')],2);
public_check(count($ranked)===2 && $ranked[0]['id']===3,
    'Existing external verification must be polled before a new paid request');

// Contract: this component is deterministic and must not acquire server access.
foreach(['admin/app/prospector_niche_relevance.php','admin/app/prospector_agents/priority.php'] as $file){
    $src=file_get_contents(dirname(__DIR__).'/'.$file);
    public_check(is_string($src) && $src!=='','source must exist');
    foreach(['adm_db(', 'curl_exec(', 'shell_exec(', 'smtp_send(', 'GITHUB_TOKEN','MAIL_PASSWORD','BEGIN PRIVATE KEY'] as $bad){
        public_check(!str_contains($src,$bad),'no runtime side effect or secret marker: '.$bad);
    }
}
echo "PUBLIC_PROSPECTOR_NICHE_PRIORITY_OK\n";
