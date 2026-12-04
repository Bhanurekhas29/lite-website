<?php
declare(strict_types=1);
// One-time: adds the "Meet the Founder" section to the About page, straight after "Our Story".
// Safe to run on every start: it does nothing once applied, so edits made in the admin are kept.
if (PHP_SAPI !== 'cli') { exit('Run from the command line only.'); }
require __DIR__ . '/../src/Database.php';
$config = require __DIR__ . '/../config/load.php';
$pdo = Database::connect($config['db']);

$marker = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE group_name = 'system' AND setting_key = 'patch_founder_1'");
$marker->execute();
if ((int) $marker->fetchColumn() > 0) { echo "Founder section already applied.\n"; exit(0); }

$imagePath = 'uploads/2026/12/founder-sathish-duraisamy-headshot-985d1d.webp';
$alt = 'Sathish Duraisamy, founder of E for Events';
$fields = [
    'eyebrow' => 'Meet the Founder',
    'eyebrow_style' => 'none',
    'heading' => 'Sathish Duraisamy',
    'heading_accent' => '',
    'accent_new_line' => '0',
    'text1' => 'With over 15 years of experience in the UK events industry and more than 100 events organised, Sathish brings together a passion for entertainment, people and creating memorable experiences.',
    'text2' => 'His experience spans live concerts, cultural celebrations, weddings, sports hospitality and community events. He enjoys bringing people together, building partnerships and turning ideas into well-organised experiences.',
    'text3' => 'Through E for Events, Sathish aims to work with event organisers, promoters, businesses and partners to deliver successful events and create lasting memories.',
    'text4' => 'Discover more about Sathish',
    'image_position' => 'right',
    'image_shape' => 'compact',
    'frame' => '0',
    'badge' => 'Founder – E for Events',
    'badge_style' => 'pill',
    'items_style' => 'features',
    'background_strength' => 'light',
];

$pg = $pdo->prepare('SELECT id FROM pages WHERE slug = ?');
$pg->execute(['about']);
$pageId = (int) $pg->fetchColumn();
if (!$pageId) { echo "About page not found.\n"; exit(0); }

$pdo->beginTransaction();
try {
    $exists = $pdo->prepare("SELECT COUNT(*) FROM sections WHERE page_id = ? AND type = 'image_text' AND label = 'Meet the Founder'");
    $exists->execute([$pageId]);
    if (!(int) $exists->fetchColumn()) {
        // Goes straight after the first picture-and-text section ("Our Story").
        $story = $pdo->prepare("SELECT id, sort_order FROM sections WHERE page_id = ? AND type = 'image_text' ORDER BY sort_order LIMIT 1");
        $story->execute([$pageId]);
        $prev = $story->fetch();
        $order = $prev ? (int) $prev['sort_order'] + 1 : 99;
        $pdo->prepare('UPDATE sections SET sort_order = sort_order + 1 WHERE page_id = ? AND sort_order >= ?')->execute([$pageId, $order]);
        $pdo->prepare("INSERT INTO sections (page_id, type, label, is_visible, sort_order) VALUES (?, 'image_text', 'Meet the Founder', 1, ?)")->execute([$pageId, $order]);
        $sid = (int) $pdo->lastInsertId();

        $text = $pdo->prepare('INSERT INTO section_fields (section_id, item_id, field_key, value_text) VALUES (?, ?, ?, ?)');
        foreach ($fields as $k => $v) { $text->execute([$sid, null, $k, $v]); }

        // The picture (registered in the media library) and the same background as "Our Story".
        $has = $pdo->prepare('SELECT id FROM media WHERE file_path = ?');
        $has->execute([$imagePath]);
        $mid = (int) $has->fetchColumn();
        if (!$mid) {
            $pdo->prepare('INSERT INTO media (file_name, file_path, alt_text, mime_type, size_bytes, width, height) VALUES (?,?,?,?,?,?,?)')
                ->execute(['Sathish Duraisamy.webp', $imagePath, $alt, 'image/webp', 102182, 900, 945]);
            $mid = (int) $pdo->lastInsertId();
        }
        $image = $pdo->prepare('INSERT INTO section_fields (section_id, item_id, field_key, value_text, media_id) VALUES (?, ?, ?, ?, ?)');
        $image->execute([$sid, null, 'image', $alt, $mid]);
        if ($prev) {
            $bg = $pdo->prepare("SELECT media_id FROM section_fields WHERE section_id = ? AND item_id IS NULL AND field_key = 'background'");
            $bg->execute([$prev['id']]);
            $bgId = $bg->fetchColumn();
            if ($bgId) { $image->execute([$sid, null, 'background', '', (int) $bgId]); }
        }

        // The button goes to Sathish's own website.
        $pdo->prepare("INSERT INTO section_fields (section_id, item_id, field_key, value_text, icon, link_type, link_url) VALUES (?, NULL, 'button', ?, 'arrow-right', 'url', ?)")
            ->execute([$sid, "Visit Sathish's personal website", 'https://sathishduraisamy.com/']);
        echo "Added the Meet the Founder section.\n";
    }
    $pdo->prepare("INSERT INTO settings (group_name, setting_key, value_text, is_encrypted) VALUES ('system', 'patch_founder_1', '1', 0)")->execute();
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, 'Founder section failed and was rolled back: ' . $e->getMessage() . "\n");
    exit(1);
}
