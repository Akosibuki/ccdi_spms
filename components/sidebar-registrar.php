<?php
/**
 * Registrar Sidebar Component
 * Usage: include 'components/sidebar-registrar.php';
 * 
 * Variables needed in parent page:
 * - $current_page (string): Current page name for active highlighting (e.g., 'dashboard')
 */

$menu_items = [
    ['url' => 'dashboard.php', 'icon' => 'speedometer2', 'label' => 'Dashboard', 'id' => 'dashboard'],
    ['url' => 'approve-grades.php', 'icon' => 'check-circle', 'label' => 'Approve Grades', 'id' => 'approve'],
    ['url' => 'reports.php', 'icon' => 'file-earmark-pdf', 'label' => 'Reports', 'id' => 'reports'],
    ['header' => 'Students & Admissions'],
    ['url' => 'admissions.php', 'icon' => 'clipboard-check', 'label' => 'Admissions', 'id' => 'admissions'],
    ['url' => 'students.php', 'icon' => 'people', 'label' => 'Students', 'id' => 'students'],
    ['url' => 'teachers.php', 'icon' => 'person-chalkboard', 'label' => 'Teachers', 'id' => 'teachers'],
    ['header' => 'Programs & Subjects'],
    ['url' => 'program-types.php', 'icon' => 'program', 'label' => 'Programs Types', 'id' => 'program'],
    ['url' => 'courses.php', 'icon' => 'graduation-cap', 'label' => 'Programs/Courses', 'id' => 'courses'],
    ['url' => 'subjects.php', 'icon' => 'book', 'label' => 'Subjects', 'id' => 'subjects'],
    ['url' => 'admission-subjects.php', 'icon' => 'book-half', 'label' => 'Admission Subjects', 'id' => 'admission-subjects'],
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
