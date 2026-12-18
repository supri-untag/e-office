<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LetterFactory extends Factory
{
    public function definition(): array
    {
        return ['created_by' => User::factory(), 'sender_snapshot' => ['name' => 'Pengirim uji'], 'subject' => fake()->sentence(), 'body' => 'Pengantar surat untuk pengujian.', 'category' => 'Umum', 'priority' => 'normal', 'confidentiality' => 'biasa', 'idempotency_key' => (string) Str::uuid(), 'status' => 'draft'];
    }

    public function sent(): static
    {
        return $this->state(fn () => ['status' => 'sent', 'sent_at' => now()]);
    }
}
