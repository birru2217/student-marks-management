<?php
session_start();
include("../includes/config.php");

if(!isset($_SESSION['username']) || $_SESSION['role'] != 'student'){
    header("Location: ../index.php");
    exit();
}

// Get student info
$username = mysqli_real_escape_string($conn, $_SESSION['username']);
$student_row_res = mysqli_query($conn, "SELECT id, name, username FROM student WHERE username='$username' LIMIT 1");
$student_row = mysqli_fetch_assoc($student_row_res);
$student_id = $student_row['id'];
$student_name = $student_row['name'];
$student_username = $student_row['username'];

// Fetch marks
$marks_res = mysqli_query($conn, "SELECT * FROM exam WHERE student_id=$student_id ORDER BY course_code ASC");

// Compute aggregate GPA and totals
$total_gpa = 0.0;
$count_gpa = 0;
$highest_total = null;
$lowest_total = null;
$sum_total = 0;
$rows = [];
while($r = mysqli_fetch_assoc($marks_res)){
    // ensure numeric values
    $r['total'] = isset($r['total']) ? floatval($r['total']) : 0.0;
    $r['gpa'] = isset($r['gpa']) ? floatval($r['gpa']) : 0.0;
    $rows[] = $r;
    if($r['gpa'] > 0){
        $total_gpa += $r['gpa'];
        $count_gpa++;
    }
    if($highest_total === null || $r['total'] > $highest_total) $highest_total = $r['total'];
    if($lowest_total === null || $r['total'] < $lowest_total) $lowest_total = $r['total'];
    $sum_total += $r['total'];
}
$avg_gpa = $count_gpa ? ($total_gpa / $count_gpa) : 0.0;
$avg_total = count($rows) ? ($sum_total / count($rows)) : 0.0;
?>
<!DOCTYPE html>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<html lang="en">
<head>
<meta charset="utf-8">

<title>Student Dashboard - <?php echo htmlspecialchars($student_name); ?></title>

<style>
/* ---------- Base ---------- */
:root{
    --bg: #e9eef5;
    --card: rgba(255,255,255,0.85);
    --accent: #4caf50;
    --muted: #6b7280;
    --glass: rgba(255,255,255,0.65);
    --success: #4CAF50;
    --danger: #d32f2f;
}
*{box-sizing:border-box}
body{
    margin:0;
    font-family: "Segoe UI", Roboto, Arial, sans-serif;
    background:var(--bg);
    color:#111827;
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
    transition: background .25s, color .25s;
    padding-bottom:40px;
}

/* ---------- Top navbar ---------- */
.nav{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:18px 28px;
    background: linear-gradient(90deg, rgba(76,175,80,0.95), rgba(56,142,60,0.95));
    color:white;
    box-shadow:0 6px 20px rgba(0,0,0,0.12);
}
.brand{font-weight:700;font-size:20px}
.nav-actions{display:flex;gap:12px;align-items:center}

/* ---------- layout ---------- */
.main{
    max-width:1200px;
    margin:26px auto;
    padding:0 18px;
}
.grid{
    display:grid;
    grid-template-columns: 360px 1fr;
    gap:22px;
    align-items:start;
}

