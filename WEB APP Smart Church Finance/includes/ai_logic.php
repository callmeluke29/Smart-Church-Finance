<?php
/**
 * AI Analyzer Logic for Smart Church Finance
 * Handles statistical analysis, forecasting, and anomaly detection.
 */

class AIAnalyzer {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Get monthly totals for collections and expenses (last 6 months)
     */
    public function getFinanceTrends() {
        $data = [
            'months' => [],
            'collections' => [],
            'expenses' => []
        ];

        try {
            // Get combined monthly data
            $query = "
                SELECT 
                    months.month_label,
                    COALESCE(c.amt, 0) as total_collected,
                    COALESCE(e.amt, 0) as total_expense
                FROM (
                    SELECT DATE_FORMAT(CURDATE(), '%Y-%m') as m, DATE_FORMAT(CURDATE(), '%b %Y') as month_label
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%b %Y')
                ) months
                LEFT JOIN (
                    SELECT DATE_FORMAT(service_date, '%Y-%m') AS m, 
                           SUM(total_tithes + total_offering + total_online_tithes + total_online_offering) as amt
                    FROM collection_sessions 
                    WHERE status = 'active'
                    GROUP BY DATE_FORMAT(service_date, '%Y-%m')
                ) c ON c.m = months.m
                LEFT JOIN (
                    SELECT DATE_FORMAT(expense_date, '%Y-%m') AS m, SUM(amount) as amt
                    FROM expenses 
                    WHERE status = 'active'
                    GROUP BY DATE_FORMAT(expense_date, '%Y-%m')
                ) e ON e.m = months.m
                ORDER BY months.m ASC
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $data['months'][] = $row['month_label'];
                $data['collections'][] = (float)$row['total_collected'];
                $data['expenses'][] = (float)$row['total_expense'];
            }
        } catch (PDOException $ex) {
            error_log("AI Analyzer Query Error: " . $ex->getMessage());
        }

        return $data;
    }

    /**
     * Get monthly member growth (last 6 months)
     */
    public function getMemberTrends() {
        $data = [
            'months' => [],
            'new_members' => [],
            'total_cumulative' => []
        ];

        try {
            $query = "
                SELECT 
                    months.month_label,
                    COUNT(u.id) as new_count
                FROM (
                    SELECT DATE_FORMAT(CURDATE(), '%Y-%m') as m, DATE_FORMAT(CURDATE(), '%b %Y') as month_label
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 1 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 2 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 4 MONTH), '%b %Y')
                    UNION SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m'), DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%b %Y')
                ) months
                LEFT JOIN users u ON DATE_FORMAT(u.created_at, '%Y-%m') = months.m AND u.role = 'member'
                GROUP BY months.m
                ORDER BY months.m ASC
            ";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            $running_total = 0;
            // First, get total members before our 6-month window to correctly seed the cumulative count
            $seed_stmt = $this->conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'member' AND created_at < DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')");
            $seed_stmt->execute();
            $running_total = (int)$seed_stmt->fetchColumn();

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $running_total += (int)$row['new_count'];
                $data['months'][] = $row['month_label'];
                $data['new_members'][] = (int)$row['new_count'];
                $data['total_cumulative'][] = $running_total;
            }
        } catch (PDOException $ex) {
            error_log("AI Analyzer Member Query Error: " . $ex->getMessage());
        }

        return $data;
    }

    /**
     * Predict using Linear Regression (y = mx + b)
     */
    public function forecast($y_values) {
        $n = count($y_values);
        if ($n < 2) return null;

        $x_values = range(0, $n - 1);
        
        $sum_x = array_sum($x_values);
        $sum_y = array_sum($y_values);
        
        $sum_xy = 0;
        $sum_xx = 0;
        for ($i = 0; $i < $n; $i++) {
            $sum_xy += ($x_values[$i] * $y_values[$i]);
            $sum_xx += ($x_values[$i] * $x_values[$i]);
        }
        
        $denominator = ($n * $sum_xx - $sum_x * $sum_x);
        if ($denominator == 0) return end($y_values); // No variation

        $slope = ($n * $sum_xy - $sum_x * $sum_y) / $denominator;
        $intercept = ($sum_y - $slope * $sum_x) / $n;

        // Forecast for next period (n)
        return max(0, $slope * $n + $intercept);
    }

    /**
     * Identify significant deviations (> 20% from moving average)
     */
    public function findAnomalies($data, $label = 'Collections') {
        $anomalies = [];
        $n = count($data);
        if ($n < 3) return $anomalies; // Need enough history

        $latest = end($data);
        $prev_avg = array_sum(array_slice($data, 0, -1)) / ($n - 1);

        if ($prev_avg <= 0) return $anomalies;

        $variance = ($latest - $prev_avg) / $prev_avg;

        if (abs($variance) >= 0.20) {
            $severity = abs($variance) > 0.40 ? 'critical' : 'warning';
            $direction = $variance > 0 ? 'Surge' : 'Drop';
            $percentage = round(abs($variance) * 100);

            $anomalies[] = [
                'severity' => $severity,
                'title' => "$direction Detected in $label",
                'message' => "Current month is $percentage% " . ($variance > 0 ? "higher" : "lower") . " than the 5-month average.",
                'icon' => $variance > 0 ? 'trending-up' : 'trending-down'
            ];
        }

        return $anomalies;
    }
}
