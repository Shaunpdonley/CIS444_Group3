<?php
function resource_categories() { return ['crisis','alcohol','drugs','smoking','gambling','general']; }
function resource_values($source)
{
    $title=text($source,'title',200);
    $description=text($source,'description',4000);
    $category=choice($source,'category',resource_categories());
    $link=text($source,'link',1000,false);
    $phone=text($source,'phone',60,false);
    if($link!=='' && (!filter_var($link,FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($link,PHP_URL_SCHEME)),['http','https'],true)))throw new InvalidArgumentException('Use an http or https link.');
    if($link==='' && $phone==='')throw new InvalidArgumentException('Enter a link or phone number.');
    return [$title,$description,$category,$link,$phone];
}
function resource_search($source, $categoryKey='category')
{
    $where=[];$params=[];
    $keyword=text($source,'keyword',500,false);
    if($keyword!==''){$where[]='(title LIKE ? OR description LIKE ?)';$params[]='%'.$keyword.'%';$params[]='%'.$keyword.'%';}
    if(($source[$categoryKey]??'')!==''){$where[]='category=?';$params[]=choice($source,$categoryKey,resource_categories());}
    $sort=text($source,'sort',20,false);
    $order=['title'=>'title ASC,resource_id ASC','title-desc'=>'title DESC,resource_id ASC','category'=>'category ASC,title ASC,resource_id ASC','newest'=>'resource_id DESC'][$sort]??'title ASC,resource_id ASC';
    return rows('SELECT * FROM resources'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY '.$order,$params);
}
function resource_cards($records,$admin=false)
{
    foreach($records as $r){
        echo '<article class="database-panel"><h3>'.h($r['title']).'</h3><p>'.h($r['category']).'</p><p class="database-notes">'.h($r['description']).'</p>';
        if($r['link']!=='' && in_array(strtolower((string)parse_url($r['link'],PHP_URL_SCHEME)),['http','https'],true)) echo '<p><a href="'.h($r['link']).'" target="_blank" rel="noopener noreferrer">Visit resource</a></p>';
        if($r['phone']!=='')echo '<p>'.h($r['phone']).'</p>';
        if($admin)echo '<div class="database-actions"><a class="secondary-btn" href="admin.php?edit_resource='.h($r['resource_id']).'#resources">Edit</a><form method="POST" action="admin.php" data-confirm="Delete this resource?"><input type="hidden" name="entity" value="resource"><input type="hidden" name="action" value="delete"><input type="hidden" name="resource_id" value="'.h($r['resource_id']).'">'.token().'<button class="btn danger">Delete</button></form></div>';
        echo '</article>';
    }
    if(!$records)echo '<p>No matching resources.</p>';
}
