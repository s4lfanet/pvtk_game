<?php
date_default_timezone_set('Asia/Jakarta');   // pergantian hari untuk jatah dungeon
return [
    'public_ip'      => getenv('PVTK_IP') ?: '192.168.1.10', // IP server yang bisa dijangkau HP
    'port'           => 30000,
    'name'           => 'Salfanet',
    'start_map_name' => 'Start',
    'db'             => getenv('PVTK_DB') ?: __DIR__ . '/pvtk.sqlite',
    'notice'         => getenv('PVTK_NOTICE') ?: '', // pengumuman saat login
    'panel_port'     => (int)(getenv('PVTK_PANEL_PORT') ?: 0),   // pintu luar panel admin, 0 = tidak dibuka
    'panel_tls'      => (int)(getenv('PVTK_PANEL_TLS') ?: 0),    // socat di 127.0.0.1, 0 = panel tidak lewat server ini
    'open_register'  => getenv('PVTK_OPEN_REGISTER') === '1',
];
