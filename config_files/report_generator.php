<?php
require_once 'config.php';

class SellerReportGenerator {
    private $conn;
    private $seller_id;
    private $seller_info;

    public function __construct($connection, $seller_id) {
        $this->conn = $connection;
        $this->seller_id = $seller_id;
        $this->loadSellerInfo();
    }

    private function loadSellerInfo() {
        $query = "SELECT first_name, last_name, email, location, city, region FROM users WHERE id = ?";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $this->seller_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $this->seller_info = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    public function generatePDFReport($type, $year = null, $month = null) {
        $data = $this->getReportData($type, $year, $month);
        $this->createPDFReport($data, $type, $year, $month);
    }

    private function getReportData($type, $year, $month) {
        $date_condition = $this->getDateCondition($type, $year, $month);
        
        // Main sales data query
        $sales_query = "
            SELECT 
                o.id as order_id,
                o.total_price,
                o.delivery_cost,
                o.created_at,
                o.status,
                oi.quantity,
                oi.unit_price as price_per_unit,
                oi.total_price as subtotal,
                p.id as product_id,
                p.name as product_name,
                p.price as current_price,
                p.category,
                u.first_name as buyer_first_name,
                u.last_name as buyer_last_name
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            JOIN users u ON o.buyer_id = u.id
            WHERE o.seller_id = ? AND o.status = 'delivered' $date_condition
            ORDER BY o.created_at DESC
        ";

        $stmt = mysqli_prepare($this->conn, $sales_query);
        if (empty($date_condition)) {
            mysqli_stmt_bind_param($stmt, "i", $this->seller_id);
        } else {
            // Bind parameters based on date condition
            if ($type == 'monthly') {
                mysqli_stmt_bind_param($stmt, "iii", $this->seller_id, $year, $month);
            } elseif ($type == 'yearly') {
                mysqli_stmt_bind_param($stmt, "ii", $this->seller_id, $year);
            }
        }
        
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $sales_data = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);

        // Product performance data
        $product_stats = $this->getProductStats($date_condition, $type, $year, $month);
        
        // Reviews data
        $reviews_stats = $this->getReviewsStats($date_condition, $type, $year, $month);

        // Calculate metrics
        $metrics = $this->calculateMetrics($sales_data);
        
        return [
            'sales_data' => $sales_data,
            'product_stats' => $product_stats,
            'reviews_stats' => $reviews_stats,
            'metrics' => $metrics,
            'period' => $this->getPeriodLabel($type, $year, $month)
        ];
    }

    private function getDateCondition($type, $year, $month) {
        switch ($type) {
            case 'monthly':
                return "AND YEAR(o.created_at) = ? AND MONTH(o.created_at) = ?";
            case 'yearly':
                return "AND YEAR(o.created_at) = ?";
            case 'alltime':
            default:
                return "";
        }
    }

    private function getProductStats($date_condition, $type, $year, $month) {
        $where_condition = "";
        $params = [$this->seller_id, $this->seller_id];
        $param_types = "ii";
        
        if (!empty($date_condition)) {
            if ($type == 'monthly') {
                $where_condition = " AND (o.id IS NULL OR (YEAR(o.created_at) = ? AND MONTH(o.created_at) = ?))";
                $params[] = $year;
                $params[] = $month;
                $param_types .= "ii";
            } elseif ($type == 'yearly') {
                $where_condition = " AND (o.id IS NULL OR YEAR(o.created_at) = ?)";
                $params[] = $year;
                $param_types .= "i";
            }
        }
        
        $query = "
            SELECT 
                p.id,
                p.name,
                p.price,
                p.category,
                p.quantity as stock_quantity,
                COUNT(oi.id) as units_sold,
                SUM(oi.total_price) as product_revenue,
                COALESCE(AVG(r.rating), 0) as avg_rating,
                COUNT(DISTINCT r.id) as review_count
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id AND o.seller_id = ? AND o.status = 'delivered'
            LEFT JOIN reviews r ON p.id = r.product_id
            WHERE p.user_id = ?
            {$where_condition}
            GROUP BY p.id 
            ORDER BY product_revenue DESC, units_sold DESC
        ";

        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, $param_types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $products = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);