/* ---------- profile card ---------- */
.card{
    background:var(--card);
    border-radius:14px;
    padding:20px;
    box-shadow:0 14px 32px rgba(16,24,40,0.08);
    backdrop-filter: blur(6px);
    transition: transform .18s ease, box-shadow .18s ease;
}
.card .avatar{
    width:84px;height:84px;border-radius:50%;
    background:linear-gradient(135deg,#e0f2f1,#bbdefb);
    display:flex;align-items:center;justify-content:center;
    font-size:36px;color:#fff;margin-right:16px;
    box-shadow:0 8px 20px rgba(16,24,40,0.08);
}
.profile-row{display:flex;align-items:center}
.profile-name{font-size:20px;font-weight:700;color:#0f172a}
.profile-sub{color:var(--muted);font-size:14px;margin-top:6px}

/* small stats */
.stats{display:flex;gap:12px;margin-top:18px}
.stat{
    flex:1;
    background: linear-gradient(180deg, rgba(255,255,255,0.9), rgba(248,250,252,0.9));
    border-radius:10px;padding:12px;text-align:center;
    box-shadow:0 6px 18px rgba(12,18,36,0.04);
}
.stat .label{font-size:12px;color:var(--muted)}
.stat .value{font-size:18px;font-weight:700;margin-top:6px}

/* ---------- card actions ---------- */
.card .actions{display:flex;gap:10px;margin-top:16px;flex-wrap:wrap}
.btn{
    border:none;padding:9px 12px;border-radius:10px;font-size:14px;cursor:pointer;
    background:var(--accent);color:white;box-shadow:0 8px 18px rgba(76,175,80,0.18)
}
.btn.ghost{background:transparent;color:var(--accent);border:1px solid rgba(76,175,80,0.12);box-shadow:none}

/* ---------- right column (content) ---------- */
.content{
    display:flex;flex-direction:column;gap:18px;
}

/* chart + summary */
.top-row{
    display:flex;gap:18px;align-items:center;
}
.chart-card{
    width:220px;
    background:var(--card);
    border-radius:14px;padding:20px;
    box-shadow:0 14px 28px rgba(16,24,40,0.06);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
}
.chart-title{font-size:14px;color:var(--muted);margin-bottom:8px}
.chart-value{font-size:22px;font-weight:800;color:#0f172a;margin-top:10px}

/* small summary stats */
.summary{
    flex:1;
    display:flex;gap:12px;flex-wrap:wrap;
}
.summary .card{
    flex:1;
    min-width:150px;
}

/* ---------- marks table ---------- */
.table-card{
    background:var(--card);
    border-radius:14px;padding:16px;
    box-shadow:0 14px 32px rgba(16,24,40,0.06);
}
.table-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.table{width:100%;border-collapse:collapse;font-size:15px}
.table th, .table td{
    padding:10px 12px;border-bottom:1px solid rgba(15,23,42,0.05);
    text-align:center;
}
.table th{background:transparent;color:#0f172a;font-weight:700;font-size:14px}
.table tbody tr:hover td{background:rgba(15,23,42,0.03)}

/* grade badges */
.badge{
    display:inline-block;padding:6px 10px;border-radius:999px;font-weight:700;font-size:13px;
    color:white;
}
.badge.A{background:#16a34a} /* green */
.badge.B{background:#f59e0b;color:#111} /* amber */
.badge.C{background:#f97316} /* orange */
.badge.D{background:#ef4444} /* red */
.badge.F{background:#9b1c1c}

/* ---------- responsive ---------- */
@media (max-width:980px){
    .grid{grid-template-columns:1fr; padding:0 12px}
    .chart-card{width:160px}
    .profile-row{gap:12px}
}

/* ---------- dark mode ---------- */
.dark{
    --bg: #0b1220;
    --card: rgba(16,18,20,0.6);
    --muted: #9ca3af;
    color:#e6eef6;
}
.dark .nav{background:linear-gradient(90deg,#1b5e20,#103b11)}
.dark .card, .dark .table-card, .dark .chart-card{
    background: rgba(20,20,22,0.6);
    color:#e6eef6;
}
.dark .table th, .dark .table td{border-color: rgba(255,255,255,0.03)}
.dark .badge.B{color:#111}

/* ---------- subtle animations ---------- */
.card, .table-card, .chart-card{transition: transform .18s ease, box-shadow .18s ease}
.card:hover, .table-card:hover, .chart-card:hover{transform: translateY(-6px); box-shadow:0 20px 50px rgba(2,6,23,0.08);}

/* utility */
.small{font-size:13px;color:var(--muted)}
.center{text-align:center}
</style>
</head>
<body>

<!-- NAV -->
<div class="nav">
    <div class="brand">Student Dashboard</div>
    <div class="nav-actions">
        <button class="btn ghost" onclick="toggleTheme()">Dark / Light</button>
        <a href="../logout.php" class="btn">Logout</a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <div class="grid">

        <!-- LEFT: Profile Card -->
        <div class="card">
            <div class="profile-row">
                <!-- default avatar (circle with person icon) -->
                <div class="avatar" aria-hidden="true">
                    <!-- simple person glyph using text -->
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <circle cx="12" cy="8" r="4" fill="#0f172a" opacity="0.9"/>
                      <path d="M4 20c0-4 4-6 8-6s8 2 8 6" fill="#0f172a" opacity="0.9"/>
                    </svg>
                </div>

                <div style="flex:1">
                    <div class="profile-name"><?php echo htmlspecialchars($student_name); ?></div>
                    <div class="profile-sub">Username: <?php echo htmlspecialchars($student_username); ?></div>
                    <div class="profile-sub">ID: <?php echo htmlspecialchars($student_id); ?></div>
                </div>
            </div>

            <div class="stats" role="list">
                <div class="stat" role="listitem">
                    <div class="label small">Courses</div>
                    <div class="value"><?php echo count($rows); ?></div>
                </div>
                <div class="stat" role="listitem">
                    <div class="label small">Avg Total</div>
                    <div class="value"><?php echo count($rows) ? round($avg_total,2) : '—'; ?></div>
                </div>
                <div class="stat" role="listitem">
                    <div class="label small">Avg GPA</div>
                    <div class="value"><?php echo $count_gpa ? number_format($avg_gpa,2) : '—'; ?></div>
                </div>
            </div>

            <div class="actions">
                <button class="btn">View Profile</button>
                <button class="btn ghost" onclick="window.print()">Print</button>
            </div>
        </div>

        <!-- RIGHT: Content (Chart + Summary + Table) -->
        <div class="content">

            <!-- TOP: Chart + summary small cards -->
            <div class="top-row">
                <!-- GPA Circular Chart -->
                <div class="chart-card" aria-hidden="false">
                    <div class="chart-title small">Overall GPA</div>

                    <!-- SVG circular progress -->
                    <svg id="gpaChart" width="120" height="120" viewBox="0 0 120 120" role="img" aria-label="GPA chart">
                        <defs>
                            <linearGradient id="gGrad" x1="0" x2="1">
                                <stop offset="0%" stop-color="#34d399"/>
                                <stop offset="100%" stop-color="#10b981"/>
                            </linearGradient>
                        </defs>
                        <circle cx="60" cy="60" r="46" stroke="#e6edf3" stroke-width="12" fill="none"></circle>
                        <circle id="gpaArc" cx="60" cy="60" r="46" stroke="url(#gGrad)" stroke-width="12" stroke-linecap="round"
                                fill="none" transform="rotate(-90 60 60)" stroke-dasharray="289" stroke-dashoffset="289"></circle>
                        <text id="gpaText" x="60" y="62" text-anchor="middle" font-size="20" font-weight="700" fill="#0f172a"></text>
                    </svg>

                    <div class="chart-value small" id="gpaSubtitle">
                        <?php echo $count_gpa ? number_format($avg_gpa,2) . " / 4.00" : "No GPA yet"; ?>
                    </div>
                </div>

                <!-- summary cards -->
                <div class="summary">
                    <div class="card">
                        <div class="small">Highest Score</div>
                        <div style="font-weight:800;font-size:18px;margin-top:6px;"><?php echo $highest_total !== null ? round($highest_total,2) : '—'; ?></div>
                    </div>
                    <div class="card">
                        <div class="small">Lowest Score</div>
                        <div style="font-weight:800;font-size:18px;margin-top:6px;"><?php echo $lowest_total !== null ? round($lowest_total,2) : '—'; ?></div>
                    </div>
                    <div class="card">
                        <div class="small">Courses Count</div>
                        <div style="font-weight:800;font-size:18px;margin-top:6px;"><?php echo count($rows); ?></div>
                    </div>
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-card">
                <div class="table-title">
                    <div>
                        <strong>My Marks</strong>
                        <div class="small" style="margin-top:6px;color:var(--muted)">Recent courses and scores</div>
                    </div>
                    <div class="small">GPA calculation is shown above</div>
                </div>

                <?php if(count($rows) > 0): ?>
                <table class="table" role="table" aria-label="Marks table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Quiz</th>
                            <th>Test</th>
                            <th>Assignment</th>
                            <th>Project</th>
                            <th>Mid</th>
                            <th>Final</th>
                            <th>Total</th>
                            <th>Grade</th>
                            <th>GPA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rows as $m): 
                            $grade = isset($m['grade']) ? strtoupper(substr(trim($m['grade']),0,1)) : 'F';
                            $badgeClass = in_array($grade, ['A','B','C','D','F']) ? $grade : 'F';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($m['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($m['quiz']); ?></td>
                            <td><?php echo htmlspecialchars($m['test']); ?></td>
                            <td><?php echo htmlspecialchars($m['assignment']); ?></td>
                            <td><?php echo htmlspecialchars($m['project']); ?></td>
                            <td><?php echo htmlspecialchars($m['mid']); ?></td>
                            <td><?php echo htmlspecialchars($m['final']); ?></td>
                            <td><?php echo htmlspecialchars($m['total']); ?></td>
                            <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $grade; ?></span></td>
                            <td><?php echo isset($m['gpa']) ? number_format($m['gpa'],2) : number_format(0,2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p class="center small" style="padding:18px 0;">No marks available yet. Check back later.</p>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script>
// animate the circular GPA chart
(function(){
    const avgGpa = <?php echo json_encode($count_gpa ? round($avg_gpa,4) : 0); ?>;
    const maxGpa = 4.0;
    const percent = Math.max(0, Math.min(1, avgGpa / maxGpa)); // 0..1
    const arc = document.getElementById('gpaArc');
    const text = document.getElementById('gpaText');
    const subtitle = document.getElementById('gpaSubtitle');

    // stroke-dasharray for r=46 -> circumference = 2πr
    const r = 46;
    const c = 2 * Math.PI * r;
    arc.style.strokeDasharray = c;

    // animation: from full offset to target
    const start = c; // hidden
    const target = c * (1 - percent);
    let current = start;
    const steps = 60;
    const step = (start - target) / steps;
    let i = 0;

    // fill text
    function update(){
        i++;
        current = Math.max(target, start - step * i);
        arc.style.strokeDashoffset = current.toFixed(2);
        if(i <= steps) requestAnimationFrame(update);
    }
    // show numeric text
    let display = 0;
    const displayTarget = Math.round((avgGpa) * 100) / 100;
    const displaySteps = 40;
    let dspI = 0;
    function updateText(){
        dspI++;
        display = (displayTarget / displaySteps) * dspI;
        text.textContent = display.toFixed(2);
        if(dspI < displaySteps) requestAnimationFrame(updateText);
    }

    // initial content
    if(avgGpa <= 0){
        text.textContent = "—";
    } else {
        // small delay then run
        setTimeout(function(){
            requestAnimationFrame(update);
            requestAnimationFrame(updateText);
        }, 250);
    }
})();

// theme toggle persistence
function toggleTheme(){
    document.body.classList.toggle('dark');
    if(document.body.classList.contains('dark')){
        localStorage.setItem('theme','dark');
    } else {
        localStorage.removeItem('theme');
    }
}
(function(){
    if(localStorage.getItem('theme') === 'dark') document.body.classList.add('dark');
})();
</script>
</body>
</html>
