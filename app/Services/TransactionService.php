<?php
// File: app/Services/TransactionService.php

namespace App\Services;

use App\Models\User;
use App\Models\Category;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str; // <-- Import Str

class TransactionService
{
    public function process(array $aiResponse, string $sender): string
    {
        $intent = $aiResponse['intent'] ?? 'unclear';

        switch ($intent) {
            case 'create_transaction':
                return $this->handleCreateTransaction($aiResponse, $sender);

            case 'get_report':
                return $this->handleGetReport($aiResponse, $sender);

            default:
                return "Maaf, saya tidak mengerti maksud Anda.";
        }
    }

    private function handleCreateTransaction(array $aiResponse, string $sender): string
    {
        // 1. Cari atau buat user baru berdasarkan nomor WhatsApp
        $user = User::firstOrCreate(
            ['whatsapp_number' => $sender],
            ['name' => 'User ' . Str::random(5)] // Buat nama default untuk user baru
        );

        $savedCount = 0;
        foreach ($aiResponse['transactions'] as $txData) {
            // Lewati transaksi jika amount tidak ada
            if (is_null($txData['amount']) || $txData['amount'] <= 0) {
                continue;
            }

            // 2. Cari ID Kategori
            $category = Category::firstOrCreate(['name' => $txData['category_suggestion']]);

            // 3. Simpan transaksi ke database
            $user->transactions()->create([
                'category_id' => $category->id,
                'description' => $txData['description'],
                'type' => $txData['type'],
                'amount' => $txData['amount'],
                'transaction_date' => $txData['date'],
            ]);

            $savedCount++;
        }

        if ($savedCount > 0) {
            return "✅ Siap! $savedCount transaksi berhasil dicatat.";
        }

        return "Saya mengerti maksud Anda, tapi sepertinya tidak ada nominal yang bisa saya catat. Berapa jumlahnya?";
    }

    private function handleGetReport(array $aiResponse, string $sender): string
    {
        // Logika untuk membuat laporan akan kita buat di fase berikutnya.
        return "Fitur laporan akan segera hadir!";
    }
}
