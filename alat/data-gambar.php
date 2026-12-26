<?php
declare(strict_types=1);
// Dipakai buat-gambar.py: susunan gambar NPC dan musuh manusia, serta isi peta, dalam bentuk JSON.
foreach (['Packet', 'Database', 'World', 'Stats', 'Data', 'Monsters', 'Pets', 'Gear', 'Library', 'Items', 'Quests', 'Sprites', 'Skills'] as $f) {
    require __DIR__ . "/../server/src/$f.php";
}
Data::defaults();
$out = ['npc' => [], 'musuh' => [], 'peta' => []];
for ($id = 1; $id < 200; $id++) {
    if (Sprites::has($id)) {
        $out[$id < 100 ? 'npc' : 'musuh'][$id < 100 ? $id : $id - 100] = base64_encode(Sprites::data($id));
    }
}
foreach (array_keys(World::NAMES) as $map) {
    $out['peta'][$map] = base64_encode(World::map($map));
}
echo json_encode($out);
