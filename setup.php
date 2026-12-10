<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/includes/db.php';
function verify_recoverytrack_schema()
{
    $required=['users'=>['user_id','first_name','last_name','email','username','password','role','date_created'],'checkins'=>['checkin_id','user_id','date','mood','craving_level','behavior_occurred','trigger_categories','notes'],'triggers'=>['trigger_id','user_id','category','description','craving_level','date','notes'],'goals'=>['goal_id','user_id','goal_title','category','target_amount','unit','target_date','description','created_at','sample'],'goal_progress'=>['entry_id','goal_id','amount','date','notes','created_at'],'resources'=>['resource_id','title','description','category','link','phone']];
    foreach($required as $table=>$fields){
        $actual=array_column(rows('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]),'COLUMN_NAME');
        $missing=array_diff($fields,$actual);
        if($missing)throw new RuntimeException('Existing '.$table.' table needs a reviewed migration for: '.implode(', ',$missing).'. Existing records were not removed.');
    }
}
function migrate_record_timestamps()
{
    $created='DATETIME(6) NULL DEFAULT CURRENT_TIMESTAMP(6)';
    $updated='DATETIME(6) NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(6)';
    $tables=[
        'users'=>['updated_at'=>$updated],
        'checkins'=>['created_at'=>$created,'updated_at'=>$updated],
        'triggers'=>['created_at'=>$created,'updated_at'=>$updated],
        'goals'=>['updated_at'=>$updated,'completed_at'=>'DATETIME(6) NULL DEFAULT NULL'],
        'goal_progress'=>['updated_at'=>$updated],
        'resources'=>['created_at'=>$created,'updated_at'=>$updated],
    ];
    foreach($tables as $table=>$definitions){
        $columns=array_column(rows('SELECT COLUMN_NAME,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]),'COLUMN_DEFAULT','COLUMN_NAME');
        foreach($definitions as $column=>$definition){
            $missing=!array_key_exists($column,$columns);
            if($missing){
                $initial=$column==='created_at'?'DATETIME(6) NULL DEFAULT NULL':$definition;
                sql('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $initial);
            }
            if($column==='created_at' && ($missing || $columns[$column]===null || $columns[$column]==='NULL')){
                sql('ALTER TABLE ' . $table . ' MODIFY COLUMN ' . $column . ' ' . $definition);
            }
        }
    }
}
try {
    if(in_array('--migrate',$argv,true)){
        if(count($argv)!==2)throw new RuntimeException('Run --migrate by itself.');
        verify_recoverytrack_schema();
        migrate_record_timestamps();
        echo 'Timestamp migration completed.'.PHP_EOL;
        exit;
    }
    $queries=array_filter(array_map('trim',explode(';',file_get_contents(__DIR__.'/database.sql'))));
    sql(array_shift($queries));
    $userId=one("SELECT COLUMN_TYPE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='user_id'");
    if(!$userId || !preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/i',$userId['COLUMN_TYPE']) || strpos($userId['EXTRA'],'auto_increment')===false)throw new RuntimeException('users.user_id must be an auto-increment integer. Existing data was not renamed or deleted.');
    if(!one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='role'"))sql("ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user'");
    if(!one("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='date_created'"))sql('ALTER TABLE users ADD COLUMN date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
    $password=one("SELECT CHARACTER_MAXIMUM_LENGTH,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='password'");
    if(!$password)throw new RuntimeException('users.password is required.');
    if($password['DATA_TYPE']==='varchar' && (int)$password['CHARACTER_MAXIMUM_LENGTH']<255)sql('ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL');
    foreach(['username','email'] as $field){
        if(one('SELECT `'.$field.'`,COUNT(*) AS total FROM users GROUP BY `'.$field.'` HAVING COUNT(*)>1 LIMIT 1'))throw new RuntimeException('Duplicate '.$field.' values must be resolved before setup can continue.');
        $unique=one("SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME=? AND NON_UNIQUE=0 AND INDEX_NAME IN (SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' GROUP BY INDEX_NAME HAVING COUNT(*)=1)",[$field]);
        if(!$unique)sql('ALTER TABLE users ADD UNIQUE KEY recoverytrack_'.$field.' (`'.$field.'`)');
    }
    foreach($queries as $query){
        $query=str_replace('user_id INT NOT NULL','user_id '.$userId['COLUMN_TYPE'].' NOT NULL',$query);
        sql($query);
    }
    verify_recoverytrack_schema();
    migrate_record_timestamps();
    $seed=__DIR__.'/resources_seed.sql';
    foreach(array_filter(array_map('trim',explode(';',file_get_contents($seed)))) as $query)sql($query);
    foreach(array_slice($argv,1) as $argument){
        if(strpos($argument,'--admin=')===0){
            $username=substr($argument,8);
            if(!one('SELECT user_id FROM users WHERE username=?',[$username]))throw new RuntimeException('Register that administrator username first.');
            sql("UPDATE users SET role='admin' WHERE username=?",[$username]);
            echo 'Administrator role updated.'.PHP_EOL;
        }else throw new RuntimeException('Unknown argument. Use --migrate for the timestamp upgrade or --admin=username to assign an administrator.');
    }
    echo 'Database setup completed. Existing records were preserved.'.PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,'Setup stopped: '.$error->getMessage().PHP_EOL);exit(1);}
