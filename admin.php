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

        /*
         * RESOURCE MANAGEMENT
         */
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

                flash('Resource deleted.');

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

                    flash('Resource created.');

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

                    flash('Resource updated.');
                }
            }

        /*
         * USER MANAGEMENT
         */
        } else {
            $id = text(
                $_POST,
                'user_id',
                20,
                false
            );

            /*
             * DELETE USER
             */
            if ($action === 'delete') {
                if ($id === '') {
                    throw new InvalidArgumentException(
                        'Choose a user to delete.'
                    );
                }

                $userId = number(
                    $_POST,
                    'user_id',
                    1,
                    PHP_INT_MAX
                );

                $target = one(
                    'SELECT user_id, role
                     FROM users
                     WHERE user_id = ?',
                    [$userId]
                );

                if (!$target) {
                    throw new InvalidArgumentException(
                        'User not found.'
                    );
                }

                if (
                    (int) $userId ===
                    (int) $current['user_id']
                ) {
                    throw new InvalidArgumentException(
                        'Use a different administrator account to delete your own account.'
                    );
                }

                sql(
                    'DELETE FROM users
                     WHERE user_id = ?',
                    [$userId]
                );

                flash('User deleted.');

            /*
             * CREATE / EDIT USER
             */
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
                    )
                ) {
                    throw new InvalidArgumentException(
                        'Enter a valid email address.'
                    );
                }

                if (
                    !preg_match(
                        '/^[A-Za-z0-9_.-]{3,50}$/',
                        $username
                    )
                ) {
                    throw new InvalidArgumentException(
                        'Use 3 to 50 letters, numbers, dots, underscores, or hyphens for the username.'
                    );
                }

                /*
                 * CREATE NEW USER
                 */
                if ($id === '') {
                    if (
                        one(
                            'SELECT user_id
                             FROM users
                             WHERE username = ?
                             OR email = ?',
                            [
                                $username,
                                $email
                            ]
                        )
                    ) {
                        throw new InvalidArgumentException(
                            'That username or email is already in use.'
                        );
                    }

                    $password =
                        $_POST['newPassword']
                        ?? '';

                    $confirmPassword =
                        $_POST['confirmPassword']
                        ?? '';

                    if (
                        !is_string($password) ||
                        strpos(
                            $password,
                            "\0"
                        ) !== false ||
                        !preg_match(
                            '//u',
                            $password
                        )
                    ) {
                        throw new InvalidArgumentException(
                            'Enter a valid password.'
                        );
                    }

                    if (
                        preg_match_all(
                            '/./us',
                            $password
                        ) < 8
                    ) {
                        throw new InvalidArgumentException(
                            'Use at least 8 characters for the password.'
                        );
                    }

                    if (
                        strlen($password) > 72
                    ) {
                        throw new InvalidArgumentException(
                            'That password is too long.'
                        );
                    }

                    if (
                        !is_string(
                            $confirmPassword
                        ) ||
                        $password !==
                        $confirmPassword
                    ) {
                        throw new InvalidArgumentException(
                            'Passwords do not match.'
                        );
                    }

                    $passwordHash =
                        password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                    sql(
                        'INSERT INTO users
                        (
                            first_name,
                            last_name,
                            email,
                            username,
                            password_hash,
                            role
                        )
                        VALUES (?, ?, ?, ?, ?, ?)',
                        [
                            $firstName,
                            $lastName,
                            $email,
                            $username,
                            $passwordHash,
                            $role
                        ]
                    );

                    flash('User created.');

                /*
                 * EDIT EXISTING USER
                 */
                } else {
                    $userId = number(
                        $_POST,
                        'user_id',
                        1,
                        PHP_INT_MAX
                    );

                    $target = one(
                        'SELECT user_id, role
                         FROM users
                         WHERE user_id = ?',
                        [$userId]
                    );

                    if (!$target) {
                        throw new InvalidArgumentException(
                            'User not found.'
                        );
                    }

                    if (
                        (int) $userId ===
                        (int) $current['user_id']
                    ) {
                        throw new InvalidArgumentException(
                            'Use a different administrator account to change your own account.'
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
                                $userId,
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
                            $userId
                        ]
                    );

                    flash('User updated.');
                }
            }
        }

        redirect('admin.php');

    } catch (
        InvalidArgumentException $error
    ) {
        $message =
            $error->getMessage();

        http_response_code(422);

    } catch (
        mysqli_sql_exception $error
    ) {
        if (
            $error->getCode() !== 1062
        ) {
            throw $error;
        }

        $message =
            'That username or email is already in use.';

        http_response_code(422);
    }
}


