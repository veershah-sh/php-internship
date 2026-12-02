<?php

// return false on query errors instead of throwing exceptions
mysqli_report(MYSQLI_REPORT_OFF);

include_once("./db/connection.php");

// last error message, shown on the pages
$error = "";


// ---------- helpers ----------

// wrap a db / table / column name in backticks
function q($name){
    return "`" . str_replace("`", "``", $name) . "`";
}

// quote a value for SQL
function value_sql($value){
    global $conn;

    if($value === null){
        return "NULL";
    }

    return "'" . mysqli_real_escape_string($conn, $value) . "'";
}

// run a query and remember the error if it fails
function run_sql($sql){
    global $conn, $error;

    $result = mysqli_query($conn, $sql);

    if(!$result){
        $error = mysqli_error($conn);
    }

    return $result;
}

// read a value from the url
function get_param($name){
    if(isset($_GET[$name])){
        return $_GET[$name];
    }
    return "";
}

// read a value from a submitted form
function post_param($name){
    if(isset($_POST[$name])){
        return $_POST[$name];
    }
    return "";
}

// databases MySQL needs, these can not be changed or deleted
function is_system_db($db){
    $system = ["information_schema", "mysql", "performance_schema", "sys", "phpmyadmin"];
    return in_array(strtolower($db), $system);
}

// column types you can choose when adding a column
function column_types(){
    return ["INT", "VARCHAR(255)", "TEXT", "DATE", "DATETIME", "DECIMAL(10,2)"];
}


// ---------- databases ----------

function list_all_db(){
    $result = run_sql("SHOW DATABASES");

    if(!$result){
        return [];
    }

    $databases = [];
    while($row = mysqli_fetch_row($result)){
        $databases[] = $row[0];
    }

    return $databases;
}

function add_db($db){
    return run_sql("CREATE DATABASE " . q($db));
}

// MySQL can not rename a database, so create the new one,
// move every table into it and delete the old one
function update_db($old, $new){
    global $error;

    if(is_system_db($old)){
        $error = "System databases can not be changed.";
        return false;
    }

    if(!add_db($new)){
        return false;
    }

    foreach(list_all_tables($old) as $table){
        if(!run_sql("RENAME TABLE " . q($old) . "." . q($table) . " TO " . q($new) . "." . q($table))){
            return false;
        }
    }

    return run_sql("DROP DATABASE " . q($old));
}

function delete_db($db){
    global $error;

    if(is_system_db($db)){
        $error = "System databases can not be deleted.";
        return false;
    }

    return run_sql("DROP DATABASE " . q($db));
}


// ---------- tables ----------

function list_all_tables($db){
    $result = run_sql("SHOW TABLES FROM " . q($db));

    if(!$result){
        return [];
    }

    $tables = [];
    while($row = mysqli_fetch_row($result)){
        $tables[] = $row[0];
    }

    return $tables;
}

// a new table starts with an "id" column
function add_table($db, $table){
    return run_sql("CREATE TABLE " . q($db) . "." . q($table) . " (id INT AUTO_INCREMENT PRIMARY KEY)");
}

function update_table($db, $old, $new){
    return run_sql("RENAME TABLE " . q($db) . "." . q($old) . " TO " . q($db) . "." . q($new));
}

function delete_table($db, $table){
    return run_sql("DROP TABLE " . q($db) . "." . q($table));
}


// ---------- columns ----------

function list_all_columns($db, $table){
    $result = run_sql("SHOW COLUMNS FROM " . q($db) . "." . q($table));

    if(!$result){
        return [];
    }

    $columns = [];
    while($row = mysqli_fetch_assoc($result)){
        $columns[] = $row;
    }

    return $columns;
}

function add_column($db, $table, $column, $type){
    global $error;

    if(!in_array($type, column_types())){
        $error = "Invalid column type.";
        return false;
    }

    return run_sql("ALTER TABLE " . q($db) . "." . q($table) . " ADD COLUMN " . q($column) . " " . $type);
}

function update_column($db, $table, $old, $new, $type){
    global $error;

    // allowed types: the normal list plus the column's current type
    $types = column_types();
    foreach(list_all_columns($db, $table) as $column){
        if($column['Field'] == $old){
            $types[] = $column['Type'];
        }
    }

    if(!in_array($type, $types)){
        $error = "Invalid column type.";
        return false;
    }

    return run_sql("ALTER TABLE " . q($db) . "." . q($table) . " CHANGE COLUMN " . q($old) . " " . q($new) . " " . $type);
}

function delete_column($db, $table, $column){
    return run_sql("ALTER TABLE " . q($db) . "." . q($table) . " DROP COLUMN " . q($column));
}


// ---------- rows ----------

function list_all_rows($db, $table){
    $result = run_sql("SELECT * FROM " . q($db) . "." . q($table));

    if(!$result){
        return [];
    }

    $rows = [];
    while($row = mysqli_fetch_assoc($result)){
        $rows[] = $row;
    }

    return $rows;
}

// the values that point to one row: the primary key,
// or every non-empty value when the table has no primary key
function row_key($columns, $row){
    $key = [];

    foreach($columns as $column){
        if($column['Key'] == "PRI"){
            $key[$column['Field']] = $row[$column['Field']];
        }
    }

    if(empty($key)){
        foreach($columns as $column){
            if($row[$column['Field']] !== null){
                $key[$column['Field']] = $row[$column['Field']];
            }
        }
    }

    return $key;
}

// build " WHERE ..." from a row key
function where_sql($key){
    $parts = [];
    foreach($key as $column => $value){
        $parts[] = q($column) . " = " . value_sql($value);
    }
    return " WHERE " . implode(" AND ", $parts);
}

function get_row($db, $table, $key){
    $result = run_sql("SELECT * FROM " . q($db) . "." . q($table) . where_sql($key) . " LIMIT 1");

    if(!$result){
        return null;
    }

    return mysqli_fetch_assoc($result);
}

// empty fields are left out, so the column default is used
function add_row($db, $table, $data){
    $names = [];
    $values = [];

    foreach($data as $column => $value){
        if($value !== ""){
            $names[] = q($column);
            $values[] = value_sql($value);
        }
    }

    $sql = "INSERT INTO " . q($db) . "." . q($table) . " (" . implode(", ", $names) . ") VALUES (" . implode(", ", $values) . ")";

    return run_sql($sql);
}

// empty fields become NULL when the column allows NULL
function update_row($db, $table, $data, $key){
    $nullable = [];
    foreach(list_all_columns($db, $table) as $column){
        if($column['Null'] == "YES"){
            $nullable[] = $column['Field'];
        }
    }

    $sets = [];
    foreach($data as $column => $value){
        if($value === "" && in_array($column, $nullable)){
            $value = null;
        }
        $sets[] = q($column) . " = " . value_sql($value);
    }

    return run_sql("UPDATE " . q($db) . "." . q($table) . " SET " . implode(", ", $sets) . where_sql($key) . " LIMIT 1");
}

function delete_row($db, $table, $key){
    return run_sql("DELETE FROM " . q($db) . "." . q($table) . where_sql($key) . " LIMIT 1");
}
