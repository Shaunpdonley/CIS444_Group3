<?php

require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/resources.php';

$current = user(true);
$message = '';

if (posted()) {
    csrf();

    try {
        $entity = choice(
            $_POST,
            'entity',
            ['user', 'resource']
        );

        $action = choice(
            $_POST,
            'action',
            ['save', 'delete']
        );

        if ($entity === 'resource') {

            $id = text(
                $_POST,
                'resource_id',
                20,
                false
            );

            if (
                $id !== '' &&
                !one(
                    'SELECT resource_id
                     FROM resources
                     WHERE resource_id = ?',
                    [$id]
                )
            ) {
                throw new InvalidArgumentException(
                    'Resource not found.'
                );
            }

            if ($action === 'delete') {

                if ($id === '') {
                    throw new InvalidArgumentException(
                        'Choose a resource to delete.'
                    );
                }

                sql(
                    'DELETE FROM resources
                     WHERE resource_id = ?',
                    [$id]
                );

            } else {

                $values = resource_values($_POST);

                if ($id === '') {

                    sql(
                        'INSERT INTO resources
                        (
                            title,
                            description,
                            category,
                            website_url,
                            phone
                        )
                        VALUES (?, ?, ?, ?, ?)',
                        $values
                    );

                } else {

                    sql(
                        'UPDATE resources
                         SET title = ?,
                             description = ?,
                             category = ?,
                             website_url = ?,
                             phone = ?
                         WHERE resource_id = ?',
                        array_merge(
                            $values,
                            [$id]
                        )
                    );
                }
            }

            flash(
                'Resource '
                . (
                    $action === 'delete'
                        ? 'deleted.'
                        : 'saved.'
                )
            );

        } else {

            $id = number(
                $_POST,
                'user_id',
                1,
                PHP_INT_MAX
            );

            $target = one(
                'SELECT user_id, role
                 FROM users
                 WHERE user_id = ?',
                [$id]
            );

            if (!$target) {
                throw new InvalidArgumentException(
                    'User not found.'
                );
            }

            if (
                (int) $id ===
                (int) $current['user_id']
            ) {
                throw new InvalidArgumentException(
                    'Use a different administrator account to change or delete your own account.'
                );
            }

            if ($action === 'delete') {

                sql(
                    'DELETE FROM users
                     WHERE user_id = ?',
                    [$id]
                );

            } else {

                $firstName = text(
                    $_POST,
                    'firstName',
                    100
                );

                $lastName = text(
                    $_POST,
                    'lastName',
                    100
                );

                $email = text(
                    $_POST,
                    'email',
                    100
                );

                $username = text(
                    $_POST,
                    'username',
                    50
                );

                $role = choice(
                    $_POST,
                    'role',
                    ['user', 'admin']
                );

                if (
                    !filter_var(
                        $email,
                        FILTER_VALIDATE_EMAIL
                    ) ||
                    !preg_match(
                        '/^[A-Za-z0-9_.-]{3,50}$/',
                        $username
                    )
                ) {
                    throw new InvalidArgumentException(
                        'Enter a valid email and username.'
                    );
                }

                if (
                    one(
                        'SELECT user_id
                         FROM users
                         WHERE user_id <> ?
                         AND
                         (
                             username = ?
                             OR email = ?
                         )',
                        [
                            $id,
                            $username,
                            $email
                        ]
                    )
                ) {
                    throw new InvalidArgumentException(
                        'That username or email is already in use.'
                    );
                }

                sql(
                    'UPDATE users
                     SET first_name = ?,
                         last_name = ?,
                         email = ?,
                         username = ?,
                         role = ?
                     WHERE user_id = ?',
                    [
                        $firstName,
                        $lastName,
                        $email,
                        $username,
                        $role,
                        $id
                    ]
                );
            }

            flash(
                'User '
                . (
                    $action === 'delete'
                        ? 'deleted.'
                        : 'updated.'
                )
            );
        }

        redirect('admin.php');

    } catch (InvalidArgumentException $error) {

        $message = $error->getMessage();
        http_response_code(422);

    } catch (mysqli_sql_exception $error) {

        if ($error->getCode() !== 1062) {
            throw $error;
        }

        $message =
            'That username or email is already in use.';

        http_response_code(422);
    }
}

