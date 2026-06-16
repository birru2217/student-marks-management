<?php
session_start();
include("../includes/config.php");

// Only admin access
if(!isset($_SESSION['username']) || $_SESSION['role'] != 'admin'){
    header("Location: ../index.php");
    exit();
}

$message = "";

/* ---------------- ADD / EDIT TEACHER ---------------- */
if(isset($_POST['add_teacher'])){
    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $username = mysqli_real_escape_string($conn,$_POST['username']);
    $password = $_POST['password'];

    $insert = mysqli_query($conn,"INSERT INTO teacher(name,username,password,role) VALUES('$name','$username','$password','teacher')");
    $message = $insert ? "Teacher added successfully!" : "Error: ".mysqli_error($conn);
}

if(isset($_POST['edit_teacher'])){
    $id = intval($_POST['teacher_id']);
    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $username = mysqli_real_escape_string($conn,$_POST['username']);
    mysqli_query($conn,"UPDATE teacher SET name='$name', username='$username' WHERE id=$id");
    $message="Teacher updated!";
}

if(isset($_POST['delete_teacher'])){
    $id = intval($_POST['teacher_id']);
    mysqli_query($conn,"DELETE FROM teacher WHERE id=$id");
    $message = "Teacher deleted!";
}

/* ---------------- ADD / EDIT STUDENT ---------------- */
if(isset($_POST['add_student'])){
    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $username = mysqli_real_escape_string($conn,$_POST['username']);
    $password = $_POST['password'];

    $insert = mysqli_query($conn,"INSERT INTO student(name,username,password) VALUES('$name','$username','$password')");
    $message = $insert ? "Student added successfully!" : "Error: ".mysqli_error($conn);
}

if(isset($_POST['edit_student'])){
    $id = intval($_POST['student_id']);
    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $username = mysqli_real_escape_string($conn,$_POST['username']);
    mysqli_query($conn,"UPDATE student SET name='$name', username='$username' WHERE id=$id");
    $message="Student updated!";
}

if(isset($_POST['delete_student'])){
    $id = intval($_POST['student_id']);
    mysqli_query($conn,"DELETE FROM student WHERE id=$id");
    $message = "Student deleted!";
}

/* ---------------- ADD / EDIT COURSE ---------------- */
if(isset($_POST['add_course'])){
    $course_name = mysqli_real_escape_string($conn, $_POST['course_name']);
    $course_code = mysqli_real_escape_string($conn, $_POST['course_code']);
    $credit = intval($_POST['credit']);

    $check = mysqli_query($conn,"SELECT id FROM course WHERE course_code='$course_code'");
    if(mysqli_num_rows($check)>0){
        $message="Course code '$course_code' already exists!";
    }else{
        mysqli_query($conn,"INSERT INTO course(course_name,course_code,credit) VALUES('$course_name','$course_code',$credit)");
        $message="Course added!";
    }
}

if(isset($_POST['edit_course'])){
    $id = intval($_POST['course_id']);
    $course_name = mysqli_real_escape_string($conn,$_POST['course_name']);
    $course_code = mysqli_real_escape_string($conn,$_POST['course_code']);
    $credit = intval($_POST['credit']);
    mysqli_query($conn,"UPDATE course SET course_name='$course_name', course_code='$course_code', credit=$credit WHERE id=$id");
    $message="Course updated!";
}

if(isset($_POST['delete_course'])){
    $id = intval($_POST['course_id']);
    mysqli_query($conn,"DELETE FROM course WHERE id=$id");
    $message = "Course deleted!";
}

/* ---------------- ASSIGN COURSE ---------------- */
if (isset($_POST['assign_course_btn'])) { 
    $selected_teacher_id = intval($_POST['teacher_id'] ?? 0); 
    $selected_course_code = trim($_POST['course_code'] ?? ''); 
    
    if ($selected_teacher_id > 0 && !empty($selected_course_code)) {
        $sql = "INSERT INTO teacher_course (teacher_id, course_code) 
                VALUES (?, TRIM(?))";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("is", $selected_teacher_id, $selected_course_code);
            
            if ($stmt->execute()) { 
                // Redirect to persist the message and stay on the 'assign' tab
                header("Location: dashboard.php?tab=assign&message=" . urlencode("Course assigned successfully!"));
                exit();
            } else {
                if ($conn->errno == 1062) {
                    $message = "Error: This course is already assigned to this teacher.";
                } else {
                    $message = "Database error: " . $stmt->error;
                }
            }
            $stmt->close();
        } else {
            $message = "SQL preparation failed: " . $conn->error;
        }
    } else {
        $message = "Error: Please select both a valid Course and a valid Teacher from the dropdowns.";
    }
}

