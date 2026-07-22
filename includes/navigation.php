<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link active" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            
            <?php if ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="admin/manage_users.php">
                        <i class="fas fa-users"></i> Manage Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin/system_logs.php">
                        <i class="fas fa-history"></i> System Logs
                    </a>
                </li>
                
            <?php elseif ($_SESSION['role'] == 'department_head'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="department_head/assign_coordinators.php">
                        <i class="fas fa-user-tie"></i> Assign Coordinators
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="department_head/view_results.php">
                        <i class="fas fa-chart-bar"></i> View Results
                    </a>
                </li>
                
            <?php elseif ($_SESSION['role'] == 'coordinator'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="coordinator/manage_titles.php">
                        <i class="fas fa-heading"></i> Manage Titles
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="coordinator/assign_advisors.php">
                        <i class="fas fa-user-graduate"></i> Assign Advisors
                    </a>
                </li>
                
            <?php elseif ($_SESSION['role'] == 'advisor'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="advisor/review_projects.php">
                        <i class="fas fa-file-alt"></i> Review Projects
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="advisor/assign_grades.php">
                        <i class="fas fa-percentage"></i> Assign Grades (30%)
                    </a>
                </li>
                
            <?php elseif ($_SESSION['role'] == 'examiner'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="examiner/evaluate_projects.php">
                        <i class="fas fa-clipboard-check"></i> Evaluate Projects
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="examiner/assign_grades.php">
                        <i class="fas fa-percentage"></i> Assign Grades (70%)
                    </a>
                </li>
                
            <?php elseif ($_SESSION['role'] == 'student'): ?>
                <li class="nav-item">
                    <a class="nav-link" href="student/submit_title.php">
                        <i class="fas fa-paper-plane"></i> Submit Title
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="student/upload_project.php">
                        <i class="fas fa-upload"></i> Upload Project
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="student/view_results.php">
                        <i class="fas fa-chart-line"></i> View Results
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="nav-item">
                <a class="nav-link" href="change_password.php">
                    <i class="fas fa-key"></i> Change Password
                </a>
            </li>
        </ul>
    </div>
</nav>