        return $products;
    }

    private function getReviewsStats($date_condition, $type, $year, $month) {
        $where_condition = "";
        $params = [$this->seller_id];
        $param_types = "i";
        
        if (!empty($date_condition)) {
            if ($type == 'monthly') {
                $where_condition = " AND YEAR(r.created_at) = ? AND MONTH(r.created_at) = ?";
                $params[] = $year;
                $params[] = $month;
                $param_types .= "ii";
            } elseif ($type == 'yearly') {
                $where_condition = " AND YEAR(r.created_at) = ?";
                $params[] = $year;
                $param_types .= "i";
            }
        }
        
        $reviews_query = "
            SELECT 
                COUNT(*) as total_reviews,
                COALESCE(AVG(rating), 0) as average_rating,
                COUNT(CASE WHEN rating = 5 THEN 1 END) as five_star,
                COUNT(CASE WHEN rating = 4 THEN 1 END) as four_star,
                COUNT(CASE WHEN rating = 3 THEN 1 END) as three_star,
                COUNT(CASE WHEN rating = 2 THEN 1 END) as two_star,
                COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
            FROM reviews r
            JOIN products p ON r.product_id = p.id
            WHERE p.user_id = ?
            {$where_condition}
        ";

        $stmt = mysqli_prepare($this->conn, $reviews_query);
        mysqli_stmt_bind_param($stmt, $param_types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $reviews = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        return $reviews;
    }

    private function calculateMetrics($sales_data) {
        $total_orders = 0;
        $total_revenue = 0;
        $total_units_sold = 0;
        $orders_by_month = [];
        
        $unique_orders = [];
        foreach ($sales_data as $sale) {
            if (!in_array($sale['order_id'], $unique_orders)) {
                $unique_orders[] = $sale['order_id'];
                $total_orders++;
                $total_revenue += $sale['total_price'];
                
                $month_key = date('Y-m', strtotime($sale['created_at']));
                if (!isset($orders_by_month[$month_key])) {
                    $orders_by_month[$month_key] = ['orders' => 0, 'revenue' => 0];
                }
                $orders_by_month[$month_key]['orders']++;
                $orders_by_month[$month_key]['revenue'] += $sale['total_price'];
            }
            $total_units_sold += $sale['quantity'];
        }

        $average_order_value = $total_orders > 0 ? $total_revenue / $total_orders : 0;

        return [
            'total_orders' => $total_orders,
            'total_revenue' => $total_revenue,
            'total_units_sold' => $total_units_sold,
            'average_order_value' => $average_order_value,
            'orders_by_month' => $orders_by_month
        ];
    }

    private function getPeriodLabel($type, $year, $month) {
        switch ($type) {
            case 'monthly':
                $months = [
                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                ];
                return $months[$month] . ' ' . $year;
            case 'yearly':
                return 'Year ' . $year;
            case 'alltime':
            default:
                return 'All Time';
        }
    }

    private function createPDFReport($data, $type, $year, $month) {
        // Create an HTML report that opens in a new window for PDF conversion
        $filename = 'sales_report_' . $type . '_' . date('Y-m-d') . '.html';
        
        // Set headers for HTML content
        header('Content-Type: text/html; charset=UTF-8');
        
        // Create PDF content using HTML
        $html = $this->generateHTMLReport($data, $type);
        
        // Output the printable HTML report
        $this->outputPrintableHTML($html, $filename);
    }

    private function generateHTMLReport($data, $type) {
        $seller_name = $this->seller_info['first_name'] . ' ' . $this->seller_info['last_name'];
        $seller_location = $this->seller_info['location'] ?? ($this->seller_info['city'] . ', ' . $this->seller_info['region']);
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Sales Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; color: #333; }
                .header { text-align: center; margin-bottom: 40px; border-bottom: 3px solid #22c55e; padding-bottom: 20px; }
                .header h1 { color: #22c55e; margin: 0; font-size: 28px; }
                .header p { margin: 5px 0; color: #666; }
                .section { margin-bottom: 30px; }
                .section h2 { color: #22c55e; border-bottom: 2px solid #e5e5e5; padding-bottom: 10px; }
                .metrics-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
                .metric-card { background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #22c55e; }
                .metric-value { font-size: 24px; font-weight: bold; color: #22c55e; }
                .metric-label { color: #666; font-size: 14px; margin-top: 5px; }
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
                th { background-color: #22c55e; color: white; font-weight: bold; }
                tr:nth-child(even) { background-color: #f8f9fa; }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                .footer { margin-top: 40px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>FARM2DOOR - Sales Report</h1>
                <p><strong>Seller:</strong> ' . htmlspecialchars($seller_name) . '</p>
                <p><strong>Location:</strong> ' . htmlspecialchars($seller_location) . '</p>
                <p><strong>Period:</strong> ' . htmlspecialchars($data['period']) . '</p>
                <p><strong>Generated:</strong> ' . date('F j, Y \a\t g:i A') . '</p>
            </div>

            <div class="section">
                <h2>📊 Sales Summary</h2>
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-value">' . number_format($data['metrics']['total_orders']) . '</div>
                        <div class="metric-label">Total Orders</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value">$' . number_format($data['metrics']['total_revenue'], 2) . '</div>
                        <div class="metric-label">Total Revenue</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value">' . number_format($data['metrics']['total_units_sold']) . '</div>
                        <div class="metric-label">Units Sold</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value">$' . number_format($data['metrics']['average_order_value'], 2) . '</div>
                        <div class="metric-label">Average Order Value</div>
                    </div>
                </div>
            </div>';

        // Product Performance Section
        if (!empty($data['product_stats'])) {
            $html .= '
            <div class="section">
                <h2>🏆 Product Performance</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th class="text-center">Units Sold</th>
                            <th class="text-right">Revenue</th>
                            <th class="text-center">Avg Rating</th>
                            <th class="text-center">Stock</th>
                        </tr>
                    </thead>
                    <tbody>';
            
            foreach ($data['product_stats'] as $product) {
                $html .= '<tr>
                    <td>' . htmlspecialchars($product['name']) . '</td>
                    <td>' . htmlspecialchars($product['category'] ?? 'N/A') . '</td>
                    <td class="text-center">' . number_format($product['units_sold'] ?? 0) . '</td>
                    <td class="text-right">$' . number_format($product['product_revenue'] ?? 0, 2) . '</td>
                    <td class="text-center">' . number_format($product['avg_rating'], 1) . '⭐</td>
                    <td class="text-center">' . number_format($product['stock_quantity']) . '</td>
                </tr>';
            }
            
            $html .= '</tbody></table></div>';
        }

        // Reviews Section
        if (!empty($data['reviews_stats']) && $data['reviews_stats']['total_reviews'] > 0) {
            $html .= '
            <div class="section">
                <h2>⭐ Customer Reviews</h2>
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-value">' . number_format($data['reviews_stats']['total_reviews']) . '</div>
                        <div class="metric-label">Total Reviews</div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-value">' . number_format($data['reviews_stats']['average_rating'], 1) . '⭐</div>
                        <div class="metric-label">Average Rating</div>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Rating</th>
                            <th class="text-center">Count</th>
                            <th class="text-right">Percentage</th>
                        </tr>
                    </thead>
                    <tbody>';
            
            $total_reviews = $data['reviews_stats']['total_reviews'];
            $ratings = [
                '5 Star' => $data['reviews_stats']['five_star'],
                '4 Star' => $data['reviews_stats']['four_star'],
                '3 Star' => $data['reviews_stats']['three_star'],
                '2 Star' => $data['reviews_stats']['two_star'],
                '1 Star' => $data['reviews_stats']['one_star']
            ];
            
            foreach ($ratings as $rating => $count) {
                $percentage = $total_reviews > 0 ? ($count / $total_reviews) * 100 : 0;
                $html .= '<tr>
                    <td>' . $rating . '</td>
                    <td class="text-center">' . number_format($count) . '</td>
                    <td class="text-right">' . number_format($percentage, 1) . '%</td>
                </tr>';
            }
            
            $html .= '</tbody></table></div>';
        }

        // Recent Orders Section (limit to top 20 for space)
        if (!empty($data['sales_data'])) {
            $html .= '
            <div class="section">
                <h2>📋 Recent Orders</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th class="text-right">Amount</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>';
            
            $processed_orders = [];
            $count = 0;
            foreach ($data['sales_data'] as $order) {
                if (!in_array($order['order_id'], $processed_orders) && $count < 20) {
                    $processed_orders[] = $order['order_id'];
                    $html .= '<tr>
                        <td>#' . $order['order_id'] . '</td>
                        <td>' . date('M j, Y', strtotime($order['created_at'])) . '</td>
                        <td>' . htmlspecialchars($order['buyer_first_name'] . ' ' . $order['buyer_last_name']) . '</td>
                        <td class="text-right">$' . number_format($order['total_price'], 2) . '</td>
                        <td class="text-center">' . ucfirst($order['status']) . '</td>
                    </tr>';
                    $count++;
                }
            }
            
            $html .= '</tbody></table></div>';
        }

        $html .= '
            <div class="footer">
                <p>This report was automatically generated by Farm2Door.com</p>
                <p>For support, contact us at support@farm2door.com</p>
            </div>
        </body>
        </html>';

        return $html;
    }

    private function outputPrintableHTML($html, $filename) {
        // Create a printable HTML report that opens in new window
        echo '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . htmlspecialchars($filename) . '</title>
            <style>
                @media print {
                    .no-print { display: none !important; }
                    body { font-size: 12px; margin: 0; }
                    .page-break { page-break-before: always; }
                }
                @media screen {
                    body { margin: 20px; }
                }
                .print-controls {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    padding: 15px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                    z-index: 1000;
                    border: 2px solid #22c55e;
                }
                .btn {
                    background: #22c55e;
                    color: white;
                    padding: 10px 20px;
                    border: none;
                    border-radius: 6px;
                    margin: 5px;
                    cursor: pointer;
                    font-weight: bold;
                    font-size: 14px;
                }
                .btn:hover { background: #16a34a; }
                .btn-secondary { background: #6b7280; }
                .btn-secondary:hover { background: #4b5563; }
                .instructions {
                    background: #f0f9ff;
                    padding: 15px;
                    border-radius: 8px;
                    margin-bottom: 20px;
                    border-left: 4px solid #22c55e;
                }
            </style>
            <script>
                function printReport() {
                    window.print();
                }
                function downloadPDF() {
                    // Show instructions for saving as PDF
                    const instructions = document.getElementById("pdf-instructions");
                    instructions.style.display = instructions.style.display === "none" ? "block" : "none";
                }
                function closeWindow() {
                    if (window.opener) {
                        window.close();
                    } else {
                        window.history.back();
                    }
                }
                
                // Auto-open print dialog after page loads
                window.onload = function() {
                    setTimeout(function() {
                        if (confirm("Would you like to save this report as a PDF? Click OK to open the print dialog, then choose \'Save as PDF\' as your destination.")) {
                            window.print();
                        }
                    }, 1000);
                };
            </script>
        </head>
        <body>
            <div class="print-controls no-print">
                <button onclick="downloadPDF()" class="btn">📥 Save as PDF</button>
                <button onclick="printReport()" class="btn">🖨️ Print</button>
                <button onclick="closeWindow()" class="btn btn-secondary">← Back</button>
            </div>
            
            <div id="pdf-instructions" class="instructions no-print" style="display: none;">
                <h3>💡 How to Save as PDF:</h3>
                <ol>
                    <li>Click the "🖨️ Print" button above</li>
                    <li>In the print dialog, change the destination to "Save as PDF"</li>
                    <li>Click "Save" and choose where to save your report</li>
                </ol>
                <p><strong>Alternative:</strong> Use Ctrl+P (Windows) or Cmd+P (Mac) to open the print dialog directly.</p>
            </div>
            
            ' . $html . '
        </body>
        </html>';
    }
}
?>
