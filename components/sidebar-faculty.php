<?php
/**
 * Faculty Sidebar Component
 * Usage: include 'components/sidebar-faculty.php';
 * 
 * Variables needed in parent page:
 * - $current_page (string): Current page name for active highlighting (e.g., 'dashboard')
 */

$menu_items = [
    ['url' => 'dashboard.php', 'icon' => 'speedometer2', 'label' => 'Dashboard', 'id' => 'dashboard'],
    ['header' => 'Subject Management'],
    ['url' => 'manage-subjects.php', 'icon' => 'book-half', 'label' => 'Manage Subjects', 'id' => 'manage-subjects'],
    ['header' => 'Grade Management'],
    ['url' => 'submit-grades.php', 'icon' => 'file-earmark-text', 'label' => 'Submit Grades', 'id' => 'submit'],
    ['url' => 'download-template.php', 'icon' => 'download', 'label' => 'Download Template', 'id' => 'download'],
    ['url' => 'upload-grades.php', 'icon' => 'upload', 'label' => 'Upload Grades', 'id' => 'upload'],
    ['header' => 'Account'],
    ['url' => 'profile.php', 'icon' => 'person', 'label' => 'My Profile', 'id' => 'profile'],
];
?>

<aside class="sidebar" id="sidebar">
    <ul class="sidebar-menu">
        <?php foreach ($menu_items as $item): ?>
            <?php if (isset($item['header'])): ?>
                <li class="sidebar-header">
                    <span><?php echo htmlspecialchars($item['header']); ?></span>
                </li>
            <?php else: ?>
                <li>
                    <a href="<?php echo htmlspecialchars($item['url']); ?>" 
                       class="<?php echo ($current_page === $item['id']) ? 'active' : ''; ?>">
                        <i class="bi bi-<?php echo htmlspecialchars($item['icon']); ?>"></i> 
                        <?php echo htmlspecialchars($item['label']); ?>
                    </a>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
</aside>
