<?php
$sb_year = isset($selected_year) ? $selected_year : (int)date('Y');
$sb_cur = basename($_SERVER['PHP_SELF']);
// Pages served from /auth/ (2FA pages) need links prefixed back into /parish/.
$sb_base = (basename(dirname($_SERVER['PHP_SELF'])) === 'auth') ? '../parish/' : '';
$sb_avatar = '../' . currentUserAvatarPath();
$sb_scholar_open = ($sb_cur === 'scholars.php');
$sb_grant_options = array();
if (isset($conn) && function_exists('getScholarGrantOptions')) {
    $sb_grant_options = getScholarGrantOptions($conn, $sb_year);
}
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <h3 class="section-title">Main Menu</h3>
        <nav>
            <ul>
                <li data-label="Dashboard" class="<?php echo $sb_cur === 'dashboard.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>dashboard.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-home"></i> Dashboard</li>
                <li data-label="Scholar List" class="has-submenu<?php echo $sb_scholar_open ? ' open' : ''; ?>" onclick="var w=this.classList.contains('open'),c=this.closest('.sidebar').querySelectorAll('.has-submenu.open');for(var i=0;i<c.length;i++){c[i].classList.remove('open');}if(!w){this.classList.add('open');}"><i class="fa fa-users"></i> Scholar List<i class="fa fa-chevron-down chevron"></i>
                    <ul class="submenu">
                        <?php foreach ($sb_grant_options as $opt): ?>
                        <li data-label="<?php echo htmlspecialchars($opt['label']); ?>" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>scholars.php?year=<?php echo $sb_year; ?>&type=<?php echo urlencode($opt['value']); ?>'"><i class="fa fa-list"></i> <?php echo htmlspecialchars($opt['label']); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li data-label="Scholar Monitoring" class="<?php echo $sb_cur === 'monitoring.php' ? 'active' : ''; ?>" onclick="location.href='<?php echo $sb_base; ?>monitoring.php?year=<?php echo $sb_year; ?>'"><i class="fa fa-chart-column"></i> Scholar Monitoring</li>
            </ul>
        </nav>
    </div>
    <div class="sidebar-bottom">
        <h3 class="section-title">Account</h3>
        <div class="account account-link" role="button" tabindex="0" title="Edit my profile" onclick="location.href='<?php echo $sb_base; ?>account.php?year=<?php echo $sb_year; ?>'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();location.href='<?php echo $sb_base; ?>account.php?year=<?php echo $sb_year; ?>';}">
            <img src="<?php echo htmlspecialchars($sb_avatar); ?>?v=<?php echo time(); ?>" alt="Profile" class="profile-pic">
            <div class="account-info">
                <p class="name"><?php echo htmlspecialchars(currentUserDisplayName()); ?></p>
                <p class="handle">Parish</p>
            </div>
            <button type="button" class="logout" onclick="event.stopPropagation(); location.href='<?php echo $sb_base; ?>logout.php'"><i class="fa fa-power-off"></i> Logout</button>
        </div>
    </div>
</aside>
<div class="sidebar-overlay" onclick="document.body.classList.remove('sidebar-open')"></div>
