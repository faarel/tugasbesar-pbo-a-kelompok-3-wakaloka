<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiDasarTest extends TestCase
{
    public function test_halaman_utama_mengembalikan_json_identitas_api(): void
    {
        $this->getJson('/')->assertOk()->assertJsonPath('aplikasi', 'Wakaloka API');
    }

    public function test_endpoint_yang_butuh_token_ditolak_tanpa_token_dengan_json(): void
    {
        $this->getJson('/api/saya')->assertStatus(401)->assertJsonPath('kode', 'tidak_terautentikasi');
    }
}