/* ---------------- UNASSIGN COURSE ---------------- */
if (isset($_POST['unassign_course'])) {
    $assignment_id = intval($_POST['assignment_id']);
    if ($assignment_id > 0) {
        $delete = mysqli_query($conn, "DELETE FROM teacher_course WHERE id = $assignment_id");
        if ($delete) {
            // Redirect to persist the message and stay on the 'assign' tab
            header("Location: dashboard.php?tab=assign&message=" . urlencode("Course successfully unassigned/deleted."));
            exit();
        } else {
            $message = "Error unassigning course: " . mysqli_error($conn);
        }
    }
}


/* ---------------- ADMIN PROFILE ---------------- */
$admin_pic = 'uploads/default_admin.png';
?>
<!DOCTYPE html>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<html>
<head>
<title>Admin Dashboard</title>
<style>
body{font-family:'Poppins',Arial,sans-serif;margin:0;padding:0;background:#eef1f7;color:#333;transition:0.4s;}
.nav{background:#4CAF50;padding:20px 30px;color:#fff;font-size:26px;font-weight:bold;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 12px rgba(0,0,0,0.1);}
.nav a{color:#fff;text-decoration:none;background:#2e7d32;padding:10px 18px;border-radius:8px;transition:0.3s;}
.nav a:hover{opacity:0.85;}
.nav button{background:#333;color:white;border:none;padding:10px 18px;border-radius:8px;cursor:pointer;transition:0.3s;}
.nav button:hover{opacity:0.85; transform:scale(1.05);}
.admin-profile{text-align:center;margin:20px auto;padding:25px 20px;width:250px;background: #fff;border-radius: 20px;box-shadow: 0 8px 25px rgba(0,0,0,0.15);}
.admin-profile img{width:140px;height:140px;border-radius:50%;object-fit:cover;border:4px solid #4CAF50;}
.tabs{display:flex;flex-wrap:wrap;margin:20px;gap:15px;}
.tabs button{flex:1;padding:18px;font-size:17px;background:#3a3a3a;color:white;border:none;border-radius:12px;cursor:pointer;transition:0.3s;}
.tabs button:hover{background:#555; transform:scale(1.03);}
.active{background:#4CAF50 !important;}
.section{display:none;padding:30px;margin:20px;background:white;border-radius:15px;box-shadow:0 6px 25px rgba(0,0,0,0.12);}
h2{margin-top:0;color:#333;font-size:28px;margin-bottom:20px;}
input, select{padding:12px;width:95%;margin:10px 0;border-radius:8px;border:1px solid #ccc;font-size:16px;}
input:focus, select:focus{border-color:#4CAF50;outline:none;}
input[type=submit], button{background:#4CAF50;color:white;cursor:pointer;border:none;font-size:16px;border-radius:8px;transition:0.3s;padding:10px 15px;}
input[type=submit]:hover, button:hover{opacity:0.9; transform:scale(1.05);}
.message{text-align:center;color:#0a7a20;font-size:18px;font-weight:bold;margin:15px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th, td{padding:12px;border:1px solid #ddd;text-align:center;font-size:15px;vertical-align: middle;}
th{background:#4CAF50;color:white;}
tr:hover{background:#f1f1f1;}
.footer{background:#4CAF50;color:white;text-align:center;padding:20px 10px;margin-top:40px;border-top-left-radius:20px;border-top-right-radius:20px;}
.dark{background:#121212;color:#eee;}
.dark .nav{background:#1b5e20;}
.dark .nav a{background:#004d40;}
.dark .nav button{background:#222;}
.dark .tabs button{background:#222;}
.dark .section{background:#1e1e1e;}
.dark table th{background:#333;}
.dark table td{color:white;}
.dark input, .dark select{background:#333;color:white;border:1px solid #555;}
/* New specific style for the inline edit forms */
.inline-edit-form {
    padding: 10px; 
    border: 1px solid #ccc; 
    margin-top: 5px; 
    border-radius: 5px;
    text-align: left;
}
.inline-edit-form input[type='text'], .inline-edit-form input[type='number'] {
    width: 90%; 
    padding: 8px; 
    margin-bottom: 5px;
    font-size: 14px;
}
.edit-btn {
    background:#2196F3 !important; 
    color:white; 
    padding:5px 10px; 
    border-radius:4px; 
    margin-right: 5px; 
    cursor:pointer;
    display: inline-block;
}
.delete-btn {
    background:#d32f2f !important;
}
/* Ensure action cell elements are inline and centered */
.action-cell {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 5px;
    flex-direction: column; /* Allows the details block to stack */
}
/* Styling the details summary to look like a button */
details summary {
    list-style: none; /* Removes the default arrow */
    cursor: pointer;
    padding: 5px 10px;
    border-radius: 4px;
    background: #2196F3;
    color: white;
    font-size: 14px;
    display: inline-block;
    user-select: none;
    line-height: 1.5;
}
.action-cell-row { /* New class for the assign section to keep buttons inline */
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 5px;
    flex-direction: row !important;
}

@media(max-width:768px){.tabs{flex-direction:column;} .nav{flex-direction:column; gap:10px;} input[type=submit]{width:90%;} .admin-profile{width:90%;}}
</style>
<script>
function openTab(id){let sec=document.getElementsByClassName("section");let btn=document.getElementsByClassName("tabBtn");for(let i=0;i<sec.length;i++){sec[i].style.display="none";btn[i].classList.remove("active");}document.getElementById(id).style.display="block";event.currentTarget.classList.add("active");}
function toggleTheme(){document.body.classList.toggle("dark");localStorage.setItem("theme",document.body.classList.contains("dark")?"dark":"light");}
window.onload=function(){
    // Check for message from URL
    const urlParams = new URLSearchParams(window.location.search);
    
    // Open the correct tab based on URL param or default to teachers
    const tab = urlParams.get('tab') || 'teachers';
    const initialButton = document.querySelector(`.tabBtn[onclick="openTab('${tab}')"]`);
    if(initialButton) {
        initialButton.click();
    } else {
        openTab('teachers');
    }
}
</script>
</head>
<body>
<div class="nav">
    Admin Dashboard
    <div>
        <button onclick="toggleTheme()">DARK</button>
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="admin-profile">
    <img src="<?php echo $admin_pic; ?>" alt="Admin Profile">
    <h2><?php echo $_SESSION['username']; ?></h2>
</div>

<div class="tabs">
    <button class="tabBtn active" onclick="openTab('teachers')">Manage Teachers</button>
    <button class="tabBtn" onclick="openTab('students')">Manage Students</button>
    <button class="tabBtn" onclick="openTab('courses')">Manage Courses</button>
    <button class="tabBtn" onclick="openTab('assign')">Assign Courses</button>
</div>

<?php 
// Check for URL message and display it
if (isset($_GET['message'])) {
    $message = htmlspecialchars(urldecode($_GET['message']));
}
if($message) echo "<div class='message'>$message</div>"; 
?>

<div id="teachers" class="section">
<h2>Teachers</h2>
<form method="POST">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="text" name="password" placeholder="Password" required>
    <input type="submit" name="add_teacher" value="Add Teacher">
</form>
<table>
<tr><th>ID</th><th>Name</th><th>Username</th><th>Actions</th></tr>
<?php
$teachers = mysqli_query($conn,"SELECT * FROM teacher WHERE role='teacher'");
while($t=mysqli_fetch_assoc($teachers)){
    echo "<tr>
        <td>{$t['id']}</td>
        <td>{$t['name']}</td>
        <td>{$t['username']}</td>
        <td class='action-cell'>
            
            <details>
                <summary class='edit-btn'>Edit</summary>
                <form method='POST' class='inline-edit-form'>
                    <input type='hidden' name='teacher_id' value='{$t['id']}'>
                    <label>Name</label>
                    <input type='text' name='name' value='".htmlspecialchars($t['name'])."' required>
                    <label>Username</label>
                    <input type='text' name='username' value='".htmlspecialchars($t['username'])."' required>
                    <input type='submit' name='edit_teacher' value='Save Changes' class='edit-btn'>
                </form>
            </details>

            <form method='POST' style='display:inline;'>
                <input type='hidden' name='teacher_id' value='{$t['id']}'>
                <input type='submit' name='delete_teacher' value='Delete' onclick=\"return confirm('Are you sure you want to delete {$t['name']}?');\" class='delete-btn'>
            </form>
        </td>
    </tr>";
}
?>
</table>
</div>

<div id="students" class="section">
<h2>Students</h2>
<form method="POST">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="text" name="password" placeholder="Password" required>
    <input type="submit" name="add_student" value="Add Student">
</form>
<table>
<tr><th>ID</th><th>Name</th><th>Username</th><th>Actions</th></tr>
<?php
$students = mysqli_query($conn,"SELECT * FROM student");
while($s=mysqli_fetch_assoc($students)){
    echo "<tr>
        <td>{$s['id']}</td>
        <td>{$s['name']}</td>
        <td>{$s['username']}</td>
        <td class='action-cell'>

            <details>
                <summary class='edit-btn'>Edit</summary>
                <form method='POST' class='inline-edit-form'>
                    <input type='hidden' name='student_id' value='{$s['id']}'>
                    <label>Name</label>
                    <input type='text' name='name' value='".htmlspecialchars($s['name'])."' required>
                    <label>Username</label>
                    <input type='text' name='username' value='".htmlspecialchars($s['username'])."' required>
                    <input type='submit' name='edit_student' value='Save Changes' class='edit-btn'>
                </form>
            </details>

            <form method='POST' style='display:inline;'>
                <input type='hidden' name='student_id' value='{$s['id']}'>
                <input type='submit' name='delete_student' value='Delete' onclick=\"return confirm('Are you sure you want to delete {$s['name']}?');\" class='delete-btn'>
            </form>
        </td>
    </tr>";
}
?>
</table>
</div>

<div id="courses" class="section">
<h2>Courses</h2>
<form method="POST" style="margin-bottom:15px;">
    <input type="text" name="course_name" placeholder="Course Name" required>
    <input type="text" name="course_code" placeholder="Course Code" required>
    <input type="number" name="credit" min="1" placeholder="Credit" required>
    <input type="submit" name="add_course" value="Add Course">
</form>
<table>
<tr><th>ID</th><th>Course Name</th><th>Course Code</th><th>Credit</th><th>Actions</th></tr>
<?php
$courses = mysqli_query($conn,"SELECT * FROM course ORDER BY id DESC");
while($c=mysqli_fetch_assoc($courses)){
    echo "<tr>
        <td>{$c['id']}</td>
        <td>{$c['course_name']}</td>
        <td>{$c['course_code']}</td>
        <td>{$c['credit']}</td>
        <td class='action-cell'>

            <details>
                <summary class='edit-btn'>Edit</summary>
                <form method='POST' class='inline-edit-form'>
                    <input type='hidden' name='course_id' value='{$c['id']}'>
                    <label>Name</label>
                    <input type='text' name='course_name' value='".htmlspecialchars($c['course_name'])."' required>
                    <label>Code</label>
                    <input type='text' name='course_code' value='".htmlspecialchars($c['course_code'])."' required>
                    <label>Credit</label>
                    <input type='number' name='credit' min='1' value='{$c['credit']}' required>
                    <input type='submit' name='edit_course' value='Save Changes' class='edit-btn'>
                </form>
            </details>

            <form method='POST' style='display:inline;'>
                <input type='hidden' name='course_id' value='{$c['id']}'>
                <input type='submit' name='delete_course' value='Delete' onclick=\"return confirm('Are you sure you want to delete the course: {$c['course_name']}?');\" class='delete-btn'>
            </form>
        </td>
    </tr>";
}
?>
</table>
</div>

<div id="assign" class="section">
<h2>Assign Courses to Teachers</h2>
<form method="POST" style="margin-bottom:18px;">
    <select name="course_code" required>
        <option value="">-- Select Course --</option>
        <?php 
        $cres = mysqli_query($conn,"SELECT * FROM course ORDER BY course_name");
        while($cr=mysqli_fetch_assoc($cres)){
            echo "<option value='".htmlspecialchars($cr['course_code'])."'>".htmlspecialchars($cr['course_name'])." ({$cr['course_code']})</option>";
        }
        ?>
    </select>
    <select name="teacher_id" required>
        <option value="">-- Select Teacher --</option>
        <?php 
        $tres = mysqli_query($conn,"SELECT * FROM teacher WHERE role='teacher' ORDER BY name");
        while($tr=mysqli_fetch_assoc($tres)){
            echo "<option value='{$tr['id']}'>".htmlspecialchars($tr['name'])."</option>";
        }
        ?>
    </select>
    <input type="submit" name="assign_course_btn" value="Assign Course">
</form>

<h3>Current Assignments</h3>
<table>
<tr><th>ID</th><th>Course</th><th>Teacher</th><th>Action</th></tr>
<?php
$assgn = mysqli_query($conn,"
SELECT 
    tc.id AS assignment_id, 
    c.course_name, 
    t.name AS teacher_name
FROM teacher_course tc
JOIN course c ON tc.course_code = c.course_code
JOIN teacher t ON tc.teacher_id = t.id
ORDER BY t.name, c.course_name
");

if($assgn && mysqli_num_rows($assgn)>0){
    while($a=mysqli_fetch_assoc($assgn)){
        echo "<tr>
        <td>{$a['assignment_id']}</td>
        <td>{$a['course_name']}</td>
        <td>{$a['teacher_name']}</td>
        <td class='action-cell-row'>
   
            <form method='POST' onsubmit=\"return confirm('Are you sure you want to unassign {$a['course_name']} from {$a['teacher_name']}?');\">
                <input type='hidden' name='assignment_id' value='{$a['assignment_id']}'>
                <input type='submit' name='unassign_course' value='Delete' class='delete-btn' style='padding:5px 10px; margin:0;'>
            </form>
        </td>
        </tr>";
    }
}else{
    echo "<tr><td colspan='4'>No assignments found.</td></tr>";
}
?>
</table>
</div>

<div class="footer">
<p>My School Management System &copy; <?php echo date("Y"); ?> | Admin Dashboard</p>
</div>
</body>
</html>