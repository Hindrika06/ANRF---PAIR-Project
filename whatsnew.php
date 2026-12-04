<!-- WHATS NEW SCROLLING -->
<?php
if (!isset($pdo)) {
    require_once 'config.php';
}

$tickerItems = [];
$seenTickerKeys = [];
$suppressedLegacyKeys = [];

$normalizeTickerTitle = function ($text) {
    $clean = trim((string)preg_replace('/\s+/u', ' ', (string)$text));
    return function_exists('mb_strtolower') ? mb_strtolower($clean, 'UTF-8') : strtolower($clean);
};

try {
    // 1. Fetch announcements (include sort_order NULL items deterministically after numbered items; keep inactive hidden)
    try {
        $stmtAnn = $pdo->query("SELECT title, link, is_active FROM `announcements` ORDER BY (sort_order IS NULL) ASC, sort_order ASC, id DESC");
    } catch (PDOException $eCol) {
        $stmtAnn = $pdo->query("SELECT title, link, is_active FROM `announcements` ORDER BY id DESC");
    }
    while ($ann = $stmtAnn->fetch(PDO::FETCH_ASSOC)) {
        $key = $normalizeTickerTitle($ann['title'] ?? '');
        if ($key === '') {
            continue;
        }
        if ((int)($ann['is_active'] ?? 0) !== 1) {
            $suppressedLegacyKeys[$key] = true;
            continue;
        }
        if (isset($seenTickerKeys[$key])) {
            continue;
        }
        $seenTickerKeys[$key] = true;
        $tickerItems[] = [
            'title' => $ann['title'],
            'link'  => $ann['link'] ?: 'conferences.php'
        ];
    }
} catch (Throwable $e) {
    // Silently handle if database error
}

try {
    // 2. Fetch published events
    $stmtEvt = $pdo->query("SELECT id, title, event_date, end_time, venue FROM `events` WHERE publish_status = 1 ORDER BY event_date ASC");
    while ($evt = $stmtEvt->fetch(PDO::FETCH_ASSOC)) {
        $dateStr = date("M d, Y", strtotime($evt['event_date']));
        $evtTitle = "📢 " . $evt['title'] . " – " . $dateStr . " at " . $evt['venue'];
        $key = $normalizeTickerTitle($evtTitle);
        if (isset($seenTickerKeys[$key])) {
            continue;
        }
        $seenTickerKeys[$key] = true;
        $tickerItems[] = [
            'title' => $evtTitle,
            'link'  => "event-detail.php?id=" . $evt['id']
        ];
    }
} catch (Throwable $e) {
    // Silently handle if database error
}

// 3. Keep legacy hard-coded ticker items together with DB items (with no duplicates)
$legacyTickerItems = [
    [
        'title' => '📢 Webinar on SMART NANO BIOSENSORS – May 20, 2026',
        'link'  => 'event-detail.html',
    ],
    [
        'title' => '🎓 Osmania University Education Week: May 11–17, 2026',
        'link'  => 'events_activities.php',
    ],
    [
        'title' => '📸 New Event Photos Uploaded in Gallery',
        'link'  => 'gallery.php',
    ],
];
foreach ($legacyTickerItems as $leg) {
    $key = $normalizeTickerTitle($leg['title']);
    if (isset($seenTickerKeys[$key]) || isset($suppressedLegacyKeys[$key])) {
        continue;
    }
    $seenTickerKeys[$key] = true;
    $tickerItems[] = $leg;
}
?>
        <div class="whatsnew-bar">
            <div class="whatsnew-title">What's New</div>
            <div class="whatsnew-scroll">
                <marquee behavior="scroll" direction="left" scrollamount="6">
                    <?php if (!empty($tickerItems)): ?>
                        <?php foreach ($tickerItems as $item): ?>
                            <a href="<?= htmlspecialchars($item['link']) ?>">
                                <?= htmlspecialchars($item['title']) ?>
                            </a>
                            &nbsp;&nbsp;&nbsp;|&nbsp;&nbsp;&nbsp;
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span style="color: #ffffff; font-size: 14px; font-weight: 600;">Welcome to ANRF-PAIR Project Portal</span>
                    <?php endif; ?>
                </marquee>
            </div>
        </div>

        <style>
/* WHATS NEW BAR */
.whatsnew-bar{
    display:flex;
    align-items:center;
    background:#ffffff;
    border-bottom:1px solid #ddd;
    box-shadow:0 2px 8px rgba(0,0,0,0.05);
    margin-bottom:20px;
}

.whatsnew-title{
    background:#bc2121;
    color:#fff;
    width:190px;              /* Fixed width */
    height:38px;              /* Slimmer height */
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
    font-weight:700;
}

.whatsnew-scroll{
    flex:1;
    background:#0b4c8c;
    height:38px;              /* Slimmer height */
    display:flex;
    align-items:center;
    padding:0 15px;
}

.whatsnew-scroll marquee{
    line-height:38px;
    height:38px;
}

.whatsnew-scroll a{
    color:#ffffff;
    font-size:14px;
    font-weight:600;
    text-decoration:none;
}

.whatsnew-scroll a:hover{
    color:#ffffff;
}

/* MOBILE */
@media(max-width:768px){

    .whatsnew-title{
        padding:12px 14px;
        font-size:13px;
    }

    .whatsnew-scroll a{
        font-size:12px;
    }

}
</style>