$editUser = null;
$editResource = null;

try {

    if (!empty($_GET['edit_user'])) {

        $editUser = one(
            'SELECT
                user_id,
                first_name,
                last_name,
                email,
                username,
                role
             FROM users
             WHERE user_id = ?',
            [
                number(
                    $_GET,
                    'edit_user',
                    1,
                    PHP_INT_MAX
                )
            ]
        );

        if (!$editUser) {
            throw new InvalidArgumentException(
                'User not found.'
            );
        }
    }

    if (!empty($_GET['edit_resource'])) {

        $editResource = one(
            'SELECT *
             FROM resources
             WHERE resource_id = ?',
            [
                number(
                    $_GET,
                    'edit_resource',
                    1,
                    PHP_INT_MAX
                )
            ]
        );

        if (!$editResource) {
            throw new InvalidArgumentException(
                'Resource not found.'
            );
        }
    }

    $where = [];
    $params = [];

    $keyword = text(
        $_GET,
        'keyword',
        500,
        false
    );

    if ($keyword !== '') {

        $where[] =
            '(first_name LIKE ?
              OR last_name LIKE ?
              OR username LIKE ?
              OR email LIKE ?)';

        $params = array_fill(
            0,
            4,
            '%' . $keyword . '%'
        );
    }

    if (
        ($_GET['role'] ?? '') !== ''
    ) {

        $where[] = 'role = ?';

        $params[] = choice(
            $_GET,
            'role',
            ['user', 'admin']
        );
    }

    $users = rows(
        'SELECT
            user_id,
            first_name,
            last_name,
            email,
            username,
            role,
            created_at
         FROM users'
        . (
            $where
                ? ' WHERE '
                    . implode(
                        ' AND ',
                        $where
                    )
                : ''
        )
        . ' ORDER BY username',
        $params
    );

    $resourceSource = [
        'keyword' =>
            $_GET['resource-keyword'] ?? '',

        'category' =>
            $_GET['search-category'] ?? ''
    ];

    $resources =
        resource_search(
            $resourceSource
        );

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();

    $users = [];
    $resources = [];

    http_response_code(422);
}

head(
    'Admin Dashboard',
    'admin'
);

error_message($message);

echo '<div class="database-grid">';

$counts = [
    'users' =>
        'Total Users',

    'daily_checkins' =>
        'Total Logs',

    'resources' =>
        'Total Resources'
];

foreach ($counts as $table => $label) {

    $total = one(
        "SELECT COUNT(*) AS total
         FROM `$table`"
    )['total'];

    echo '
    <div class="database-panel">

        <h2>'
        . h($label)
        . '</h2>

        <p class="summary-number">'
        . h($total)
        . '</p>

    </div>
    ';
}

echo '
</div>

<h2 id="users">
    Manage Users
</h2>

<form
    method="GET"
    action="admin.php"
    class="database-panel database-grid"
>
';

input(
    'keyword',
    'Name, username, or email',
    is_string($_GET['keyword'] ?? '')
        ? ($_GET['keyword'] ?? '')
        : ''
);

select(
    'role',
    'Role',
    [
        'user' => 'User',
        'admin' => 'Administrator'
    ],
    is_string($_GET['role'] ?? '')
        ? ($_GET['role'] ?? '')
        : ''
);

echo '
<div>
    <button class="btn">
        Search Users
    </button>

    <a href="admin.php">
        Reset
    </a>
</div>

</form>
';

