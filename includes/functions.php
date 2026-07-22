<?php
// Function to send notification
function sendNotification($receiver_id, $message) {
    global $db;
    
    $query = "INSERT INTO notifications (receiver_id, message) VALUES (:receiver_id, :message)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":receiver_id", $receiver_id);
    $stmt->bindParam(":message", $message);
    
    return $stmt->execute();
}

// Function to calculate final grade
function calculateFinalGrade($advisor_grade, $examiner_grade) {
    return ($advisor_grade * 0.3) + ($examiner_grade * 0.7);
}

// Function to update project grade
function updateProjectGrade($project_id) {
    global $db;
    
    $query = "SELECT advisor_grade, examiner_grade FROM projects WHERE project_id = :project_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":project_id", $project_id);
    $stmt->execute();
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($project['advisor_grade'] > 0 && $project['examiner_grade'] > 0) {
        $final_grade = calculateFinalGrade($project['advisor_grade'], $project['examiner_grade']);
        
        $update_query = "UPDATE projects SET final_grade = :final_grade, status = 'completed' WHERE project_id = :project_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(":final_grade", $final_grade);
        $update_stmt->bindParam(":project_id", $project_id);
        
        return $update_stmt->execute();
    }
    
    return false;
}

// Function to get user projects
function getUserProjects($user_id, $role) {
    global $db;
    
    switch($role) {
        case 'student':
            $query = "SELECT p.*, at.title as available_title, 
                             ua.first_name as advisor_first, ua.last_name as advisor_last,
                             ue.first_name as examiner_first, ue.last_name as examiner_last
                      FROM projects p 
                      LEFT JOIN available_titles at ON p.title_id = at.title_id
                      LEFT JOIN users ua ON p.advisor_id = ua.user_id
                      LEFT JOIN users ue ON p.examiner_id = ue.user_id
                      WHERE p.student_id = :user_id";
            break;
        case 'advisor':
            $query = "SELECT p.*, at.title as available_title, 
                             us.first_name as student_first, us.last_name as student_last
                      FROM projects p 
                      LEFT JOIN available_titles at ON p.title_id = at.title_id
                      LEFT JOIN users us ON p.student_id = us.user_id
                      WHERE p.advisor_id = :user_id";
            break;
        case 'examiner':
            $query = "SELECT p.*, at.title as available_title, 
                             us.first_name as student_first, us.last_name as student_last
                      FROM projects p 
                      LEFT JOIN available_titles at ON p.title_id = at.title_id
                      LEFT JOIN users us ON p.student_id = us.user_id
                      WHERE p.examiner_id = :user_id";
            break;
        default:
            return [];
    }
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(":user_id", $user_id);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>