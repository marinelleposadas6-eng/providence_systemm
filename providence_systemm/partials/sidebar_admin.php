<?php
$sb_year = isset($selected_year) ? $selected_year : (int)date('Y');
$sb_cur = basename($_SERVER['PHP_SELF']);
$sb_is_po = (isset($user_type) && $user_type === 'program_officer');
$sb_base = 'program_officer/';
$sb_avatar = currentUserAvatarPath();
$sb_uname = currentUsername();
$sb_scholar_open = in_array($sb_cur, array('scholars.php', 'graduates.php'));
$sb_parish_open  = in_array($sb_cur, array('parishes.php', 'renewals.php', 'monitoring.php', 'tuition.php'));
$sb_is_finance = function_exists('isFinanceOfficer') && isFinanceOfficer();
$sb_is_admin = (($_SESSION['user_role'] ?? '') === 'admin');
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <h3 class="section-title">Main Menu</h3>
        <nav>
            <ul>
                <li data-label="Dashboard" class="<?php echo $sb_cur === 'dashboard.php' ? 'active' : ''; ?>" onclick="location.href='dashboard.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-home"></i> Dashboard</li>
                <?php if ($sb_is_po): ?>
                <li data-label="Scholar List" class="has-submenu<?php echo $sb_scholar_open ? ' open' : ''; ?>" onclick="var w=this.classList.contains('open'),c=this.closest('.sidebar').querySelectorAll('.has-submenu.open');for(var i=0;i<c.length;i++){c[i].classList.remove('open');}if(!w){this.classList.add('open');}"><i class="fa fa-users"></i> Scholar List<i class="fa fa-chevron-down chevron"></i>
                    <ul class="submenu">
                        <li data-label="List of Scholars" class="<?php echo $sb_cur === 'scholars.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>scholars.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-list"></i> List of Scholars</li>
                        <li data-label="List Graduates" class="<?php echo $sb_cur === 'graduates.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>graduates.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-graduation-cap"></i> List Graduates</li>
                    </ul>
                </li>
                <?php if (!$sb_is_finance): ?>
                <li data-label="Parish Management" class="has-submenu<?php echo $sb_parish_open ? ' open' : ''; ?>" onclick="var w=this.classList.contains('open'),c=this.closest('.sidebar').querySelectorAll('.has-submenu.open');for(var i=0;i<c.length;i++){c[i].classList.remove('open');}if(!w){this.classList.add('open');}"><i class="fa fa-folder"></i> Parish Management<i class="fa fa-chevron-down chevron"></i>
                    <ul class="submenu">
                        <li data-label="Parishes" class="<?php echo $sb_cur === 'parishes.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>parishes.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-church"></i> Parishes</li>
                        <li data-label="Renewal Form" class="<?php echo $sb_cur === 'renewals.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>renewals.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-file-lines"></i> Renewal Form</li>
                        <li data-label="Monitoring" class="<?php echo $sb_cur === 'monitoring.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>monitoring.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-chart-column"></i> Monitoring</li>
                        <li data-label="Tuition" class="<?php echo $sb_cur === 'tuition.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>tuition.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-money-check-dollar"></i> Tuition</li>
                    </ul>
                </li>
                <?php else: ?>
                <li data-label="Parishes" class="<?php echo $sb_cur === 'parishes.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>parishes.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-church"></i> Parishes</li>
                <li data-label="Renewal Form" class="<?php echo $sb_cur === 'renewals.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>renewals.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-file-lines"></i> Renewal Form</li>
                <li data-label="Monitoring" class="<?php echo $sb_cur === 'monitoring.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>monitoring.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-chart-column"></i> Monitoring</li>
                <li data-label="Finance" class="has-submenu<?php echo $sb_cur === 'tuition.php' ? ' open' : ''; ?>" onclick="var w=this.classList.contains('open'),c=this.closest('.sidebar').querySelectorAll('.has-submenu.open');for(var i=0;i<c.length;i++){c[i].classList.remove('open');}if(!w){this.classList.add('open');}"><i class="fa fa-coins"></i> Finance<i class="fa fa-chevron-down chevron"></i>
                    <ul class="submenu">
                        <li data-label="Tuition" class="<?php echo $sb_cur === 'tuition.php' ? 'active' : ''; ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>tuition.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-money-check-dollar"></i> Tuition</li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <h3 class="section-title">System</h3>
        <nav>
            <ul>
                <li data-label="Audit Log" class="<?php echo $sb_cur === 'accountability.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>accountability.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-clock"></i> Audit Log</li>
                <?php if ($sb_is_admin): ?>
                <li data-label="Backup & Recovery" class="<?php echo $sb_cur === 'backup_recovery.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>backup_recovery.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-database"></i> Backup & Recovery</li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
    <div class="sidebar-bottom">
        <h3 class="section-title">Account</h3>
        <div class="account account-link" role="button" tabindex="0" title="Edit my profile" onclick="location.href='program_officer/account.php?year=<?php echo $sb_year; ?>'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
            <img src="<?php echo htmlspecialchars($sb_avatar); ?>?v=<?php echo time(); ?>" alt="Profile" class="profile-pic">
            <div class="account-info">
                <p class="name"><?php echo htmlspecialchars(currentUserDisplayName()); ?></p>
                <p class="handle"><?php if ($sb_uname !== ''): ?>@<?php echo htmlspecialchars($sb_uname); ?> &middot; <?php endif; ?><?php echo htmlspecialchars(currentUserRoleLabel()); ?></p>
            </div>
            <button type="button" class="logout" onclick="event.stopPropagation(); location.href='auth/logout.php'"><i class="fa fa-power-off"></i> Logout</button>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" onclick="document.body.classList.remove('sidebar-open')"></div>
