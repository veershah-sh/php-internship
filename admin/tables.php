<?php
include_once("./functions.php");

$db = get_param("db");

// handle add / update / delete
$action = post_param("action");

if($action != ""){
    $ok = false;

    if($action == "add"){
        $ok = add_table($db, post_param("name"));
    }
    if($action == "update"){
        $ok = update_table($db, post_param("old_name"), post_param("name"));
    }
    if($action == "delete"){
        $ok = delete_table($db, post_param("name"));
    }

    if($ok){
        header("Location: tables.php?db=" . urlencode($db));
        exit;
    }
}

$edit = get_param("edit");
$tables = list_all_tables($db);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Tables</title>
</head>
<body>
    <h1>Admin Panel</h1>

    <p><a href="index.php">&larr; Back to Databases</a></p>

    <?php if($error != "") { ?>
        <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <h2>Add Table to <?php echo htmlspecialchars($db); ?></h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" placeholder="Table name" required>
        <button type="submit">Add</button>
        <small>(a new table starts with an "id" column)</small>
    </form>

    <h2>Tables in <?php echo htmlspecialchars($db); ?></h2>

    <?php if(empty($tables)) { ?>
        <p>No tables found.</p>
    <?php } else { ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <th>#</th>
                <th>Table</th>
                <th>Data</th>
                <th>Actions</th>
            </tr>
            <?php $number = 1; ?>
            <?php foreach($tables as $table) { ?>
                <?php $link = "db=" . urlencode($db) . "&table=" . urlencode($table); ?>
                <tr>
                    <td><?php echo $number++; ?></td>
                    <?php if($edit == $table) { ?>
                        <td colspan="3">
                            <form method="post">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="old_name" value="<?php echo htmlspecialchars($table); ?>">
                                <input type="text" name="name" value="<?php echo htmlspecialchars($table); ?>" required>
                                <button type="submit">Save</button>
                                <a href="tables.php?db=<?php echo urlencode($db); ?>">Cancel</a>
                            </form>
                        </td>
                    <?php } else { ?>
                        <td><?php echo htmlspecialchars($table); ?></td>
                        <td>
                            <a href="columns.php?<?php echo $link; ?>">Columns</a>
                            | <a href="rows.php?<?php echo $link; ?>">Rows</a>
                        </td>
                        <td>
                            <a href="tables.php?db=<?php echo urlencode($db); ?>&edit=<?php echo urlencode($table); ?>">Update</a>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Delete this table and all its rows?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="name" value="<?php echo htmlspecialchars($table); ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

</body>
</html>
