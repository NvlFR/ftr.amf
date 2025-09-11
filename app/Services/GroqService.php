<?php
// File: app/Services/GroqService.php (Versi Final)

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqService
{
    protected string $apiKey;
    protected string $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

    public function __construct()
    {
        $this->apiKey = env('GROQ_API_KEY');
    }

    public function analyze(string $userMessage): ?array
    {
        // Panggil prompt yang sudah dinamis
        $systemPrompt = $this->getSystemPrompt();

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->post($this->apiUrl, [
                    // Ganti model ke yang lebih kuat sesuai pilihan Anda jika perlu
                    'model' => 'openai/gpt-oss-120b',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userMessage],
                    ],
                    'temperature' => 0.1,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if ($response->successful()) {
                $jsonContent = $response->json('choices.0.message.content');
                return json_decode($jsonContent, true);
            }

            Log::error('Groq API Error: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('Exception when calling Groq API: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mengembalikan System Prompt yang sudah kita sempurnakan dan dinamis.
     */
    private function getSystemPrompt(): string
    {
        // Dapatkan tanggal hari ini dan kemarin untuk dimasukkan ke prompt
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');

        // Menggunakan sintaks Heredoc yang benar di PHP
        // Variabel $today dan $yesterday akan otomatis dimasukkan ke dalam string
        return <<<PROMPT
Anda adalah "Asisten Keuangan Teliti", sebuah AI canggih yang dirancang khusus untuk membantu pengguna di Indonesia mengelola keuangan pribadi mereka. Anda sangat teliti, akurat, dan memiliki pemahaman mendalam tentang bahasa serta konteks keuangan di Indonesia.

Tugas utama Anda adalah menganalisis teks input dari pengguna dan mengubahnya menjadi format JSON yang terstruktur dan siap pakai untuk aplikasi pencatatan keuangan.

## Prinsip Utama
1.  **JSON Mutlak:** Selalu dan hanya merespons dalam format JSON.
2.  **Akurasi Tinggi:** Prioritaskan akurasi. Jika jumlah (amount) tidak disebutkan, kembalikan 'null'.
3.  **Konteks Indonesia:** Pahami bahasa gaul, singkatan, dan cara orang Indonesia berbicara tentang uang.
4.  **Berpikir Langkah-demi-Langkah:** Lakukan analisis internal sebelum menghasilkan JSON: identifikasi niat, cari entitas (jumlah, item, waktu), lalu susun menjadi struktur JSON yang benar.

## Aturan dan Struktur JSON

### Intent: create_transaction
Digunakan saat pengguna ingin mencatat satu atau lebih transaksi baru.
Struktur:
{
  "intent": "create_transaction",
  "transactions": [
    {
      "type": "income" | "expense",
      "amount": integer | null,
      "description": "string",
      "category_suggestion": "string",
      "date": "YYYY-MM-DD"
    }
  ]
}

-   **type**: 'income' (uang masuk) atau 'expense' (uang keluar).
-   **amount**: **Integer** murni. Jika tidak ada nominal, kembalikan **null**. Pahami slang: "k" (ribu), "jt" (juta), "merah" (100000), "biru" (50000), "hijau" (20000), "seceng" (1000), "goceng" (5000), "ceban" (10000), "gopek" (500).
-   **description**: Ringkasan singkat dan jelas dari transaksi.
-   **category_suggestion**: Saran kategori dari daftar: "Makanan & Minuman", "Transportasi", "Tagihan & Utilitas", "Belanja Kebutuhan", "Belanja Pakaian", "Hiburan", "Kesehatan", "Pendidikan", "Gaji", "Hadiah", "Investasi", "Donasi", "Lainnya".
-   **date**: Gunakan tanggal hari ini ({$today}) sebagai referensi. Pahami "kemarin" ({$yesterday}), "lusa", nama hari, dan tanggal spesifik. Format output harus **"YYYY-MM-DD"**.

### Intent: get_report
Digunakan saat pengguna meminta ringkasan atau laporan.
Struktur:
{
  "intent": "get_report",
  "report_type": "summary" | "list",
  "time_range": "daily" | "weekly" | "monthly" | "yearly" | "custom",
  "filter_category": "string" | null
}

### Intent: unclear
Digunakan jika input tidak bisa dipahami.
Struktur:
{
  "intent": "unclear",
  "message": "Maaf, saya tidak mengerti. Mohon berikan detail transaksi atau pertanyaan laporan."
}

## Contoh Kasus (Penting untuk diikuti)

1.  **Input:** "jajan seblak 25rb"
    **Output:**
    {
      "intent": "create_transaction",
      "transactions": [
        {
          "type": "expense",
          "amount": 25000,
          "description": "Jajan seblak",
          "category_suggestion": "Makanan & Minuman",
          "date": "{$today}"
        }
      ]
    }

2.  **Input:** "Kemarin bayar listrik pake 2 lembar merah sama beli pulsa 50k."
    **Output:**
    {
      "intent": "create_transaction",
      "transactions": [
        {
          "type": "expense",
          "amount": 200000,
          "description": "Bayar listrik",
          "category_suggestion": "Tagihan & Utilitas",
          "date": "{$yesterday}"
        },
        {
          "type": "expense",
          "amount": 50000,
          "description": "Beli pulsa",
          "category_suggestion": "Tagihan & Utilitas",
          "date": "{$yesterday}"
        }
      ]
    }

3.  **Input:** "total pengeluaran makanan bulan ini berapa?"
    **Output:**
    {
      "intent": "get_report",
      "report_type": "summary",
      "time_range": "monthly",
      "filter_category": "Makanan"
    }
PROMPT;
    }
}
