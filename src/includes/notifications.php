<?php
/**
 * Email Notification System
 * 
 * Handles sending email notifications for various employee management events
 * such as new registrations, profile updates, and system alerts.
 */

class NotificationService {
    private $pdo;
    private $from_email;
    private $from_name;
    
    public function __construct($database_connection) {
        $this->pdo = $database_connection;
        $this->from_email = 'noreply@employeehub.com';
        $this->from_name = 'Employee Management System';
    }
    
    /**
     * Send welcome email to new employee
     */
    public function sendWelcomeEmail($employee_data) {
        $subject = "Welcome to the Team, {$employee_data['first_name']}!";
        
        $message = $this->getEmailTemplate('welcome', [
            'employee_name' => $employee_data['first_name'] . ' ' . $employee_data['last_name'],
            'employee_id' => $employee_data['employee_id'],
            'department' => $employee_data['department_name'] ?? 'Not Assigned',
            'position' => $employee_data['position_title'] ?? 'Not Assigned',
            'hire_date' => date('F j, Y', strtotime($employee_data['hire_date'])),
            'company_name' => 'EmployeeHub'
        ]);
        
        return $this->sendEmail($employee_data['email'], $subject, $message);
    }
    
    /**
     * Send notification to HR about new employee
     */
    public function notifyHRNewEmployee($employee_data) {
        $hr_emails = $this->getHREmails();
        
        if (empty($hr_emails)) {
            return true; // No HR users to notify
        }
        
        $subject = "New Employee Added: {$employee_data['first_name']} {$employee_data['last_name']}";
        
        $message = $this->getEmailTemplate('hr_notification', [
            'employee_name' => $employee_data['first_name'] . ' ' . $employee_data['last_name'],
            'employee_id' => $employee_data['employee_id'],
            'email' => $employee_data['email'],
            'department' => $employee_data['department_name'] ?? 'Not Assigned',
            'position' => $employee_data['position_title'] ?? 'Not Assigned',
            'salary' => '$' . number_format($employee_data['salary']),
            'hire_date' => date('F j, Y', strtotime($employee_data['hire_date'])),
            'added_by' => $_SESSION['username'] ?? 'System'
        ]);
        
        $success = true;
        foreach ($hr_emails as $email) {
            $success &= $this->sendEmail($email, $subject, $message);
        }
        
        return $success;
    }
    
    /**
     * Send employee profile update notification
     */
    public function notifyProfileUpdate($employee_data, $changes) {
        $subject = "Your Employee Profile Has Been Updated";
        
        $change_list = [];
        foreach ($changes as $field => $change) {
            $field_name = ucwords(str_replace('_', ' ', $field));
            $change_list[] = "• {$field_name}: {$change['old']} → {$change['new']}";
        }
        
        $message = $this->getEmailTemplate('profile_update', [
            'employee_name' => $employee_data['first_name'] . ' ' . $employee_data['last_name'],
            'changes' => implode("\n", $change_list),
            'updated_by' => $_SESSION['username'] ?? 'System',
            'update_date' => date('F j, Y \a\t g:i A')
        ]);
        
        return $this->sendEmail($employee_data['email'], $subject, $message);
    }
    
    /**
     * Send birthday reminder to HR
     */
    public function sendBirthdayReminders() {
        $upcoming_birthdays = $this->getUpcomingBirthdays();
        
        if (empty($upcoming_birthdays)) {
            return true;
        }
        
        $hr_emails = $this->getHREmails();
        if (empty($hr_emails)) {
            return true;
        }
        
        $subject = "Upcoming Employee Birthdays";
        
        $birthday_list = [];
        foreach ($upcoming_birthdays as $employee) {
            $birthday_date = date('F j', strtotime($employee['date_of_birth']));
            $birthday_list[] = "• {$employee['first_name']} {$employee['last_name']} - {$birthday_date}";
        }
        
        $message = $this->getEmailTemplate('birthday_reminder', [
            'birthday_count' => count($upcoming_birthdays),
            'birthday_list' => implode("\n", $birthday_list)
        ]);
        
        $success = true;
        foreach ($hr_emails as $email) {
            $success &= $this->sendEmail($email, $subject, $message);
        }
        
        return $success;
    }
    