/*
 * LOAD ADMIN DATA
 */
$editUser = null;
$editResource = null;

$users = [];
$resources = [];
$activityRecords = [];

try {

    /*
     * USER TO EDIT
     */
    if (
        !empty(
            $_GET['edit_user']
        )
    ) {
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


    /*
     * RESOURCE TO EDIT
     */
    if (
        !empty(
            $_GET['edit_resource']
        )
    ) {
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


    /*
     * USER SEARCH
     */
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

        $search =
            '%' .
            $keyword .
            '%';

        $params = [
            $search,
            $search,
            $search,
            $search
        ];
    }

    if (
        ($_GET['role'] ?? '')
        !== ''
    ) {
        $where[] =
            'role = ?';

        $params[] = choice(
            $_GET,
            'role',
            ['user', 'admin']
        );
    }


    /*
     * USER SORTING
     */
    $userSort = text(
        $_GET,
        'user-sort',
        20,
        false
    );

    $userOrder = [
        'username' =>
            'username ASC',

        'name' =>
            'last_name ASC,
             first_name ASC',

        'newest' =>
            'created_at DESC',

        'oldest' =>
            'created_at ASC',

        'role' =>
            'role ASC,
             username ASC',

        'updated' =>
            'updated_at DESC'

    ][$userSort]
        ?? 'username ASC';

    $users = rows(
        'SELECT
            user_id,
            first_name,
            last_name,
            email,
            username,
            role,
            created_at,
            updated_at
         FROM users'
        .
        (
            $where
                ? ' WHERE ' .
                  implode(
                      ' AND ',
                      $where
                  )
                : ''
        )
        .
        ' ORDER BY ' .
        $userOrder,
        $params
    );


    /*
     * RESOURCE SEARCH + SORTING
     */
    $resourceSort = text(
        $_GET,
        'resource-sort',
        20,
        false
    );

    $allowedResourceSorts = [
        'title',
        'category',
        'newest'
    ];

    if (
        !in_array(
            $resourceSort,
            $allowedResourceSorts,
            true
        )
    ) {
        $resourceSort =
            'title';
    }

    $resourceSource = [
        'keyword' =>
            $_GET['resource-keyword']
            ?? '',

        'category' =>
            $_GET['search-category']
            ?? '',

        'sort' =>
            $resourceSort
    ];

    $resources =
        resource_search(
            $resourceSource
        );


    /*
     * ADMIN USER ACTIVITY / CHECK-IN LIST
     */
    $activityWhere = [];
    $activityParams = [];

    $activityKeyword = text(
        $_GET,
        'activity-keyword',
        500,
        false
    );

    if ($activityKeyword !== '') {
        $activityWhere[] =
            '(u.first_name LIKE ?
              OR u.last_name LIKE ?
              OR u.username LIKE ?)';

        $activitySearch =
            '%' .
            $activityKeyword .
            '%';

        $activityParams = [
            $activitySearch,
            $activitySearch,
            $activitySearch
        ];
    }

    if (
        ($_GET['activity-earliest'] ?? '')
        !== ''
    ) {
        $activityWhere[] =
            'dc.checkin_date >= ?';

        $activityParams[] =
            date_value(
                $_GET,
                'activity-earliest'
            );
    }

    if (
        ($_GET['activity-latest'] ?? '')
        !== ''
    ) {
        $activityWhere[] =
            'dc.checkin_date <= ?';

        $activityParams[] =
            date_value(
                $_GET,
                'activity-latest'
            );
    }

    $activitySort = text(
        $_GET,
        'activity-sort',
        20,
        false
    );

    $activityOrder = [
        'oldest' =>
            'dc.checkin_date ASC,
             dc.checkin_id ASC',

        'mood' =>
            'dc.mood_rating DESC,
             dc.checkin_date DESC',

        'craving' =>
            'dc.craving_rating DESC,
             dc.checkin_date DESC',

        'updated' =>
            'dc.updated_at DESC,
             dc.checkin_date DESC'

    ][$activitySort]
        ??
        'dc.checkin_date DESC,
         dc.checkin_id DESC';

    $activityRecords = rows(
        'SELECT
            dc.checkin_id,
            dc.checkin_date,
            dc.mood_rating,
            dc.craving_rating,
            dc.behavior_occurred,
            dc.created_at,
            dc.updated_at,
            u.user_id,
            u.first_name,
            u.last_name,
            u.username
         FROM daily_checkins dc
         JOIN users u
           ON u.user_id = dc.user_id'
        .
        (
            $activityWhere
                ? ' WHERE '
                    . implode(
                        ' AND ',
                        $activityWhere
                    )
                : ''
        )
        .
        ' ORDER BY '
        . $activityOrder,
        $activityParams
    );

} catch (
    InvalidArgumentException $error
) {
    $message =
        $error->getMessage();

    $users = [];
    $resources = [];
    $activityRecords = [];

    http_response_code(422);
}


