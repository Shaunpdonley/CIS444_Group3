<?php
require dirname(__DIR__) . '/includes/common.php';require dirname(__DIR__) . '/includes/resources.php';
$current=user(true);$message='';
$filters = search_filters();
$userSorts=[
    'username'=>['Username A–Z','username ASC'],
    'username-desc'=>['Username Z–A','username DESC'],
    'name'=>['Last name A–Z','last_name ASC, first_name ASC, username ASC'],
    'newest'=>['Newest account first','date_created DESC, user_id DESC'],
];
$resourceSorts=['title'=>'Title A–Z','title-desc'=>'Title Z–A','category'=>'Category','newest'=>'Newest first'];
$showAddUser=isset($_GET['add_user']);
$userDraft=null;
$userSort='username';$resourceSort='title';
if(posted() && !search_posted()){
 csrf();
 try{
    $entity=choice($_POST,'entity',['user','resource']);
    $action=choice($_POST,'action',['save','delete']);
    if($entity==='resource'){
        $id=text($_POST,'resource_id',20,false);
        if($id!==''&&!one('SELECT resource_id FROM resources WHERE resource_id=?',[$id]))throw new InvalidArgumentException('Resource not found.');
        if($action==='delete'){
            if($id==='')throw new InvalidArgumentException('Choose a resource to delete.');
            sql('DELETE FROM resources WHERE resource_id=?',[$id]);
        }else{
            $values=resource_values($_POST);
            if($id==='')sql('INSERT INTO resources (title,description,category,link,phone) VALUES (?,?,?,?,?)',$values);
            else sql('UPDATE resources SET title=?,description=?,category=?,link=?,phone=? WHERE resource_id=?',array_merge($values,[$id]));
        }
        flash('Resource '.($action==='delete'?'deleted.':'saved.'));
    }else{
        $creating=$action==='save' && ($_POST['user_id']??'')==='';
        $id=$creating?null:number($_POST,'user_id',1,PHP_INT_MAX);
        if(!$creating){
            if(!one('SELECT user_id FROM users WHERE user_id=?',[$id]))throw new InvalidArgumentException('User not found.');
            if($id===(int)$current['user_id'])throw new InvalidArgumentException('Use a different administrator account to change or delete your own account.');
        }
        if($action==='delete'){
            sql('DELETE FROM users WHERE user_id=?',[$id]);
            flash('User deleted.');
        }else{
            $userDraft=['user_id'=>$id,'role'=>'user'];
            $accountRole=$_POST['account-role']??$_POST['role']??'';
            foreach(['firstName'=>'first_name','lastName'=>'last_name','email'=>'email','username'=>'username'] as $field=>$column){
                if(is_string($_POST[$field]??null))$userDraft[$column]=$_POST[$field];
            }
            if(is_string($accountRole))$userDraft['role']=$accountRole;
            [$firstName,$lastName,$email,$username]=account_details($_POST);
            $role=choice(['role'=>$accountRole],'role',['user','admin']);
            if(one('SELECT user_id FROM users WHERE user_id<>? AND (username=? OR email=?)',[$id??0,$username,$email]))throw new InvalidArgumentException('That username or email is already in use.');
            if($creating){
                $passwordHash=password_hash(new_account_password($_POST),PASSWORD_DEFAULT);
                sql('INSERT INTO users (first_name,last_name,email,username,role,password) VALUES (?,?,?,?,?,?)',[$firstName,$lastName,$email,$username,$role,$passwordHash]);
                flash('User created.');
            }else{
                sql('UPDATE users SET first_name=?,last_name=?,email=?,username=?,role=? WHERE user_id=?',[$firstName,$lastName,$email,$username,$role,$id]);
                flash('User updated.');
            }
        }
    }
    redirect('admin.php');
 }catch(InvalidArgumentException $error){$message=$error->getMessage();http_response_code(422);}
 catch(mysqli_sql_exception $error){if($error->getCode()!==1062)throw $error;$message='That username or email is already in use.';http_response_code(422);}
}
$editUser=null;$editResource=null;
try{
 if(!empty($_GET['edit_user'])){$editUser=one('SELECT user_id,first_name,last_name,email,username,role FROM users WHERE user_id=?',[number($_GET,'edit_user',1,PHP_INT_MAX)]);if(!$editUser)throw new InvalidArgumentException('User not found.');}
 if(!empty($_GET['edit_resource'])){$editResource=one('SELECT * FROM resources WHERE resource_id=?',[number($_GET,'edit_resource',1,PHP_INT_MAX)]);if(!$editResource)throw new InvalidArgumentException('Resource not found.');}
 $where=[];$params=[];$keyword=text($filters,'keyword',500,false);
 if($keyword!==''){$where[]='(first_name LIKE ? OR last_name LIKE ? OR username LIKE ? OR email LIKE ?)';$params=array_fill(0,4,'%'.$keyword.'%');}
 if(($filters['role']??'')!==''){$where[]='role=?';$params[]=choice($filters,'role',['user','admin']);}
 $requestedUserSort=text($filters,'user-sort',20,false);
 if(isset($userSorts[$requestedUserSort]))$userSort=$requestedUserSort;
 $order=$userSorts[$userSort][1];
 $users=rows('SELECT user_id,first_name,last_name,email,username,role,date_created FROM users'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY '.$order,$params);
 $requestedResourceSort=text($filters,'resource-sort',20,false);
 if(isset($resourceSorts[$requestedResourceSort]))$resourceSort=$requestedResourceSort;
 $resourceSource=['keyword'=>$filters['resource-keyword']??'','category'=>$filters['search-category']??'','sort'=>$resourceSort];
 $resources=resource_search($resourceSource);
}catch(InvalidArgumentException $error){$message=$error->getMessage();$users=[];$resources=[];http_response_code(422);}
head('Admin Dashboard','admin');
if(!$userDraft)error_message($message);
echo '<p><a class="btn" href="admin-activity.php">View Recorded Activity</a></p>';
echo '<div class="database-grid">';
foreach(['users'=>'Total Users','checkins'=>'Total Logs','resources'=>'Total Resources'] as $table=>$label){$total=one("SELECT COUNT(*) AS total FROM `$table`")['total'];echo '<div class="database-panel"><h2>'.h($label).'</h2><p class="summary-number">'.h($total).'</p></div>';}
echo '</div><h2 id="users">Manage Users</h2><form method="POST" action="admin.php" class="database-panel database-grid">' . search_fields();
input('keyword','Name, username, or email',is_string($filters['keyword']??'')?($filters['keyword']??''):'');
select('role','Role',['user'=>'User','admin'=>'Administrator'],is_string($filters['role']??'')?($filters['role']??''):'');
select('user-sort','Sort by',array_map(function ($option) { return $option[0]; },$userSorts),$userSort);
echo '<div><button class="btn">Search Users</button> <a href="admin.php#users">Reset</a> <a class="btn" href="admin.php?add_user=1#user-form">Add User</a></div></form>';
if($editUser || $showAddUser || $userDraft){
 $formUser=$userDraft??$editUser??[];
 $editing=isset($formUser['user_id']);
 echo '<form id="user-form" method="POST" action="admin.php#user-form" class="database-panel"><h3>'.($editing?'Edit User':'Add User').'</h3>'.token().'<input type="hidden" name="entity" value="user"><input type="hidden" name="action" value="save"><input type="hidden" name="user_id" value="'.h($formUser['user_id']??'').'">';
 foreach(['firstName'=>['first_name','First Name'],'lastName'=>['last_name','Last Name'],'email'=>['email','Email'],'username'=>['username','Username']] as $field=>[$column,$label]){
    input($field,$label,$formUser[$column]??'',$field==='email'?'email':'text','required maxlength="'.($field==='email'?'255':'100').'"');
 }
 if($userDraft)error_message($message);
 select('account-role','Role',['user'=>'User','admin'=>'Administrator'],$formUser['role']??'user',true);
 if(!$editing){
    input('newPassword','Password','','password','required minlength="8" maxlength="72" autocomplete="new-password"');
    input('confirmPassword','Confirm Password','','password','required minlength="8" maxlength="72" autocomplete="new-password"');
 }
 echo '<button class="btn">'.($editing?'Save User':'Create User').'</button> <a href="admin.php#users">Cancel</a></form>';
}
echo '<div class="database-table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Date Created</th><th>Actions</th></tr></thead><tbody>';
foreach($users as $r){
 echo '<tr><td>'.h($r['first_name'].' '.$r['last_name']).'</td><td>'.h($r['username']).'</td><td>'.h($r['email']).'</td><td>'.h($r['role']).'</td><td>'.h($r['date_created']).'</td><td>';
 if((int)$r['user_id']!==(int)$current['user_id'])echo '<a href="admin.php?edit_user='.h($r['user_id']).'#users">Edit</a><form method="POST" action="admin.php" data-confirm="Delete this user and all their personal records?">'.token().'<input type="hidden" name="entity" value="user"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="'.h($r['user_id']).'"><button class="btn danger">Delete</button></form>';
 else echo 'Current account';
 echo '</td></tr>';
}
if(!$users)echo '<tr><td colspan="6">No matching users.</td></tr>';
echo '</tbody></table></div><h2 id="resources">Manage Resources</h2><form method="POST" action="admin.php" class="database-panel">'.token().'<input type="hidden" name="entity" value="resource"><input type="hidden" name="action" value="save"><input type="hidden" name="resource_id" value="'.h($editResource['resource_id']??'').'">';
input('title','Title',$editResource['title']??'','text','required maxlength="200"');
area('description','Description',$editResource['description']??'',4000);
select('category','Category',options(resource_categories()),$editResource['category']??'',true);
input('link','Link',$editResource['link']??'','url','maxlength="1000"');
input('phone','Phone',$editResource['phone']??'','tel','maxlength="60"');
echo '<button class="btn">'.($editResource?'Save Resource':'Add Resource').'</button> <a href="admin.php">Cancel / Clear</a></form><form method="POST" action="admin.php#resources" class="database-panel database-grid">' . search_fields();
input('resource-keyword','Resource keyword',is_string($filters['resource-keyword']??'')?($filters['resource-keyword']??''):'');
select('search-category','Category',options(resource_categories()),is_string($filters['search-category']??'')?($filters['search-category']??''):'');
select('resource-sort','Sort by',$resourceSorts,$resourceSort);
echo '<div><button class="btn">Search Resources</button> <a href="admin.php#resources">Reset</a></div></form>';
resource_cards($resources,true);foot();
