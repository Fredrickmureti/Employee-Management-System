<?php
/**
 * Legacy Index Page - Now Redirects to Modern Dashboard
 * 
 * This file maintains backward compatibility by redirecting users
 * to the new modern dashboard interface which provides all the
 * functionality of the original index.php plus much more.
 */

require 'db.php';
require 'auth.php'; // ensure the user is authenticated

// Redirect to modern dashboard with enhanced features
header("Location: dashboard.php");
exit;

    //handle search

    $search = $_GET['search'] ?? '';

    $limit = 5;
    $page = $_GET['page'] ?? 1;
    $offset = ($page - 1) * $limit;

    // count total records (for pagination links)
    if ($search) {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE name LIKE :search");
        $countStmt->execute([
            ':search' => "%$search%"
        ]);
    } else { // if the search is not set
        $countStmt = $pdo->query("SELECT COUNT(*) FROM employees");
    }
    $total_records = $countStmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);

    //fetch paginated results
    if ($search) {
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE name LIKE :search ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':search',  "%$search%");
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM employees ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(":offset", (int)$offset, PDO::PARAM_INT);
        $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
    }

    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    //throw $e;
    die("Error fetching employees: " . $e->getMessage());
}
?>


<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees Manager</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 49px;
        }

        h1 {
            color: #333;
            margin-bottom: 20px;
        }
        table {
            border-collapse: collapse;
            width: 60%;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            text-align: left;
            padding: 8px;
        }
        th {
            background: #f2f2f2;
            font-weight: bold;
        }
        a {
            text-decoration: none;
            color: blue;
            margin-right: 10px;
            font-weight: bold;

        }
        .btn {
            background-color: #28a745;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
        }
        .btn:hover {
            background-color: #218838;
        }
        .btn:active {
            background-color: #1e7e34;
        }
        .btn:visited {
            color: #fff;
        }
        .btn:focus {
            outline: none;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.5);
        }
        .logout {
            float: right;
        }

        .add {
            background-color: #007bff;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <p>Welcome, <?= htmlspecialchars($_SESSION["username"]) ?>! | 
    <a class="logout" href="logout.php" style="color: red;">Logout</a>
 </p>
    <h1>Employees Manager</h1>

    <?php display_flash(); ?>

    <a href="create.php" class="btn">+ Add Employee</a>


    <form action="" method="get">
        <input type="text" name="search" id="" placeholder="Search employee..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="add">Search</button>
        <a href="create.php" class="add">+ Add Employee</a>
    </form>

    <?php if (count($employees) > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Salary</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($employees as $emp): ?>
                <tr>
                    <td><?=htmlspecialchars($emp['id']) ?></td>
                    <td><?=htmlspecialchars($emp['name']) ?></td>
                    <td><?=htmlspecialchars($emp['salary']) ?></td>

                    <td>
                        <a href="edit.php?id=<?= $emp["id"] ?>">Edit</a>
                        <a href="delete.php?id=<?= $emp["id"]?>" style="color: red;">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <!-- Pagination links -->
         <div style="margin-top:25px; ">
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
           style="padding:6px 12px; border:1px solid #007bff;
                  border-radius:4px; text-decoration:none;
                  margin-right:5px;
                  background:<?= ($i == $page) ? '#007bff' : 'white' ?>;
                  color:<?= ($i == $page) ? 'white' : '#007bff' ?>;">
           <?= $i ?>
        </a>
    <?php endfor; ?>
</div>

    <?php else: ?>
        <p>No employees found.</p>
    <?php endif; ?>
</body>
</html>