/*
 * PAGE
 */
head(
    'Admin Dashboard',
    'admin'
);

error_message(
    $message
);


/*
 * SUMMARY
 */
echo '
<div class="database-grid">
';

$counts = [
    'users' =>
        'Total Users',

    'daily_checkins' =>
        'Total Logs',

    'resources' =>
        'Total Resources'
];

foreach (
    $counts as
    $table => $label
) {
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
';


/*
 * CREATE USER
 */
echo '
<h2>
    Add User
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
    value=""
>
';

input(
    'firstName',
    'First Name',
    '',
    'text',
    'required maxlength="100"'
);

input(
    'lastName',
    'Last Name',
    '',
    'text',
    'required maxlength="100"'
);

input(
    'email',
    'Email',
    '',
    'email',
    'required maxlength="100"'
);

input(
    'username',
    'Username',
    '',
    'text',
    'required minlength="3" maxlength="50"'
);

input(
    'newPassword',
    'Password',
    '',
    'password',
    'required minlength="8" maxlength="72" autocomplete="new-password"'
);

input(
    'confirmPassword',
    'Confirm Password',
    '',
    'password',
    'required minlength="8" maxlength="72" autocomplete="new-password"'
);

select(
    'role',
    'Role',
    [
        'user' =>
            'User',

        'admin' =>
            'Administrator'
    ],
    'user',
    true
);

echo '
<p>
    Passwords must contain at least
    8 characters.
</p>

<button
    class="btn"
    type="submit"
>
    Create User
</button>

</form>
';


/*
 * USER SEARCH
 */
echo '
<h2 id="users">
    Manage Users
</h2>

<form
    method="GET"
    action="admin.php#users"
    class="database-panel database-grid"
>
';

input(
    'keyword',
    'Name, username, or email',
    is_string(
        $_GET['keyword']
        ?? ''
    )
        ? (
            $_GET['keyword']
            ?? ''
        )
        : ''
);

select(
    'role',
    'Role',
    [
        'user' =>
            'User',

        'admin' =>
            'Administrator'
    ],
    is_string(
        $_GET['role']
        ?? ''
    )
        ? (
            $_GET['role']
            ?? ''
        )
        : ''
);

select(
    'user-sort',
    'Sort users by',
    [
        'username' =>
            'Username A-Z',

        'name' =>
            'Last Name A-Z',

        'newest' =>
            'Newest Accounts',

        'oldest' =>
            'Oldest Accounts',

        'role' =>
            'Role',

        'updated' =>
            'Recently Updated'
    ],
    is_string(
        $_GET['user-sort']
        ?? ''
    )
        ? (
            $_GET['user-sort']
            ?? ''
        )
        : 'username'
);

echo '
<div>

    <button class="btn">
        Search / Sort
    </button>

    <a href="admin.php#users">
        Reset
    </a>

</div>

</form>
';


/*
 * EDIT USER
 */
if ($editUser) {
    echo '
    <form
        method="POST"
        action="admin.php"
        class="database-panel"
    >

    <h3>
        Edit User
    </h3>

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
        . h(
            $editUser['user_id']
        )
        . '"
    >
    ';

    input(
        'firstName',
        'First Name',
        $editUser['first_name'],
        'text',
        'required maxlength="100"'
    );

    input(
        'lastName',
        'Last Name',
        $editUser['last_name'],
        'text',
        'required maxlength="100"'
    );

    input(
        'email',
        'Email',
        $editUser['email'],
        'email',
        'required maxlength="100"'
    );

    input(
        'username',
        'Username',
        $editUser['username'],
        'text',
        'required minlength="3" maxlength="50"'
    );

    select(
        'role',
        'Role',
        [
            'user' =>
                'User',

            'admin' =>
                'Administrator'
        ],
        $editUser['role'],
        true
    );

    echo '
        <button class="btn">
            Save User
        </button>

        <a href="admin.php#users">
            Cancel
        </a>

    </form>
    ';
}


/*
 * USER TABLE
 */
echo '
<div class="database-table-wrap">

<table>

<thead>

<tr>
    <th>Name</th>
    <th>Username</th>
    <th>Email</th>
    <th>Role</th>
    <th>Created</th>
    <th>Updated</th>
    <th>Actions</th>
</tr>

</thead>

<tbody>
';

foreach (
    $users as $r
) {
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
        . h(
            $r['username']
        )
        . '</td>

        <td>'
        . h(
            $r['email']
        )
        . '</td>

        <td>'
        . h(
            $r['role']
        )
        . '</td>

        <td>'
        . h(
            $r['created_at']
        )
        . '</td>

        <td>'
        . h(
            $r['updated_at']
        )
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
            . h(
                $r['user_id']
            )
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
            . h(
                $r['user_id']
            )
            . '"
        >

        <button
            class="btn danger"
            type="submit"
        >
            Delete
        </button>

        </form>
        ';

    } else {
        echo '
        Current account
        ';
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
';


/*
 * USER ACTIVITY / CHECK-INS
 */
echo '
<h2 id="activity">
    User Activity / Check-Ins
</h2>

<p>
    View, search, and sort user check-in activity.
    Recovery records are read-only on this admin page.
</p>

<form
    method="GET"
    action="admin.php#activity"
    class="database-panel database-grid"
>
';

input(
    'activity-keyword',
    'Name or username',
    is_string(
        $_GET['activity-keyword']
        ?? ''
    )
        ? (
            $_GET['activity-keyword']
            ?? ''
        )
        : ''
);

input(
    'activity-earliest',
    'Earliest Check-In Date',
    is_string(
        $_GET['activity-earliest']
        ?? ''
    )
        ? (
            $_GET['activity-earliest']
            ?? ''
        )
        : '',
    'date'
);

input(
    'activity-latest',
    'Latest Check-In Date',
    is_string(
        $_GET['activity-latest']
        ?? ''
    )
        ? (
            $_GET['activity-latest']
            ?? ''
        )
        : '',
    'date'
);

select(
    'activity-sort',
    'Sort activity by',
    [
        'newest' =>
            'Newest Check-In',

        'oldest' =>
            'Oldest Check-In',

        'mood' =>
            'Highest Mood',

        'craving' =>
            'Highest Craving',

        'updated' =>
            'Recently Updated'
    ],
    is_string(
        $_GET['activity-sort']
        ?? ''
    )
        ? (
            $_GET['activity-sort']
            ?? ''
        )
        : 'newest'
);

echo '
<div>

    <button class="btn">
        Search / Sort
    </button>

    <a href="admin.php#activity">
        Reset
    </a>

</div>

</form>

<div class="database-table-wrap">

<table>

<thead>

<tr>
    <th>User</th>
    <th>Username</th>
    <th>Check-In Date</th>
    <th>Mood</th>
    <th>Craving</th>
    <th>Behavior</th>
    <th>Created</th>
    <th>Updated</th>
</tr>

</thead>

<tbody>
';

foreach (
    $activityRecords as $activity
) {
    $behavior =
        (int) $activity['behavior_occurred'] === 1
            ? 'Yes'
            : 'No';

    echo '
    <tr>

        <td>'
        . h(
            $activity['first_name']
            . ' '
            . $activity['last_name']
        )
        . '</td>

        <td>'
        . h(
            $activity['username']
        )
        . '</td>

        <td>'
        . h(
            $activity['checkin_date']
        )
        . '</td>

        <td>'
        . h(
            $activity['mood_rating']
        )
        . '/5</td>

        <td>'
        . h(
            $activity['craving_rating']
        )
        . '/5</td>

        <td>'
        . h(
            $behavior
        )
        . '</td>

        <td>'
        . h(
            $activity['created_at']
        )
        . '</td>

        <td>'
        . h(
            $activity['updated_at']
        )
        . '</td>

    </tr>
    ';
}

echo '
</tbody>

</table>

</div>
';

if (
    !$activityRecords
) {
    echo '
    <p>
        No matching check-in activity.
    </p>
    ';
}


/*
 * RESOURCE MANAGEMENT
 */
echo '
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
    $editResource['title']
        ?? '',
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
<button class="btn">
'
. (
    $editResource
        ? 'Save Resource'
        : 'Add Resource'
)
. '
</button>

<a href="admin.php#resources">
    Cancel / Clear
</a>

</form>
';


/*
 * RESOURCE SEARCH + SORT
 */
echo '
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

select(
    'resource-sort',
    'Sort resources by',
    [
        'title' =>
            'Title A-Z',

        'category' =>
            'Category',

        'newest' =>
            'Newest First'
    ],
    is_string(
        $_GET['resource-sort']
        ?? ''
    )
        ? (
            $_GET['resource-sort']
            ?? ''
        )
        : 'title'
);

echo '
<div>

    <button class="btn">
        Search / Sort
    </button>

    <a href="admin.php#resources">
        Reset
    </a>

</div>

</form>
';

resource_cards(
    $resources,
    true
);

foot();