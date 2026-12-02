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
        $ok = add_row($db, $table, post_param("data"));
    }
    if($action == "update"){
        $ok = update_row($db, $table, post_param("data"), post_param("key"));
    }
    if($action == "delete"){
        $ok = delete_row($db, $table, post_param("key"));
    }

    if($ok){
        header("Location: rows.php?" . $link);
        exit;
    }
}

$columns = list_all_columns($db, $table);
$rows = list_all_rows($db, $table);

// the row being edited, picked by the "key" values in the url
$edit_key = get_param("key");
$edit_row = null;
if($edit_key != ""){
    $edit_row = get_row($db, $table, $edit_key);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Rows</title>
</head>
<body>
    <h1>Admin Panel</h1>

    <p>
        <a href="index.php">&larr; Back to Databases</a>
        | <a href="tables.php?db=<?php echo urlencode($db); ?>">&larr; Back to Tables</a>
        | <a href="columns.php?<?php echo $link; ?>">View Columns</a>
    </p>

    <?php if($error != "") { ?>
        <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <?php if(empty($columns)) { ?>
        <p>Table not found.</p>
    <?php } else { ?>

        <?php if($edit_row) { ?>
            <h2>Update Row</h2>
            <form method="post">
                <input type="hidden" name="action" value="update">
                <?php foreach($edit_key as $name => $value) { ?>
                    <input type="hidden" name="key[<?php echo htmlspecialchars($name); ?>]" value="<?php echo htmlspecialchars($value); ?>">
                <?php } ?>
                <?php foreach($columns as $column) { ?>
                    <p>
                        <label><?php echo htmlspecialchars($column['Field']); ?></label><br>
                        <input type="text" name="data[<?php echo htmlspecialchars($column['Field']); ?>]" value="<?php echo htmlspecialchars((string) $edit_row[$column['Field']]); ?>">
                    </p>
                <?php } ?>
                <button type="submit">Save</button>
                <a href="rows.php?<?php echo $link; ?>">Cancel</a>
            </form>
        <?php } else { ?>
            <h2>Add Row</h2>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <?php foreach($columns as $column) { ?>
                    <p>
                        <label><?php echo htmlspecialchars($column['Field']); ?></label><br>
                        <input type="text" name="data[<?php echo htmlspecialchars($column['Field']); ?>]" placeholder="<?php echo htmlspecialchars($column['Type']); ?>">
                    </p>
                <?php } ?>
                <button type="submit">Add</button>
                <small>(leave a field empty to use its default, e.g. auto increment id)</small>
            </form>
        <?php } ?>

        <h2>Rows in <?php echo htmlspecialchars($db); ?>.<?php echo htmlspecialchars($table); ?> (<?php echo count($rows); ?>)</h2>

        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <?php foreach($columns as $column) { ?>
                    <th><?php echo htmlspecialchars($column['Field']); ?></th>
                <?php } ?>
                <th>Actions</th>
            </tr>

            <?php if(empty($rows)) { ?>
                <tr>
                    <td colspan="<?php echo count($columns) + 1; ?>">No rows found.</td>
                </tr>
            <?php } ?>

            <?php foreach($rows as $row) { ?>
                <?php $key = row_key($columns, $row); ?>
                <tr>
                    <?php foreach($columns as $column) { ?>
                        <?php if($row[$column['Field']] === null) { ?>
                            <td><i>NULL</i></td>
                        <?php } else { ?>
                            <td><?php echo htmlspecialchars($row[$column['Field']]); ?></td>
                        <?php } ?>
                    <?php } ?>
                    <td>
                        <a href="rows.php?<?php echo $link . "&" . http_build_query(["key" => $key]); ?>">Update</a>
                        <form method="post" style="display: inline;" onsubmit="return confirm('Delete this row?');">
                            <input type="hidden" name="action" value="delete">
                            <?php foreach($key as $name => $value) { ?>
                                <input type="hidden" name="key[<?php echo htmlspecialchars($name); ?>]" value="<?php echo htmlspecialchars($value); ?>">
                            <?php } ?>
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>

    <?php } ?>

</body>
</html>
