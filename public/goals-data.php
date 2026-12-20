<?php
require dirname(__DIR__) . '/includes/common.php';
header('Content-Type: application/json; charset=UTF-8');
$current=user(false,true);$uid=$current['user_id'];
$transactionOpen=false;
function goal_state($uid)
{
    $goals=[];$entries=[];
    foreach(rows('SELECT * FROM goals WHERE user_id=? ORDER BY created_at,goal_id',[$uid]) as $g)$goals[]=['id'=>$g['goal_id'],'title'=>$g['goal_title'],'category'=>$g['category'],'target'=>(int)$g['target_amount'],'unit'=>$g['unit'],'dueDate'=>$g['target_date'],'notes'=>$g['description'],'createdAt'=>(int)$g['created_at'],'sample'=>(bool)$g['sample']];
    foreach(rows('SELECT p.* FROM goal_progress p JOIN goals g ON g.goal_id=p.goal_id WHERE g.user_id=? ORDER BY p.created_at,p.entry_id',[$uid]) as $e)$entries[]=['id'=>$e['entry_id'],'goalId'=>$e['goal_id'],'amount'=>(int)$e['amount'],'date'=>$e['date'],'notes'=>$e['notes'],'createdAt'=>(int)$e['created_at']];
    return ['version'=>1,'goals'=>$goals,'entries'=>$entries];
}
function goal_is_complete($goalId,$target)
{
    $progress=one('SELECT COALESCE(SUM(amount),0) AS total FROM goal_progress WHERE goal_id=?',[$goalId]);
    return (int)$progress['total'] >= (int)$target;
}
function save_completion_time($goalId,$target,$wasComplete)
{
    $complete=goal_is_complete($goalId,$target);
    if($complete && !$wasComplete){
        sql('UPDATE goals SET completed_at=CURRENT_TIMESTAMP(6) WHERE goal_id=?',[$goalId]);
    }elseif(!$complete && $wasComplete){
        sql('UPDATE goals SET completed_at=NULL WHERE goal_id=?',[$goalId]);
    }
}
try{
 if(posted()){
    $payload=json_decode(file_get_contents('php://input'),true);
    if(!is_array($payload))throw new InvalidArgumentException('Invalid request.');
    csrf($payload['csrf_token']??'');
    $action=choice($payload,'action',['save_goal','delete_goal','save_entry','delete_entry','samples']);
    db()->begin_transaction();
    $transactionOpen=true;
    if(!one('SELECT user_id FROM users WHERE user_id=? FOR UPDATE',[$uid]))throw new InvalidArgumentException('Please log in again.');
    if($action==='save_goal'){
        $id=text($payload,'id',80,false);
        $title=text($payload,'title',80);$category=choice($payload,'category',['Wellness','Support','Healthy habits','Personal']);
        $target=number($payload,'target',1,10000);$unit=text($payload,'unit',30);$due=date_value($payload,'dueDate');$notes=text($payload,'notes',500,false);
        $values=[$title,$category,$target,$unit,$due,$notes];
        if($id==='')sql('INSERT INTO goals (goal_title,category,target_amount,unit,target_date,description,goal_id,user_id,created_at) VALUES (?,?,?,?,?,?,?,?,?)',array_merge($values,[bin2hex(random_bytes(16)),$uid,(int)round(microtime(true)*1000)]));
        else {
            $goal=owned('goals','goal_id',$id,$uid);
            $wasComplete=goal_is_complete($id,$goal['target_amount']);
            sql('UPDATE goals SET goal_title=?,category=?,target_amount=?,unit=?,target_date=?,description=? WHERE goal_id=? AND user_id=?',array_merge($values,[$id,$uid]));
            save_completion_time($id,$target,$wasComplete);
        }
    }elseif($action==='delete_goal'){
        $id=text($payload,'id',80);owned('goals','goal_id',$id,$uid);
        sql('DELETE FROM goals WHERE goal_id=? AND user_id=?',[$id,$uid]);
    }elseif($action==='save_entry'){
        $id=text($payload,'id',80,false);$goalId=text($payload,'goalId',80);
        $goal=owned('goals','goal_id',$goalId,$uid);
        if($id!==''){
            $entry=one('SELECT p.entry_id,p.goal_id FROM goal_progress p JOIN goals g ON g.goal_id=p.goal_id WHERE p.entry_id=? AND g.user_id=?',[$id,$uid]);
            if(!$entry||$entry['goal_id']!==$goalId)throw new InvalidArgumentException('Progress update not found.');
        }
        $amount=number($payload,'amount',1,10000);$date=date_value($payload,'date',true);$notes=text($payload,'notes',500,false);
        $wasComplete=goal_is_complete($goalId,$goal['target_amount']);
        if($id==='')sql('INSERT INTO goal_progress (entry_id,goal_id,amount,date,notes,created_at) VALUES (?,?,?,?,?,?)',[bin2hex(random_bytes(16)),$goalId,$amount,$date,$notes,(int)round(microtime(true)*1000)]);
        else sql('UPDATE goal_progress SET amount=?,date=?,notes=? WHERE entry_id=?',[$amount,$date,$notes,$id]);
        save_completion_time($goalId,$goal['target_amount'],$wasComplete);
    }elseif($action==='delete_entry'){
        $id=text($payload,'id',80);
        $entry=one('SELECT p.goal_id,g.target_amount FROM goal_progress p JOIN goals g ON g.goal_id=p.goal_id WHERE p.entry_id=? AND g.user_id=?',[$id,$uid]);
        if(!$entry)throw new InvalidArgumentException('Progress update not found.');
        $wasComplete=goal_is_complete($entry['goal_id'],$entry['target_amount']);
        sql('DELETE FROM goal_progress WHERE entry_id=?',[$id]);
        save_completion_time($entry['goal_id'],$entry['target_amount'],$wasComplete);
    }elseif($action==='samples'){
        if(one('SELECT goal_id FROM goals WHERE user_id=? LIMIT 1',[$uid]))throw new InvalidArgumentException('Sample goals are available only when your goal list is empty.');
        foreach([['Go for a walk','Wellness',5,'walks',2],['Attend support meetings','Support',3,'meetings',1],['Write in my journal','Healthy habits',3,'entries',3]] as $sample){
            $id=bin2hex(random_bytes(16));$now=(int)round(microtime(true)*1000);
            sql('INSERT INTO goals (goal_id,user_id,goal_title,category,target_amount,unit,target_date,description,created_at,sample) VALUES (?,?,?,?,?,?,?,?,?,1)',[$id,$uid,$sample[0],$sample[1],$sample[2],$sample[3],date('Y-m-d'),'Sample goal for practice.',$now]);
            sql('INSERT INTO goal_progress (entry_id,goal_id,amount,date,notes,created_at) VALUES (?,?,?,?,?,?)',[bin2hex(random_bytes(16)),$id,$sample[4],date('Y-m-d'),'Sample progress update.',$now]);
            save_completion_time($id,$sample[2],false);
        }
    }
    db()->commit();
    $transactionOpen=false;
 }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET, POST');echo json_encode(['error'=>'Use GET or POST.']);exit;}
 echo json_encode(['data'=>goal_state($uid),'csrf_token'=>$_SESSION['csrf']]);
}catch(InvalidArgumentException $error){
 if($transactionOpen)db()->rollback();
 http_response_code(422);
 echo json_encode(['error'=>$error->getMessage()]);
}catch(Throwable $error){
 if($transactionOpen)db()->rollback();
 throw $error;
}
