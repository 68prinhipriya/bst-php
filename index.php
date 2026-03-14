<?php
// --- 1. การตั้งค่าการเชื่อมต่อตามรูปภาพที่แนบ ---
$host     = "priyadb-t5mgce"; 
$username = "priya";
$password = "priya_2004";
$dbname   = "trees_db"; // อ้างอิงจาก Database Name ในรูป

// เชื่อมต่อฐานข้อมูล
$conn = new mysqli($host, $username, $password);

// ตรวจสอบการเชื่อมต่อบ้านใหญ่
if ($conn->connect_error) {
    die("<div style='color:red'>❌ การเชื่อมต่อล้มเหลว: " . $conn->connect_error . "</div>");
}

// สร้าง Database และเลือกใช้งาน (ถ้าไม่มีสิทธิ์สร้าง จะพยายามเข้าใช้งานโดยตรง)
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
if (!$conn->select_db($dbname)) {
    $db_status = "⚠️ ไม่สามารถเข้าถึง Database '$dbname' ได้ (กรุณาตรวจสอบสิทธิ์)";
} else {
    // สร้าง Table ถ้ายังไม่มี
    $sql_table = "CREATE TABLE IF NOT EXISTS bst_nodes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        node_value INT NOT NULL UNIQUE
    )";
    $conn->query($sql_table);
    $db_status = "✅ เชื่อมต่อฐานข้อมูลสำเร็จ ($host)";
}

// --- 2. จัดการการรับส่งข้อมูล (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_val']) && $_POST['add_val'] !== "") {
        $val = (int)$_POST['add_val'];
        $conn->query("INSERT IGNORE INTO bst_nodes (node_value) VALUES ($val)");
    } elseif (isset($_POST['del_val']) && $_POST['del_val'] !== "") {
        $val = (int)$_POST['del_val'];
        $conn->query("DELETE FROM bst_nodes WHERE node_value = $val");
    }
    // หลังจัดการเสร็จ ให้รีเฟรชหน้าเพื่ออัปเดตข้อมูล
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit();
}

// --- 3. ดึงข้อมูลมาเตรียมวาดรูป ---
$nodes_data = [];
$res = $conn->query("SELECT node_value FROM bst_nodes");
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $nodes_data[] = (int)$row['node_value'];
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>BST CRUD - MariaDB Visualization</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; text-align: center; margin-top: 40px; background-color: #f4f7f6; }
        .container { background: white; padding: 20px; border-radius: 10px; display: inline-block; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        input { padding: 10px; margin: 5px; border: 1px solid #ddd; border-radius: 4px; width: 150px; }
        button { padding: 10px 15px; margin: 5px; cursor: pointer; border: none; border-radius: 4px; transition: 0.3s; background-color: #007bff; color: white; }
        button:hover { background-color: #0056b3; }
        button.delete { background-color: #dc3545; }
        #status { margin-top: 20px; font-weight: bold; color: #666; font-size: 0.9em; }
        #tree-canvas { margin-top: 20px; border: 2px solid #333; border-radius: 5px; background-color: white; width: 800px; height: 500px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Binary Search Tree (BST)</h2>
    <div id="status"><?php echo $db_status; ?></div>
    
    <form id="nodeForm" method="POST" style="margin-top: 15px;">
        <input type="number" name="add_val" id="value_input" placeholder="ระบุตัวเลข" required>
        <br>
        <button type="submit">Insert (Create)</button>
        <button type="button" class="delete" onclick="submitDelete()">Delete</button>
        <button type="button" onclick="location.reload()">Refresh Tree</button>
    </form>

    <canvas id="tree-canvas" width="1600" height="1000"></canvas>
</div>

<script>
// รับข้อมูลจาก PHP
const dbNodes = <?php echo json_encode($nodes_data); ?>;

class Node {
    constructor(value) {
        this.value = value;
        this.left = null;
        this.right = null;
    }
}

class BST {
    constructor() { this.root = null; }
    insert(value) {
        const newNode = new Node(value);
        if (!this.root) { this.root = newNode; return; }
        let current = this.root;
        while (true) {
            if (value < current.value) {
                if (!current.left) { current.left = newNode; break; }
                current = current.left;
            } else if (value > current.value) {
                if (!current.right) { current.right = newNode; break; }
                current = current.right;
            } else break;
        }
    }
}

// สร้าง Tree และวาดภาพ
const tree = new BST();
dbNodes.forEach(val => tree.insert(val));

const canvas = document.getElementById('tree-canvas');
const ctx = canvas.getContext('2d');

function drawTree() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    if (tree.root) {
        drawNode(tree.root, canvas.width / 2, 80, canvas.width / 4);
    } else {
        ctx.fillStyle = "#aaa";
        ctx.font = "30px Segoe UI";
        ctx.textAlign = "center";
        ctx.fillText("Database is empty", canvas.width / 2, canvas.height / 2);
    }
}

function drawNode(node, x, y, xGap) {
    if (node.left) {
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x - xGap, y + 100); ctx.strokeStyle = "#999"; ctx.stroke();
        drawNode(node.left, x - xGap, y + 100, xGap / 2);
    }
    if (node.right) {
        ctx.beginPath(); ctx.moveTo(x, y); ctx.lineTo(x + xGap, y + 100); ctx.strokeStyle = "#999"; ctx.stroke();
        drawNode(node.right, x + xGap, y + 100, xGap / 2);
    }
    ctx.beginPath(); ctx.arc(x, y, 35, 0, 2 * Math.PI); ctx.fillStyle = "#007bff"; ctx.fill();
    ctx.fillStyle = "white"; ctx.font = "bold 28px Arial"; ctx.textAlign = "center"; ctx.textBaseline = "middle";
    ctx.fillText(node.value, x, y);
}

// ฟังก์ชันสำหรับส่งค่าไปลบข้อมูล
function submitDelete() {
    const val = document.getElementById('value_input').value;
    if (!val) return alert("กรุณาใส่ตัวเลขที่จะลบ");
    const form = document.getElementById('nodeForm');
    document.getElementById('value_input').name = "del_val";
    form.submit();
}

// วาดตอนโหลดหน้าจอ
drawTree();
</script>

</body>
</html>