if ($editUser) {

    echo '
    <form
        method="POST"
        action="admin.php"
        class="database-panel"
    >

    <h3>Edit User</h3>

    '
    . token()
    . '

    <input
        type="hidden"
        name="entity"
        value="user"
    >

    <input
        type="hidden"
        name="action"
        value="save"
    >

    <input
        type="hidden"
        name="user_id"
        value="'
        . h($editUser['user_id'])
        . '"
    >
    ';

    foreach (
        [
            'firstName' =>
                'first_name',

            'lastName' =>
                'last_name',

            'email' =>
                'email',

            'username' =>
                'username'
        ] as $id => $column
    ) {

        input(
            $id,
            ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $column
                )
            ),
            $editUser[$column],
            $id === 'email'
                ? 'email'
                : 'text',
            'required'
        );
    }

    select(
        'role',
        'Role',
        [
            'user' => 'User',
            'admin' => 'Administrator'
        ],
        $editUser['role'],
        true
    );

    echo '
        <button class="btn">
            Save User
        </button>

        <a href="admin.php">
            Cancel
        </a>

    </form>
    ';
}

echo '
<div class="database-table-wrap">

<table>

<thead>

<tr>
    <th>Name</th>
    <th>Username</th>
    <th>Email</th>
    <th>Role</th>
    <th>Date Created</th>
    <th>Actions</th>
</tr>

</thead>

<tbody>
';

foreach ($users as $r) {

    echo '
    <tr>

        <td>'
        . h(
            $r['first_name']
            . ' '
            . $r['last_name']
        )
        . '</td>

        <td>'
        . h($r['username'])
        . '</td>

        <td>'
        . h($r['email'])
        . '</td>

        <td>'
        . h($r['role'])
        . '</td>

        <td>'
        . h($r['created_at'])
        . '</td>

        <td>
    ';

    if (
        (int) $r['user_id'] !==
        (int) $current['user_id']
    ) {

        echo '
        <a
            href="admin.php?edit_user='
            . h($r['user_id'])
            . '#users"
        >
            Edit
        </a>

        <form
            method="POST"
            action="admin.php"
            data-confirm="Delete this user and all their personal records?"
        >

        '
        . token()
        . '

        <input
            type="hidden"
            name="entity"
            value="user"
        >

        <input
            type="hidden"
            name="action"
            value="delete"
        >

        <input
            type="hidden"
            name="user_id"
            value="'
            . h($r['user_id'])
            . '"
        >

        <button class="btn danger">
            Delete
        </button>

        </form>
        ';

    } else {

        echo 'Current account';
    }

    echo '
        </td>

    </tr>
    ';
}

echo '
</tbody>

</table>

</div>

<h2 id="resources">
    Manage Resources
</h2>

<form
    method="POST"
    action="admin.php"
    class="database-panel"
>

'
. token()
. '

<input
    type="hidden"
    name="entity"
    value="resource"
>

<input
    type="hidden"
    name="action"
    value="save"
>

<input
    type="hidden"
    name="resource_id"
    value="'
    . h(
        $editResource['resource_id']
        ?? ''
    )
    . '"
>
';

input(
    'title',
    'Title',
    $editResource['title'] ?? '',
    'text',
    'required maxlength="100"'
);

area(
    'description',
    'Description',
    $editResource['description']
        ?? '',
    4000
);

select(
    'category',
    'Category',
    options(
        resource_categories()
    ),
    $editResource['category']
        ?? '',
    true
);

input(
    'website_url',
    'Website',
    $editResource['website_url']
        ?? '',
    'url',
    'maxlength="255"'
);

input(
    'phone',
    'Phone',
    $editResource['phone']
        ?? '',
    'tel',
    'maxlength="30"'
);

echo '
<button class="btn">'
    . (
        $editResource
            ? 'Save Resource'
            : 'Add Resource'
    )
    . '</button>

<a href="admin.php">
    Cancel / Clear
</a>

</form>

<form
    method="GET"
    action="admin.php#resources"
    class="database-panel database-grid"
>
';

input(
    'resource-keyword',
    'Resource keyword',
    is_string(
        $_GET['resource-keyword']
        ?? ''
    )
        ? (
            $_GET['resource-keyword']
            ?? ''
        )
        : ''
);

select(
    'search-category',
    'Category',
    options(
        resource_categories()
    ),
    is_string(
        $_GET['search-category']
        ?? ''
    )
        ? (
            $_GET['search-category']
            ?? ''
        )
        : ''
);

echo '
<div>
    <button class="btn">
        Search Resources
    </button>
</div>

</form>
';

resource_cards(
    $resources,
    true
);

foot();