// File: app.js

const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
} = require('@whiskeysockets/baileys');

const pino = require('pino');
const axios = require('axios');
const qrcode = require('qrcode-terminal');
require('dotenv').config();

// --- KONFIGURASI ---
// URL endpoint API Laravel Anda. Pastikan Laravel server berjalan.
const LARAVEL_API_URL = 'http://127.0.0.1:8000/api/v1/message';

async function connectToWhatsApp() {
    const { state, saveCreds } = await useMultiFileAuthState('auth_info_baileys');

    const sock = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }) // Mencegah log Baileys yang terlalu ramai
    });

    // Menampilkan QR Code di terminal
    sock.ev.on('connection.update', (update) => {
        const { connection, qr } = update;
        if (qr) {
            console.log("Memindai QR Code...");
            qrcode.generate(qr, { small: true });
        }
        if (connection === 'close') {
            const shouldReconnect = (update.lastDisconnect?.error)?.output?.statusCode !== DisconnectReason.loggedOut;
            console.log('Koneksi terputus karena ', update.lastDisconnect?.error, ', mencoba menghubungkan kembali... ', shouldReconnect);
            if (shouldReconnect) {
                connectToWhatsApp();
            }
        } else if (connection === 'open') {
            console.log('✅ Berhasil terhubung ke WhatsApp!');
        }
    });

    // Menyimpan kredensial setiap kali diperbarui
    sock.ev.on('creds.update', saveCreds);

    // Mendengarkan pesan masuk
    sock.ev.on('messages.upsert', async (m) => {
        const msg = m.messages[0];

        // Memastikan pesan bukan dari bot itu sendiri dan memiliki konten teks
        if (!msg.key.fromMe && m.type === 'notify' && msg.message && msg.message.conversation) {

            const sender = msg.key.remoteJid;
            const messageText = msg.message.conversation;

            console.log(`💬 Pesan diterima dari [${sender}]: "${messageText}"`);

            try {
                // Meneruskan pesan ke API Laravel
                console.log('✈️  Meneruskan ke API Laravel...');
                const response = await axios.post(LARAVEL_API_URL, {
                    sender: sender,
                    message: messageText
                });

                // Mengambil balasan dari Laravel
                const reply = response.data.reply;

                if (reply) {
                    console.log(`✅ Balasan dari Laravel: "${reply}"`);
                    // Mengirim balasan ke pengguna WhatsApp
                    await sock.sendMessage(sender, { text: reply });
                }

            } catch (error) {
                console.error("❌ Gagal menghubungi API Laravel:", error.response ? error.response.data : error.message);
                // Kirim pesan error ke pengguna jika API gagal
                await sock.sendMessage(sender, { text: "Maaf, server sedang mengalami gangguan. Coba lagi nanti ya." });
            }
        }
    });
}

// Memulai koneksi
connectToWhatsApp();