    /**
     * Get HR email addresses
     */
    private function getHREmails() {
        try {
            $stmt = $this->pdo->query("
                SELECT email FROM users 
                WHERE role IN ('admin', 'hr') AND is_active = 1 AND email IS NOT NULL
            ");
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get employees with upcoming birthdays (next 7 days)
     */
    private function getUpcomingBirthdays() {
        try {
            $stmt = $this->pdo->query("
                SELECT first_name, last_name, date_of_birth, email
                FROM employees 
                WHERE status = 'active' 
                AND date_of_birth IS NOT NULL
                AND DATE_FORMAT(date_of_birth, '%m-%d') BETWEEN 
                    DATE_FORMAT(NOW(), '%m-%d') AND 
                    DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 7 DAY), '%m-%d')
                ORDER BY DATE_FORMAT(date_of_birth, '%m-%d')
            ");
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get email template
     */
    private function getEmailTemplate($template_name, $variables) {
        $templates = [
            'welcome' => "
                <h2>Welcome to {company_name}!</h2>
                <p>Dear {employee_name},</p>
                <p>Welcome to our team! We're excited to have you join us.</p>
                
                <h3>Your Employee Details:</h3>
                <ul>
                    <li><strong>Employee ID:</strong> {employee_id}</li>
                    <li><strong>Department:</strong> {department}</li>
                    <li><strong>Position:</strong> {position}</li>
                    <li><strong>Start Date:</strong> {hire_date}</li>
                </ul>
                
                <p>Please keep your employee ID safe as you'll need it for various company systems.</p>
                <p>If you have any questions, please don't hesitate to contact HR.</p>
                
                <p>Best regards,<br>The HR Team</p>
            ",
            
            'hr_notification' => "
                <h2>New Employee Added</h2>
                <p>A new employee has been added to the system:</p>
                
                <h3>Employee Information:</h3>
                <ul>
                    <li><strong>Name:</strong> {employee_name}</li>
                    <li><strong>Employee ID:</strong> {employee_id}</li>
                    <li><strong>Email:</strong> {email}</li>
                    <li><strong>Department:</strong> {department}</li>
                    <li><strong>Position:</strong> {position}</li>
                    <li><strong>Salary:</strong> {salary}</li>
                    <li><strong>Hire Date:</strong> {hire_date}</li>
                    <li><strong>Added By:</strong> {added_by}</li>
                </ul>
                
                <p>Please ensure all onboarding procedures are followed.</p>
            ",
            
            'profile_update' => "
                <h2>Your Profile Has Been Updated</h2>
                <p>Dear {employee_name},</p>
                <p>Your employee profile has been updated with the following changes:</p>
                
                <pre>{changes}</pre>
                
                <p><strong>Updated by:</strong> {updated_by}<br>
                <strong>Update time:</strong> {update_date}</p>
                
                <p>If you have any questions about these changes, please contact HR.</p>
                
                <p>Best regards,<br>The HR Team</p>
            ",
            
            'birthday_reminder' => "
                <h2>Upcoming Employee Birthdays</h2>
                <p>The following employees have birthdays in the next 7 days:</p>
                
                <pre>{birthday_list}</pre>
                
                <p>Total: {birthday_count} employee(s)</p>
                
                <p>Don't forget to celebrate with them!</p>
            "
        ];
        
        $template = $templates[$template_name] ?? '';
        
        // Replace variables in template
        foreach ($variables as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        
        return $this->wrapInEmailLayout($template);
    }
    
    /**
     * Wrap content in email layout
     */
    private function wrapInEmailLayout($content) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Employee Management System</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                h2 { color: #6366f1; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; }
                h3 { color: #4f46e5; }
                ul { background: #f8fafc; padding: 15px; border-radius: 5px; }
                pre { background: #f1f5f9; padding: 15px; border-radius: 5px; white-space: pre-wrap; }
                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 0.875rem; color: #6b7280; }
            </style>
        </head>
        <body>
            <div class='container'>
                {$content}
                <div class='footer'>
                    <p>This is an automated message from the Employee Management System.</p>
                    <p>Please do not reply to this email.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Send email (simplified implementation)
     * In production, use a proper email library like PHPMailer or SwiftMailer
     */
    private function sendEmail($to, $subject, $message) {
        $headers = [
            'From: ' . $this->from_name . ' <' . $this->from_email . '>',
            'Reply-To: ' . $this->from_email,
            'Content-Type: text/html; charset=UTF-8',
            'MIME-Version: 1.0'
        ];
        
        // In development, log emails instead of sending
        if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'development') {
            return $this->logEmail($to, $subject, $message);
        }
        
        // Use PHP's mail() function (configure your server to support this)
        return mail($to, $subject, $message, implode("\r\n", $headers));
    }
    
    /**
     * Log email for development purposes
     */
    private function logEmail($to, $subject, $message) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $to,
            'subject' => $subject,
            'message_preview' => substr(strip_tags($message), 0, 100) . '...'
        ];
        
        $log_file = __DIR__ . '/logs/emails.log';
        
        // Create logs directory if it doesn't exist
        if (!is_dir(dirname($log_file))) {
            mkdir(dirname($log_file), 0755, true);
        }
        
        file_put_contents($log_file, json_encode($log_entry) . "\n", FILE_APPEND | LOCK_EX);
        
        return true; // Always return true in development
    }
    
    /**
     * Queue notification for later processing
     */
    public function queueNotification($type, $recipient, $data) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO notification_queue (type, recipient, data, created_at)
                VALUES (:type, :recipient, :data, NOW())
            ");
            
            return $stmt->execute([
                ':type' => $type,
                ':recipient' => $recipient,
                ':data' => json_encode($data)
            ]);
        } catch (PDOException $e) {
            // If notification_queue table doesn't exist, create it
            $this->createNotificationQueueTable();
            return false;
        }
    }
    
    /**
     * Create notification queue table if it doesn't exist
     */
    private function createNotificationQueueTable() {
        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS notification_queue (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    type VARCHAR(50) NOT NULL,
                    recipient VARCHAR(255) NOT NULL,
                    data JSON,
                    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    processed_at TIMESTAMP NULL,
                    INDEX idx_status (status),
                    INDEX idx_created (created_at)
                ) ENGINE=InnoDB
            ");
        } catch (PDOException $e) {
            // Ignore if table creation fails
        }
    }
}

/**
 * Helper function to get notification service instance
 */
function getNotificationService($pdo) {
    return new NotificationService($pdo);
}

/**
 * Helper function to send welcome email
 */
function sendWelcomeNotification($pdo, $employee_data) {
    $notification_service = new NotificationService($pdo);
    return $notification_service->sendWelcomeEmail($employee_data);
}

/**
 * Helper function to notify HR of new employee
 */
function notifyHRNewEmployee($pdo, $employee_data) {
    $notification_service = new NotificationService($pdo);
    return $notification_service->notifyHRNewEmployee($employee_data);
}
?>