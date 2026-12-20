<?php
require dirname(__DIR__) . '/includes/common.php';require dirname(__DIR__) . '/includes/resources.php';
user();$message='';
$filters = search_filters();
try{$records=resource_search($filters);}catch(InvalidArgumentException $error){$message=$error->getMessage();$records=[];http_response_code(422);}
head('Resources','resources');error_message($message);
echo '<p>Educational and support resources for recovery.</p><h2>Search Resources</h2><form method="POST" action="resources.php" class="database-panel database-grid">' . search_fields();
input('keyword','Keyword',is_string($filters['keyword']??'')?($filters['keyword']??''):'');
select('category','Category',options(resource_categories()),is_string($filters['category']??'')?($filters['category']??''):'');
select('sort','Sort by',['title'=>'Title A–Z','category'=>'Category','newest'=>'Newest first'],is_string($filters['sort']??'')?($filters['sort']??''):'title');
echo '<div><button class="btn">Search</button> <a href="resources.php">Reset</a></div></form><h2>Resource List</h2>';
resource_cards($records);foot();
