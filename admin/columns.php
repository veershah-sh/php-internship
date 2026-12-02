<?php
include_once("./functions.php");

$db = get_param("db");
$table = get_param("table");
$link = "db=" . urlencode($db) . "&table=" . urlencode($table);

// handle add / update / delete
$action = post_param("action");

if($action != ""){
    $ok = false;

    if($action == "add"){
        $ok = add_column($db, $table, post_param("name"), post_param("type"));
    }
    if($action == "update"){
        $ok = update_column($db, $table, post_param("old_name"), post_param("name"), post_param("type"));
    }
    if($action == "delete"){
        $ok = delete_column($db, $table, post_param("name"));
    }

    if($ok){
        header("Location: columns.php?" . $link);
        exit;
    }
}

$edit = get_param("edit");
$columns = list_all_columns($db, $table);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Columns</title>
</head>
<body>
    <h1>Admin Panel</h1>

    <p>
        <a href="index.php">&larr; Back to Databases</a>
        | <a href="tables.php?db=<?php echo urlencode($db); ?>">&larr; Back to Tables</a>
        | <a href="rows.php?<?php echo $link; ?>">View Rows</a>
    </p>

    <?php if($error != "") { ?>
        <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <h2>Add Column</h2>
    <form method="post">
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" placeholder="Column name" required>
        <select name="type">
            <?php foreach(column_types() as $type) { ?>
                <option><?php echo $type; ?></option>
            <?php } ?>
        </select>
        <button type="submit">Add</button>
    </form>

    <h2>Columns in <?php echo htmlspecialchars($db); ?>.<?php echo htmlspecialchars($table); ?></h2>

    <?php if(empty($columns)) { ?>
        <p>No columns found.</p>
    <?php } else { ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <th>Field</th>
                <th>Type</th>
                <th>Null</th>
                <th>Key</th>
                <th>Default</th>
                <th>Extra</th>
                <th>Actions</th>
            </tr>
            <?php foreach($columns as $column) { ?>
                <tr>
                    <?php if($edit == $column['Field']) { ?>
                        <td colspan="7">
                            <form method="post">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="old_name" value="<?php echo htmlspecialchars($column['Field']); ?>">
                                <input type="text" name="name" value="<?php echo htmlspecialchars($column['Field']); ?>" required>
                                <select name="type">
                                    <option selected><?php echo htmlspecialchars($column['Type']); ?></option>
                                    <?php foreach(column_types() as $type) { ?>
                                        <option><?php echo $type; ?></option>
                                    <?php } ?>
                                </select>
                                <button type="submit">Save</button>
                                <a href="columns.php?<?php echo $link; ?>">Cancel</a>
                            </form>
                        </td>
                    <?php } else { ?>
                        <td><?php echo htmlspecialchars($column['Field']); ?></td>
                        <td><?php echo htmlspecialchars($column['Type']); ?></td>
                        <td><?php echo htmlspecialchars($column['Null']); ?></td>
                        <td><?php echo htmlspecialchars($column['Key']); ?></td>
                        <td>
                            <?php if($column['Default'] === null) { ?>
                                NULL
                            <?php } else { ?>
                                <?php echo htmlspecialchars($column['Default']); ?>
                            <?php } ?>
                        </td>
                        <td><?php echo htmlspecialchars($column['Extra']); ?></td>
                        <td>
                            <a href="columns.php?<?php echo $link; ?>&edit=<?php echo urlencode($column['Field']); ?>">Update</a>
                            <form method="post" style="display: inline;" onsubmit="return confirm('Delete this column and its data?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="name" value="<?php echo htmlspecialchars($column['Field']); ?>">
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
