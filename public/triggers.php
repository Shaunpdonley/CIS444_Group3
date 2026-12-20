<?php
require dirname(__DIR__) . '/includes/common.php';
$uid = user()['user_id']; $message = '';
$filters = search_filters();
$categories = ['person','place','thing','event','emotion','other'];
$record = ['trigger_id'=>'','category'=>'','description'=>'','date'=>date('Y-m-d'),'craving_level'=>'','notes'=>''];
try {
    if (!empty($_GET['edit'])) $record = owned('triggers','trigger_id',text($_GET,'edit',20),$uid);
    if (posted() && !search_posted()) {
        csrf();
        $id = text($_POST,'trigger_id',20,false);
        if ($id !== '') owned('triggers','trigger_id',$id,$uid);
        $action = choice($_POST,'action',['save','delete']);
        if ($action === 'delete') {
            if ($id === '') throw new InvalidArgumentException('Choose a trigger to delete.');
            sql('DELETE FROM triggers WHERE trigger_id=? AND user_id=?',[$id,$uid]);
            flash('Trigger deleted.');
        } else {
            $category = choice($_POST,'category',$categories);
            $description = text($_POST,'description',500);
            $date = date_value($_POST,'trigger-date',true);
            $craving = number($_POST,'craving',1,5);
            $notes = text($_POST,'notes',2000,false);
            $values=[$category,$description,$date,$craving,$notes];
            if ($id === '') sql('INSERT INTO triggers (category,description,date,craving_level,notes,user_id) VALUES (?,?,?,?,?,?)',array_merge($values,[$uid]));
            else sql('UPDATE triggers SET category=?,description=?,date=?,craving_level=?,notes=? WHERE trigger_id=? AND user_id=?',array_merge($values,[$id,$uid]));
            flash('Trigger saved.');
        }
        redirect('triggers.php');
    }
} catch (InvalidArgumentException $error) { $message=$error->getMessage(); http_response_code(422); }
$where=['user_id=?'];$params=[$uid];
try {
    $keyword=text($filters,'keyword',500,false);
    if ($keyword!=='') {$where[]='(description LIKE ? OR notes LIKE ?)';$params[]='%'.$keyword.'%';$params[]='%'.$keyword.'%';}
    if (($filters['search-category']??'')!=='') {$where[]='category=?';$params[]=choice($filters,'search-category',$categories);}
    if (($filters['search-date']??'')!=='') {$where[]='date=?';$params[]=date_value($filters,'search-date');}
    $sort=text($filters,'sort',20,false);
    $order=['oldest'=>'date ASC,trigger_id ASC','craving'=>'craving_level DESC,date DESC,trigger_id DESC','category'=>'category ASC,date DESC,trigger_id DESC'][$sort]??'date DESC,trigger_id DESC';
    $records=rows('SELECT * FROM triggers WHERE '.implode(' AND ',$where).' ORDER BY '.$order,$params);
} catch (InvalidArgumentException $error) {$message=$error->getMessage();$records=[];http_response_code(422);}
head('Trigger Tracker','triggers');error_message($message);
echo '<h2>'.($record['trigger_id']?'Edit Trigger':'Add Trigger').'</h2><form method="POST" action="triggers.php" class="database-panel">'.token().'<input type="hidden" name="action" value="save"><input type="hidden" name="trigger_id" value="'.h($record['trigger_id']).'">';
select('category','Trigger category',options($categories),$record['category'],true);
input('description','Description',$record['description'],'text','required maxlength="500"');
input('trigger-date','Date',$record['date'],'date','required max="'.date('Y-m-d').'"');
select('craving','Craving strength (1 to 5)',options([1,2,3,4,5]),$record['craving_level'],true);
area('notes','Notes',$record['notes']);
echo '<button class="btn">'.($record['trigger_id']?'Save Changes':'Add Trigger').'</button> <a href="triggers.php">Cancel / Clear</a></form><h2>Search Triggers</h2><form method="POST" action="triggers.php" class="database-panel database-grid">' . search_fields();
input('keyword','Keyword',is_string($filters['keyword']??'')?($filters['keyword']??''):'');
select('search-category','Category',options($categories),is_string($filters['search-category']??'')?($filters['search-category']??''):'');
input('search-date','Date',is_string($filters['search-date']??'')?($filters['search-date']??''):'','date');
select('sort','Sort by',['newest'=>'Newest first','oldest'=>'Oldest first','craving'=>'Highest craving','category'=>'Category'],is_string($filters['sort']??'')?($filters['sort']??''):'newest');
echo '<div><button class="btn">Search</button> <a href="triggers.php">Reset</a></div></form><h2>Saved Triggers</h2>';
foreach($records as $r){
 echo '<article class="database-panel"><h3>'.h($r['description']).'</h3><p>'.h($r['date']).' | '.h($r['category']).' | Craving: '.h($r['craving_level']).'/5</p><p class="database-notes">'.h($r['notes']).'</p><div class="database-actions"><a class="secondary-btn" href="triggers.php?edit='.h($r['trigger_id']).'">Edit</a><form method="POST" data-confirm="Delete this trigger?">'.token().'<input type="hidden" name="action" value="delete"><input type="hidden" name="trigger_id" value="'.h($r['trigger_id']).'"><button class="btn danger">Delete</button></form></div></article>';
}
if(!$records)echo '<p>No matching triggers.</p>';
foot();
