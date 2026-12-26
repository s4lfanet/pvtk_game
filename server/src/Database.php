<?php
declare(strict_types=1);

final class Database
{
    public readonly PDO $pdo;

    public function __construct(string $path)
    {
        $this->pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->pdo->exec('PRAGMA busy_timeout=5000');         // server dan panel admin memakai file yang sama
        $this->pdo->exec('PRAGMA journal_mode=WAL');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS accounts(
            id INTEGER PRIMARY KEY, username TEXT UNIQUE COLLATE NOCASE, password TEXT)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS actors(
            id INTEGER PRIMARY KEY, account_id INTEGER, name TEXT UNIQUE COLLATE NOCASE,
            sex INTEGER, race INTEGER, job INTEGER, icon1 INTEGER, icon2 INTEGER, icon3 INTEGER,
            level INTEGER DEFAULT 1)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS items(
            actor_id INTEGER, slot INTEGER, item_id INTEGER, qty INTEGER, PRIMARY KEY(actor_id, slot))');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS quests(
            actor_id INTEGER, quest_id INTEGER, done INTEGER DEFAULT 0, kills INTEGER DEFAULT 0,
            PRIMARY KEY(actor_id, quest_id))');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS skills(
            actor_id INTEGER, skill_id INTEGER, level INTEGER, PRIMARY KEY(actor_id, skill_id))');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS pets(
            id INTEGER PRIMARY KEY, actor_id INTEGER, slot INTEGER, species INTEGER, name TEXT,
            level INTEGER DEFAULT 1, exp INTEGER DEFAULT 0)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS game_data(
            kind TEXT, id INTEGER, json TEXT, PRIMARY KEY(kind, id))');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT)');
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS dungeon_runs(
            actor_id INTEGER, map INTEGER, day TEXT, runs INTEGER, PRIMARY KEY(actor_id, map))');
        $cols = array_column($this->pdo->query('PRAGMA table_info(pets)')->fetchAll(), 'name');
        foreach (['grow' => 'INTEGER DEFAULT 30', 'compre' => 'INTEGER DEFAULT 30', 'learned' => "TEXT DEFAULT '{}'", 'innate' => "TEXT DEFAULT '{}'",
            'pending' => "TEXT DEFAULT '{}'", 'off' => "TEXT DEFAULT '[]'"] as $c => $type) {
            if (!in_array($c, $cols, true)) {
                $this->pdo->exec("ALTER TABLE pets ADD COLUMN $c $type");
            }
        }
        $cols = array_column($this->pdo->query('PRAGMA table_info(quests)')->fetchAll(), 'name');
        foreach (['kills2', 'kills3'] as $c) {               // quest dengan lebih dari satu jenis monster
            if (!in_array($c, $cols, true)) {
                $this->pdo->exec("ALTER TABLE quests ADD COLUMN $c INTEGER DEFAULT 0");
            }
        }
        $cols = array_column($this->pdo->query('PRAGMA table_info(actors)')->fetchAll(), 'name');
        foreach (['gx' => 13, 'gy' => 11, 'delete_at' => 0, 'exp' => 0, 'money' => 0, 'map' => 1,
            'add_str' => 0, 'add_con' => 0, 'add_agi' => 0, 'add_int' => 0, 'add_wis' => 0, 'armed' => 0] as $c => $default) {
            if (!in_array($c, $cols, true)) {
                $this->pdo->exec("ALTER TABLE actors ADD COLUMN $c INTEGER DEFAULT $default");
            }
        }
    }

    /** ID karakter bisa dipakai ulang, jadi data milik karakter yang sudah hilang harus ikut dihapus. */
    public function dropOrphans(): void
    {
        foreach (['items', 'quests', 'skills', 'pets', 'dungeon_runs'] as $table) {
            $this->pdo->exec("DELETE FROM $table WHERE actor_id NOT IN (SELECT id FROM actors)");
        }
    }

    public function run(string $sql, array $args = []): PDOStatement
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($args);
        return $st;
    }
}
