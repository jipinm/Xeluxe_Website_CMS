<?php
require_once 'config/config.php';
require_once 'config/database.php';

$db = Database::getInstance();
$pdo = $db->getConnection();

$tables = [
    'cms_services' => ['filter' => "status = 'active'", 'label' => 'Services'],
    'cms_projects' => ['filter' => "status = 'published'", 'label' => 'Projects'],
    'cms_blog_posts' => ['filter' => "status = 'published'", 'label' => 'Blog Posts'],
    'cms_recognizations' => ['filter' => 'is_active = 1', 'label' => 'Recognitions'],
    'cms_clients' => ['filter' => 'is_active = 1', 'label' => 'Clients'],
    'cms_careers' => ['filter' => "status = 'active'", 'label' => 'Careers']
];

echo "Database Stats Check\n";
echo "===================\n\n";

foreach ($tables as $table => $config) {
    echo "{$config['label']} ($table):\n";
    try {
        // Total count
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $total = $stmt->fetchColumn();
        echo "  Total rows: $total\n";
        
        // Filtered count
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table WHERE {$config['filter']}");
        $filtered = $stmt->fetchColumn();
        echo "  Filtered ({$config['filter']}): $filtered\n";
        
        // Show status/is_active breakdown
        if (strpos($config['filter'], 'status') !== false) {
            $stmt = $pdo->query("SELECT status, COUNT(*) as cnt FROM $table GROUP BY status");
            echo "  Status breakdown:\n";
            while ($row = $stmt->fetch()) {
                echo "    - {$row['status']}: {$row['cnt']}\n";
            }
        } elseif (strpos($config['filter'], 'is_active') !== false) {
            $stmt = $pdo->query("SELECT is_active, COUNT(*) as cnt FROM $table GROUP BY is_active");
            echo "  Active status breakdown:\n";
            while ($row = $stmt->fetch()) {
                $active = $row['is_active'] ? 'active' : 'inactive';
                echo "    - $active: {$row['cnt']}\n";
            }
        }
        
    } catch (Exception $e) {
        echo "  Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}
