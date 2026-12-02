<?php
include_once("./functions.php");

// handle add / update / delete
$action = post_param("action");

if($action != ""){
    $ok = false;

    if($action == "add"){
        $ok = add_db(post_param("name"));
    }
    if($action == "update"){
        $ok = update_db(post_param("old_name"), post_param("name"));
    }
    if($action == "delete"){
        $ok = delete_db(post_param("name"));
    }

    if($ok){
        header("Location: index.php");
        exit;
    }
}

$edit = get_param("edit");
$databases = list_all_db();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
</head>
<body>
    <h1>Admin Panel</h1>

    <?php if($error != "") { ?>
        <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <h2>Add Database</h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" placeholder="Database name" required>
        <button type="submit">Add</button>
    </form>

    <h2>Databases List</h2>

    <?php if(empty($databases)) { ?>
        <p>No databases found.</p>
    <?php } else { ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <th>#</th>
                <th>Database</th>
                <th>Actions</th>
            </tr>
            <?php $number = 1; ?>
            <?php foreach($databases as $db) { ?>
                <tr>
                    <td><?php echo $number++; ?></td>
                    <?php if($edit == $db) { ?>
                        <td colspan="2">
                            <form method="post">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="old_name" value="<?php echo htmlspecialchars($db); ?>">
                                <input type="text" name="name" value="<?php echo htmlspecialchars($db); ?>" required>
                                <button type="submit">Save</button>
                                <a href="index.php">Cancel</a>
                            </form>
                        </td>
                    <?php } else { ?>
                        <td><a href="tables.php?db=<?php echo urlencode($db); ?>"><?php echo htmlspecialchars($db); ?></a></td>
                        <td>
                            <?php if(is_system_db($db)) { ?>
                                <small>system database</small>
                            <?php } else { ?>
                                <a href="index.php?edit=<?php echo urlencode($db); ?>">Update</a>
                                <form method="post" style="display: inline;" onsubmit="return confirm('Delete this database and all its tables?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="name" value="<?php echo htmlspecialchars($db); ?>">
                                    <button type="submit">Delete</button>
                                </form>
                            <?php } ?>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

</body>
</html>
