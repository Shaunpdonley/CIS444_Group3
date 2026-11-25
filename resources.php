<?php

require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/resources.php';

user();

$message = '';

try {

    $records = resource_search($_GET);

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();
    $records = [];

    http_response_code(422);
}

head(
    'Resources',
    'resources'
);

error_message($message);

echo '
<p>
    Educational and support resources for recovery.
</p>

<h2>
    Search Resources
</h2>

<form
    method="GET"
    action="resources.php"
    class="database-panel database-grid"
>
';

input(
    'keyword',
    'Keyword',
    is_string($_GET['keyword'] ?? '')
        ? ($_GET['keyword'] ?? '')
        : ''
);

select(
    'category',
    'Category',
    options(
        resource_categories()
    ),
    is_string($_GET['category'] ?? '')
        ? ($_GET['category'] ?? '')
        : ''
);

select(
    'sort',
    'Sort by',
    [
        'title' => 'Title A–Z',
        'category' => 'Category',
        'newest' => 'Newest first'
    ],
    is_string($_GET['sort'] ?? '')
        ? ($_GET['sort'] ?? '')
        : 'title'
);

echo '
<div>

    <button class="btn">
        Search
    </button>

    <a href="resources.php">
        Reset
    </a>

</div>

</form>

<h2>
    Resource List
</h2>
';

resource_cards($records);

foot();