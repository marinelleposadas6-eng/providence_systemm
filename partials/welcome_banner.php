<?php
if (!isset($welcome_banner_used)) {
    $welcome_banner_used = true;

    $wb_name = function_exists('currentUserDisplayName') ? currentUserDisplayName() : 'User';
    $wb_role = function_exists('currentUserRoleLabel') ? currentUserRoleLabel() : '';

    $wb_hour = (int)date('G');
    if ($wb_hour < 12) {
        $wb_greeting = 'Good morning';
    } elseif ($wb_hour < 18) {
        $wb_greeting = 'Good afternoon';
    } else {
        $wb_greeting = 'Good evening';
    }

    $wb_now = new DateTime();

    $wb_verses = array(
        array('text' => 'I can do all things through Christ who strengthens me.', 'ref' => 'Philippians 4:13'),
        array('text' => 'Commit to the Lord whatever you do, and he will establish your plans.', 'ref' => 'Proverbs 16:3'),
        array('text' => 'Whatever you do, work at it with all your heart, as working for the Lord.', 'ref' => 'Colossians 3:23'),
        array('text' => 'The Lord is my shepherd; there is nothing I shall want.', 'ref' => 'Psalm 23:1'),
        array('text' => 'Be strong and courageous. Do not be afraid; do not be discouraged, for the Lord your God will be with you wherever you go.', 'ref' => 'Joshua 1:9'),
        array('text' => 'Trust in the Lord with all your heart and lean not on your own understanding.', 'ref' => 'Proverbs 3:5'),
        array('text' => 'Start by doing what is necessary; then do what is possible; and suddenly you are doing the impossible.', 'ref' => 'St. Francis of Assisi'),
    );
    $wb_quote = $wb_verses[(int)$wb_now->format('z') % count($wb_verses)];
    ?>
    <section class="welcome-banner" role="region" aria-label="Welcome message">
        <div class="welcome-banner-main">
            <div class="welcome-greeting"><?php echo htmlspecialchars($wb_greeting); ?>, <?php echo htmlspecialchars($wb_name); ?>!</div>
            <div class="welcome-sub">
                <?php if ($wb_role !== ''): ?><span class="welcome-role-chip"><?php echo htmlspecialchars($wb_role); ?></span><?php endif; ?>
                <span><?php echo htmlspecialchars($wb_now->format('l, F j, Y')); ?></span>
                <span class="welcome-dot">&middot;</span>
                <span><?php echo htmlspecialchars($wb_now->format('g:i A')); ?></span>
            </div>
        </div>
        <div class="welcome-banner-quote">
            <p>&ldquo;<?php echo htmlspecialchars($wb_quote['text']); ?>&rdquo;</p>
            <span>&mdash; <?php echo htmlspecialchars($wb_quote['ref']); ?></span>
        </div>
    </section>
    <?php
}
