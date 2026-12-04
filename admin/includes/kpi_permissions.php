<?php
function spokeKpiPermissions($id, $save = null) {
    $path=__DIR__.'/kpi_permissions_data.php';
    $f=fopen($path,'c+');
    if(!$f || !flock($f,LOCK_EX)) throw new RuntimeException('Permissions unavailable');
    try {
        $prefix="<?php http_response_code(404); exit; ?>\n";
        $raw=stream_get_contents($f);$all=[];
        if($raw!=='') {
            if(substr($raw,0,strlen($prefix))!==$prefix) throw new RuntimeException('Invalid permissions storage');
            $all=json_decode(substr($raw,strlen($prefix)),true);
            if(!is_array($all)) throw new RuntimeException('Invalid permissions storage');
        }
        if($save!==null) $all[(string)(int)$id]=$save;
        if($save!==null || $raw==='') {
            $payload=$prefix.json_encode($all,JSON_THROW_ON_ERROR);rewind($f);
            if(fwrite($f,$payload)!==strlen($payload)) throw new RuntimeException('Could not save permissions');
            ftruncate($f,strlen($payload));fflush($f);
        }
        return $all[(string)(int)$id]??['add'=>true,'edit'=>true,'delete'=>true];
    } finally {flock($f,LOCK_UN);fclose($f);}
}
function enforceSpokeKpiPermissions() {
    if(isSuperAdmin())return;
    $page=basename($_SERVER['SCRIPT_NAME']??$_SERVER['SCRIPT_FILENAME']??'');
    if(!in_array($page,['publications.php','patents.php','conferences.php','webinars.php','internships.php','progress_reports.php'],true))return;
    $permissions=spokeKpiPermissions($_SESSION['user_id']);
    $action=$_POST['action']??$_GET['action']??'';$operation=null;
    if(in_array($action,['delete','delete_draft','delete_report','remove_attachment'],true))$operation='delete';
    elseif($page==='progress_reports.php' && $action==='new')$operation='add';
    elseif(($_SERVER['REQUEST_METHOD']??'')==='POST') {
        // Read-only lookup endpoints do not modify records.
        if(!in_array($action,['get_history','fetch_history','get_kpi_records','search_kpi'],true)) {
            $existing=(int)($_POST['edit_id']??$_POST['report_id']??0);
            $operation=($existing>0 || in_array($action,['request_correction','withdraw_report'],true))?'edit':'add';
        }
    }
    if($operation && empty($permissions[$operation])) {
        http_response_code(403);
        exit('This action has been disabled for your account by Super Admin. Please contact Super Admin.');
    }
}
